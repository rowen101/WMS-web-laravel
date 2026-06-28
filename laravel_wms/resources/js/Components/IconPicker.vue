<script setup>
import { ref, computed, watch } from 'vue';
import * as mdiIcons from '@mdi/js';
import Modal from '@/Components/Modal.vue';
import BaseIcon from '@/Components/BaseIcon.vue';
import BaseButton from '@/Components/BaseButton.vue';
import FormControl from '@/Components/FormControl.vue';

const props = defineProps({
    show: Boolean,
});

const emit = defineEmits(['close', 'select']);

const search = ref('');
const selectedIcon = ref(null);
const limit = ref(100);

const allIcons = Object.keys(mdiIcons).map(key => ({
    name: key,
    path: mdiIcons[key]
}));

const filteredIcons = computed(() => {
    if (!search.value) return allIcons;
    const lower = search.value.toLowerCase();
    return allIcons.filter(icon => icon.name.toLowerCase().includes(lower));
});

const displayedIcons = computed(() => {
    return filteredIcons.value.slice(0, limit.value);
});

const loadMore = () => {
    limit.value += 100;
};

const selectIcon = (iconName) => {
    selectedIcon.value = iconName;
};

const confirmSelection = () => {
    if (selectedIcon.value) {
        emit('select', selectedIcon.value);
        emit('close');
    }
};

const close = () => {
    emit('close');
};

watch(() => props.show, (newVal) => {
    if (newVal) {
        // Reset search or keep it? Keeping it might be better.
        // But maybe reset limit?
        // limit.value = 100;
    }
});

// Watch search to reset limit so we don't show too many if user clears search
watch(search, () => {
    limit.value = 100;
});
</script>

<template>
    <Modal :show="show" @close="close" maxWidth="2xl">
        <div class="p-6 bg-white dark:bg-slate-900 custom-scrollbar">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Select Icon</h2>
                <BaseButton icon="mdiClose" color="whiteDark" small rounded-full @click="close" />
            </div>

            <div class="mb-4 flex gap-2">
                <div class="flex-1">
                    <FormControl
                        v-model="search"
                        placeholder="Search icons (e.g. account)..."
                        class="w-full"
                    />
                </div>
                <BaseButton
                    v-if="selectedIcon"
                    label="Import"
                    color="info"
                    @click="confirmSelection"
                    icon="mdiImport"

                />
            </div>

            <div class="grid grid-cols-6 sm:grid-cols-8 md:grid-cols-10 gap-2 max-h-[60vh] overflow-y-auto p-2 border rounded dark:border-slate-700">
                <div
                    v-for="icon in displayedIcons"
                    :key="icon.name"
                    class="flex flex-col items-center justify-center p-2 border rounded cursor-pointer hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors aspect-square text-gray-700 dark:text-gray-200"
                    :class="{'ring-2 ring-blue-500 bg-blue-50 dark:bg-blue-900/20': selectedIcon === icon.name, 'border-gray-200 dark:border-slate-700': selectedIcon !== icon.name}"
                    @click="selectIcon(icon.name)"
                    :title="icon.name"
                >
                    <BaseIcon :path="icon.path" size="24" />
                </div>
            </div>
             <div v-if="filteredIcons.length > displayedIcons.length" class="mt-4 text-center">
                <BaseButton label="Load More" @click="loadMore" small color="info" outline />
                <span class="ml-2 text-sm text-gray-500">Showing {{ displayedIcons.length }} of {{ filteredIcons.length }}</span>
            </div>
            <div v-if="selectedIcon" class="mt-2 text-center font-mono text-sm text-gray-700 dark:text-gray-300">
                Selected: {{ selectedIcon }}
            </div>
        </div>
    </Modal>
</template>
<style scoped>
.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #9ca3af #f3f4f6;
}

.dark .custom-scrollbar {
  scrollbar-color: #728198 #1f2937;
}

.custom-scrollbar::-webkit-scrollbar {
  width: 10px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f3f4f6;
  border-radius: 12px;
}

.dark .custom-scrollbar::-webkit-scrollbar-track {
  background: #1f2937;
  border-radius: 12px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #d1d5db, #9ca3af);
  border-radius: 12px;
  border: 2px solid #ffffff;
  min-height: 36px;
  box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.06);
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #7b8a9f, #5c6676);
  border-radius: 12px;
  border: 2px solid #0f172a;
  min-height: 36px;
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.06);
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #c2c7d0, #a8adb5);
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #8a97aa, #6a7483);
}

.custom-scrollbar::-webkit-scrollbar-corner {
  background: transparent;
}

.dark .custom-scrollbar::-webkit-scrollbar-corner {
  background: transparent;
}
</style>
