<script setup>
import { reactive } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { CheckCircle2, ClipboardList, Plus, Search, Stethoscope, Wrench } from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import Pagination from '../../components/Pagination.vue';
import EmptyState from '../../components/EmptyState.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { money } from '../../utils/format';

const props = defineProps({
    ordenes: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    estados: { type: Object, default: () => ({}) },
    tecnicos: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const can = page.props.permissions || {};

const filters = reactive({
    search: props.filters.search || '',
    estado: props.filters.estado || '',
    tecnico: props.filters.tecnico || '',
    desde: props.filters.desde || '',
    hasta: props.filters.hasta || '',
});

function applyFilters() {
    router.get(
        route('ordenes.index'),
        {
            search: filters.search,
            estado: filters.estado,
            tecnico: filters.tecnico,
            desde: filters.desde,
            hasta: filters.hasta,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters() {
    filters.search = '';
    filters.estado = '';
    filters.tecnico = '';
    filters.desde = '';
    filters.hasta = '';
    router.get(route('ordenes.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <div>
        <PageHeader title="Órdenes de servicio" subtitle="Recepción, diagnóstico y reparación de equipos del taller.">
            <template #actions>
                <Link v-if="can.manageOrders" :href="route('ordenes.create')" class="btn btn-primary">
                    <Plus class="h-4 w-4" />
                    Nueva orden
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Órdenes en el período" :value="stats.total" :icon="ClipboardList" tone="teal" />
            <StatCard label="Abiertas" :value="stats.abiertas" :icon="Wrench" tone="amber" />
            <StatCard label="En diagnóstico" :value="stats.enDiagnostico" :icon="Stethoscope" tone="violet" />
            <StatCard label="Reparadas por entregar" :value="stats.listas" :icon="CheckCircle2" tone="emerald" />
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <form class="grid w-full gap-2 sm:grid-cols-2 xl:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="relative xl:col-span-2">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filters.search" type="search" class="input pl-10" placeholder="Buscar por orden, cliente, equipo o serie…" />
                    </div>
                    <select v-model="filters.estado" class="input">
                        <option value="">Todos los estados</option>
                        <option v-for="(label, value) in estados" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <select v-model="filters.tecnico" class="input">
                        <option value="">Todos los técnicos</option>
                        <option v-for="tecnico in tecnicos" :key="tecnico.id" :value="tecnico.id">{{ tecnico.name }}</option>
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
                            <th class="table-th">Orden</th>
                            <th class="table-th">Cliente</th>
                            <th class="table-th">Equipo</th>
                            <th class="table-th">Técnico</th>
                            <th class="table-th text-right">Costo</th>
                            <th class="table-th">Estado</th>
                            <th class="table-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="orden in ordenes.data" :key="orden.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <Link :href="route('ordenes.show', orden.id)" class="font-semibold text-brand-700 hover:underline">{{ orden.codigo }}</Link>
                                <span class="block text-[11px] text-slate-400">{{ orden.fecha_ingreso_label }}</span>
                            </td>
                            <td class="table-td">
                                <span class="block max-w-[200px] truncate font-medium text-slate-800">{{ orden.cliente?.nombre_completo || '—' }}</span>
                                <span class="block text-[11px] text-slate-400">{{ orden.cliente?.telefono || 'Sin teléfono' }}</span>
                            </td>
                            <td class="table-td">
                                <span class="block max-w-[220px] truncate">{{ orden.equipo?.descripcion || '—' }}</span>
                                <span class="block max-w-[220px] truncate text-[11px] text-slate-400">{{ orden.falla_reportada }}</span>
                            </td>
                            <td class="table-td">{{ orden.tecnico?.name || 'Sin asignar' }}</td>
                            <td class="table-td text-right font-semibold text-slate-800">
                                {{ orden.costo_final ? money(orden.costo_final) : orden.costo_estimado ? money(orden.costo_estimado) : '—' }}
                            </td>
                            <td class="table-td"><StatusBadge :label="orden.estado_label" :tone="orden.estado_color" /></td>
                            <td class="table-td">
                                <div class="flex items-center justify-end">
                                    <Link :href="route('ordenes.show', orden.id)" class="btn btn-secondary btn-sm">Ver</Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <EmptyState v-if="ordenes.data.length === 0" title="No se encontraron órdenes" message="Ajusta los filtros o registra el ingreso de un equipo.">
                    <template #icon><ClipboardList class="h-7 w-7" /></template>
                    <template v-if="can.manageOrders" #action>
                        <Link :href="route('ordenes.create')" class="btn btn-primary btn-sm">
                            <Plus class="h-4 w-4" />
                            Nueva orden
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="ordenes.links" :from="ordenes.from" :to="ordenes.to" :total="ordenes.total" />
        </div>
    </div>
</template>
