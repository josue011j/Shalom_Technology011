<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import OrdenForm from '../../components/forms/OrdenForm.vue';

defineProps({
    orden: { type: Object, required: true },
    clientes: { type: Array, default: () => [] },
    equipos: { type: Array, default: () => [] },
    tecnicos: { type: Array, default: () => [] },
    estados: { type: Object, default: () => ({}) },
    fechaHoy: { type: String, default: '' },
});
</script>

<template>
    <div>
        <PageHeader
            title="Editar orden"
            :subtitle="`Actualiza la orden ${orden.codigo} de ${orden.cliente?.nombre_completo || 'el cliente'}.`"
            :back="route('ordenes.show', orden.id)"
        />
        <OrdenForm
            :orden="orden"
            :clientes="clientes"
            :equipos="equipos"
            :tecnicos="tecnicos"
            :estados="estados"
            :fecha-hoy="fechaHoy"
        />
    </div>
</template>
