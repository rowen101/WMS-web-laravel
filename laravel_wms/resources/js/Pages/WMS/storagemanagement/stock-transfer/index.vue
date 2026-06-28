<script setup>
import List from "./List.vue";
const props = defineProps({
    inventory: Array,
    warehouses: Array,
    currentWarehouse: [String, Number],
    filters: Object
});
</script>

<template>
    <List
        :masterlist="inventory"
        :warehouses="warehouses"
        :current-warehouse="currentWarehouse"
        :filters="filters"
    />
</template>
