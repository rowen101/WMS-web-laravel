<script setup>
import Lists from "./List.vue";
const props = defineProps({ orderList: Array });
</script>

<template>
    <Lists :masterlist="orderList" />
</template>
