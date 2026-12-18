<?php

namespace Src\OrdenServicio\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Src\Auth\Domain\Enums\Role;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;

class OrdenServicioService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function registrar(array $data, UserEloquentModel $usuario): OrdenServicioEloquentModel
    {
        return DB::transaction(function () use ($data, $usuario): OrdenServicioEloquentModel {
            $equipo = EquipoEloquentModel::query()->findOrFail($data['equipo_id']);

            if ($equipo->cliente_id !== (int) $data['cliente_id']) {
                throw ValidationException::withMessages([
                    'equipo_id' => 'El equipo seleccionado no pertenece a este cliente.',
                ]);
            }

            $tecnicoId = $usuario->role() === Role::Tecnico
                ? $usuario->id
                : ($data['tecnico_id'] ?? null);

            return OrdenServicioEloquentModel::create([
                'cliente_id' => $data['cliente_id'],
                'equipo_id' => $equipo->id,
                'tecnico_id' => $tecnicoId,
                'fecha_ingreso' => $data['fecha_ingreso'],
                'fecha_estimada' => $data['fecha_estimada'] ?? null,
                'falla_reportada' => $data['falla_reportada'],
                'diagnostico' => $data['diagnostico'] ?? null,
                'solucion' => $data['solucion'] ?? null,
                'costo_estimado' => $data['costo_estimado'] ?? null,
                'costo_final' => $data['costo_final'] ?? null,
                'estado' => $data['estado'] ?? EstadoOrden::Recibido->value,
                'observaciones' => $data['observaciones'] ?? null,
            ])->load(['cliente', 'equipo', 'tecnico']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function actualizar(OrdenServicioEloquentModel $orden, array $data): OrdenServicioEloquentModel
    {
        return DB::transaction(function () use ($orden, $data): OrdenServicioEloquentModel {
            $equipo = EquipoEloquentModel::query()->findOrFail($data['equipo_id']);

            if ($equipo->cliente_id !== (int) $data['cliente_id']) {
                throw ValidationException::withMessages([
                    'equipo_id' => 'El equipo seleccionado no pertenece a este cliente.',
                ]);
            }

            $orden->update($data);

            return $orden->load(['cliente', 'equipo', 'tecnico']);
        });
    }

    public function cambiarEstado(OrdenServicioEloquentModel $orden, EstadoOrden $estado): OrdenServicioEloquentModel
    {
        $orden->update(['estado' => $estado->value]);

        return $orden;
    }
}
