<script setup>
import Lists from "./List.vue";
const props = defineProps({ data: Array });
</script>

<template>
    <Lists :masterlist="data" />
</template>
