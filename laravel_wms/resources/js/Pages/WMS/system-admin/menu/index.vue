<!-- index.vue -->
<script setup>
import Lists from "./List.vue";

const props = defineProps({ 
    masterlist: Array,
    parentMenus: Array 
});
</script>

<template>
    <Lists 
        :masterlist="masterlist" 
        :parentMenus="parentMenus" 
    />
</template>