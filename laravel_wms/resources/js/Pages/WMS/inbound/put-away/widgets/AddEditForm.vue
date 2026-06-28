<template>
    <div class="flex flex-col h-full">
        <!-- Header with Back Button for Room Selection -->
        <div class="mb-4">
            <!-- Back button when a room is selected (cold warehouse) -->
            <button
                v-if="isWarehouseCold && selectedRoom && !showRoomSelection"
                @click="goBackToRooms"
                class="flex items-center gap-2 text-blue-600 hover:text-blue-800 mb-3 transition-colors"
            >
                <i class="mdi mdi-arrow-left"></i>
                <span class="text-sm font-medium">Back to Rooms</span>
            </button>

            <!-- Room Selection Section (only for cold warehouses) -->
            <div v-if="isWarehouseCold && showRoomSelection">
                <div class="text-sm font-medium text-gray-700 mb-2">Select Room:</div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="room in rooms"
                        :key="room.id"
                        @click="selectRoom(room)"
                        :class="[
                            'px-3 py-1.5 rounded-md text-sm font-medium transition-all duration-200',
                            'hover:shadow-md transform hover:scale-105',
                            selectedRoom?.id === room.id && !showRoomSelection
                                ? 'bg-blue-600 text-white shadow-md'
                                : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
                        ]"
                    >
                        {{ room.code }} - {{ room.description }}
                    </button>
                </div>

                <!-- Loading indicator for rooms -->
                <div v-if="isLoadingRooms" class="mt-2 text-sm text-gray-500">
                    <i class="mdi mdi-loading mdi-spin"></i> Loading rooms...
                </div>

                <!-- No rooms message -->
                <div v-if="!isLoadingRooms && rooms.length === 0" class="mt-2 text-sm text-yellow-600">
                    <i class="mdi mdi-alert"></i> No active rooms found for this warehouse.
                </div>
            </div>
        </div>

        <!-- Location List with Slide Animation -->
        <div class="flex-1 min-h-0">
            <div class="text-sm font-medium text-gray-700 mb-2">
                Available Locations:
                <span v-if="isWarehouseCold && selectedRoom && !showRoomSelection" class="text-gray-500 font-normal">
                    (Room: {{ selectedRoom.code }})
                </span>
                <span v-if="isLoadingLocations" class="text-gray-400 ml-2">
                    <i class="mdi mdi-loading mdi-spin"></i> Loading...
                </span>
            </div>

            <!-- Search Box for Locations -->
            <div v-if="locationRowsFiltered.length > 0 || searchQuery" class="mb-3">
                <div class="relative">
                    <i class="mdi mdi-magnify absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search by LocCode..."
                        class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    />
                    <button
                        v-if="searchQuery"
                        @click="clearSearch"
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600"
                    >
                        <i class="mdi mdi-close-circle"></i>
                    </button>
                </div>
            </div>

            <!-- Slide animation container -->
            <transition name="slide-fade" mode="out-in">
                <div :key="selectedRoom?.id || 'no-room'" class="border rounded-lg overflow-hidden">
                    <div class="max-h-96 overflow-y-auto">
                        <!-- Location Table -->
                        <CoreTable
                            v-if="locationRowsFiltered.length > 0"
                            :table-rows="locationRowsFiltered"
                            :table-header="locationTableHeader"
                            table-name="putaway-available-locations"
                            :is-paginated="false"
                            :show-total="false"
                            :show-download-csv="false"
                            :rows-to-display-on-open="200"
                        >
                            <template #select="{ slotProp }">
                                <input
                                    type="radio"
                                    :checked="selectedLocation?.Id === slotProp.Id"
                                    @change="selectLocation(slotProp)"
                                    class="w-4 h-4 text-blue-600"
                                    @click.stop
                                />
                            </template>

                            <template #utilization="{ slotProp }">
                                <div class="flex items-center gap-2">
                                    <span>{{ slotProp.UtilizedQty || 0 }}</span>
                                    <div class="flex-1 max-w-20 bg-gray-200 rounded-full h-1.5">
                                        <div
                                            class="bg-blue-600 h-1.5 rounded-full transition-all duration-300"
                                            :style="{ width: `${slotProp.__utilPct}%` }"
                                        ></div>
                                    </div>
                                </div>
                            </template>

                            <template #overflow="{ slotProp }">
                                <span :class="slotProp.IsOverflow ? 'text-orange-600' : 'text-green-600'">
                                    {{ slotProp.IsOverflow ? 'Yes' : 'No' }}
                                </span>
                            </template>

                            <template #row-class="{ slotProp }">
                                {{
                                    selectedLocation?.Id === slotProp.Id
                                        ? "bg-blue-100"
                                        : "hover:bg-blue-50"
                                }}
                            </template>
                        </CoreTable>

                        <!-- No locations message -->
                        <div v-else-if="!isLoadingLocations" class="px-4 py-8 text-center text-gray-500">
                            <i class="mdi mdi-map-marker-off text-4xl mb-2"></i>
                            <p>No locations available</p>
                            <p v-if="searchQuery && locationRows.length > 0" class="text-sm mt-1">
                                No locations match "{{ searchQuery }}"
                            </p>
                            <p v-if="isWarehouseCold && !selectedRoom" class="text-sm mt-1">
                                Please select a room first
                            </p>
                            <p v-if="isWarehouseCold && selectedRoom && !showRoomSelection" class="text-sm mt-1">
                                No locations found in room {{ selectedRoom.code }}
                            </p>
                        </div>

                        <!-- Loading skeleton -->
                        <div v-if="isLoadingLocations" class="px-4 py-8">
                            <div class="space-y-2">
                                <div v-for="i in 3" :key="i" class="animate-pulse">
                                    <div class="h-12 bg-gray-100 rounded"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>
        </div>

        <!-- Footer Actions -->
        <div class="flex justify-end gap-2 mt-4 pt-4 border-t">
            <BaseButton
                label="Cancel"
                color="secondary"
                @click="closeModal"
            />
            <BaseButton
                label="Select"
                color="info"
                :disabled="!selectedLocation"
                @click="saveLocation"
            />
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import BaseButton from '@/Components/BaseButton.vue';
import CoreTable from "@/Components/CoreTable.vue";
import service from '@/Components/Toast/service';

