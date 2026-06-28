<script setup>
import Lists from "./List.vue";
const props = defineProps({ batchlist: Array });
</script>

<template>
    <Lists :masterlist="batchlist" />
</template>
