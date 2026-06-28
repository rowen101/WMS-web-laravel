<template>
    <Modal :show="show" maxWidth="3xl" @close="handleClose">
        <div class="p-6">
            <!-- Modal Header -->
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-900">
                    Pallet List
                </h2>
                <button
                    @click="handleClose"
                    class="text-gray-400 hover:text-gray-600"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Search Input -->
            <div class="mb-4">
                <div class="relative">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search pallet by code or description..."
                        class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    />
                    <svg class="absolute right-3 top-2.5 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="loading" class="flex justify-center items-center py-12">
                <div class="w-10 h-10 border-4 border-blue-200 border-t-blue-600 rounded-full animate-spin"></div>
                <span class="ml-3 text-gray-600">Loading pallets...</span>
            </div>

            <!-- Pallet Table -->
            <div v-else class="overflow-x-auto max-h-96">
                <CoreTable
                    v-if="filteredPallets.length > 0"
                    :table-rows="filteredPallets"
                    :table-header="tableHeader"
                    table-name="pallets"
                    :is-paginated="false"
                    :show-download-csv="false"
                >
                    <template #action="{ slotProp }">
                        <BaseButton
                            @click="selectPallet(slotProp)"
                            color="info"
                            small
                            rounded-full
                        >
                            Select
                        </BaseButton>
                    </template>
                </CoreTable>
                <div v-else class="text-center py-8 text-gray-500">
                    No pallets found.
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="mt-6 flex justify-end">
                <BaseButton
                    @click="handleClose"
                    color="secondary"
                    outline
                >
                    Cancel
                </BaseButton>
            </div>
        </div>
    </Modal>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import CoreTable from '@/Components/CoreTable.vue';
import BaseButton from '@/Components/BaseButton.vue';
import axios from 'axios';
import { toast } from 'vue3-toastify';

const props = defineProps({
    show: {
        type: Boolean,
        default: false
    },
    warehouseId: {
        type: Number,
        default: null
    },
    usedPallets: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['close', 'select']);


const searchQuery = ref('');
const pallets = ref([]);
const loading = ref(false);

// Updated table header to match your data structure
const tableHeader = [
    { label: 'Pallet Code', fieldName: 'pallet_series_code' },
    { label: 'Description', fieldName: 'description' },
    { label: 'Type', fieldName: 'pallet_type_display' },
    { label: 'Location Type', fieldName: 'location_type_display' },
    { label: 'Capacity', fieldName: 'capacity_display' },
    { label: 'Action', fieldName: 'action', type: 'slot', slotName: 'action' }
];

// Format pallet data for display
const formattedPallets = computed(() => {
    return pallets.value.map(pallet => ({
        ...pallet,
        // Add formatted display fields
        pallet_type_display: pallet.pallet_type || 'Standard',
        location_type_display: pallet.location_type || 'Not Specified',
        capacity_display: pallet.capacity ? `${pallet.capacity} kg` : 'N/A',
        // Keep original fields for selection
        pallet_number: pallet.pallet_series_code,
        location: pallet.location_type || 'Not Specified',
        status: pallet.pallet_type || 'Standard'
    }));
});

const filteredPallets = computed(() => {
    let result = formattedPallets.value;

    // Filter out used pallets
    if (props.usedPallets && props.usedPallets.length > 0) {
        result = result.filter(pallet =>
            !props.usedPallets.includes(pallet.pallet_series_code)
        );
    }

    if (!searchQuery.value.trim()) return result;

    const query = searchQuery.value.toLowerCase();
    return result.filter(pallet =>
        pallet.pallet_series_code?.toLowerCase().includes(query) ||
        pallet.description?.toLowerCase().includes(query) ||
        pallet.location_type?.toLowerCase().includes(query) ||
        pallet.pallet_type?.toLowerCase().includes(query)
    );
});

const fetchPallets = async () => {
    loading.value = true;
    try {
        // Fix the route name - remove extra 'wms.' prefix
        const response = await axios.get(route('wms.wm.pallet-series.available'), {
            params: {
                warehouse_id: props.warehouseId
            }
        });

        // Handle different response structures
        if (response.data.pallets) {
            // Direct pallets array in response
            pallets.value = response.data.pallets;
        } else if (response.data.data && response.data.data.pallets) {
            // Nested structure
            pallets.value = response.data.data.pallets;
        } else if (Array.isArray(response.data)) {
            // Response is directly an array
            pallets.value = response.data;
        } else if (response.data.success && response.data.pallets) {
            // Standard success structure
            pallets.value = response.data.pallets;
        } else {
            // If none of the above, try to see what we got
            console.log('Unexpected response structure:', response.data);
            pallets.value = [];
        }

        if (pallets.value.length === 0) {
            toast.info('No pallets found');
        }
    } catch (error) {
        console.error('Error fetching pallets:', error);
        if (error.response) {
            toast.error(error.response.data?.message || 'Error fetching pallet list');
        } else {
            toast.error('Error fetching pallet list');
        }
        pallets.value = [];
    } finally {
        loading.value = false;
    }
};

const selectPallet = (pallet) => {
    // Emit the original pallet data (not formatted)
    const originalPallet = pallets.value.find(p => p.id === pallet.id);
    emit('select', originalPallet || pallet);
    handleClose();
};

const handleClose = () => {
    emit('close');
    searchQuery.value = '';
};

watch(() => props.show, (newVal) => {
    if (newVal) {
        fetchPallets();
    }
});
</script>
