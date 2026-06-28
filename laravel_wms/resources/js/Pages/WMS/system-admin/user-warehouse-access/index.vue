<script setup>
import Lists from "./List.vue";
import { ref } from "vue";

const props = defineProps({
    masterlist: Array,
    roles: Array,
});

// Reactive data
const action = ref("Lists");
const rowdata = ref(null);

// Methods
const changeWindow = (newAction, data = null) => {
    console.log("Changing window:", newAction, data);
    action.value = newAction;
    rowdata.value = data;
};
</script>

<template>

        <Lists
            v-if="action === 'Lists'"
            :masterlist="masterlist"
            @triggerTopRightButton="changeWindow"
        />
   

</template>

<style scoped>
/* Add any specific styles if needed */
</style>
