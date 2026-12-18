<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Package, Save } from 'lucide-vue-next';
import FormField from '../FormField.vue';

const props = defineProps({
    producto: { type: Object, default: null },
    categorias: { type: Object, default: () => ({}) },
});

const esEdicion = computed(() => Boolean(props.producto));

const form = useForm({
    codigo: props.producto?.codigo || '',
    nombre: props.producto?.nombre || '',
    categoria: props.producto?.categoria || Object.keys(props.categorias)[0] || 'repuesto',
    marca: props.producto?.marca || '',
    modelo: props.producto?.modelo || '',
    descripcion: props.producto?.descripcion || '',
    precio: props.producto?.precio ?? '',
    stock: props.producto?.stock ?? 0,
    stock_minimo: props.producto?.stock_minimo ?? 2,
    activo: props.producto?.activo ?? true,
});

const submit = () => {
    if (esEdicion.value) {
        form.put(route('productos.update', props.producto.id));
        return;
    }

    form.post(route('productos.store'));
};
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div class="card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <Package class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Información del producto</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Repuestos, accesorios y equipos disponibles para la venta.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Código" :error="form.errors.codigo" hint="Opcional, para identificar el producto.">
                    <input v-model="form.codigo" type="text" class="input" :class="{ 'input-error': form.errors.codigo }" placeholder="Ej. P-1024" />
                </FormField>

                <FormField label="Categoría" :error="form.errors.categoria" required>
                    <select v-model="form.categoria" class="input" :class="{ 'input-error': form.errors.categoria }">
                        <option v-for="(label, value) in categorias" :key="value" :value="value">{{ label }}</option>
                    </select>
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Nombre del producto" :error="form.errors.nombre" required>
                        <input v-model="form.nombre" type="text" class="input" :class="{ 'input-error': form.errors.nombre }" placeholder="Ej. Pantalla OLED" />
                    </FormField>
                </div>

                <FormField label="Marca" :error="form.errors.marca">
                    <input v-model="form.marca" type="text" class="input" :class="{ 'input-error': form.errors.marca }" placeholder="Ej. Samsung" />
                </FormField>

                <FormField label="Modelo / compatibilidad" :error="form.errors.modelo">
                    <input v-model="form.modelo" type="text" class="input" :class="{ 'input-error': form.errors.modelo }" placeholder="Ej. Galaxy A54" />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField label="Descripción" :error="form.errors.descripcion">
                        <textarea v-model="form.descripcion" rows="3" class="input" placeholder="Detalles del producto" />
                    </FormField>
                </div>
            </div>
        </div>

        <div class="card p-5 sm:p-6">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Precio e inventario</h2>
                <p class="mt-0.5 text-xs text-slate-500">El precio de venta incluye el IVA del 15%.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <FormField label="Precio de venta (Bs)" :error="form.errors.precio" required>
                    <input v-model="form.precio" type="number" step="0.01" min="0" class="input" :class="{ 'input-error': form.errors.precio }" placeholder="0.00" />
                </FormField>

                <FormField label="Stock actual" :error="form.errors.stock" required>
                    <input v-model="form.stock" type="number" step="1" min="0" class="input" :class="{ 'input-error': form.errors.stock }" />
                </FormField>

                <FormField label="Stock mínimo" :error="form.errors.stock_minimo" required hint="Alerta de reposición.">
                    <input v-model="form.stock_minimo" type="number" step="1" min="0" class="input" :class="{ 'input-error': form.errors.stock_minimo }" />
                </FormField>

                <label class="flex w-fit items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.activo" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Producto disponible para la venta
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Link :href="route('productos.index')" class="btn btn-secondary">Cancelar</Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <Save class="h-4 w-4" />
                {{ form.processing ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Registrar producto' }}
            </button>
        </div>
    </form>
</template>
