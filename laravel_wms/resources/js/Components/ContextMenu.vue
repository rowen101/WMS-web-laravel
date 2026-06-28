<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed z-[9999] bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded shadow-lg py-1 text-sm text-gray-700 dark:text-gray-300 min-w-[200px] context-menu"
      :style="{ top: y + 'px', left: x + 'px' }"
    >
      <div
        v-for="(item, index) in items"
        :key="index"
        class="px-4 py-2 hover:bg-gray-100 dark:hover:bg-slate-700 cursor-pointer flex items-center gap-2"
        @click="handleItemClick(item)"
      >
        <BaseIcon v-if="item.icon" :path="item.icon" :size="18" class="flex-shrink-0 text-gray-500 dark:text-gray-400" />
        {{ item.label }}
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue';
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
  show: Boolean,
  x: Number,
  y: Number,
  items: {
    type: Array,
    default: () => []
  }
});

const emit = defineEmits(['close', 'item-click']);

const handleItemClick = (item) => {
  emit('item-click', item);
  emit('close');
};

const handleClickOutside = (event) => {
  if (props.show && !event.target.closest('.context-menu')) {
    emit('close');
  }
};

onMounted(() => {
  setTimeout(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('contextmenu', handleClickOutside); // Close on right click elsewhere
  }, 0);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  document.removeEventListener('contextmenu', handleClickOutside);
});
</script>
