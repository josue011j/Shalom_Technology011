<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { ClipboardList, Plus, ReceiptText, Trash2, UserRound } from 'lucide-vue-next';
import FormField from '../../components/FormField.vue';
import { decimal, money } from '../../utils/format';

const props = defineProps({
    clientes: { type: Array, default: () => [] },
    productos: { type: Array, default: () => [] },
    metodosPago: { type: Object, default: () => ({}) },
    tiposComprobante: { type: Object, default: () => ({}) },
    fechaHoy: { type: String, default: '' },
    clienteSeleccionado: { type: Number, default: null },
    orden: { type: Object, default: null },
});

function lineaVacia() {
    return { producto_id: '', descripcion: '', cantidad: 1, precio_unitario: '' };
}

function lineaReparacion() {
    if (!props.orden) {
        return null;
    }

    const detalle = props.orden.diagnostico ? ` — ${props.orden.diagnostico}` : '';

    return {
        producto_id: '',
        descripcion: `Reparación de ${props.orden.equipo || 'equipo'}${detalle}`,
        cantidad: 1,
        precio_unitario: props.orden.costo || '',
    };
}

const form = useForm({
    cliente_id: props.orden?.cliente_id || props.clienteSeleccionado || '',
    orden_servicio_id: props.orden?.id || null,
    tipo_comprobante: Object.keys(props.tiposComprobante)[0] || 'boleta',
    cliente_nombre: props.orden?.cliente_nombre || '',
    cliente_documento: props.orden?.cliente_documento || '',
    items: [lineaReparacion() || lineaVacia()],
    descuento: 0,
    monto_pagado: 0,
    metodo_pago: Object.keys(props.metodosPago)[0] || 'efectivo',
    fecha: props.fechaHoy,
    notas: '',
});

const cliente = computed(() => props.clientes.find((item) => Number(item.id) === Number(form.cliente_id)) || null);

watch(
    () => form.cliente_id,
    () => {
        if (props.orden && Number(form.cliente_id) === Number(props.orden.cliente_id)) {
            return;
        }

        form.cliente_nombre = cliente.value?.nombre_completo || '';
        form.cliente_documento = cliente.value?.numero_documento || '';
    },
);

const bruto = computed(() =>
    form.items.reduce((total, item) => total + Number(item.cantidad || 0) * Number(item.precio_unitario || 0), 0),
);

const total = computed(() => Math.max(Number(bruto.value || 0) - Number(form.descuento || 0), 0));
const subtotalNeto = computed(() => total.value / 1.15);
const iva = computed(() => total.value - subtotalNeto.value);

function onProductoSeleccionado(item) {
    const producto = props.productos.find((p) => Number(p.id) === Number(item.producto_id));

    if (!producto) {
        return;
    }

    item.descripcion = producto.nombre;
    item.precio_unitario = producto.precio;
    item.cantidad = Math.min(Number(item.cantidad || 1), producto.stock);
}

function stockDisponible(item) {
    const producto = props.productos.find((p) => Number(p.id) === Number(item.producto_id));

    return producto ? producto.stock : null;
}

function agregarItem() {
    form.items.push(lineaVacia());
}

function quitarItem(index) {
    if (form.items.length === 1) {
        form.items[0] = lineaVacia();
        return;
    }

    form.items.splice(index, 1);
}

function errorFor(index, field) {
    return form.errors[`items.${index}.${field}`] || '';
}

function pagarTotal() {
    form.monto_pagado = Number(total.value.toFixed(2));
}

const submit = () => {
    form.post(route('ventas.store'));
};

function moneyOrZero(value) {
    return money(value || 0);
}

