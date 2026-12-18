<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Save } from 'lucide-vue-next';
import FormField from '../FormField.vue';

const props = defineProps({
    equipo: { type: Object, default: null },
    clientes: { type: Array, default: () => [] },
    tipos: { type: Object, default: () => ({}) },
    clienteSeleccionado: { type: Number, default: null },
});

const esEdicion = computed(() => Boolean(props.equipo));

const form = useForm({
    cliente_id: props.equipo?.cliente_id || props.clienteSeleccionado || '',
    tipo: props.equipo?.tipo || Object.keys(props.tipos)[0] || 'celular',
    marca: props.equipo?.marca || '',
    modelo: props.equipo?.modelo || '',
    numero_serie: props.equipo?.numero_serie || '',
    color: props.equipo?.color || '',
    accesorios: props.equipo?.accesorios || '',
    observaciones: props.equipo?.observaciones || '',
    activo: props.equipo?.activo ?? true,
});

const submit = () => {
    if (esEdicion.value) {
        form.put(route('equipos.update', props.equipo.id));
        return;
    }

    form.post(route('equipos.store'));
};
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div class="card p-5 sm:p-6">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Datos del equipo</h2>
                <p class="mt-0.5 text-xs text-slate-500">Identifica el equipo que ingresa al taller.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <FormField label="Cliente propietario" :error="form.errors.cliente_id" required>
                        <select v-model="form.cliente_id" class="input" :class="{ 'input-error': form.errors.cliente_id }">
                            <option value="" disabled>Selecciona un cliente…</option>
                            <option v-for="cliente in clientes" :key="cliente.id" :value="cliente.id">
                                {{ cliente.nombre_completo }} — {{ cliente.numero_documento }}
                            </option>
                        </select>
                    </FormField>
                </div>

                <FormField label="Tipo de equipo" :error="form.errors.tipo" required>
                    <select v-model="form.tipo" class="input" :class="{ 'input-error': form.errors.tipo }">
                        <option v-for="(label, value) in tipos" :key="value" :value="value">{{ label }}</option>
                    </select>
                </FormField>

                <FormField label="Número de serie o IMEI" :error="form.errors.numero_serie">
                    <input v-model="form.numero_serie" type="text" class="input" :class="{ 'input-error': form.errors.numero_serie }" placeholder="Ej. SN-8945210" />
                </FormField>

                <FormField label="Marca" :error="form.errors.marca" required>
                    <input v-model="form.marca" type="text" class="input" :class="{ 'input-error': form.errors.marca }" placeholder="Ej. Samsung" />
                </FormField>

                <FormField label="Modelo" :error="form.errors.modelo" required>
                    <input v-model="form.modelo" type="text" class="input" :class="{ 'input-error': form.errors.modelo }" placeholder="Ej. Galaxy A54" />
                </FormField>

                <FormField label="Color" :error="form.errors.color">
                    <input v-model="form.color" type="text" class="input" :class="{ 'input-error': form.errors.color }" placeholder="Ej. Negro" />
                </FormField>

                <FormField label="Accesorios entregados" :error="form.errors.accesorios" hint="Funda, cargador, mouse, maletín, etc.">
                    <input v-model="form.accesorios" type="text" class="input" :class="{ 'input-error': form.errors.accesorios }" placeholder="Ej. Cargador y funda" />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Observaciones" :error="form.errors.observaciones">
                        <textarea v-model="form.observaciones" rows="3" class="input" placeholder="Detalles visibles del estado del equipo" />
                    </FormField>
                </div>

                <label class="flex w-fit items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.activo" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Equipo activo
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Link :href="equipo ? route('clientes.show', equipo.cliente_id) : route('equipos.index')" class="btn btn-secondary">
                Cancelar
            </Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <Save class="h-4 w-4" />
                {{ form.processing ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Registrar equipo' }}
            </button>
        </div>
    </form>
</template>
