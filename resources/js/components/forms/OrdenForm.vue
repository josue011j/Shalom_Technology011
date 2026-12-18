<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Save, Wrench } from 'lucide-vue-next';
import FormField from '../FormField.vue';

const props = defineProps({
    orden: { type: Object, default: null },
    clientes: { type: Array, default: () => [] },
    equipos: { type: Array, default: () => [] },
    tecnicos: { type: Array, default: () => [] },
    estados: { type: Object, default: () => ({}) },
    fechaHoy: { type: String, default: '' },
    clienteSeleccionado: { type: Number, default: null },
    equipoSeleccionado: { type: Number, default: null },
});

const esEdicion = computed(() => Boolean(props.orden));

function dateOnly(value) {
    return value ? String(value).slice(0, 10) : '';
}

const form = useForm({
    cliente_id: props.orden?.cliente_id || props.clienteSeleccionado || '',
    equipo_id: props.orden?.equipo_id || props.equipoSeleccionado || '',
    tecnico_id: props.orden?.tecnico_id || '',
    fecha_ingreso: dateOnly(props.orden?.fecha_ingreso) || props.fechaHoy,
    fecha_estimada: dateOnly(props.orden?.fecha_estimada),
    falla_reportada: props.orden?.falla_reportada || '',
    diagnostico: props.orden?.diagnostico || '',
    solucion: props.orden?.solucion || '',
    costo_estimado: props.orden?.costo_estimado ?? '',
    costo_final: props.orden?.costo_final ?? '',
    estado: props.orden?.estado || 'recibido',
    observaciones: props.orden?.observaciones || '',
});

const equiposDelCliente = computed(() =>
    props.equipos.filter((equipo) => Number(equipo.cliente_id) === Number(form.cliente_id)),
);

watch(
    () => form.cliente_id,
    () => {
        const pertenece = equiposDelCliente.value.some((equipo) => Number(equipo.id) === Number(form.equipo_id));

        if (!pertenece) {
            form.equipo_id = '';
        }
    },
);

const submit = () => {
    if (esEdicion.value) {
        form.put(route('ordenes.update', props.orden.id));
        return;
    }

    form.post(route('ordenes.store'));
};
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div class="card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <Wrench class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Recepción del equipo</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Cliente, equipo y falla reportada al momento del ingreso.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Cliente" :error="form.errors.cliente_id" required>
                    <select v-model="form.cliente_id" class="input" :class="{ 'input-error': form.errors.cliente_id }">
                        <option value="" disabled>Selecciona un cliente…</option>
                        <option v-for="cliente in clientes" :key="cliente.id" :value="cliente.id">
                            {{ cliente.nombre_completo }} — {{ cliente.numero_documento }}
                        </option>
                    </select>
                </FormField>

                <FormField label="Equipo" :error="form.errors.equipo_id" required :hint="form.cliente_id ? '' : 'Selecciona primero el cliente.'">
                    <select v-model="form.equipo_id" class="input" :class="{ 'input-error': form.errors.equipo_id }" :disabled="!form.cliente_id">
                        <option value="" disabled>Selecciona un equipo…</option>
                        <option v-for="equipo in equiposDelCliente" :key="equipo.id" :value="equipo.id">
                            {{ equipo.descripcion }} — {{ equipo.numero_serie || 'sin serie' }}
                        </option>
                    </select>
                </FormField>

                <FormField label="Técnico asignado" :error="form.errors.tecnico_id">
                    <select v-model="form.tecnico_id" class="input" :class="{ 'input-error': form.errors.tecnico_id }">
                        <option value="">Sin asignar</option>
                        <option v-for="tecnico in tecnicos" :key="tecnico.id" :value="tecnico.id">{{ tecnico.name }}</option>
                    </select>
                </FormField>

                <FormField label="Estado de la orden" :error="form.errors.estado" required>
                    <select v-model="form.estado" class="input" :class="{ 'input-error': form.errors.estado }">
                        <option v-for="(label, value) in estados" :key="value" :value="value">{{ label }}</option>
                    </select>
                </FormField>

                <FormField label="Fecha de ingreso" :error="form.errors.fecha_ingreso" required>
                    <input v-model="form.fecha_ingreso" type="date" class="input" :class="{ 'input-error': form.errors.fecha_ingreso }" />
                </FormField>

                <FormField label="Fecha estimada de entrega" :error="form.errors.fecha_estimada">
                    <input v-model="form.fecha_estimada" type="date" class="input" :class="{ 'input-error': form.errors.fecha_estimada }" />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Falla reportada por el cliente" :error="form.errors.falla_reportada" required>
                        <textarea v-model="form.falla_reportada" rows="3" class="input" :class="{ 'input-error': form.errors.falla_reportada }" placeholder="Describe lo que el cliente indica sobre el equipo" />
                    </FormField>
                </div>
            </div>
        </div>

        <div class="card p-5 sm:p-6">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Diagnóstico y reparación</h2>
                <p class="mt-0.5 text-xs text-slate-500">Registra el diagnóstico técnico y el costo acordado con el cliente.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <FormField label="Diagnóstico técnico" :error="form.errors.diagnostico">
                        <textarea v-model="form.diagnostico" rows="3" class="input" :class="{ 'input-error': form.errors.diagnostico }" placeholder="Resultado de la revisión del equipo" />
                    </FormField>
                </div>

                <div class="sm:col-span-2">
                    <FormField label="Solución aplicada" :error="form.errors.solucion">
                        <textarea v-model="form.solucion" rows="3" class="input" :class="{ 'input-error': form.errors.solucion }" placeholder="Trabajo realizado para dejar el equipo operativo" />
                    </FormField>
                </div>

                <FormField label="Costo estimado (Bs)" :error="form.errors.costo_estimado" hint="Presupuesto informado al cliente.">
                    <input v-model="form.costo_estimado" type="number" step="0.01" min="0" class="input" :class="{ 'input-error': form.errors.costo_estimado }" placeholder="0.00" />
                </FormField>

                <FormField label="Costo final (Bs)" :error="form.errors.costo_final" hint="Monto definitivo a cobrar.">
                    <input v-model="form.costo_final" type="number" step="0.01" min="0" class="input" :class="{ 'input-error': form.errors.costo_final }" placeholder="0.00" />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Observaciones internas" :error="form.errors.observaciones">
                        <textarea v-model="form.observaciones" rows="2" class="input" :class="{ 'input-error': form.errors.observaciones }" placeholder="Notas del taller" />
                    </FormField>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Link
                :href="orden ? route('ordenes.show', orden.id) : route('ordenes.index')"
                class="btn btn-secondary"
            >
                Cancelar
            </Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <Save class="h-4 w-4" />
                {{ form.processing ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Registrar orden' }}
            </button>
        </div>
    </form>
</template>
