<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import {
    CheckCircle2,
    ClipboardList,
    Clock,
    Package,
    Plus,
    ReceiptText,
    ShieldCheck,
    Smartphone,
    TrendingUp,
    UserPlus,
    Users,
    Wallet,
    Wrench,
} from 'lucide-vue-next';
import StatCard from '../components/StatCard.vue';
import BarChart from '../components/BarChart.vue';
import StatusBadge from '../components/StatusBadge.vue';
import EmptyState from '../components/EmptyState.vue';
import { money } from '../utils/format';

const props = defineProps({
    role: { type: String, default: 'dueno' },
    stats: { type: Array, default: () => [] },
    chart: { type: Object, default: () => ({ labels: [], values: [], title: '', format: 'money' }) },
    recentSales: { type: Array, default: () => [] },
    recentOrders: { type: Array, default: () => [] },
    lowStock: { type: Array, default: () => [] },
    topProductos: { type: Array, default: () => [] },
    pendingCobros: { type: Object, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const can = computed(() => page.props.permissions || {});
const esTecnico = computed(() => props.role === 'tecnico');

const icons = {
    wallet: Wallet,
    receipt: ReceiptText,
    users: Users,
    package: Package,
    clock: Clock,
    check: CheckCircle2,
    clipboard: ClipboardList,
    wrench: Wrench,
    smartphone: Smartphone,
};

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Buenos días';
    if (hour < 19) return 'Buenas tardes';
    return 'Buenas noches';
});

const firstName = computed(() => (user.value?.name || '').split(' ')[0]);

const roleCopy = computed(() => {
    if (props.role === 'vendedor') {
        return 'Registra ventas, emite comprobantes y controla los cobros pendientes.';
    }
    if (props.role === 'tecnico') {
        return 'Revisa los equipos, registra el diagnóstico y define el costo de cada reparación.';
    }
    return 'Tienes una visión completa de las órdenes, ventas y cobros del taller.';
});
</script>

<template>
    <div>
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-brand-700">{{ greeting }}, {{ firstName }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Panel de control</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ roleCopy }}</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700">
                <ShieldCheck class="h-3.5 w-3.5" />
                {{ user?.role_label }}
            </span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
                :icon="icons[stat.icon]"
                :tone="stat.tone"
                :format="stat.format"
            />
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-3">
            <div class="card p-5 xl:col-span-2">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ chart.title }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ chart.format === 'money' ? 'Importe registrado por día' : 'Órdenes recibidas por día' }}
                        </p>
                    </div>
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <TrendingUp class="h-4 w-4" />
                    </span>
                </div>
                <BarChart :labels="chart.labels" :values="chart.values" :format="chart.format" />
            </div>

            <div class="space-y-5">
                <div class="card p-5">
                    <h2 class="text-base font-semibold text-slate-900">Acciones rápidas</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Atajos según tu rol.</p>

                    <div class="mt-4 space-y-2">
                        <Link v-if="can.manageSales" :href="route('ventas.create')" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><Plus class="h-4 w-4" /></span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Nueva venta</span>
                                <span class="block text-xs text-slate-500">Productos, servicios y comprobante</span>
                            </span>
                        </Link>
                        <Link v-if="can.manageOrders" :href="route('ordenes.create')" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><Wrench class="h-4 w-4" /></span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Nueva orden</span>
                                <span class="block text-xs text-slate-500">Recepción y diagnóstico</span>
                            </span>
                        </Link>
                        <Link v-if="can.createClients" :href="route('clientes.create')" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><UserPlus class="h-4 w-4" /></span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Registrar cliente</span>
                                <span class="block text-xs text-slate-500">Datos de contacto e historial</span>
                            </span>
                        </Link>
                        <Link v-if="can.manageCatalog" :href="route('productos.create')" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><Package class="h-4 w-4" /></span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Agregar producto</span>
                                <span class="block text-xs text-slate-500">Inventario y precios</span>
                            </span>
                        </Link>
                    </div>
                </div>

                <div v-if="pendingCobros" class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Cobros pendientes</p>
                    <p class="mt-1 text-2xl font-bold text-amber-900">{{ money(pendingCobros.monto) }}</p>
                    <p class="mt-1 text-xs text-amber-800/80">
                        {{ pendingCobros.cantidad }} venta(s) con saldo pendiente.
                    </p>
                    <Link v-if="can.viewSales" :href="route('ventas.index', { estado: 'pendiente' })" class="mt-3 inline-flex text-xs font-semibold text-amber-800 hover:underline">
                        Revisar cobros
                    </Link>
                </div>
            </div>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-3">
            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Órdenes recientes</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Equipos recibidos y su estado en el taller</p>
                    </div>
                    <Link :href="route('ordenes.index')" class="text-xs font-semibold text-brand-700 hover:underline">Ver todas</Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="table-th">Orden</th>
                                <th class="table-th">Cliente / Equipo</th>
                                <th class="table-th">Técnico</th>
                                <th class="table-th">Costo</th>
                                <th class="table-th">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="orden in recentOrders" :key="orden.id" class="transition hover:bg-slate-50/60">
                                <td class="table-td">
                                    <Link :href="route('ordenes.show', orden.id)" class="font-semibold text-brand-700 hover:underline">{{ orden.codigo }}</Link>
                                    <span class="block text-[11px] text-slate-400">{{ orden.fecha }}</span>
                                </td>
                                <td class="table-td">
                                    <span class="block max-w-[220px] truncate font-medium text-slate-800">{{ orden.cliente }}</span>
                                    <span class="block max-w-[220px] truncate text-[11px] text-slate-400">{{ orden.equipo }}</span>
                                </td>
                                <td class="table-td text-slate-500">{{ orden.tecnico || 'Sin asignar' }}</td>
                                <td class="table-td font-semibold text-slate-800">{{ orden.costo > 0 ? money(orden.costo) : '—' }}</td>
                                <td class="table-td"><StatusBadge :label="orden.estado" :tone="orden.estado_color" /></td>
                            </tr>
                        </tbody>
                    </table>

                    <EmptyState v-if="recentOrders.length === 0" title="Todavía no hay órdenes" message="Registra el ingreso de un equipo para verlo aquí.">
                        <template #icon><Wrench class="h-7 w-7" /></template>
                        <template v-if="can.manageOrders" #action>
                            <Link :href="route('ordenes.create')" class="btn btn-primary btn-sm">Nueva orden</Link>
                        </template>
                    </EmptyState>
                </div>
            </div>

            <div class="card p-5">
                <h2 class="text-base font-semibold text-slate-900">
                    {{ esTecnico ? 'Consejo del taller' : 'Productos por reponer' }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ esTecnico ? 'Un buen diagnóstico evita reparaciones repetidas.' : 'Productos en o por debajo del mínimo.' }}
                </p>

                <template v-if="esTecnico">
                    <div class="mt-4 rounded-xl bg-brand-50 p-4 text-sm leading-relaxed text-brand-900">
                        <p class="font-semibold">Registra el diagnóstico y el costo estimado.</p>
                        <p class="mt-1 text-brand-800/80">
                            El vendedor verá el costo de la reparación para cobrarla al cliente y emitir su comprobante.
                        </p>
                    </div>
                    <Link :href="route('clientes.index')" class="mt-4 flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50/40">
                        Ver clientes
                        <Users class="h-4 w-4 text-slate-400" />
                    </Link>
                </template>

                <template v-else>
                    <ul v-if="lowStock.length" class="mt-4 space-y-3">
                        <li v-for="producto in lowStock" :key="producto.id" class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 px-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-700">{{ producto.nombre }}</p>
                                <p class="text-[11px] text-slate-400">{{ producto.codigo }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold" :class="producto.stock === 0 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'">
                                {{ producto.stock }} / {{ producto.stock_minimo }}
                            </span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                        Todo el inventario está por encima del stock mínimo.
                    </p>
                    <Link v-if="can.viewCatalog" :href="route('productos.index')" class="mt-3 inline-flex text-xs font-semibold text-brand-700 hover:underline">
                        Revisar inventario
                    </Link>

                    <div v-if="topProductos.length" class="mt-5 border-t border-slate-100 pt-4">
                        <p class="section-title">Más vendidos del mes</p>
                        <ul class="mt-3 space-y-2.5">
                            <li v-for="(item, index) in topProductos" :key="item.nombre" class="flex items-center gap-2 text-sm">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-[11px] font-bold text-slate-500">{{ index + 1 }}</span>
                                <span class="flex-1 truncate text-slate-600">{{ item.nombre }}</span>
                                <span class="font-semibold text-slate-800">{{ item.cantidad }}</span>
                            </li>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

        <div v-if="recentSales.length" class="card mt-5">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Ventas recientes</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Comprobantes y estado de cobro</p>
                </div>
                <Link v-if="can.viewSales" :href="route('ventas.index')" class="text-xs font-semibold text-brand-700 hover:underline">Ver todas</Link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="table-th">Comprobante</th>
                            <th class="table-th">Cliente</th>
                            <th class="table-th">Fecha</th>
                            <th class="table-th">Total</th>
                            <th class="table-th">Saldo</th>
                            <th class="table-th">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="venta in recentSales" :key="venta.id" class="transition hover:bg-slate-50/60">
                            <td class="table-td">
                                <Link :href="route('ventas.show', venta.id)" class="font-semibold text-brand-700 hover:underline">{{ venta.comprobante }}</Link>
                                <span class="block text-[11px] text-slate-400">{{ venta.codigo }}</span>
                            </td>
                            <td class="table-td">{{ venta.cliente }}</td>
                            <td class="table-td text-slate-500">{{ venta.fecha }}</td>
                            <td class="table-td font-semibold text-slate-800">{{ money(venta.total) }}</td>
                            <td class="table-td" :class="venta.saldo > 0 ? 'font-semibold text-amber-700' : 'text-emerald-700'">
                                {{ venta.saldo > 0 ? money(venta.saldo) : 'Pagado' }}
                            </td>
                            <td class="table-td"><StatusBadge :label="venta.estado" :tone="venta.estado_color" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
