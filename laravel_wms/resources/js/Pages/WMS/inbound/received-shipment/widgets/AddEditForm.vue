<template>
  <div class="flex-col justify-start items-start gap-4 inline-flex w-full">
    <!-- Quick Search Bar -->
    <div class="w-full mb-4 flex gap-2">
      <input
        type="text"
        v-model="searchQuery"
        placeholder="Search items by code or description..."
        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 dark:placeholder-slate-400"
        @keyup.enter="runSearch"
      />
   
    </div>

    <!-- Search Results Section -->
    <div v-if="searchResults.length > 0" class="w-full bg-blue-50 dark:bg-slate-800/40 border border-blue-200 dark:border-slate-700 rounded-lg p-4 mb-4">
      <div class="font-medium text-sm text-blue-900 dark:text-blue-300 mb-3">
        Search Results ({{ searchResults.length }})
      </div>
      <div class="space-y-2">
        <div
          v-for="item in searchResults"
          :key="`search-result-${item.id}`"
          class="flex items-center justify-between bg-white dark:bg-slate-900 p-3 rounded border border-blue-100 dark:border-slate-700 hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors"
        >
          <div class="flex-1">
            <div class="font-medium text-sm">{{ item.itemcode }}</div>
            <div class="text-xs text-gray-600 dark:text-slate-400">{{ item.description }}</div>
          </div>
          <BaseButton
            @click="addFromSearchResult(item)"
            color="success"
            :disabled="isItemAlreadyInReceipt(item.itemcode) || isItemSelected(item.id)"
            :icon="isItemSelected(item.id) ? 'mdiCheck' : 'mdiPlus'"
            :label="isItemSelected(item.id) ? 'Added' : 'Add'"
            small
          />
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="w-full">
      <SkeletonLoader :row-count="5" />
    </div>

    <template v-else>
      <!-- Selected Items Header -->
      <div class="w-full dark:text-white">
        <div class="selected-header flex items-center">
          <div class="label font-medium">Selected Items:</div>
          <VaBadge color="success" class="ml-2">{{ selectedItems.length }}</VaBadge>
        </div>
        <div v-if="selectedItems.length > 0" class="flex flex-wrap gap-2 mt-2 bg-gray-100 dark:bg-slate-800/40 selected-items-container">
          <div
            v-for="(item, index) in selectedItems"
            :key="`selected-${item.id}-${index}`"
            class="chip flex items-center bg-gray-100 dark:bg-slate-800 rounded px-2 py-1 mr-2 mb-2 border border-transparent dark:border-slate-700 dark:text-slate-100"
          >
            <span>{{ item.itemcode }}</span>
            <BaseButton
              icon="mdiDelete"
              color="danger"
              class="ml-2"
              @click="removeSelectedItem(item)"
            />
          </div>
        </div>
        <div v-else class="text-sm text-gray-500 dark:text-slate-400 mt-2">
          No items selected. Check items below to add them.
        </div>
      </div>

      <!-- Items Table or Empty State -->
      <div v-if="!lists || lists.length === 0" class="w-full text-center py-8 text-gray-500 dark:text-white">
        No active items found
      </div>

      <CoreTable
        v-else
        :table-rows="filteredItems"
        :table-header="baseTableHeader"
        table-name="active-items"
        :is-paginated="false"
        class="w-full"
        :show-total="false"
        :show-download-csv="false"
      >
        <template #row-action="scope">
          <div class="flex items-center gap-2">
            <Checkbox
              :checked="isItemSelected(scope.slotProp.id)"
              :disabled="isItemAlreadyInReceipt(scope.slotProp.itemcode)"
              @change="toggleItemSelection(scope.slotProp)"
            />
            <span v-if="isItemAlreadyInReceipt(scope.slotProp.itemcode)"
                  class="text-xs text-gray-500 italic">
              Already in receipt
            </span>
          </div>
        </template>
      </CoreTable>
    </template>

    <!-- Action Buttons -->
    <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
      <BaseButton
        @click="$emit('close')"
        color="danger"
      >
        Cancel
      </BaseButton>
      <BaseButton
        :disabled="selectedItems.length === 0"
        @click="onSave"
        color="info"
      >
        Add Selected Items ({{ selectedItems.length }})
      </BaseButton>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import CoreTable from '@/Components/CoreTable.vue'
import SkeletonLoader from '@/Components/SkeletonLoader.vue'
import BaseButton from '@/Components/BaseButton.vue'
import Checkbox from '@/Components/Checkbox.vue'
import axios from 'axios'

const page = usePage()

const props = defineProps({
  existingItems: {
    type: Array,
    default: () => []
  },
  warehouses: {
    type: Array,
    default: () => []
  },
  currentWarehouse: {
    type: [String, Number],
    default: null
  }
})

// Table header configuration for CoreTable
const baseTableHeader = [
  { label: 'Select', fieldName: 'action', type: 'slot' },
  { label: 'Item Code', fieldName: 'itemcode', type: 'link' },
  { label: 'Description', fieldName: 'description' },
  { label: 'Handling Unit', fieldName: 'handlingunit' },
  { label: 'UOM', fieldName: 'eachuom' },
]

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => {
  if (props.currentWarehouse && props.warehouses.length > 0) {
    const warehouse = props.warehouses.find(w => w.id == props.currentWarehouse)
    if (warehouse) return warehouse
  }

  const authWarehouse = page.props.auth?.warehouse
  if (authWarehouse && authWarehouse.id) {
    const warehouse = props.warehouses.find(w => w.id == authWarehouse.id)
    if (warehouse) return warehouse
  }

  if (props.warehouses.length > 0) {
    return props.warehouses[0]
  }

  return null
})



