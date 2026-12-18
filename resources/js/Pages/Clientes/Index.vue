<script setup>
import { reactive, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Pencil, Plus, Search, Trash2, UserCheck, UserPlus, Users, Wrench } from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import Pagination from '../../components/Pagination.vue';
import EmptyState from '../../components/EmptyState.vue';
import ConfirmDialog from '../../components/ConfirmDialog.vue';
import { initials } from '../../utils/format';

const props = defineProps({
    clientes: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const can = page.props.permissions || {};

const filters = reactive({
    search: props.filters.search || '',
    estado: props.filters.estado || '',
});

function applyFilters() {
    router.get(
        route('clientes.index'),
        { search: filters.search, estado: filters.estado },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters() {
    filters.search = '';
    filters.estado = '';
    router.get(route('clientes.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
}

const deleteTarget = ref(null);
const deleting = ref(false);

function destroy() {
    if (!deleteTarget.value) return;

    deleting.value = true;
    router.delete(route('clientes.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <div>
        <PageHeader title="Clientes" subtitle="Personas que traen equipos al taller y compran en el local.">
            <template #actions>
                <Link v-if="can.createClients" :href="route('clientes.create')" class="btn btn-primary">
                    <Plus class="h-4 w-4" />
                    Nuevo cliente
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Clientes registrados" :value="stats.total" :icon="Users" tone="teal" />
            <StatCard label="Clientes activos" :value="stats.activos" :icon="UserCheck" tone="emerald" />
            <StatCard label="Con equipos en taller" :value="stats.conEquipos" :icon="Wrench" tone="amber" />
            <StatCard label="Nuevos este mes" :value="stats.nuevosMes" :icon="UserPlus" tone="sky" />
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <form class="flex w-full flex-col gap-2 sm:flex-row sm:items-center" @submit.prevent="applyFilters">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filters.search" type="search" class="input pl-10" placeholder="Buscar por nombre, documento o teléfono…" />
                    </div>
                    <select v-model="filters.estado" class="input sm:w-44">
                        <option value="">Todos los estados</option>
                        <option value="activo">Solo activos</option>
                        <option value="inactivo">Solo inactivos</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <button type="button" class="btn btn-ghost" @click="clearFilters">Limpiar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="table-th">Cliente</th>
                            <th class="table-th">Documento</th>
                            <th class="table-th">Contacto</th>
                            <th class="table-th text-center">Equipos</th>
                            <th class="table-th text-center">Órdenes</th>
                            <th class="table-th text-center">Ventas</th>
                            <th class="table-th">Estado</th>
                            <th class="table-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="cliente in clientes.data" :key="cliente.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                                        {{ initials(cliente.nombre_completo) }}
                                    </span>
                                    <div class="min-w-0">
                                        <Link :href="route('clientes.show', cliente.id)" class="block truncate font-semibold text-slate-800 hover:text-brand-700">
                                            {{ cliente.nombre_completo }}
                                        </Link>
                                        <p class="truncate text-[11px] text-slate-400">{{ cliente.email || 'Sin correo' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">
                                <span class="block text-slate-700">{{ cliente.numero_documento }}</span>
                                <span class="block text-[11px] text-slate-400">{{ cliente.tipo_documento }}</span>
                            </td>
                            <td class="table-td">
                                <span class="block">{{ cliente.telefono || '—' }}</span>
                                <span class="block max-w-[200px] truncate text-[11px] text-slate-400">{{ cliente.direccion || 'Sin dirección' }}</span>
                            </td>
                            <td class="table-td text-center">
                                <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700">{{ cliente.equipos_count }}</span>
                            </td>
                            <td class="table-td text-center">
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ cliente.ordenes_servicio_count }}</span>
                            </td>
                            <td class="table-td text-center">
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">{{ cliente.ventas_count }}</span>
                            </td>
                            <td class="table-td">
                                <span class="chip" :class="cliente.activo ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20'">
                                    {{ cliente.activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <Link v-if="can.editClients" :href="route('clientes.edit', cliente.id)" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-brand-700" title="Editar">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                    <button
                                        v-if="can.destroyClients"
                                        type="button"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title="Eliminar"
                                        @click="deleteTarget = cliente"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <EmptyState v-if="clientes.data.length === 0" title="No se encontraron clientes" message="Registra el primer cliente del taller para comenzar.">
                    <template #icon><Users class="h-7 w-7" /></template>
                    <template v-if="can.createClients" #action>
                        <Link :href="route('clientes.create')" class="btn btn-primary btn-sm">
                            <Plus class="h-4 w-4" />
                            Nuevo cliente
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="clientes.links" :from="clientes.from" :to="clientes.to" :total="clientes.total" />
        </div>

        <ConfirmDialog
            :show="Boolean(deleteTarget)"
            title="Eliminar cliente"
            :message="`Se eliminará el registro de ${deleteTarget?.nombre_completo}. Si tiene historial, se desactivará en lugar de borrarse.`"
            confirm-label="Eliminar cliente"
            :processing="deleting"
            @confirm="destroy"
            @close="deleteTarget = null"
        />
    </div>
</template>
