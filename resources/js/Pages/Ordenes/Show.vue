<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import {
    CalendarDays,
    ClipboardList,
    Pencil,
    ReceiptText,
    Smartphone,
    Trash2,
    UserRound,
    Wrench,
} from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import ConfirmDialog from '../../components/ConfirmDialog.vue';
import EmptyState from '../../components/EmptyState.vue';
import { money } from '../../utils/format';

const props = defineProps({
    orden: { type: Object, required: true },
    estados: { type: Object, default: () => ({}) },
    puedeGestionar: { type: Boolean, default: false },
    puedeCobrar: { type: Boolean, default: false },
    puedeEliminar: { type: Boolean, default: false },
});

const estadoForm = useForm({
    estado: props.orden.estado,
});

const cambiandoEstado = computed(() => estadoForm.estado !== props.orden.estado);

function actualizarEstado() {
    estadoForm.patch(route('ordenes.estado', props.orden.id), {
        preserveScroll: true,
    });
}

const deleteTarget = ref(false);
const deleting = ref(false);

function destroy() {
    deleting.value = true;
    router.delete(route('ordenes.destroy', props.orden.id), {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = false;
        },
    });
}

const equipo = computed(() => props.orden.equipo);
const cliente = computed(() => props.orden.cliente);
const ventas = computed(() => props.orden.ventas || []);
</script>

<template>
    <div>
        <PageHeader :title="`Orden ${orden.codigo}`" :back="route('ordenes.index')">
            <template #actions>
                <Link v-if="puedeGestionar" :href="route('ordenes.edit', orden.id)" class="btn btn-secondary">
                    <Pencil class="h-4 w-4" />
                    Editar
                </Link>
                <Link v-if="puedeCobrar" :href="route('ventas.create', { orden: orden.id })" class="btn btn-primary">
                    <ReceiptText class="h-4 w-4" />
                    Cobrar reparación
                </Link>
                <button v-if="puedeEliminar" type="button" class="btn btn-ghost text-rose-600 hover:bg-rose-50" @click="deleteTarget = true">
                    <Trash2 class="h-4 w-4" />
                    Eliminar
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <div class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Estado actual</p>
                            <div class="mt-2 flex items-center gap-3">
                                <StatusBadge :label="orden.estado_label" :tone="orden.estado_color" />
                                <span class="text-xs text-slate-400">Ingreso: {{ orden.fecha_ingreso_label }}</span>
                            </div>
                        </div>

                        <form v-if="puedeGestionar" class="flex items-end gap-2" @submit.prevent="actualizarEstado">
                            <div>
                                <label class="label text-xs">Cambiar estado</label>
                                <select v-model="estadoForm.estado" class="input w-56">
                                    <option v-for="(label, value) in estados" :key="value" :value="value">{{ label }}</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary" :disabled="!cambiandoEstado || estadoForm.processing">
                                Actualizar
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Detalle de la reparación</h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Falla reportada</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ orden.falla_reportada }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Diagnóstico técnico</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ orden.diagnostico || 'Aún sin diagnóstico registrado.' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Solución aplicada</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ orden.solucion || 'Pendiente de reparación.' }}</p>
                        </div>
                        <div v-if="orden.observaciones" class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
                            {{ orden.observaciones }}
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Costo estimado</p>
                            <p class="mt-1 text-lg font-bold text-slate-800">{{ orden.costo_estimado ? money(orden.costo_estimado) : 'Sin definir' }}</p>
                        </div>
                        <div class="rounded-xl border border-brand-200 bg-brand-50/50 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Costo final</p>
                            <p class="mt-1 text-lg font-bold text-brand-900">{{ orden.costo_final ? money(orden.costo_final) : 'Sin definir' }}</p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Comprobantes de esta orden</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Ventas o cobros generados al entregar el equipo.</p>
                        </div>
                    </div>

                    <div v-if="ventas.length" class="divide-y divide-slate-100">
                        <Link
                            v-for="venta in ventas"
                            :key="venta.id"
                            :href="route('ventas.show', venta.id)"
                            class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50/60"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ venta.numero_comprobante }}</p>
                                <p class="text-[11px] text-slate-400">{{ venta.fecha_label }} · {{ venta.tipo_comprobante_label }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-bold text-slate-800">{{ money(venta.total) }}</p>
                                <StatusBadge :label="venta.estado_label" :tone="venta.estado_color" />
                            </div>
                        </Link>
                    </div>

                    <EmptyState v-else title="Sin comprobantes" message="La reparación todavía no fue cobrada.">
                        <template #icon><ReceiptText class="h-7 w-7" /></template>
                        <template v-if="puedeCobrar" #action>
                            <Link :href="route('ventas.create', { orden: orden.id })" class="btn btn-primary btn-sm">Cobrar reparación</Link>
                        </template>
                    </EmptyState>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Cliente</h2>
                    <div v-if="cliente" class="mt-4 flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                            <UserRound class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <Link :href="route('clientes.show', cliente.id)" class="block truncate text-sm font-semibold text-slate-800 hover:text-brand-700">
                                {{ cliente.nombre_completo }}
                            </Link>
                            <p class="text-xs text-slate-500">{{ cliente.tipo_documento }} {{ cliente.numero_documento }}</p>
                            <p class="text-xs text-slate-500">{{ cliente.telefono || 'Sin teléfono' }}</p>
                        </div>
                    </div>
                </div>

                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Equipo</h2>
                    <div v-if="equipo" class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center gap-2 text-slate-700">
                            <Smartphone class="h-4 w-4 text-slate-400" />
                            <span class="font-semibold">{{ equipo.descripcion }}</span>
                        </div>
                        <p class="text-xs text-slate-500">Serie: {{ equipo.numero_serie || '—' }}</p>
                        <p class="text-xs text-slate-500">Color: {{ equipo.color || '—' }}</p>
                        <p v-if="equipo.accesorios" class="text-xs text-slate-500">Accesorios: {{ equipo.accesorios }}</p>
                    </div>
                </div>

                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Seguimiento</h2>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 text-slate-500"><Wrench class="h-4 w-4 text-slate-400" /> Técnico</span>
                            <span class="font-medium text-slate-800">{{ orden.tecnico?.name || 'Sin asignar' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 text-slate-500"><CalendarDays class="h-4 w-4 text-slate-400" /> Ingreso</span>
                            <span class="font-medium text-slate-800">{{ orden.fecha_ingreso_label }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 text-slate-500"><ClipboardList class="h-4 w-4 text-slate-400" /> Entrega estimada</span>
                            <span class="font-medium text-slate-800">{{ orden.fecha_estimada_label || '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="deleteTarget"
            title="Eliminar orden"
            :message="`Se eliminará la orden ${orden.codigo}. Esta acción no se puede deshacer.`"
            confirm-label="Eliminar orden"
            :processing="deleting"
            @confirm="destroy"
            @close="deleteTarget = false"
        />
    </div>
</template>
