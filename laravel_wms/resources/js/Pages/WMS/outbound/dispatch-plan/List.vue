<!-- List.vue - Dispatch Plan List -->
<template>
  <WmsLayout>
    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiTruckDelivery'" title="Dispatch Plans" main>
        <div class="flex gap-2">
          <BaseButton
            @click="onAddNew"
            :icon="'mdiPlusBox'"
            label="New Dispatch Plan"
            color="contrast"
            rounded-full
            small
          />
          <BaseButton
            @click="onRefresh"
            :icon="'mdiRefresh'"
            label="Refresh"
            color="info"
            rounded-full
            small
            outline
          />
        </div>
      </SectionTitleLineWithButton>

      <CoreTable
        :table-rows="tableRows"
        :table-header="tableHeader"
        table-name="dispatch-plans"
        searchable-fields="dispatchno,waybillno,driver,plateno"
        :is-paginated="true"
        show-filter-modal
        @openLink="openLink"
        @rowClick="onRowClick"
        :show-download-csv="false"
        :show-total="false"
        :show-page-info="false"
        :is-row-focus-select="true"
        row-focus-select-identifier="id"
      >
        <template #row-action="scope">
          <span
            v-if="scope.slotProp.status === 'O' || scope.slotProp.status === 'active'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
            title="Open"
          >
            Open
          </span>
          <span
            v-else-if="scope.slotProp.status === 'C' || scope.slotProp.status === 'Closed'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200"
            title="Closed"
          >
            Closed
          </span>
          <span
            v-else-if="scope.slotProp.status === 'P' || scope.slotProp.status === 'Pending'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200"
            title="Pending"
          >
            Pending
          </span>
          <span
            v-else
            class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
            :title="scope.slotProp.status || 'Unknown'"
          >
            {{ scope.slotProp.status || 'Unknown' }}
          </span>
        </template>
      </CoreTable>
    </CardBox>

    <!-- Planned Details Section -->
    <CardBox class="flex-1 p-6 mt-4" has-table>
      <SectionTitleLineWithButton :icon="'mdiFormatListBulleted'" title="Planned Details">
        <template #title-right>
          <div v-if="selectedDispatchNo" class="text-sm text-gray-500">
            Dispatch #: {{ selectedDispatchNo }}
          </div>
        </template>
      </SectionTitleLineWithButton>

      <div class="overflow-x-auto">
        <table class="min-w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
          <thead>
            <tr class="bg-gray-100 dark:bg-gray-700">
              <th class="px-4 py-2 text-left">Item Code</th>
              <th class="px-4 py-2 text-left">Description</th>
              <th class="px-4 py-2 text-right">Qty Served</th>
              <th class="px-4 py-2 text-left">UOM</th>
              <th class="px-4 py-2 text-right">Total Weight (kg)</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="selectedPlanDetails.length === 0">
              <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                Select a dispatch plan to view details
              </td>
            </tr>
            <tr v-for="(item, idx) in selectedPlanDetails" :key="idx" class="border-t border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50">
              <td class="px-4 py-2">{{ item.itemcode || '-' }}</td>
              <td class="px-4 py-2">{{ item.description || '-' }}</td>
              <td class="px-4 py-2 text-right">{{ formatNumber(item.qtyserved) }}</td>
              <td class="px-4 py-2">{{ item.qtyuom || '-' }}</td>
              <td class="px-4 py-2 text-right font-medium">
                {{ formatNumber((item.qtyserved || 0) * (item.unitweight || 0)) }}
              </td>
            </tr>
          </tbody>
          <tfoot v-if="selectedPlanDetails.length > 0" class="bg-gray-50 dark:bg-gray-700 font-semibold">
            <tr class="border-t border-gray-200 dark:border-gray-600">
              <td colspan="2" class="px-4 py-2 text-right">Totals:</td>
              <td class="px-4 py-2 text-right">{{ formatTotalServedQty }}</td>
              <td colspan="1"></td>
              <td class="px-4 py-2 text-right text-blue-600 dark:text-blue-400">{{ formatTotalWeight }} kg</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </CardBox>
  </WmsLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import { core } from '@/core'

