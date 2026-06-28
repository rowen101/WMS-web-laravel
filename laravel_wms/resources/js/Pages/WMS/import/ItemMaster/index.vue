<script setup>
import List from "./List.vue";
const props = defineProps({
    data: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <List :config="data" />
</template>
