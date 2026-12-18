<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import {
    AlertTriangle,
    BarChart3,
    ClipboardCheck,
    Clock,
    ReceiptText,
    TrendingUp,
    Wallet,
    Wrench,
} from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import BarChart from '../../components/BarChart.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import EmptyState from '../../components/EmptyState.vue';
import { money } from '../../utils/format';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    chart: { type: Object, default: () => ({ labels: [], values: [], title: '' }) },
    topProductos: { type: Array, default: () => [] },
    topServicios: { type: Array, default: () => [] },
    vendedores: { type: Array, default: () => [] },
    tecnicos: { type: Array, default: () => [] },
    ordenesPorEstado: { type: Array, default: () => [] },
    lowStock: { type: Array, default: () => [] },
});

const filters = reactive({
    desde: props.filters.desde || '',
    hasta: props.filters.hasta || '',
});

function applyFilters() {
    router.get(route('reportes.index'), { desde: filters.desde, hasta: filters.hasta }, { preserveState: true, replace: true });
}

function exportar() {
    window.print();
}
</script>

<template>
    <div>
        <PageHeader title="Reportes" subtitle="Ingresos, reparaciones y rendimiento del taller en el período seleccionado.">
            <template #actions>
                <button type="button" class="btn btn-secondary no-print" @click="exportar">Imprimir reporte</button>
            </template>
        </PageHeader>

        <div class="card no-print mb-5 p-4">
            <form class="flex flex-col gap-2 sm:flex-row sm:items-end" @submit.prevent="applyFilters">
                <div>
                    <label class="label text-xs">Desde</label>
                    <input v-model="filters.desde" type="date" class="input" />
                </div>
                <div>
                    <label class="label text-xs">Hasta</label>
                    <input v-model="filters.hasta" type="date" class="input" />
                </div>
                <button type="submit" class="btn btn-primary">Actualizar reporte</button>
                <span class="text-xs text-slate-400 sm:ml-auto">
                    Período: {{ filters.desde }} al {{ filters.hasta }}
                </span>
            </form>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Ingresos del período" :value="summary.ingresos" :icon="TrendingUp" tone="teal" format="money" />
            <StatCard label="Ventas emitidas" :value="summary.ventas" :icon="ReceiptText" tone="sky" />
            <StatCard label="Ticket promedio" :value="summary.ticketPromedio" :icon="Wallet" tone="emerald" format="money" />
            <StatCard label="IVA recaudado" :value="summary.iva" :icon="BarChart3" tone="violet" format="money" />
            <StatCard label="Saldo por cobrar" :value="summary.porCobrar" :icon="Clock" tone="amber" format="money" />
            <StatCard label="Órdenes abiertas" :value="summary.ordenesAbiertas" :icon="Wrench" tone="amber" />
            <StatCard label="Equipos entregados" :value="summary.ordenesEntregadas" :icon="ClipboardCheck" tone="emerald" />
            <StatCard label="Ventas anuladas" :value="summary.anuladas" :icon="AlertTriangle" tone="rose" />
        </div>

        <div class="card mt-5 p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900">{{ chart.title }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">Evolución de ingresos por ventas no anuladas.</p>
            </div>
            <BarChart :labels="chart.labels" :values="chart.values" format="money" />
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Productos más vendidos</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Por cantidad de unidades.</p>
                    </div>
                </div>
                <div v-if="topProductos.length" class="divide-y divide-slate-100">
                    <div v-for="(item, index) in topProductos" :key="item.nombre" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[11px] font-bold text-slate-500">{{ index + 1 }}</span>
                            <span class="truncate text-sm font-medium text-slate-700">{{ item.nombre }}</span>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-slate-800">{{ money(item.ingresos) }}</p>
                            <p class="text-[11px] text-slate-400">{{ item.cantidad }} unidad(es)</p>
                        </div>
                    </div>
                </div>
                <EmptyState v-else title="Sin ventas de productos" message="No se registraron productos vendidos en el período." />
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Servicios más cobrados</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Reparaciones y servicios manuales.</p>
                    </div>
                </div>
                <div v-if="topServicios.length" class="divide-y divide-slate-100">
                    <div v-for="(item, index) in topServicios" :key="item.nombre" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[11px] font-bold text-slate-500">{{ index + 1 }}</span>
                            <span class="truncate text-sm font-medium text-slate-700">{{ item.nombre }}</span>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-slate-800">{{ money(item.ingresos) }}</p>
                            <p class="text-[11px] text-slate-400">{{ item.cantidad }} servicio(s)</p>
                        </div>
                    </div>
                </div>
                <EmptyState v-else title="Sin servicios cobrados" message="No se registraron servicios en el período." />
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Desempeño de vendedores</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Ventas emitidas por usuario.</p>
                    </div>
                </div>
                <div v-if="vendedores.length" class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">Vendedor</th>
                                <th class="table-th text-center">Ventas</th>
                                <th class="table-th text-right">Ingresos</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in vendedores" :key="item.nombre">
                                <td class="table-td font-medium text-slate-700">{{ item.nombre }}</td>
                                <td class="table-td text-center">{{ item.ventas }}</td>
                                <td class="table-td text-right font-semibold text-slate-800">{{ money(item.ingresos) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else title="Sin ventas en el período" message="No hay ventas registradas por vendedores." />
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Desempeño de técnicos</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Órdenes atendidas y reparadas.</p>
                    </div>
                </div>
                <div v-if="tecnicos.length" class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">Técnico</th>
                                <th class="table-th text-center">Órdenes</th>
                                <th class="table-th text-center">Reparadas</th>
                                <th class="table-th text-right">Costos</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in tecnicos" :key="item.nombre">
                                <td class="table-td font-medium text-slate-700">{{ item.nombre }}</td>
                                <td class="table-td text-center">{{ item.ordenes }}</td>
                                <td class="table-td text-center">{{ item.reparadas }}</td>
                                <td class="table-td text-right font-semibold text-slate-800">{{ money(item.ingresos) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else title="Sin órdenes asignadas" message="No hay órdenes registradas por técnicos en el período." />
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Órdenes por estado</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Situación actual del taller.</p>
                    </div>
                </div>
                <div v-if="ordenesPorEstado.length" class="space-y-2 p-5">
                    <div v-for="item in ordenesPorEstado" :key="item.estado" class="flex items-center justify-between gap-3">
                        <StatusBadge :label="item.label" :tone="item.color" />
                        <span class="text-sm font-semibold text-slate-700">{{ item.total }}</span>
                    </div>
                </div>
                <EmptyState v-else title="Sin órdenes registradas" message="Todavía no hay órdenes en el taller." />
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Inventario por reponer</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Productos en o por debajo del mínimo.</p>
                    </div>
                </div>
                <div v-if="lowStock.length" class="divide-y divide-slate-100">
                    <div v-for="producto in lowStock" :key="producto.id" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-700">{{ producto.nombre }}</p>
                            <p class="text-[11px] text-slate-400">{{ producto.codigo || 'Sin código' }}</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold" :class="producto.stock === 0 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'">
                            {{ producto.stock }} / {{ producto.stock_minimo }}
                        </span>
                    </div>
                </div>
                <EmptyState v-else title="Inventario en orden" message="Todos los productos están por encima del stock mínimo." />
            </div>
        </div>
    </div>
</template>
