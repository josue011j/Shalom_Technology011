<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import OrdenForm from '../../components/forms/OrdenForm.vue';

defineProps({
    clientes: { type: Array, default: () => [] },
    equipos: { type: Array, default: () => [] },
    tecnicos: { type: Array, default: () => [] },
    estados: { type: Object, default: () => ({}) },
    fechaHoy: { type: String, default: '' },
    clienteSeleccionado: { type: Number, default: null },
    equipoSeleccionado: { type: Number, default: null },
});
</script>

<template>
    <div>
        <PageHeader
            title="Nueva orden de servicio"
            subtitle="Registra el ingreso de un equipo, la falla reportada y el presupuesto de reparación."
            :back="route('ordenes.index')"
        />
        <OrdenForm
            :clientes="clientes"
            :equipos="equipos"
            :tecnicos="tecnicos"
            :estados="estados"
            :fecha-hoy="fechaHoy"
            :cliente-seleccionado="clienteSeleccionado"
            :equipo-seleccionado="equipoSeleccionado"
        />
    </div>
</template>
