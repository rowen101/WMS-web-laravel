<script setup>
import Lists from "./List.vue";
const props = defineProps({
  receiptList: Array,

})
</script>

<template>
    <Lists :receiptList="props.receiptList" />
</template>
