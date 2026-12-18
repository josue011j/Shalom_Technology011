<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Save } from 'lucide-vue-next';
import FormField from '../FormField.vue';

const props = defineProps({
    cliente: { type: Object, default: null },
});

const esEdicion = computed(() => Boolean(props.cliente));

const form = useForm({
    nombres: props.cliente?.nombres || '',
    apellidos: props.cliente?.apellidos || '',
    tipo_documento: props.cliente?.tipo_documento || 'CI',
    numero_documento: props.cliente?.numero_documento || '',
    telefono: props.cliente?.telefono || '',
    email: props.cliente?.email || '',
    direccion: props.cliente?.direccion || '',
    notas: props.cliente?.notas || '',
    activo: props.cliente?.activo ?? true,
});

const submit = () => {
    if (esEdicion.value) {
        form.put(route('clientes.update', props.cliente.id));
        return;
    }

    form.post(route('clientes.store'));
};
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div class="card p-5 sm:p-6">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Datos del cliente</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Identificación y documento para la facturación.</p>
                </div>
                <span class="hidden rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500 sm:inline-flex">
                    {{ esEdicion ? 'Edición' : 'Paso 1' }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nombres" :error="form.errors.nombres" required>
                    <input v-model="form.nombres" type="text" class="input" :class="{ 'input-error': form.errors.nombres }" placeholder="Ej. Juan Carlos" />
                </FormField>

                <FormField label="Apellidos" :error="form.errors.apellidos" required>
                    <input v-model="form.apellidos" type="text" class="input" :class="{ 'input-error': form.errors.apellidos }" placeholder="Ej. Mamani Quispe" />
                </FormField>

                <FormField label="Tipo de documento" :error="form.errors.tipo_documento" required>
                    <select v-model="form.tipo_documento" class="input">
                        <option value="CI">Cédula de identidad (CI)</option>
                        <option value="NIT">NIT</option>
                        <option value="Pasaporte">Pasaporte</option>
                    </select>
                </FormField>

                <FormField label="Número de documento" :error="form.errors.numero_documento" required>
                    <input v-model="form.numero_documento" type="text" class="input" :class="{ 'input-error': form.errors.numero_documento }" placeholder="Ej. 8123456" />
                </FormField>

                <FormField label="Teléfono" :error="form.errors.telefono">
                    <input v-model="form.telefono" type="tel" class="input" :class="{ 'input-error': form.errors.telefono }" placeholder="Ej. 71234567" />
                </FormField>

                <FormField label="Correo electrónico" :error="form.errors.email">
                    <input v-model="form.email" type="email" class="input" :class="{ 'input-error': form.errors.email }" placeholder="cliente@correo.com" />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Dirección" :error="form.errors.direccion">
                        <input v-model="form.direccion" type="text" class="input" :class="{ 'input-error': form.errors.direccion }" placeholder="Barrio, calle y número" />
                    </FormField>
                </div>

                <div class="sm:col-span-2">
                    <FormField label="Notas" :error="form.errors.notas" hint="Referencias del cliente o indicaciones especiales.">
                        <textarea v-model="form.notas" rows="3" class="input" placeholder="Notas internas del cliente" />
                    </FormField>
                </div>

                <label class="flex w-fit items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.activo" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Cliente activo
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Link :href="cliente ? route('clientes.show', cliente.id) : route('clientes.index')" class="btn btn-secondary">
                Cancelar
            </Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <Save class="h-4 w-4" />
                {{ form.processing ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Registrar cliente' }}
            </button>
        </div>
    </form>
</template>
