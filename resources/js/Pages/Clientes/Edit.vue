<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import ClienteForm from '../../components/forms/ClienteForm.vue';

defineProps({
    cliente: { type: Object, required: true },
});
</script>

<template>
    <div>
        <PageHeader
            title="Editar cliente"
            :subtitle="`Actualiza los datos de ${cliente.nombre_completo}.`"
            :back="route('clientes.show', cliente.id)"
        />
        <ClienteForm :cliente="cliente" />
    </div>
</template>
