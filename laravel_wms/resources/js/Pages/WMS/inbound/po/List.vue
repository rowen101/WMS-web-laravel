
<template>
  <WmsLayout>


    <CardBox class="flex-1 p-6" has-table>
         <SectionTitleLineWithButton :icon="'mdiTruckDelivery'" title="Purchase Orders" main>
      <BaseButton
        @click="onAddNew"
        :icon="'mdiPlusBox'"
        label="New PO"
        color="contrast"
        rounded-full
        small
      />
    </SectionTitleLineWithButton>
      <CoreTable

        :table-rows="tableRows"
        :table-header="tableHeader"
        table-name="pos"
        searchable-fields="pono,supname,referenceno,documentno"
        show-filter-modal
        :is-paginated="true"
        @openLink="openLink"
         :show-page-info="false"
            :show-download-csv="false"
      >
      <template #row-action="scope">
          <span
            v-if="scope.slotProp.status === 'A' || scope.slotProp.status === 'active'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
            title="Active"
          >
            Active
          </span>
          <span
            v-else-if="scope.slotProp.status === 'C' || scope.slotProp.status === 'Closed'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
            title="Closed"
          >
            Close
          </span>
          <span
            v-else-if="scope.slotProp.status === 'O' || scope.slotProp.status === 'open'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
            title="Open"
          >
            Open
          </span>
          <span
            v-else-if="scope.slotProp.status === 'P' || scope.slotProp.status === 'pending'"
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

    <AsideDrawer
      :title="drawerTitle"
      :is-open="showDetails"
      @closeDrawer="showDetails = false"
      class="shadow-lg shadow-blue-500/50"
    >
      <div class="p-4">
        <BaseButton @click="manageRecord" color="info" label="Edit PO" class="w-full mb-3" />
        <BaseButton @click="closeDetails" color="secondary" label="Close" class="w-full" outline />
      </div>
    </AsideDrawer>
  </WmsLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import AsideDrawer from '@/Components/AsideDrawer.vue'
import BaseIcon from '@/Components/BaseIcon.vue'

const props = defineProps({
  purchaseOrders: {
    type: [Array, Object],
    default: () => [],
  },
  warehouses: {
    type: Array,
    default: () => [],
  },
  suppliers: {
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
})

const emit = defineEmits(['triggerTopRightButton'])
const showDetails = ref(false)
const selectedDetails = ref(null)

const localDetailsData = ref({
  id: 0,
  pono: '',
  supname: '',
  podate: '',
  status: '',
  warehouse_id: 0,
  supplier_id: 0,
  // Add other fields as needed
})

const drawerTitle = computed(() => 'PO Details')

const tableRows = computed(() => {
  const list = Array.isArray(props.purchaseOrders) ? props.purchaseOrders : (props.purchaseOrders?.data || [])
  return list.map((po, index) => ({
    seq_no: index + 1,
    id: po.id,
    pono: po.pono,
    supname: po.supname,
    podate: po.podate,
    poduedate: po.expecteddate,
    referenceno: po.referenceno,
    remarks: po.remarks,
    status: po.status,
    createdby: po.createdby,
    warehouse_id: po.warehouse_id,
    supplier_id: po.supplier_id,
    ...po // Spread all other properties
  }))
})

const tableHeader = [
  { label: '#', fieldName: 'seq_no' },
  { label: 'PO Number', fieldName: 'pono', type: 'link' },
  { label: 'Supplier', fieldName: 'supname' },
  { label: 'PO Date', fieldName: 'podate', type: 'date' },
  { label: 'Due Date', fieldName: 'poduedate', type: 'date' },
  { label: 'Reference No', fieldName: 'referenceno' },
  { label: 'Remarks', fieldName: 'remarks' },
  { label: 'Status', fieldName: 'status', type: 'slot' },
]

watch(
  () => selectedDetails.value,
  (val) => {
    if (val) {
      localDetailsData.value = { ...localDetailsData.value, ...val }
    } else {
      localDetailsData.value = {
        id: 0,
        pono: '',
        supname: '',
        podate: '',
        status: '',
        warehouse_id: 0,
        supplier_id: 0,
      }
    }
  }
)

const onAddNew = () => {
  emit('triggerTopRightButton', 'Add')
}

const openLink = (row) => {
 emit('triggerTopRightButton', 'Manage', row)
}

const closeDetails = () => {
  showDetails.value = false
  selectedDetails.value = null
}


</script>
