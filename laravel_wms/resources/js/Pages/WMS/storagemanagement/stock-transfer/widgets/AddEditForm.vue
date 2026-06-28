<template>
  <div class="flex-col justify-start items-start gap-4 inline-flex w-full">
    <!-- Cold Warehouse UI: Room Selection + Locations Table -->
    <template v-if="isWarehouseCold">
      <!-- Header with Back Button -->
      <div class="mb-4 w-full">
        <!-- Back button when a room is selected -->
        <button
          v-if="selectedRoom && !showRoomSelection"
          @click="goBackToRooms"
          class="flex items-center gap-2 text-blue-600 hover:text-blue-800 mb-3 transition-colors"
        >
          <i class="mdi mdi-arrow-left"></i>
          <span class="text-sm font-medium">Back to Rooms</span>
        </button>

        <!-- Room Selection Section -->
        <div v-if="showRoomSelection" class="w-full">
          <div class="text-sm font-medium text-gray-700 mb-2">Select Room:</div>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="room in rooms"
              :key="room.id"
              @click="selectRoom(room)"
              class="px-3 py-1.5 rounded-md text-sm font-medium transition-all duration-200 hover:shadow-md transform hover:scale-105 bg-gray-200 text-gray-700 hover:bg-gray-300"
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

        <!-- Locations Table (shown after room selection) -->
        <div v-if="!showRoomSelection" class="w-full">
          <div class="text-sm font-medium text-gray-700 mb-2">
            Available Locations:
            <span class="text-gray-500 font-normal">(Room: {{ selectedRoom?.code }})</span>
            <span v-if="isLoadingLocations" class="text-gray-400 ml-2">
              <i class="mdi mdi-loading mdi-spin"></i> Loading...
            </span>
          </div>

          <div class="border rounded-lg overflow-hidden">
            <div class="max-h-96 overflow-y-auto">
              <CoreTable
                v-if="coldLocationRows.length > 0"
                :table-rows="coldLocationRows"
                :table-header="coldLocationTableHeader"
                table-name="stocktransfer-cold-locations"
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
                <p v-if="!selectedRoom" class="text-sm mt-1">Please select a room first</p>
                <p v-if="selectedRoom && !showRoomSelection" class="text-sm mt-1">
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
        </div>
      </div>
    </template>

    <!-- Non-Cold Warehouse UI: Regular Search and Table -->
    <template v-else>
      <!-- Search Input -->
      <div class="w-full mb-4">
        <input
          type="text"
          v-model="searchQuery"
          @keyup.enter="fetchlists"
          placeholder="Search locations by code or description..."
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="w-full">
        <SkeletonLoader :row-count="5" />
      </div>

      <template v-else>
        <!-- Items Table or Empty State -->
        <div v-if="!lists || lists.length === 0" class="w-full text-center py-8 text-gray-500 dark:text-white">
          No active locations found
        </div>
        <div v-else class="w-full max-h-[60vh] overflow-y-auto border border-gray-200 dark:border-slate-700 rounded-lg">
          <CoreTable
            :table-rows="lists"
            :table-header="tableHeader"
            table-name="active-items"
            :is-paginated="true"
            
            :show-total="false"
            :show-download-csv="false"
          >
            <template #row-action="{ slotProp }">
              <div class="flex items-center gap-2">
                <Checkbox
                  :checked="isItemSelected(slotProp.id)"
                  @change="toggleItemSelection(slotProp)"
                  :disabled="slotProp.remainingCapacity <= 0"
                />
              </div>
            </template>

            <template #remainingCapacity="{ slotProp }">
              <span :class="{
                'text-green-600': slotProp.remainingCapacity > 0,
                'text-red-600': slotProp.remainingCapacity <= 0
              }">
                {{ slotProp.remainingCapacity }}
              </span>
            </template>
          </CoreTable>
        </div>
      </template>
    </template>

    <!-- Action Buttons (common for both modes) -->
    <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
      <BaseButton
        @click="$emit('close')"
        color="danger"
        label="Cancel"
      />
      <BaseButton
        :disabled="isWarehouseCold ? !selectedLocation : !selectedItem"
        @click="onSave"
        color="info"
        label="Select Location"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import Checkbox from '@/Components/Checkbox.vue'
import axios from 'axios'
import CoreTable from '@/Components/CoreTable.vue'
import SkeletonLoader from '@/Components/SkeletonLoader.vue'
import BaseButton from "@/Components/BaseButton.vue";

const props = defineProps({
  existingItems: {
    type: Array,
    default: () => []
  },
  warehouseId: {
    type: [Number, String],
    default: 0
  },
  existingLocations: {
    type: Array,
    default: () => []
  },
  excludeLocation: {
    type: String,
    default: ''
  },
  isWarehouseCold: {
    type: Boolean,
    default: false
  },
  currentRow: {
    type: Object,
    default: null
  }
})

// State for Cold Warehouse
const locations = ref([]);
const rooms = ref([]);
const selectedRoom = ref(null);
const selectedLocation = ref(null);
const isLoadingRooms = ref(false);
const isLoadingLocations = ref(false);
const showRoomSelection = ref(true);

// State for Non-Cold Warehouse
const selectedItem = ref(null)
const loading = ref(false)
const lists = ref([])
const searchQuery = ref("")

const tableHeader = [
  { label: "Select", fieldName: "action", type: "slot", slotName: "row-action" },
  { label: "Loc Code", fieldName: "locCode", sortable: true },
  { label: "Description", fieldName: "description", sortable: true },
  { label: "Loc Type", fieldName: "locationType", sortable: true },
  { label: "ABC Code", fieldName: "abcCode", sortable: true },
  { label: "Remaining Capacity", fieldName: "remainingCapacity", type: "slot", slotName: "remainingCapacity", sortable: true },
]

