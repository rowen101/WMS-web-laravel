<template>
  <WmsLayout>


    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiShippingPallet'" title="Labeling" main/>


      <div v-if="receiptOptions.length === 0" class="text-gray-500 text-center py-8">
        <BaseIcon :path="'mdiDatabase'" class="opacity-60" w="w-12" h="h-12" :size="48" /><br>
        <span class="text-base">No Record Found</span>
      </div>

      <div v-else class="grid grid-cols-1 gap-6">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg border border-gray-200 dark:border-gray-700">
          <div class="p-6">
            <div class="max-w-md">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">
                Select RR Number
              </label>
              <select
                v-model="selectedReceiptId"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
              >
                <option value="">-- Select RR Number --</option>
                <option v-for="rr in receiptOptions" :key="rr.id" :value="rr.id">
                  {{ rr.receiptno }} ({{ rr.status }})
                </option>
              </select>
            </div>
          </div>
        </div>

        <div v-if="currentReceipt" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg border border-gray-200 dark:border-gray-700">
          <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">RR Details</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <div>
                <label>RR Number:</label>
                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ currentReceipt.receiptno }}</div>
              </div>
              <div>
                <label>Date:</label>
                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ moment(currentReceipt.receiptdate).format('YYYY-MM-DD') }}</div>
              </div>
              <div>
                <label>Status:</label>
                <div class="text-sm font-medium text-gray-900 dark:text-white"> {{ currentReceipt.status }}</div>
              </div>
              <div>
                <label>Supplier:</label>
                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ currentReceipt.supname || '-' }}</div>
              </div>
              <div>
                <label>Reference No:</label>
                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ currentReceipt.referenceno || '-' }}</div>
              </div>
              <div>
                <label>Remarks</label>
                <div class="text-sm text-gray-900 dark:text-white">{{ currentReceipt.remarks || '-' }}</div>
              </div>
            </div>

          </div>
        </div>

        <div v-if="currentReceipt" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg border border-gray-200 dark:border-gray-700">
          <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
              Items ({{ currentItems.length }})
            </h3>
            <CoreTable

              :table-rows="currentItems"
              :table-header="itemHeader"
              table-name="batch-tagging-items"
              searchable-fields="itemcode,description,lotformat,batchfindstrategy"
              :is-paginated="false"
              :show-total="false"
              :show-download-csv="false"
              
            >
            <template #qtyreceived="{ slotProp }">
                <span class="text-sm font-medium text-gray-900 dark:text-white">
                  {{ Number(slotProp.qtyreceived || 0).toLocaleString() }}
                </span>
                </template>
              <template #total_unitweight="{ slotProp }">
                <span class="text-sm font-medium text-gray-900 dark:text-white">
                  {{ Number(slotProp.total_unitweight || 0).toFixed(2) }}
                </span>
              </template>
              <template #action="{ slotProp }">
                <BaseButton
                  type="button"
                  :icon="'mdiArrowRightBoldCircleOutline'"
                  size="20"
                  color="text-blue-500"
                  @click="openLabeling(slotProp)"
                />
              </template>
            </CoreTable>

          </div>
        </div>
      </div>
    </CardBox>

    <ColdLabelingModal
      :show="showColdModal"
      :receipt="currentReceipt"
      :item="selectedItem"
      @close="closeModals"
      @saved="handleSaved"
    />
  </WmsLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import { router, usePage } from '@inertiajs/vue3'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import ColdLabelingModal from './ColdLabelingModal.vue'
import BaseIcon from "@/Components/BaseIcon.vue";
import moment from 'moment';

const props = defineProps({
  receiptHeaders: {
    type: [Array, Object],
    default: () => [],
  }
})

const emit = defineEmits(['triggerTopRightButton'])
const page = usePage()
const selectedReceiptId = ref('')
const selectedItem = ref(null)
const showColdModal = ref(false)

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {})
const isWarehouseCold = computed(() => {
  return currentWarehouseObj.value?.warehouse_type === 'cold'
})

const tableRows = computed(() => {
  const list = Array.isArray(props.receiptHeaders) ? props.receiptHeaders : (props.receiptHeaders?.data || [])
  return list.map((receiptHeader) => ({
    id: receiptHeader.id,
    receiptno: receiptHeader.receiptno,
    supname: receiptHeader.supname,
    receiptdate: receiptHeader.receiptdate,
    referenceno: receiptHeader.referenceno,
    documentno: receiptHeader.documentno,
    status: receiptHeader.status,
    createdby: receiptHeader.createdby,
    warehouse_id: receiptHeader.warehouse_id,
    supplier_id: receiptHeader.supplier_id,
    ...receiptHeader // Spread all other properties
  }))
})

const receiptOptions = computed(() => tableRows.value)

const currentReceipt = computed(() => {
  if (!selectedReceiptId.value) return null
  const id = Number(selectedReceiptId.value)
  return receiptOptions.value.find(r => Number(r.id) === id) || null
})

const currentItems = computed(() => {
  const rr = currentReceipt.value
  const items = rr?.Details || rr?.details || []
  return Array.isArray(items) ? items : []
})

watch(
  () => receiptOptions.value,
  (list) => {
    if (!selectedReceiptId.value && Array.isArray(list) && list.length > 0) {
      selectedReceiptId.value = String(list[0].id)
    }
  },
  { immediate: true }
)

const openSelectedForLabeling = () => {
  if (!currentReceipt.value) return
  if (currentItems.value.length === 0) return
  openLabeling(currentItems.value[0])
}

const openLabeling = (item) => {
  if (isWarehouseCold.value) {
    selectedItem.value = item
    showColdModal.value = true
  } else {
    emit('triggerTopRightButton', 'Manage', {
      ...currentReceipt.value,
      __openItemId: item?.id ?? null,
    })
  }
}

const closeModals = () => {
  showColdModal.value = false
  selectedItem.value = null
}

const handleSaved = () => {
  const keepId = selectedReceiptId.value
  router.reload({
    only: ['receiptHeaders'],
    onFinish: () => {
      if (keepId) selectedReceiptId.value = keepId
    },
  })
}

const itemHeader = computed(() => {
  const headers = [
    { label: 'Item Code', fieldName: 'itemcode' },
    { label: 'Description', fieldName: 'description' },
    { label: 'Qty Received', fieldName: 'qtyreceived',type: 'slot', slotName: 'qtyreceived'  },
    { label: 'UOM', fieldName: 'qtyuom' },
  ]

  if (isWarehouseCold.value) {
    headers.push({ label: 'Total Weight (kg)', fieldName: 'total_unitweight', type: 'slot', slotName: 'total_unitweight' })
  }

  headers.push(
    { label: 'Batch Strategy', fieldName: 'batchfindstrategy' },
    { label: 'Lot Format', fieldName: 'lotformat' },
    { label: 'Action', fieldName: 'action', type: 'slot', slotName: 'action' },
  )

  return headers
})


</script>
