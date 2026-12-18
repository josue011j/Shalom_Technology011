<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import ProductoForm from '../../components/forms/ProductoForm.vue';

defineProps({
    categorias: { type: Object, default: () => ({}) },
});
</script>

<template>
    <div>
        <PageHeader
            title="Nuevo producto"
            subtitle="Agrega un repuesto, accesorio o equipo al inventario."
            :back="route('productos.index')"
        />
        <ProductoForm :categorias="categorias" />
    </div>
</template>
