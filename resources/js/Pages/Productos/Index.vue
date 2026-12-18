<script setup>
import { reactive, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { AlertTriangle, Package, Pencil, Plus, Search, Trash2, Wallet } from 'lucide-vue-next';
import PageHeader from '../../components/PageHeader.vue';
import StatCard from '../../components/StatCard.vue';
import Pagination from '../../components/Pagination.vue';
import EmptyState from '../../components/EmptyState.vue';
import ConfirmDialog from '../../components/ConfirmDialog.vue';
import { money } from '../../utils/format';

const props = defineProps({
    productos: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    categorias: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const can = page.props.permissions || {};

const filters = reactive({
    search: props.filters.search || '',
    categoria: props.filters.categoria || '',
    estado: props.filters.estado || '',
});

function applyFilters() {
    router.get(
        route('productos.index'),
        { search: filters.search, categoria: filters.categoria, estado: filters.estado },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters() {
    filters.search = '';
    filters.categoria = '';
    filters.estado = '';
    router.get(route('productos.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
}

const deleteTarget = ref(null);
const deleting = ref(false);

function destroy() {
    if (!deleteTarget.value) return;

    deleting.value = true;
    router.delete(route('productos.destroy', deleteTarget.value.id), {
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
        <PageHeader title="Productos" subtitle="Inventario de repuestos, accesorios y equipos para la venta.">
            <template #actions>
                <Link v-if="can.manageCatalog" :href="route('productos.create')" class="btn btn-primary">
                    <Plus class="h-4 w-4" />
                    Nuevo producto
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Productos registrados" :value="stats.total" :icon="Package" tone="teal" />
            <StatCard label="Disponibles" :value="stats.activos" :icon="Package" tone="emerald" />
            <StatCard label="Stock bajo" :value="stats.stockBajo" :icon="AlertTriangle" tone="amber" />
            <StatCard label="Valor del inventario" :value="stats.valorInventario" :icon="Wallet" tone="sky" format="money" />
        </div>

        <div class="card mt-5">
            <div class="card-header">
                <form class="flex w-full flex-col gap-2 lg:flex-row lg:items-center" @submit.prevent="applyFilters">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filters.search" type="search" class="input pl-10" placeholder="Buscar por nombre, código, marca o modelo…" />
                    </div>
                    <select v-model="filters.categoria" class="input lg:w-44">
                        <option value="">Todas las categorías</option>
                        <option v-for="(label, value) in categorias" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <select v-model="filters.estado" class="input lg:w-44">
                        <option value="">Todos los estados</option>
                        <option value="activo">Disponibles</option>
                        <option value="inactivo">Inactivos</option>
                        <option value="stock_bajo">Stock bajo</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <button type="button" class="btn btn-ghost" @click="clearFilters">Limpiar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="table-th">Producto</th>
                            <th class="table-th">Categoría</th>
                            <th class="table-th">Marca / modelo</th>
                            <th class="table-th text-right">Precio</th>
                            <th class="table-th text-center">Stock</th>
                            <th class="table-th">Estado</th>
                            <th class="table-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="producto in productos.data" :key="producto.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <p class="max-w-[260px] truncate font-semibold text-slate-800">{{ producto.nombre_completo }}</p>
                                <p class="text-[11px] text-slate-400">{{ producto.codigo || 'Sin código' }}</p>
                            </td>
                            <td class="table-td">
                                <span class="chip bg-slate-100 text-slate-600 ring-slate-500/20">{{ producto.categoria_label }}</span>
                            </td>
                            <td class="table-td">
                                <span class="block text-slate-600">{{ producto.marca || '—' }}</span>
                                <span class="block max-w-[180px] truncate text-[11px] text-slate-400">{{ producto.modelo || 'Sin modelo' }}</span>
                            </td>
                            <td class="table-td text-right font-semibold text-slate-800">{{ money(producto.precio) }}</td>
                            <td class="table-td text-center">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-bold"
                                    :class="producto.stock === 0 ? 'bg-rose-50 text-rose-700' : producto.stock_bajo ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'"
                                >
                                    {{ producto.stock }} / {{ producto.stock_minimo }}
                                </span>
                            </td>
                            <td class="table-td">
                                <span class="chip" :class="producto.activo ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20'">
                                    {{ producto.activo ? 'Disponible' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <Link v-if="can.manageCatalog" :href="route('productos.edit', producto.id)" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-brand-700" title="Editar">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                    <button
                                        v-if="can.manageCatalog"
                                        type="button"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title="Eliminar"
                                        @click="deleteTarget = producto"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <EmptyState v-if="productos.data.length === 0" title="No se encontraron productos" message="Registra repuestos o accesorios para poder venderlos.">
                    <template #icon><Package class="h-7 w-7" /></template>
                    <template v-if="can.manageCatalog" #action>
                        <Link :href="route('productos.create')" class="btn btn-primary btn-sm">
                            <Plus class="h-4 w-4" />
                            Nuevo producto
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="productos.links" :from="productos.from" :to="productos.to" :total="productos.total" />
        </div>

        <ConfirmDialog
            :show="Boolean(deleteTarget)"
            title="Eliminar producto"
            :message="`Se eliminará ${deleteTarget?.nombre_completo}. Si tiene ventas registradas, se desactivará en lugar de borrarse.`"
            confirm-label="Eliminar producto"
            :processing="deleting"
            @confirm="destroy"
            @close="deleteTarget = null"
        />
    </div>
</template>
