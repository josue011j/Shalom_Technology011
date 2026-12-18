<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import {
    ClipboardList,
    Printer,
    ReceiptText,
    RotateCcw,
    Trash2,
    UserRound,
    Wallet,
} from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import FormField from '../../components/FormField.vue';
import EmptyState from '../../components/EmptyState.vue';
import ConfirmDialog from '../../components/ConfirmDialog.vue';
import { money } from '../../utils/format';

const props = defineProps({
    venta: { type: Object, required: true },
    metodosPago: { type: Object, default: () => ({}) },
    puedeCobrar: { type: Boolean, default: false },
    puedeAnular: { type: Boolean, default: false },
    puedeEliminar: { type: Boolean, default: false },
});

const hoy = new Date().toISOString().slice(0, 10);

const pagoForm = useForm({
    monto: Number(props.venta.saldo || 0).toFixed(2),
    metodo_pago: Object.keys(props.metodosPago)[0] || 'efectivo',
    fecha: hoy,
    referencia: '',
    notas: '',
});

function registrarPago() {
    pagoForm.post(route('ventas.pago', props.venta.id), {
        preserveScroll: true,
        onSuccess: () => pagoForm.reset('referencia', 'notas'),
    });
}

const anularTarget = ref(false);
const anulando = ref(false);

function anular() {
    anulando.value = true;
    router.patch(route('ventas.anular', props.venta.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            anulando.value = false;
            anularTarget.value = false;
        },
    });
}

const deleteTarget = ref(false);
const deleting = ref(false);

function destroy() {
    deleting.value = true;
    router.delete(route('ventas.destroy', props.venta.id), {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = false;
        },
    });
}

const pagos = computed(() => props.venta.pagos || []);
const items = computed(() => props.venta.items || []);
</script>

