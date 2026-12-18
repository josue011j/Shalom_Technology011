<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import {
    ClipboardList,
    Mail,
    MapPin,
    Pencil,
    Phone,
    Plus,
    ReceiptText,
    Smartphone,
    UserRound,
} from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import EmptyState from '../../components/EmptyState.vue';
import { initials, money } from '../../utils/format';

const props = defineProps({
    cliente: { type: Object, required: true },
    puedeVerOrdenes: { type: Boolean, default: false },
    puedeVerVentas: { type: Boolean, default: false },
    puedeGestionarEquipos: { type: Boolean, default: false },
    puedeEditar: { type: Boolean, default: false },
});

const equipos = computed(() => props.cliente.equipos || []);
const ordenes = computed(() => props.cliente.ordenes_servicio || []);
const ventas = computed(() => props.cliente.ventas || []);
</script>

<template>
    <div>
        <PageHeader title="Ficha del cliente" :subtitle="cliente.nombre_completo" :back="route('clientes.index')">
            <template #actions>
                <Link v-if="puedeGestionarEquipos" :href="route('equipos.create', { cliente: cliente.id })" class="btn btn-secondary">
                    <Smartphone class="h-4 w-4" />
                    Registrar equipo
                </Link>
                <Link v-if="puedeVerOrdenes" :href="route('ordenes.create', { cliente: cliente.id })" class="btn btn-secondary">
                    <ClipboardList class="h-4 w-4" />
                    Nueva orden
                </Link>
                <Link v-if="puedeVerVentas" :href="route('ventas.create', { cliente: cliente.id })" class="btn btn-primary">
                    <ReceiptText class="h-4 w-4" />
                    Nueva venta
                </Link>
                <Link v-if="puedeEditar" :href="route('clientes.edit', cliente.id)" class="btn btn-ghost">
                    <Pencil class="h-4 w-4" />
                    Editar
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-800">
                        {{ initials(cliente.nombre_completo) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-lg font-bold text-slate-900">{{ cliente.nombre_completo }}</p>
                        <span class="chip mt-1" :class="cliente.activo ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20'">
                            {{ cliente.activo ? 'Cliente activo' : 'Cliente inactivo' }}
                        </span>
                    </div>
                </div>

                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex items-start gap-3">
                        <UserRound class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Documento</dt>
                            <dd class="text-slate-700">{{ cliente.tipo_documento }} {{ cliente.numero_documento }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <Phone class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Teléfono</dt>
                            <dd class="text-slate-700">{{ cliente.telefono || 'Sin registrar' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <Mail class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Correo</dt>
                            <dd class="break-all text-slate-700">{{ cliente.email || 'Sin registrar' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Dirección</dt>
                            <dd class="text-slate-700">{{ cliente.direccion || 'Sin registrar' }}</dd>
                        </div>
                    </div>
                </dl>

                <div v-if="cliente.notas" class="mt-4 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
                    {{ cliente.notas }}
                </div>
            </div>

            <div class="space-y-5 lg:col-span-2">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Equipos del cliente</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Celulares y computadoras registrados.</p>
                        </div>
                        <span class="chip bg-slate-100 text-slate-600 ring-slate-500/20">{{ equipos.length }}</span>
                    </div>

                    <ul v-if="equipos.length" class="divide-y divide-slate-100">
                        <li v-for="equipo in equipos" :key="equipo.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ equipo.descripcion }}</p>
                                <p class="text-[11px] text-slate-400">
                                    Serie: {{ equipo.numero_serie || '—' }}
                                    <span v-if="equipo.color"> · Color: {{ equipo.color }}</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">
                                    {{ equipo.ordenes_servicio_count }} orden(es)
                                </span>
                                <Link
                                    :href="route('ordenes.create', { cliente: cliente.id, equipo: equipo.id })"
                                    class="btn btn-secondary btn-sm"
                                >
                                    Nueva orden
                                </Link>
                            </div>
                        </li>
                    </ul>

                    <EmptyState v-else title="Sin equipos registrados" message="Registra el primer equipo para poder crear una orden de servicio.">
                        <template #icon><Smartphone class="h-7 w-7" /></template>
                    </EmptyState>
                </div>

                <div v-if="puedeVerOrdenes" class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Órdenes de servicio</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Historial de reparaciones del cliente.</p>
                        </div>
                        <Link :href="route('ordenes.index', { search: cliente.numero_documento })" class="text-xs font-semibold text-brand-700 hover:underline">
                            Ver todas
                        </Link>
                    </div>

                    <div v-if="ordenes.length" class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th class="table-th">Orden</th>
                                    <th class="table-th">Equipo</th>
                                    <th class="table-th">Técnico</th>
                                    <th class="table-th">Costo</th>
                                    <th class="table-th">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="orden in ordenes" :key="orden.id" class="transition hover:bg-slate-50/60">
                                    <td class="table-td">
                                        <Link :href="route('ordenes.show', orden.id)" class="font-semibold text-brand-700 hover:underline">{{ orden.codigo }}</Link>
                                        <span class="block text-[11px] text-slate-400">{{ orden.fecha_ingreso_label }}</span>
                                    </td>
                                    <td class="table-td max-w-[200px] truncate">{{ orden.equipo?.descripcion || '—' }}</td>
                                    <td class="table-td">{{ orden.tecnico?.name || 'Sin asignar' }}</td>
                                    <td class="table-td font-semibold text-slate-800">{{ orden.costo_final ? money(orden.costo_final) : '—' }}</td>
                                    <td class="table-td"><StatusBadge :label="orden.estado_label" :tone="orden.estado_color" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <EmptyState v-else title="Sin órdenes registradas" message="Aún no se han registrado reparaciones para este cliente.">
                        <template #icon><ClipboardList class="h-7 w-7" /></template>
                    </EmptyState>
                </div>

                <div v-if="puedeVerVentas" class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Compras y ventas</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Comprobantes emitidos al cliente.</p>
                        </div>
                    </div>

                    <div v-if="ventas.length" class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th class="table-th">Comprobante</th>
                                    <th class="table-th">Fecha</th>
                                    <th class="table-th">Total</th>
                                    <th class="table-th">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="venta in ventas" :key="venta.id" class="transition hover:bg-slate-50/60">
                                    <td class="table-td">
                                        <Link :href="route('ventas.show', venta.id)" class="font-semibold text-brand-700 hover:underline">
                                            {{ venta.numero_comprobante }}
                                        </Link>
                                        <span class="block text-[11px] text-slate-400">{{ venta.tipo_comprobante_label }}</span>
                                    </td>
                                    <td class="table-td text-slate-500">{{ venta.fecha_label }}</td>
                                    <td class="table-td font-semibold text-slate-800">{{ money(venta.total) }}</td>
                                    <td class="table-td"><StatusBadge :label="venta.estado_label" :tone="venta.estado_color" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <EmptyState v-else title="Sin ventas registradas" message="El cliente todavía no tiene comprobantes emitidos.">
                        <template #icon><ReceiptText class="h-7 w-7" /></template>
                    </EmptyState>
                </div>
            </div>
        </div>
    </div>
</template>
