<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import EquipoForm from '../../components/forms/EquipoForm.vue';

defineProps({
    equipo: { type: Object, required: true },
    clientes: { type: Array, default: () => [] },
    tipos: { type: Object, default: () => ({}) },
});
</script>

<template>
    <div>
        <PageHeader
            title="Editar equipo"
            :subtitle="`Actualiza los datos de ${equipo.descripcion}.`"
            :back="route('clientes.show', equipo.cliente_id)"
        />
        <EquipoForm :equipo="equipo" :clientes="clientes" :tipos="tipos" />
    </div>
</template>
