<?php

namespace Src\Producto\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Producto\Domain\Enums\CategoriaProducto;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Producto\Infrastructure\Resources\ProductoResource;

class ApiProductoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canDo('viewCatalog'), 403, 'No tienes permiso para ver el catálogo.');

        $search = trim((string) $request->input('search'));
        $categoria = trim((string) $request->input('categoria'));
        $soloConStock = $request->boolean('con_stock');

        $productos = ProductoEloquentModel::query()
            ->activos()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('nombre', "%{$search}%")
                        ->orWhereLike('codigo', "%{$search}%")
                        ->orWhereLike('marca', "%{$search}%")
                        ->orWhereLike('modelo', "%{$search}%");
                });
            })
            ->when($categoria !== '', fn ($query) => $query->where('categoria', $categoria))
            ->when($soloConStock, fn ($query) => $query->conStock())
            ->orderBy('nombre')
            ->paginate(25)
            ->withQueryString();

        return response()->json([
            'data' => ProductoResource::collection($productos)->resolve(),
            'meta' => [
                'current_page' => $productos->currentPage(),
                'last_page' => $productos->lastPage(),
                'per_page' => $productos->perPage(),
                'total' => $productos->total(),
            ],
            'categorias' => collect(CategoriaProducto::options())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ]);
    }

    public function show(ProductoEloquentModel $producto): ProductoResource
    {
        abort_unless(request()->user()->canDo('viewCatalog'), 403, 'No tienes permiso para ver el catálogo.');

        return new ProductoResource($producto);
    }
}
