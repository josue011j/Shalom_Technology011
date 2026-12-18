<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import EquipoForm from '../../components/forms/EquipoForm.vue';

defineProps({
    clientes: { type: Array, default: () => [] },
    tipos: { type: Object, default: () => ({}) },
    clienteSeleccionado: { type: Number, default: null },
});
</script>

<template>
    <div>
        <PageHeader
            title="Registrar equipo"
            subtitle="Asocia un celular o computadora al cliente que lo trae al taller."
            :back="route('equipos.index')"
        />
        <EquipoForm :clientes="clientes" :tipos="tipos" :cliente-seleccionado="clienteSeleccionado" />
    </div>
</template>
