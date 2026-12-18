<script setup>
import { route } from 'ziggy-js';
import PageHeader from '../../components/PageHeader.vue';
import ProductoForm from '../../components/forms/ProductoForm.vue';

defineProps({
    producto: { type: Object, required: true },
    categorias: { type: Object, default: () => ({}) },
});
</script>

<template>
    <div>
        <PageHeader
            title="Editar producto"
            :subtitle="`Actualiza la información de ${producto.nombre_completo}.`"
            :back="route('productos.index')"
        />
        <ProductoForm :producto="producto" :categorias="categorias" />
    </div>
</template>