<template>
    <div>
        <PageHeader :title="`${venta.tipo_comprobante_label} ${venta.numero_comprobante}`" :back="route('ventas.index')">
            <template #actions>
                <a :href="route('ventas.comprobante', venta.id)" target="_blank" rel="noopener" class="btn btn-secondary">
                    <Printer class="h-4 w-4" />
                    Imprimir / PDF
                </a>
                <button v-if="puedeAnular" type="button" class="btn btn-secondary text-amber-700" @click="anularTarget = true">
                    <RotateCcw class="h-4 w-4" />
                    Anular
                </button>
                <button v-if="puedeEliminar" type="button" class="btn btn-ghost text-rose-600 hover:bg-rose-50" @click="deleteTarget = true">
                    <Trash2 class="h-4 w-4" />
                    Eliminar
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total del comprobante</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ money(venta.total) }}</p>
                <div class="mt-3"><StatusBadge :label="venta.estado_label" :tone="venta.estado_color" /></div>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pagado</p>
                <p class="mt-1 text-2xl font-bold text-emerald-700">{{ money(venta.pagado) }}</p>
                <p class="mt-3 text-xs text-slate-500">{{ pagos.length }} cobro(s) registrado(s)</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Saldo pendiente</p>
                <p class="mt-1 text-2xl font-bold" :class="venta.saldo > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ money(venta.saldo) }}</p>
                <p class="mt-3 text-xs text-slate-500">{{ venta.saldo > 0 ? 'Pendiente de cobro' : 'Venta totalmente pagada' }}</p>
            </div>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Detalle del comprobante</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ venta.fecha_label }} · {{ venta.vendedor?.name }}</p>
                        </div>
                        <span class="chip bg-slate-100 text-slate-600 ring-slate-500/20">{{ items.length }} ítem(s)</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th class="table-th">Descripción</th>
                                    <th class="table-th text-center">Cant.</th>
                                    <th class="table-th text-right">P. unitario</th>
                                    <th class="table-th text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in items" :key="item.id">
                                    <td class="table-td">
                                        <p class="max-w-[320px] truncate font-medium text-slate-800">{{ item.descripcion }}</p>
                                        <p v-if="item.producto" class="text-[11px] text-slate-400">Código {{ item.producto.codigo || '—' }}</p>
                                    </td>
                                    <td class="table-td text-center">{{ item.cantidad }}</td>
                                    <td class="table-td text-right">{{ money(item.precio_unitario) }}</td>
                                    <td class="table-td text-right font-semibold text-slate-800">{{ money(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-slate-100 p-5">
                        <dl class="ml-auto max-w-xs space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Subtotal sin IVA</dt>
                                <dd class="font-medium text-slate-800">{{ money(venta.subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">IVA 15%</dt>
                                <dd class="font-medium text-slate-800">{{ money(venta.iva) }}</dd>
                            </div>
                            <div v-if="Number(venta.descuento) > 0" class="flex justify-between">
                                <dt class="text-slate-500">Descuento</dt>
                                <dd class="font-medium text-rose-600">− {{ money(venta.descuento) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-200 pt-2">
                                <dt class="font-semibold text-slate-700">Total</dt>
                                <dd class="text-lg font-bold text-brand-700">{{ money(venta.total) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Cobros registrados</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Pagos parciales o totales de esta venta.</p>
                        </div>
                    </div>

                    <div v-if="pagos.length" class="divide-y divide-slate-100">
                        <div v-for="pago in pagos" :key="pago.id" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ pago.metodo_pago_label }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ pago.fecha_label }} · {{ pago.user?.name || 'Usuario' }}
                                    <span v-if="pago.referencia"> · Ref. {{ pago.referencia }}</span>
                                </p>
                            </div>
                            <span class="text-sm font-bold text-emerald-700">{{ money(pago.monto) }}</span>
                        </div>
                    </div>

                    <EmptyState v-else title="Sin cobros registrados" message="Registra el primer pago para reducir el saldo pendiente.">
                        <template #icon><Wallet class="h-7 w-7" /></template>
                    </EmptyState>
                </div>
            </div>

            <div class="space-y-5">
                <div v-if="puedeCobrar" class="card p-5">
                    <div class="flex items-center gap-2">
                        <Wallet class="h-4 w-4 text-brand-700" />
                        <h2 class="text-base font-semibold text-slate-900">Registrar cobro</h2>
                    </div>

                    <form class="mt-4 space-y-3" @submit.prevent="registrarPago">
                        <FormField label="Monto (Bs)" :error="pagoForm.errors.monto" required>
                            <input v-model="pagoForm.monto" type="number" min="0.01" step="0.01" class="input" :class="{ 'input-error': pagoForm.errors.monto }" />
                        </FormField>

                        <FormField label="Método de pago" :error="pagoForm.errors.metodo_pago" required>
                            <select v-model="pagoForm.metodo_pago" class="input">
                                <option v-for="(label, value) in metodosPago" :key="value" :value="value">{{ label }}</option>
                            </select>
                        </FormField>

                        <FormField label="Fecha" :error="pagoForm.errors.fecha" required>
                            <input v-model="pagoForm.fecha" type="date" class="input" />
                        </FormField>

                        <FormField label="Referencia" :error="pagoForm.errors.referencia">
                            <input v-model="pagoForm.referencia" type="text" class="input" placeholder="Nro. de transferencia, voucher…" />
                        </FormField>

                        <FormField label="Notas" :error="pagoForm.errors.notas">
                            <textarea v-model="pagoForm.notas" rows="2" class="input" placeholder="Observaciones del cobro" />
                        </FormField>

                        <button type="submit" class="btn btn-primary w-full" :disabled="pagoForm.processing">
                            {{ pagoForm.processing ? 'Registrando…' : 'Registrar cobro' }}
                        </button>
                    </form>
                </div>

                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Datos del cliente</h2>
                    <div class="mt-4 flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                            <UserRound class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ venta.cliente_nombre }}</p>
                            <p class="text-xs text-slate-500">{{ venta.cliente_documento || 'Sin documento' }}</p>
                            <Link v-if="venta.cliente" :href="route('clientes.show', venta.cliente.id)" class="mt-1 inline-flex text-xs font-semibold text-brand-700 hover:underline">
                                Ver ficha del cliente
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-if="venta.orden_servicio" class="card p-5">
                    <div class="flex items-center gap-2">
                        <ClipboardList class="h-4 w-4 text-slate-400" />
                        <h2 class="text-base font-semibold text-slate-900">Orden de servicio</h2>
                    </div>
                    <p class="mt-2 text-sm font-semibold text-brand-700">{{ venta.orden_servicio.codigo }}</p>
                    <p class="text-xs text-slate-500">{{ venta.orden_servicio.equipo?.descripcion }}</p>
                </div>

                <div v-if="venta.notas" class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Notas</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ venta.notas }}</p>
                </div>

                <div class="card p-5">
                    <div class="flex items-center gap-2">
                        <ReceiptText class="h-4 w-4 text-slate-400" />
                        <h2 class="text-base font-semibold text-slate-900">Comprobante</h2>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ venta.tipo_comprobante_label }} {{ venta.numero_comprobante }}</p>
                    <p class="text-xs text-slate-400">Venta {{ venta.codigo }} · {{ venta.fecha_label }}</p>
                    <a :href="route('ventas.comprobante', venta.id)" target="_blank" rel="noopener" class="btn btn-secondary btn-sm mt-3 w-full">
                        <Printer class="h-4 w-4" />
                        Abrir comprobante
                    </a>
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="anularTarget"
            title="Anular venta"
            :message="`Se anulará el comprobante ${venta.numero_comprobante} y se devolverá el stock de los productos vendidos.`"
            confirm-label="Anular venta"
            :processing="anulando"
            @confirm="anular"
            @close="anularTarget = false"
        />

        <ConfirmDialog
            :show="deleteTarget"
            title="Eliminar venta"
            :message="`Se eliminará definitivamente la venta ${venta.codigo}. Esta acción no se puede deshacer.`"
            confirm-label="Eliminar venta"
            :processing="deleting"
            @confirm="destroy"
            @close="deleteTarget = false"
        />
    </div>
</template>
