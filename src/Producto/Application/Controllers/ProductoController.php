<?php

namespace Src\Producto\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Src\Producto\Domain\Enums\CategoriaProducto;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Producto\Infrastructure\Requests\StoreProductoRequest;
use Src\Producto\Infrastructure\Requests\UpdateProductoRequest;

class ProductoController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $categoria = (string) $request->input('categoria');
        $estado = (string) $request->input('estado');

        $productos = ProductoEloquentModel::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('nombre', "%{$search}%")
                        ->orWhereLike('codigo', "%{$search}%")
                        ->orWhereLike('marca', "%{$search}%")
                        ->orWhereLike('modelo', "%{$search}%");
                });
            })
            ->when($categoria !== '', fn ($query) => $query->where('categoria', $categoria))
            ->when($estado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($estado === 'stock_bajo', fn ($query) => $query->whereColumn('stock', '<=', 'stock_minimo'))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Productos/Index', [
            'productos' => $productos,
            'filters' => [
                'search' => $search,
                'categoria' => $categoria,
                'estado' => $estado,
            ],
            'categorias' => CategoriaProducto::options(),
            'stats' => [
                'total' => ProductoEloquentModel::count(),
                'activos' => ProductoEloquentModel::where('activo', true)->count(),
                'stockBajo' => ProductoEloquentModel::whereColumn('stock', '<=', 'stock_minimo')->count(),
                'valorInventario' => round((float) ProductoEloquentModel::query()
                    ->selectRaw('COALESCE(SUM(precio * stock), 0) as total')
                    ->value('total'), 2),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Productos/Create', [
            'categorias' => CategoriaProducto::options(),
        ]);
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        ProductoEloquentModel::create($request->validated());

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto registrado correctamente.');
    }

    public function edit(ProductoEloquentModel $producto): Response
    {
        return Inertia::render('Productos/Edit', [
            'producto' => $producto,
            'categorias' => CategoriaProducto::options(),
        ]);
    }

    public function update(UpdateProductoRequest $request, ProductoEloquentModel $producto): RedirectResponse
    {
        $producto->update($request->validated());

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(ProductoEloquentModel $producto): RedirectResponse
    {
        if ($producto->ventaItems()->exists()) {
            $producto->update(['activo' => false]);

            return redirect()
                ->route('productos.index')
                ->with('success', 'El producto tiene ventas registradas, por lo que fue desactivado.');
        }

        $producto->delete();

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto eliminado.');
    }
}
