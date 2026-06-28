<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        default: false,
    },
    value: {
        default: null,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input type="checkbox" :value="value" v-model="proxyChecked"
         class="custom-checkbox relative w-11 h-6 rounded-full bg-slate-200 dark:bg-slate-700 cursor-pointer transition-colors duration-200 ease-in-out focus:outline-none focus:ring-0 focus:ring-offset-0 border-0 before:content-[''] before:absolute before:top-0.5 before:left-0.5 before:w-5 before:h-5 before:bg-white before:rounded-full before:shadow before:transform before:transition-transform before:duration-200 before:ease-in-out checked:before:translate-x-5">
</template>

<style scoped>
.custom-checkbox {
  -webkit-appearance: none;
  appearance: none;
}

/* Remove any default checkmark/icon */
.custom-checkbox::after {
  display: none !important;
  content: none !important;
}

/* Light mode - checked state with rich blue (no icon) */
.custom-checkbox:checked {
  background-color: #2563eb !important;
  background-image: none !important;
}

/* Dark mode - checked state with vivid blue (no icon) */
.dark .custom-checkbox:checked {
  background-color: #3b82f6 !important;
  background-image: none !important;
}

/* Focus ring for accessibility - light mode */
.custom-checkbox:focus {
  outline: none;
  box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.3);
}

/* Focus ring for accessibility - dark mode */
.dark .custom-checkbox:focus {
  box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
}

/* Ensure smooth transition for all states */
.custom-checkbox {
  transition: background-color 0.2s ease-in-out;
}

.custom-checkbox::before {
  transition: transform 0.2s ease-in-out;
  content: '';
}

/* Hover effect for better UX */
.custom-checkbox:hover {
  background-color: #cbd5e1;
}

.dark .custom-checkbox:hover {
  background-color: #475569;
}

.custom-checkbox:checked:hover {
  background-color: #1d4ed8 !important;
}

.dark .custom-checkbox:checked:hover {
  background-color: #2563eb !important;
}
</style>