const props = defineProps({
    warehouseId: {
        type: Number,
        required: true,
        default: 0
    },
    existingLocations: {
        type: Array,
        default: () => []
    },
    currentRow: {
        type: Object,
        default: null
    },
    isWarehouseCold: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['close', 'save']);

// State
const locations = ref([]);
const rooms = ref([]);
const selectedRoom = ref(null);
const selectedLocation = ref(null);
const isLoadingRooms = ref(false);
const isLoadingLocations = ref(false);
const showRoomSelection = ref(true); // Controls whether to show rooms or locations
const searchQuery = ref(''); // Search query for filtering locations

// Filter locations based on selected room (for cold warehouses)
const filteredLocations = computed(() => {
    if (!props.isWarehouseCold) {
        return locations.value;
    }

    // For cold warehouses, locations are already filtered by room from API
    return locations.value;
});

const locationRows = computed(() => {
    return filteredLocations.value.map((l) => {
        const utilized = Number(l?.UtilizedQty ?? 0);
        const capacity = Number(l?.BatchCapacity ?? 0) || 1;
        const pct = Math.max(0, Math.min(100, (utilized / capacity) * 100));
        return {
            ...l,
            id: l?.Id ?? l?.id ?? `${l?.LocCode ?? ''}`,
            __utilPct: Number.isFinite(pct) ? pct : 0,
        };
    });
});

// Filter locations by search query
const locationRowsFiltered = computed(() => {
    if (!searchQuery.value) {
        return locationRows.value;
    }

    const query = searchQuery.value.toLowerCase().trim();
    return locationRows.value.filter(location =>
        location.LocCode && location.LocCode.toLowerCase().includes(query)
    );
});

const locationTableHeader = [
    { label: "Select", fieldName: "select", type: "slot", slotName: "select" },
    { label: "LocCode", fieldName: "LocCode" },
    { label: "Description", fieldName: "Description" },
    { label: "Capacity", fieldName: "BatchCapacity" },
    { label: "Utilization", fieldName: "utilization", type: "slot", slotName: "utilization" },
    { label: "Overflow?", fieldName: "overflow", type: "slot", slotName: "overflow" },
    { label: "Storage Type", fieldName: "ABCCode" },
];

// Clear search query
const clearSearch = () => {
    searchQuery.value = '';
};

// Fetch rooms for cold warehouse using your existing route
const fetchRooms = async () => {
    if (!props.warehouseId || props.warehouseId <= 0) return;

    isLoadingRooms.value = true;
    try {
        // Using your route: wms.movements.getRooms
        const response = await axios.get(route('wms.movements.getRooms', {
            warehouseId: props.warehouseId
        }));
        rooms.value = response.data || [];
        console.log('Fetched rooms:', rooms.value);

        // Don't auto-select room - let user choose
        selectedRoom.value = null;
        showRoomSelection.value = true;
    } catch (error) {
        console.error('Error fetching rooms:', error);
        service().error('Failed to load rooms');
        rooms.value = [];
    } finally {
        isLoadingRooms.value = false;
    }
};

// Fetch locations based on warehouse and room (for cold warehouse)
const fetchLocationsByRoom = async () => {
    if (!props.warehouseId || props.warehouseId <= 0) return;
    if (props.isWarehouseCold && !selectedRoom.value) {
        locations.value = [];
        return;
    }

    isLoadingLocations.value = true;
    // Clear search when fetching new locations
    searchQuery.value = '';

    try {
        let response;

        if (props.isWarehouseCold && selectedRoom.value) {
            // Using your route: wms.movements.getAvailableRoomsLocations
            response = await axios.get(
                route('wms.movements.getAvailableRoomsLocations', {
                    roomId: selectedRoom.value.id,
                    warehouseId: props.warehouseId
                })
            );
        } else {
            // Using your route: wms.movements.getAvailableLocations
            response = await axios.get(
                route('wms.movements.getAvailableLocations', {
                    warehouse_id: props.warehouseId
                })
            );
        }

        locations.value = response.data || [];

        // Filter out already used locations (excluding current row's location)
        if (props.existingLocations && props.existingLocations.length > 0) {
            const usedLocCodes = props.existingLocations
                .filter(loc => {
                    // Don't filter out the current row's own location
                    const isCurrentRowLoc = props.currentRow &&
                        (loc.rowKey === props.currentRow.rowKey ||
                         loc.locCode === props.currentRow.loccode);
                    return !isCurrentRowLoc;
                })
                .map(loc => loc.locCode);

            locations.value = locations.value.filter(loc => !usedLocCodes.includes(loc.LocCode));
        }

        // Reset selected location when locations change
        selectedLocation.value = null;
    } catch (error) {
        console.error('Error fetching locations:', error);
        service().error('Failed to load locations');
        locations.value = [];
    } finally {
        isLoadingLocations.value = false;
    }
};

// Fetch locations for dry warehouse
const fetchLocations = async () => {
    if (!props.warehouseId || props.warehouseId <= 0) return;

    isLoadingLocations.value = true;
    // Clear search when fetching new locations
    searchQuery.value = '';

    try {
        const response = await axios.get(
            route('wms.movements.getAvailableLocations', {
                warehouse_id: props.warehouseId
            })
        );
        locations.value = response.data || [];

        // Filter out already used locations
        if (props.existingLocations && props.existingLocations.length > 0) {
            const usedLocCodes = props.existingLocations
                .filter(loc => {
                    const isCurrentRowLoc = props.currentRow &&
                        (loc.rowKey === props.currentRow.rowKey ||
                         loc.locCode === props.currentRow.loccode);
                    return !isCurrentRowLoc;
                })
                .map(loc => loc.locCode);

            locations.value = locations.value.filter(loc => !usedLocCodes.includes(loc.LocCode));
        }

        selectedLocation.value = null;
    } catch (error) {
        console.error('Error fetching locations:', error);
        service().error('Failed to load locations');
        locations.value = [];
    } finally {
        isLoadingLocations.value = false;
    }
};

// Select a room
const selectRoom = async (room) => {
    if (selectedRoom.value?.id === room.id) return;

    // Clear locations and search immediately for smooth transition
    locations.value = [];
    selectedLocation.value = null;
    searchQuery.value = '';
    selectedRoom.value = room;
    showRoomSelection.value = false; // Hide rooms, show locations

    // Fetch new locations
    await fetchLocationsByRoom();
};

// Go back to room selection
const goBackToRooms = () => {
    showRoomSelection.value = true;
    selectedRoom.value = null;
    locations.value = [];
    selectedLocation.value = null;
    searchQuery.value = '';
};

// Select a location
const selectLocation = (location) => {
    selectedLocation.value = location;
};

// Save selected location
const saveLocation = () => {
    if (selectedLocation.value) {
        emit('save', selectedLocation.value);
        closeModal();
    }
};

// Close modal
const closeModal = () => {
    emit('close');
};

// Watch warehouseId changes
watch(() => props.warehouseId, async (newId) => {
    if (newId > 0) {
        if (props.isWarehouseCold) {
            await fetchRooms();
        } else {
            await fetchLocations();
        }
    }
}, { immediate: true });

// Watch isWarehouseCold changes
watch(() => props.isWarehouseCold, async (isCold) => {
    if (isCold && props.warehouseId > 0) {
        await fetchRooms();
    } else if (!isCold && props.warehouseId > 0) {
        showRoomSelection.value = true;
        selectedRoom.value = null;
        await fetchLocations();
    }
});

// Initial load
onMounted(async () => {
    if (props.warehouseId > 0) {
        if (props.isWarehouseCold) {
            await fetchRooms();
        } else {
            await fetchLocations();
        }
    }
});
</script>

<style scoped>
/* Slide animation for locations */
.slide-fade-enter-active {
    transition: all 0.3s ease-out;
}

.slide-fade-leave-active {
    transition: all 0.2s ease-in;
}

.slide-fade-enter-from {
    transform: translateX(20px);
    opacity: 0;
}

.slide-fade-leave-to {
    transform: translateX(-20px);
    opacity: 0;
}

/* Custom scrollbar */
.max-h-96::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

.max-h-96::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.max-h-96::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

.max-h-96::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Sticky header */
.sticky {
    position: sticky;
    z-index: 10;
}

/* Button hover animation */
button.transform {
    transition: transform 0.2s ease;
}

button.transform:hover {
    transform: scale(1.05);
}
</style>
