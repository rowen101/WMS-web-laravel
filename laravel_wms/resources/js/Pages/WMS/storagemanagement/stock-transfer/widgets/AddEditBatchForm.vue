<template>
  <div class="flex-col justify-start items-start gap-4 inline-flex w-full">
    <!-- Search Input -->
    <div class="w-full mb-4">
      <input
        type="text"
        v-model="searchQuery"
        @keyup.enter="fetchlists"
        placeholder="Search batches by label, item code or description..."
        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-800 dark:border-slate-600 dark:text-gray-300"
      />
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="w-full">
      <SkeletonLoader :row-count="5" />
    </div>

    <template v-else>
      <!-- Items Table or Empty State -->
      <div v-if="!lists || lists.length === 0" class="w-full text-center py-8 text-gray-500 dark:text-white">
        No active batches found
      </div>

      <div v-else class="w-full max-h-[60vh] overflow-y-auto border border-gray-200 dark:border-slate-700 rounded-lg">
        <CoreTable
          :table-rows="lists"
          :table-header="tableHeader"
          table-name="active-batches"
          :is-paginated="true"
          class="w-full"
          :show-total="false"
          :show-download-csv="false"
        >
          <template #row-action="{ slotProp }">
            <div class="flex items-center gap-2">
              <Checkbox
                :checked="isItemSelected(slotProp.inventory_id)"
                @change="toggleItemSelection(slotProp)"
              />
            </div>
          </template>
          <template #expiry-date="{ slotProp }">
            {{ formatDate(slotProp.expirydate) }}
          </template>
        </CoreTable>
      </div>
    </template>

    <!-- Action Buttons -->
    <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
      <BaseButton
        @click="$emit('close')"
        color="danger"
        label="Cancel"
      />
      <BaseButton
        :disabled="!selectedItem"
        @click="onSave"
        color="info"
        label="Select Batch"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import Checkbox from '@/Components/Checkbox.vue'
import axios from 'axios'
import CoreTable from '@/Components/CoreTable.vue'
import SkeletonLoader from '@/Components/SkeletonLoader.vue'
import BaseButton from "@/Components/BaseButton.vue";
import { toast } from "vue3-toastify";

const props = defineProps({
  warehouseId: {
    type: [Number, String],
    default: 0
  },
  itemCode: {
    type: String,
    default: ''
  },
  quantityUom: {
    type: String,
    default: ''
  },
  excludeLabel: {
    type: String,
    default: ''
  }
})

const selectedItem = ref(null)
const selectedBatch = ref(null)
const loading = ref(false)
const lists = ref([])
const searchQuery = ref("")

const tableHeader = [
  { label: "Select", fieldName: "action", type: "slot", slotName: "row-action" },
  { label: "Label No", fieldName: "labelno", sortable: true },
  { label: "Item Code", fieldName: "itemcode", sortable: true },
  { label: "Description", fieldName: "description", sortable: true },
  { label: "Qty", fieldName: "quantity", sortable: true },
  { label: "UOM", fieldName: "quantityuom", sortable: true },
  { label: "Expiry Date", fieldName: "expirydate", type: "slot", slotName: "expiry-date", sortable: true },
]

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}/${month}/${day}`;
}

const fetchlists = async () => {
  loading.value = true
  try {
    const wId = props.warehouseId

    if (!wId) {
        console.error("Warehouse ID is missing")
        return
    }

    const response = await axios.get(route('wms.storage.stock-transfer.search-batches'), {
        params: {
            warehouse_id: wId,
            itemCode: props.itemCode,
            quantityUom: props.quantityUom,
            excludeLabel: props.excludeLabel,
            search: searchQuery.value
        }
    })

    lists.value = response.data;

  } catch (error) {
    console.error(error);
    toast.error("Failed to fetch batches");
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchlists()
})

// Watch search query to auto-fetch? Or wait for enter? User usually expects enter or typing.
// Let's debounce if we want typing, but 'enter' is fine as per template.

const emit = defineEmits(['close', 'save'])

const toggleItemSelection = (item) => {
    // If clicking the same item, deselect it. Otherwise, select the new item.
    if (selectedItem.value === item.inventory_id) {
        selectedItem.value = null;
        selectedBatch.value = null;
    } else {
        selectedItem.value = item.inventory_id;
        selectedBatch.value = item;
    }
}

const isItemSelected = (id) => {
    return selectedItem.value === id;
}

const onSave = () => {
  if (selectedBatch.value) {
    emit('save', selectedBatch.value)
  }
}
</script>