const props = defineProps({
  dispatches: {
    type: [Array, Object],
    default: () => [],
  },
  warehouses: {
    type: Array,
    default: () => [],
  },
  currentWarehouse: {
    type: [String, Number],
    default: null,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  issuanceHeaders: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['triggerTopRightButton'])

// State
const selectedPlanDetails = ref([])
const selectedDispatchId = ref(null)
const selectedDispatchNo = ref('')

// Table configuration
const tableRows = computed(() => {
  const list = Array.isArray(props.dispatches) ? props.dispatches : (props.dispatches?.data || [])
  return list.map((dispatch) => {
    const details = dispatch.Details || dispatch.dispatchDetails || []
    return {
      ...dispatch,
      id: dispatch.id,
      dispatchno: dispatch.dispatchno,
      dispatchdate: dispatch.dispatchdate,
      waybillno: dispatch.waybillno,
      waybilldate: dispatch.waybilldate,
      truckercode: dispatch.truckercode,
      trucktype: dispatch.trucktype,
      driver: dispatch.driver,
      plateno: dispatch.plateno,
      shipmode: dispatch.shipmode,
      deliverydate: dispatch.deliverydate,
      departuredate: dispatch.departuredate,
      route: dispatch.route,
      volume: dispatch.volume,
      weight: dispatch.weight,
      documentno: dispatch.documentno,
      amount: dispatch.amount,
      remarks: dispatch.remarks,
      status: dispatch.status,
      created_by: dispatch.created_by,
      created_at: dispatch.created_at,
      Details: details
    }
  })
})

const tableHeader = [
  { label: 'Dispatch No', fieldName: 'dispatchno', type: 'link' },
  { label: 'Issuance No', fieldName: 'issuanceno' },
  { label: 'Dispatch Date', fieldName: 'dispatchdate', type: 'date' },
  { label: 'Driver', fieldName: 'driver' },
  { label: 'Plate No', fieldName: 'plateno' },
  { label: 'Trucker', fieldName: 'truckercode' },
  { label: 'Truck Type', fieldName: 'trucktype' },
  { label: 'Status', fieldName: 'status', type: 'slot' },
  { label: 'Created By', fieldName: 'created_by' },
  { label: 'Created Date', fieldName: 'created_at', type: 'date' },
]

// Computed properties for summary
const formatTotalServedQty = computed(() => {
  const total = selectedPlanDetails.value.reduce((sum, item) => sum + (Number(item.qtyserved || 0) || 0), 0)
  return formatNumber(total)
})

const formatTotalWeight = computed(() => {
  const total = selectedPlanDetails.value.reduce((sum, item) => {
    const qty = Number(item.qtyserved || 0)
    const weight = Number(item.unitweight || 0)
    return sum + (qty * weight)
  }, 0)
  return formatNumber(total)
})

// Methods
const formatNumber = (value) => {
  if (value === null || value === undefined) return '0'
  return Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatDate = (date) => {
  if (!date) return '-'
  return core.formatDateForDisplay(date)
}

const onRefresh = () => {
  router.reload({ only: ['dispatches'] })
}

const onAddNew = () => {
  emit('triggerTopRightButton', 'Add')
}

const openLink = (row) => {
  emit('triggerTopRightButton', 'Manage', row)
}

// Handle row click - extract details from existing data
const onRowClick = (dispatchId) => {
  // Find the selected dispatch from the props
  const list = Array.isArray(props.dispatches) ? props.dispatches : (props.dispatches?.data || [])
  const selectedDispatch = list.find(d => d.id === dispatchId || d.id === parseInt(dispatchId))

  if (selectedDispatch) {
    selectedDispatchId.value = selectedDispatch.id
    selectedDispatchNo.value = selectedDispatch.dispatchno

    // Get details from the dispatch object with fallback options
    // Try Details first (from controller mapping), then dispatchDetails (from relation)
    const details = selectedDispatch.Details || selectedDispatch.dispatchDetails || []
    selectedPlanDetails.value = Array.isArray(details) ? details : []

    // Debug log to verify data
    console.log(`Showing ${selectedPlanDetails.value.length} items for dispatch: ${selectedDispatch.dispatchno}`, selectedDispatch)
  }
}
</script>
