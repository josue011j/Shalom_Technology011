<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import ClienteForm from '../../components/forms/ClienteForm.vue';
</script>

<template>
    <div>
        <PageHeader
            title="Nuevo cliente"
            subtitle="Registra los datos del cliente para asociar equipos, órdenes y ventas."
            :back="route('clientes.index')"
        />
        <ClienteForm />
    </div>
</template>
