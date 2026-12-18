<script setup>
import { reactive } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Clock, Plus, ReceiptText, Search, TrendingUp, Wallet } from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import Pagination from '../../components/Pagination.vue';
import EmptyState from '../../components/EmptyState.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { money } from '../../utils/format';

const props = defineProps({
    ventas: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    estados: { type: Object, default: () => ({}) },
    tiposComprobante: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const can = page.props.permissions || {};

const filters = reactive({
    search: props.filters.search || '',
    estado: props.filters.estado || '',
    tipo: props.filters.tipo || '',
    desde: props.filters.desde || '',
    hasta: props.filters.hasta || '',
});

function applyFilters() {
    router.get(
        route('ventas.index'),
        {
            search: filters.search,
            estado: filters.estado,
            tipo: filters.tipo,
            desde: filters.desde,
            hasta: filters.hasta,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters() {
    filters.search = '';
    filters.estado = '';
    filters.tipo = '';
    filters.desde = '';
    filters.hasta = '';
    router.get(route('ventas.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <div>
        <PageHeader title="Ventas y cobros" subtitle="Comprobantes emitidos, ingresos y saldos pendientes del taller.">
            <template #actions>
                <Link v-if="can.manageSales" :href="route('ventas.create')" class="btn btn-primary">
                    <Plus class="h-4 w-4" />
                    Nueva venta
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Ventas en el período" :value="stats.total" :icon="ReceiptText" tone="teal" />
            <StatCard label="Ingresos del período" :value="stats.ingresos" :icon="TrendingUp" tone="emerald" format="money" />
            <StatCard label="Ventas pendientes" :value="stats.pendientes" :icon="Clock" tone="amber" />
            <StatCard label="Por cobrar" :value="stats.porCobrar" :icon="Wallet" tone="rose" format="money" />
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <form class="grid w-full gap-2 sm:grid-cols-2 xl:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="relative xl:col-span-2">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filters.search" type="search" class="input pl-10" placeholder="Buscar por comprobante, cliente o documento…" />
                    </div>
                    <select v-model="filters.estado" class="input">
                        <option value="">Todos los estados</option>
                        <option v-for="(label, value) in estados" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <select v-model="filters.tipo" class="input">
                        <option value="">Todos los comprobantes</option>
                        <option v-for="(label, value) in tiposComprobante" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <input v-model="filters.desde" type="date" class="input" aria-label="Desde" />
                    <input v-model="filters.hasta" type="date" class="input" aria-label="Hasta" />
                    <div class="flex gap-2 sm:col-span-2 xl:col-span-6">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <button type="button" class="btn btn-ghost" @click="clearFilters">Limpiar</button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="table-th">Comprobante</th>
                            <th class="table-th">Cliente</th>
                            <th class="table-th">Vendedor</th>
                            <th class="table-th">Fecha</th>
                            <th class="table-th text-center">Ítems</th>
                            <th class="table-th text-right">Total</th>
                            <th class="table-th text-right">Saldo</th>
                            <th class="table-th">Estado</th>
                            <th class="table-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="venta in ventas.data" :key="venta.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <Link :href="route('ventas.show', venta.id)" class="font-semibold text-brand-700 hover:underline">
                                    {{ venta.numero_comprobante }}
                                </Link>
                                <span class="block text-[11px] text-slate-400">{{ venta.tipo_comprobante_label }} · {{ venta.codigo }}</span>
                            </td>
                            <td class="table-td">
                                <span class="block max-w-[200px] truncate font-medium text-slate-800">{{ venta.cliente_nombre }}</span>
                                <span class="block text-[11px] text-slate-400">{{ venta.cliente_documento || 'Sin documento' }}</span>
                            </td>
                            <td class="table-td">{{ venta.vendedor?.name || '—' }}</td>
                            <td class="table-td text-slate-500">{{ venta.fecha_label }}</td>
                            <td class="table-td text-center">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ venta.items_count }}</span>
                            </td>
                            <td class="table-td text-right font-semibold text-slate-800">{{ money(venta.total) }}</td>
                            <td class="table-td text-right font-semibold" :class="venta.saldo > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                {{ venta.saldo > 0 ? money(venta.saldo) : 'Pagado' }}
                            </td>
                            <td class="table-td"><StatusBadge :label="venta.estado_label" :tone="venta.estado_color" /></td>
                            <td class="table-td">
                                <div class="flex items-center justify-end">
                                    <Link :href="route('ventas.show', venta.id)" class="btn btn-secondary btn-sm">Ver</Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <EmptyState v-if="ventas.data.length === 0" title="No se encontraron ventas" message="Registra una venta o ajusta los filtros de búsqueda.">
                    <template #icon><ReceiptText class="h-7 w-7" /></template>
                    <template v-if="can.manageSales" #action>
                        <Link :href="route('ventas.create')" class="btn btn-primary btn-sm">
                            <Plus class="h-4 w-4" />
                            Nueva venta
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="ventas.links" :from="ventas.from" :to="ventas.to" :total="ventas.total" />
        </div>
    </div>
</template>
