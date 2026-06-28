<script setup>
import ImportPallet from "@/Components/ImportPallet.vue";

const props = defineProps({
  config: {
    type: Object,
    default: () => ({}),
  },
});
</script>

<template>
  <ImportPallet :config="config" />
</template>