const numeroLinea = (index) => index + 1;
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div v-if="orden" class="rounded-2xl border border-brand-200 bg-brand-50 p-4">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <ClipboardList class="h-4 w-4" />
                </span>
                <div class="text-sm">
                    <p class="font-semibold text-brand-900">Cobro de la orden {{ orden.codigo }}</p>
                    <p class="mt-0.5 text-xs text-brand-800/80">
                        {{ orden.cliente_nombre }} · {{ orden.equipo }}
                    </p>
                </div>
            </div>
        </div>

        <div class="card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <UserRound class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Cliente y comprobante</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Datos que se imprimirán en la boleta o factura.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Cliente" :error="form.errors.cliente_id" required>
                    <select v-model="form.cliente_id" class="input" :class="{ 'input-error': form.errors.cliente_id }">
                        <option value="" disabled>Selecciona un cliente…</option>
                        <option v-for="item in clientes" :key="item.id" :value="item.id">
                            {{ item.nombre_completo }} — {{ item.numero_documento }}
                        </option>
                    </select>
                </FormField>

                <FormField label="Tipo de comprobante" :error="form.errors.tipo_comprobante" required>
                    <select v-model="form.tipo_comprobante" class="input" :class="{ 'input-error': form.errors.tipo_comprobante }">
                        <option v-for="(label, value) in tiposComprobante" :key="value" :value="value">{{ label }}</option>
                    </select>
                </FormField>

                <FormField label="Nombre en el comprobante" :error="form.errors.cliente_nombre">
                    <input v-model="form.cliente_nombre" type="text" class="input" :class="{ 'input-error': form.errors.cliente_nombre }" placeholder="Razón social o nombre completo" />
                </FormField>

                <FormField label="CI / NIT" :error="form.errors.cliente_documento" :hint="form.tipo_comprobante === 'factura' ? 'Obligatorio para factura.' : ''">
                    <input v-model="form.cliente_documento" type="text" class="input" :class="{ 'input-error': form.errors.cliente_documento }" placeholder="Documento del cliente" />
                </FormField>

                <FormField label="Fecha de la venta" :error="form.errors.fecha" required>
                    <input v-model="form.fecha" type="date" class="input" :class="{ 'input-error': form.errors.fecha }" />
                </FormField>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Detalle de la venta</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Productos del inventario o servicios de reparación.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" @click="agregarItem">
                    <Plus class="h-4 w-4" />
                    Agregar línea
                </button>
            </div>

            <div class="space-y-4 p-5">
                <p v-if="form.errors.items" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                    {{ form.errors.items }}
                </p>

                <div
                    v-for="(item, index) in form.items"
                    :key="index"
                    class="rounded-2xl border border-slate-200 bg-slate-50/40 p-4"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Línea {{ numeroLinea(index) }}</p>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                            @click="quitarItem(index)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Quitar
                        </button>
                    </div>

                    <div class="grid gap-3 lg:grid-cols-12">
                        <div class="lg:col-span-4">
                            <FormField label="Producto" :error="errorFor(index, 'producto_id')">
                                <select v-model="item.producto_id" class="input" @change="onProductoSeleccionado(item)">
                                    <option value="">Servicio / producto manual</option>
                                    <option v-for="producto in productos" :key="producto.id" :value="producto.id">
                                        {{ producto.nombre }} — {{ money(producto.precio) }} (stock {{ producto.stock }})
                                    </option>
                                </select>
                            </FormField>
                        </div>

                        <div class="lg:col-span-4">
                            <FormField label="Descripción" :error="errorFor(index, 'descripcion')">
                                <input v-model="item.descripcion" type="text" class="input" :class="{ 'input-error': errorFor(index, 'descripcion') }" placeholder="Descripción del producto o servicio" />
                            </FormField>
                        </div>

                        <div class="lg:col-span-2">
                            <FormField
                                label="Cantidad"
                                :error="errorFor(index, 'cantidad')"
                                :hint="stockDisponible(item) !== null ? `Stock: ${stockDisponible(item)}` : ''"
                            >
                                <input v-model="item.cantidad" type="number" min="1" step="1" class="input" :class="{ 'input-error': errorFor(index, 'cantidad') }" />
                            </FormField>
                        </div>

                        <div class="lg:col-span-2">
                            <FormField label="P. unitario (Bs)" :error="errorFor(index, 'precio_unitario')">
                                <input v-model="item.precio_unitario" type="number" min="0" step="0.01" class="input" :class="{ 'input-error': errorFor(index, 'precio_unitario') }" placeholder="0.00" />
                            </FormField>
                        </div>
                    </div>

                    <p class="mt-2 text-right text-xs font-semibold text-slate-600">
                        Subtotal línea: <span class="text-slate-900">{{ moneyOrZero(Number(item.cantidad || 0) * Number(item.precio_unitario || 0)) }}</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="card p-5 lg:col-span-2">
                <h2 class="text-base font-semibold text-slate-900">Cobro inicial</h2>
                <p class="mt-0.5 text-xs text-slate-500">Puedes dejar un saldo pendiente para cobrarlo después.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <FormField label="Monto pagado ahora (Bs)" :error="form.errors.monto_pagado">
                        <div class="flex gap-2">
                            <input v-model="form.monto_pagado" type="number" min="0" step="0.01" class="input" :class="{ 'input-error': form.errors.monto_pagado }" placeholder="0.00" />
                            <button type="button" class="btn btn-secondary shrink-0" @click="pagarTotal">Total</button>
                        </div>
                    </FormField>

                    <FormField label="Método de pago" :error="form.errors.metodo_pago" required>
                        <select v-model="form.metodo_pago" class="input" :class="{ 'input-error': form.errors.metodo_pago }">
                            <option v-for="(label, value) in metodosPago" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </FormField>

                    <FormField label="Descuento (Bs)" :error="form.errors.descuento">
                        <input v-model="form.descuento" type="number" min="0" step="0.01" class="input" :class="{ 'input-error': form.errors.descuento }" placeholder="0.00" />
                    </FormField>

                    <div class="sm:col-span-2">
                        <FormField label="Notas" :error="form.errors.notas">
                            <textarea v-model="form.notas" rows="2" class="input" placeholder="Observaciones de la venta" />
                        </FormField>
                    </div>
                </div>
            </div>

            <div class="card h-fit p-5">
                <div class="flex items-center gap-2">
                    <ReceiptText class="h-4 w-4 text-brand-700" />
                    <h2 class="text-base font-semibold text-slate-900">Resumen</h2>
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Subtotal líneas</dt>
                        <dd class="font-medium text-slate-800">{{ money(bruto) }}</dd>
                    </div>
                    <div v-if="Number(form.descuento) > 0" class="flex justify-between">
                        <dt class="text-slate-500">Descuento</dt>
                        <dd class="font-medium text-rose-600">− {{ money(form.descuento) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2">
                        <dt class="text-slate-500">Subtotal sin IVA</dt>
                        <dd class="font-medium text-slate-800">{{ money(subtotalNeto) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">IVA 15% incluido</dt>
                        <dd class="font-medium text-slate-800">{{ money(iva) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-3">
                        <dt class="text-sm font-semibold text-slate-700">Total a pagar</dt>
                        <dd class="text-xl font-bold text-brand-700">{{ money(total) }}</dd>
                    </div>
                    <div class="flex justify-between text-xs">
                        <dt class="text-slate-400">Pagado ahora</dt>
                        <dd class="font-semibold text-slate-600">{{ money(form.monto_pagado) }}</dd>
                    </div>
                    <div class="flex justify-between text-xs">
                        <dt class="text-slate-400">Saldo</dt>
                        <dd class="font-semibold" :class="Number(form.monto_pagado) >= total ? 'text-emerald-600' : 'text-amber-600'">
                            {{ money(Math.max(total - Number(form.monto_pagado || 0), 0)) }}
                        </dd>
                    </div>
                </dl>

                <button type="submit" class="btn btn-primary mt-5 w-full" :disabled="form.processing">
                    <ReceiptText class="h-4 w-4" />
                    {{ form.processing ? 'Registrando…' : 'Registrar venta' }}
                </button>

                <Link :href="route('ventas.index')" class="btn btn-ghost mt-2 w-full">Cancelar</Link>
            </div>
        </div>
    </form>
</template>