// Filter locations for cold warehouse
const filteredLocations = computed(() => {
  return locations.value;
});

const coldLocationRows = computed(() => {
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

const coldLocationTableHeader = [
  { label: "Select", fieldName: "select", type: "slot", slotName: "select" },
  { label: "Loc Code", fieldName: "LocCode" },
  { label: "Description", fieldName: "Description" },
  { label: "Capacity", fieldName: "BatchCapacity" },
  { label: "Utilization", fieldName: "utilization", type: "slot", slotName: "utilization" },
  { label: "Overflow?", fieldName: "overflow", type: "slot", slotName: "overflow" },
  { label: "Storage Type", fieldName: "ABCCode" },
];

// Fetch rooms for cold warehouse
const fetchRooms = async () => {
  if (!props.warehouseId || props.warehouseId <= 0) return;

  isLoadingRooms.value = true;
  try {
    const response = await axios.get(route('wms.movements.getRooms', {
      warehouseId: props.warehouseId
    }));
    rooms.value = response.data || [];

  } catch (error) {
    alert('Error fetching rooms: ' + (error.response?.data?.message || error.message));
    rooms.value = [];
  } finally {
    isLoadingRooms.value = false;
  }
};

// Fetch locations by room for cold warehouse
const fetchLocationsByRoom = async () => {
  if (!props.warehouseId || props.warehouseId <= 0) return;
  if (!selectedRoom.value) {
    locations.value = [];
    return;
  }

  isLoadingLocations.value = true;
  try {
    const response = await axios.get(
      route('wms.movements.getAvailableRoomsLocations', {
        roomId: selectedRoom.value.id,
        warehouseId: props.warehouseId,
        excludeLocation: props.excludeLocation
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
    locations.value = [];
  } finally {
    isLoadingLocations.value = false;
  }
};

// Fetch locations for non-cold warehouse
const fetchlists = async () => {
  loading.value = true
  try {
    const wId = props.warehouseId

    if (!wId) {
      console.error("Warehouse ID is missing")
      loading.value = false
      return
    }

    const response = await axios.get(route('wms.storage.stock-transfer.search-locations'), {
      params: {
        warehouse_id: wId,
        excludeLocation: props.excludeLocation,
        search: searchQuery.value
      }
    })

    lists.value = response.data.map(item => {
      const locCode = item.LocCode || item.locCode;
      const totalCapacity = parseFloat(item.AvailableBatchCapacity || item.availableBatchCapacity || 0);

      const assignedCount = props.existingLocations.filter(loc =>
        loc.locCode === locCode || loc.loccode === locCode
      ).length;

      const remainingCapacity = Math.max(0, totalCapacity - assignedCount);

      return {
        id: item.Id || item.id,
        locCode: locCode,
        description: item.Description || item.description,
        locationType: item.LocationType || item.locationType,
        abcCode: item.ABCCode || item.abcCode,
        availableBatchCapacity: totalCapacity,
        assignedCount: assignedCount,
        remainingCapacity: remainingCapacity,
        canSelect: remainingCapacity > 0
      };
    })

  } catch (error) {
    console.error(error);
  } finally {
    loading.value = false
  }
}

// Cold warehouse methods
const selectRoom = (room) => {
  selectedRoom.value = room;
  showRoomSelection.value = false;
  fetchLocationsByRoom();
};

const goBackToRooms = () => {
  showRoomSelection.value = true;
  selectedRoom.value = null;
  locations.value = [];
  selectedLocation.value = null;
};

const selectLocation = (location) => {
  selectedLocation.value = location;
};

// Non-cold warehouse methods
const toggleItemSelection = (item) => {
  if (!item.canSelect) {
    console.log('No remaining capacity for this location');
    return;
  }
  selectedItem.value = selectedItem.value === item.id ? null : item.id
}

const isItemSelected = (id) => {
  return selectedItem.value === id
}

// Save handler
const onSave = () => {
  if (props.isWarehouseCold) {
    if (selectedLocation.value) {
      emit('save', selectedLocation.value)
    }
  } else {
    if (selectedItem.value) {
      const itemToAdd = lists.value.find((item) => item.id === selectedItem.value)
      if (itemToAdd && itemToAdd.canSelect) {
        emit('save', itemToAdd)
      }
    }
  }
}

// Watchers
watch(() => props.existingLocations, () => {
  if (!props.isWarehouseCold && lists.value.length > 0) {
    lists.value = lists.value.map(item => {
      const locCode = item.locCode;
      const totalCapacity = item.availableBatchCapacity;

      const assignedCount = props.existingLocations.filter(loc =>
        loc.locCode === locCode || loc.loccode === locCode
      ).length;

      const remainingCapacity = Math.max(0, totalCapacity - assignedCount);

      return {
        ...item,
        assignedCount: assignedCount,
        remainingCapacity: remainingCapacity,
        canSelect: remainingCapacity > 0
      };
    });
  }
}, { deep: true });

watch(() => props.warehouseId, (newId) => {
  if (newId && newId > 0) {
    if (props.isWarehouseCold) {
      fetchRooms();
    } else {
      fetchlists();
    }
  }
}, { immediate: true });

// Watch for excludeLocation changes to refresh cold warehouse locations
watch(() => props.excludeLocation, () => {
  if (props.isWarehouseCold && selectedRoom.value && !showRoomSelection.value) {
    fetchLocationsByRoom();
  }
});

// Lifecycle
onMounted(() => {
  if (props.isWarehouseCold) {
    fetchRooms();
  } else {
    fetchlists();
  }
});

const emit = defineEmits(['close', 'save'])

defineExpose({
  fetchlists,
  selectedItem,
})
</script>

<style scoped>
/* Slide animation styles */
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
</style>
