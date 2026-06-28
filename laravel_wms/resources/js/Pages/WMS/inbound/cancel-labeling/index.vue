<script setup>
import List from "./List.vue";
const props = defineProps({ data: Array });
</script>

<template>
    <List :masterlist="data" />
</template>