// Store selected items as full objects
const selectedItems = ref([])
const loading = ref(false)
const searchQuery = ref('')
const lists = ref([])
const searchResults = ref([])
const isSearching = ref(false)

// Get existing item codes from parent (Manage.vue)
const existingItemCodes = computed(() => {
  return props.existingItems.map(item => item.itemcode)
})

// Helper function to format numbers
const formatNumber = (value) => {
  if (value === undefined || value === null) return '0.00'
  return parseFloat(value).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
}

// Watch for changes in existing items
watch(() => props.existingItems, () => {
  fetchActiveItems()
}, { deep: true })

// Check if item is already in the receipt details
const isItemAlreadyInReceipt = (itemCode) => {
  return existingItemCodes.value.includes(itemCode)
}

// Check if item is selected
const isItemSelected = (itemId) => {
  return selectedItems.value.some(item => item.id === itemId)
}

// Fetch active items
const fetchActiveItems = async () => {
  loading.value = true
  try {
    const response = await axios.get('/wms/wm/items-active')

    if (response.data.success) {
      const filteredData = response.data.data
        .filter(item => !isItemAlreadyInReceipt(item.itemcode))
        .map(item => ({
          id: item.id,
          itemmaster_id: item.id,
          itemcode: item.itemcode,
          description: item.description,
          handlingunit: item.handlingunit ?? '',
          eachuom: item.eachuom || 'EA',
          unitweight: parseFloat(item.unitweight) || 0,
        }))

      lists.value = filteredData

      // Clear selections for items that are no longer in the list
      selectedItems.value = selectedItems.value.filter(selectedItem =>
        filteredData.some(item => item.id === selectedItem.id)
      )
    } else {
      console.error('Failed to fetch active items:', response.data.message)
      lists.value = []
      selectedItems.value = []
    }
  } catch (error) {
    console.error('Error fetching active items:', error)
    lists.value = []
    selectedItems.value = []
  } finally {
    loading.value = false
  }
}

// Filter items based on search
const filteredItems = computed(() => {
  if (!searchQuery.value.trim()) return lists.value

  const query = searchQuery.value.toLowerCase()
  return lists.value.filter(item =>
    item.itemcode.toLowerCase().includes(query) ||
    item.description.toLowerCase().includes(query)
  )
})

const toggleItemSelection = (item) => {
  const index = selectedItems.value.findIndex(selected => selected.id === item.id)

  if (index === -1) {
    selectedItems.value.push({
      id: item.id,
      itemmaster_id: item.id,
      itemcode: item.itemcode,
      description: item.description,
      handlingunit: item.handlingunit,
      eachuom: item.eachuom || 'EA',
      unitweight: item.unitweight || 0
    })
  } else {
    selectedItems.value.splice(index, 1)
  }
}

const removeSelectedItem = (item) => {
  const index = selectedItems.value.findIndex(selected => selected.id === item.id)
  if (index > -1) {
    selectedItems.value.splice(index, 1)
  }
}

// Search for items by code or description
const runSearch = async () => {
  if (!searchQuery.value.trim()) {
    searchResults.value = []
    return
  }

  if (!currentWarehouseObj.value?.id) {
    console.error('Warehouse not selected')
    return
  }

  isSearching.value = true
  try {
    const response = await axios.get('/wms/inbound/receipts/item-search', {
      params: {
        warehouse_id: currentWarehouseObj.value.id,
        q: searchQuery.value.trim()
      }
    })

    if (response.data.success) {
      searchResults.value = response.data.data
        .filter(item => !isItemAlreadyInReceipt(item.itemcode))
        .map(item => ({
          id: item.id,
          itemmaster_id: item.id,
          itemcode: item.itemcode,
          description: item.description,
          handlingunit: item.handlingunit ?? '',
          eachuom: item.eachuom || 'EA',
          unitweight: parseFloat(item.unitweight) || 0,
        }))
    } else {
      searchResults.value = []
    }
  } catch (error) {
    console.error('Error searching items:', error)
    searchResults.value = []
  } finally {
    isSearching.value = false
  }
}

// Add item from search results to selected items
const addFromSearchResult = (item) => {
  if (isItemAlreadyInReceipt(item.itemcode)) return

  const index = selectedItems.value.findIndex(selected => selected.id === item.id)
  if (index === -1) {
    selectedItems.value.push({
      id: item.id,
      itemmaster_id: item.itemmaster_id,
      itemcode: item.itemcode,
      description: item.description,
      handlingunit: item.handlingunit,
      eachuom: item.eachuom || 'EA',
      unitweight: item.unitweight || 0
    })
  }
}

// Save selected items with enhanced data for cold storage
const onSave = () => {
  if (selectedItems.value.length === 0) {
    return
  }

  // Transform selected items to include necessary fields for cold storage
  const itemsToSave = selectedItems.value.map(item => ({
    id: item.id,
    itemmaster_id: item.itemmaster_id,
    itemcode: item.itemcode,
    description: item.description,
    handlingunit: item.handlingunit ?? '',
    eachuom: item.eachuom,
    unitweight: item.unitweight || 0,
    // Add default values for new receipt items
    qtyreceived: 0,
    totalweight: 0
  }))

  emit('save', itemsToSave)

  // Clear selections and search after saving
  selectedItems.value = []
  searchQuery.value = ''
  searchResults.value = []

  // Close modal after save
  emit('close')
}

onMounted(() => {
  fetchActiveItems()
})

const emit = defineEmits(['close', 'save'])
</script>

<style scoped>
.selected-items-container {
  max-height: 200px;
  overflow-y: auto;
  padding: 0.5rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.375rem;
  background-color: #f9fafb;
}

.chip {
  transition: all 0.2s ease;
}

.chip:hover {
  background-color: #e5e7eb;
}
</style>
