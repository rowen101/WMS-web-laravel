
<template>
  <WmsLayout>


    <CardBox class="flex-1 p-6" has-table>
        <SectionTitleLineWithButton :icon="'mdiTruckDelivery'" title="Issuance Ship-out Confirm" main>

    </SectionTitleLineWithButton>
      <CoreTable

        :table-rows="tableRows"
        :table-header="tableHeader"
        table-name="issuance-requests"
        searchable-fields="issuanceno,cusname,referenceno,documentno"
        :is-paginated="true"
        show-filter-modal
        @openLink="openLink"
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
            Close
          </span>
          <span
            v-else-if="scope.slotProp.status === 'P' || scope.slotProp.status === 'open'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200"
            title="Park"
          >
            Processing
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
        <BaseButton @click="manageRecord" color="info" label="Edit Receipt" class="w-full mb-3" />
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
  issuances: {
    type: [Array, Object],
    default: () => [],
  },
  warehouses: {
    type: Array,
    default: () => [],
  },
  customers: {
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
  issuanceno: '',
  cusname: '',
  transdate: '',
  duedate: '',
  documentno: '',
  status: '',
  createdby: '',
  warehouse_id: 0,
  customer_id: 0,
  // Add other fields as needed
})

const drawerTitle = computed(() => 'Issuance Request Details')

const tableRows = computed(() => {
  const list = Array.isArray(props.issuances) ? props.issuances : (props.issuances?.data || [])
  return list.map((issuance) => ({
    id: issuance.id,
    issuanceno: issuance.issuanceno,
    cusname: issuance.cusname,
    transdate: issuance.transdate,
    duedate: issuance.duedate,
    documentno: issuance.documentno,
    status: issuance.status,
    createdby: issuance.createdby,
    warehouse_id: issuance.warehouse_id,
    customer_id: issuance.customer_id,
    ...issuance
  }))
})

const tableHeader = [
  { label: 'Issuanceno', fieldName: 'issuanceno', type: 'link' },
  { label: 'Customer', fieldName: 'cusname' },
  { label: 'Transaction Date', fieldName: 'transdate', type: 'date' },
  { label: 'Due Date', fieldName: 'duedate', type: 'date' },
  { label: 'Document No', fieldName: 'documentno' },
  { label: 'Status', fieldName: 'status', type: 'slot' },
  { label: 'Created By', fieldName: 'createdby' },
  { label: 'Created Date', fieldName: 'createdate', type: 'date' },
]

watch(
  () => selectedDetails.value,
  (val) => {
    if (val) {
      localDetailsData.value = { ...localDetailsData.value, ...val }
    } else {
      localDetailsData.value = {
        id: 0,
        issuanceno: '',
        cusname: '',
        transdate: '',
        duedate: '',
        documentno: '',
        status: '',
        createdby: '',
        warehouse_id: 0,
        customer_id: 0,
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
