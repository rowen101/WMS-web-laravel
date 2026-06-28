<script setup>
import Lists from './List.vue'

defineProps({
  warehouses: {
    type: Array,
    default: () => [],
  },
  selectedWarehouse: {
    type: [Number, String, null],
    default: null,
  },
  layoutcode: {
    type: String,
    default: 'DEFAULT',
  },
  layoutcodes: {
    type: Array,
    default: () => [],
  },
  layout: {
    type: Object,
    default: null,
  },
})
</script>

<template>
  <Lists
    :warehouses="warehouses"
    :selectedWarehouse="selectedWarehouse"
    :layoutcode="layoutcode"
    :layoutcodes="layoutcodes"
    :layout="layout"
  />
</template>
