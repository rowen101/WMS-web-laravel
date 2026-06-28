<script setup>
import List from "./List.vue";
const props = defineProps({ masterlist: Array });
</script>

<template>
    <List :masterlist="masterlist" />
</template>
