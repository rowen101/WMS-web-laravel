<script setup>
import Lists from './List.vue'
import { ref } from 'vue'

const props = defineProps({
  masterlist: Array,
})
</script>

<template>
  <Lists :masterlist="masterlist" />
</template>
