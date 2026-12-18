<script setup>
import { reactive } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Laptop, Pencil, Plus, Search, Smartphone, Tablet, Wrench } from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import Pagination from '../../components/Pagination.vue';
import EmptyState from '../../components/EmptyState.vue';
import StatusBadge from '../../components/StatusBadge.vue';

const props = defineProps({
    equipos: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    tipos: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const can = page.props.permissions || {};

const filters = reactive({
    search: props.filters.search || '',
    tipo: props.filters.tipo || '',
});

function applyFilters() {
    router.get(
        route('equipos.index'),
        { search: filters.search, tipo: filters.tipo },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters() {
    filters.search = '';
    filters.tipo = '';
    router.get(route('equipos.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
}

const typeIcons = {
    celular: Smartphone,
    computadora: Laptop,
    tablet: Tablet,
    otro: Wrench,
};

function ultimaOrden(equipo) {
    return equipo.ordenes_servicio?.[0] || null;
}
</script>

<template>
    <div>
        <PageHeader title="Equipos" subtitle="Celulares y computadoras registrados por cliente.">
            <template #actions>
                <Link v-if="can.manageEquipment" :href="route('equipos.create')" class="btn btn-primary">
                    <Plus class="h-4 w-4" />
                    Registrar equipo
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Equipos registrados" :value="stats.total" :icon="Wrench" tone="teal" />
            <StatCard label="Celulares" :value="stats.celulares" :icon="Smartphone" tone="sky" />
            <StatCard label="Computadoras" :value="stats.computadoras" :icon="Laptop" tone="violet" />
            <StatCard label="Actualmente en taller" :value="stats.enTaller" :icon="Wrench" tone="amber" />
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <form class="flex w-full flex-col gap-2 sm:flex-row sm:items-center" @submit.prevent="applyFilters">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filters.search" type="search" class="input pl-10" placeholder="Buscar por marca, modelo, serie o cliente…" />
                    </div>
                    <select v-model="filters.tipo" class="input sm:w-44">
                        <option value="">Todos los tipos</option>
                        <option v-for="(label, value) in tipos" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <button type="button" class="btn btn-ghost" @click="clearFilters">Limpiar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="table-th">Equipo</th>
                            <th class="table-th">Cliente</th>
                            <th class="table-th">Serie / Color</th>
                            <th class="table-th text-center">Órdenes</th>
                            <th class="table-th">Último estado</th>
                            <th class="table-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="equipo in equipos.data" :key="equipo.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                        <component :is="typeIcons[equipo.tipo] || Wrench" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-800">{{ equipo.descripcion }}</p>
                                        <p class="text-[11px] text-slate-400">{{ equipo.tipo_label }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">
                                <Link v-if="equipo.cliente" :href="route('clientes.show', equipo.cliente.id)" class="block max-w-[200px] truncate font-medium text-slate-700 hover:text-brand-700">
                                    {{ equipo.cliente.nombre_completo }}
                                </Link>
                                <span v-else class="text-slate-400">Sin cliente</span>
                            </td>
                            <td class="table-td">
                                <span class="block text-slate-600">{{ equipo.numero_serie || '—' }}</span>
                                <span class="block text-[11px] text-slate-400">{{ equipo.color || 'Sin color' }}</span>
                            </td>
                            <td class="table-td text-center">
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">{{ equipo.ordenes_servicio_count }}</span>
                            </td>
                            <td class="table-td">
                                <StatusBadge
                                    v-if="ultimaOrden(equipo)"
                                    :label="ultimaOrden(equipo).estado_label"
                                    :tone="ultimaOrden(equipo).estado_color"
                                />
                                <span v-else class="text-xs text-slate-400">Sin órdenes</span>
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <Link
                                        v-if="equipo.cliente"
                                        :href="route('ordenes.create', { cliente: equipo.cliente_id, equipo: equipo.id })"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-700"
                                        title="Nueva orden"
                                    >
                                        <Wrench class="h-4 w-4" />
                                    </Link>
                                    <Link
                                        v-if="can.manageEquipment"
                                        :href="route('equipos.edit', equipo.id)"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-brand-700"
                                        title="Editar"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <EmptyState v-if="equipos.data.length === 0" title="No se encontraron equipos" message="Registra un equipo desde la ficha del cliente para verlo aquí.">
                    <template #icon><Wrench class="h-7 w-7" /></template>
                    <template v-if="can.manageEquipment" #action>
                        <Link :href="route('equipos.create')" class="btn btn-primary btn-sm">
                            <Plus class="h-4 w-4" />
                            Registrar equipo
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="equipos.links" :from="equipos.from" :to="equipos.to" :total="equipos.total" />
        </div>
    </div>
</template>
