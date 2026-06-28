<template>
  <WmsLayout>


    <CardBox class="flex-1 p-6" has-table>

         <SectionTitleLineWithButton :icon="'mdiTruckDelivery'" title="Stock Transfer Picklists" main
      />
      <CoreTable
      v-if="tableRows.length > 0"
      :table-rows="tableRows"
      :table-header="tableHeader"
      table-name="picklists"
      searchable-fields="id,movementcode,picklisttype,primaryassignee"
      :is-paginated="true"
      @openLink="openLink"
       :show-page-info="false"
            :show-download-csv="false"
    >
    <template #printing="{ slotProp }">
      <BaseButton
        @click="printPicklist(slotProp)"
        :icon="!slotProp.item_count || slotProp.item_count <= 0 ? 'mdiPrinterOffOutline' : 'mdiPrinterOutline'"
        label="Print"
        :color="!slotProp.item_count || slotProp.item_count <= 0 ? 'danger' : 'info'"
        rounded-full
        small
        :loading="printingRowId === slotProp.id"
        :disabled="!slotProp.item_count || slotProp.item_count <= 0 || printingRowId === slotProp.id"
      />
      </template>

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
            v-else
            class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
            :title="scope.slotProp.status || 'Unknown'"
          >
            {{ scope.slotProp.status || 'Unknown' }}
          </span>
        </template>
      </CoreTable>
      <div v-else class="text-gray-500 text-center py-8">
        <p class="mb-4">
              <BaseIcon :path="'mdiDatabase'" class="opacity-60" w="w-12" h="h-12" :size="48" /><br>
          Click below to create your first stock transfer picklist.
        </p>
        <BaseButton
          @click="onAddNew"
          :icon="'mdiPlusBox'"
          label="New Stock Transfer Picklist"
          color="info"
          rounded-full
          small
        />
      </div>
    </CardBox>


  </WmsLayout>
  <iframe ref="printFrame" id="printFrame" style="position:fixed; left:-10000px; top:0; width:1000px; height:1000px; border:none;"></iframe>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import AsideDrawer from '@/Components/AsideDrawer.vue'
import BaseIcon from '@/Components/BaseIcon.vue'

const props = defineProps({
  picklistHeaders: {
    type: [Array, Object],
    default: () => [],
  },
  movementItems: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits(['triggerTopRightButton'])
const showDetails = ref(false)
const selectedDetails = ref(null)
const printFrame = ref(null)
const printingRowId = ref(null)

function handlePrintFrameLoad() {
  printingRowId.value = null
}

onMounted(() => {
  const iframe = printFrame.value || document.getElementById('printFrame')
  if (iframe) {
    iframe.addEventListener('load', handlePrintFrameLoad)
  }
})

onBeforeUnmount(() => {
  const iframe = printFrame.value || document.getElementById('printFrame')
  if (iframe) {
    iframe.removeEventListener('load', handlePrintFrameLoad)
  }
})

const localDetailsData = ref({
  id: 0,
  receiptno: '',
  supname: '',
  receiptdate: '',
  status: '',
  warehouse_id: 0,
  supplier_id: 0,
  // Add other fields as needed
})

const drawerTitle = computed(() => 'Receipt Details')

const tableRows = computed(() => {
  const list = Array.isArray(props.picklistHeaders) ? props.picklistHeaders : (props.picklistHeaders?.data || [])
  return list.map((receiptHeader) => ({
    id: receiptHeader.id,
    movementcode: receiptHeader.movementcode,
    picklisttype: receiptHeader.picklisttype,
    printcount: receiptHeader.printcount,
    printnotes: receiptHeader.printnotes,
    primaryassignee: receiptHeader.primaryassignee,
    secondaryassignee: receiptHeader.secondaryassignee,
    status: receiptHeader.status,
    createdby: receiptHeader.createdby,
    createdate: receiptHeader.createdate,
    ...receiptHeader // Spread all other properties
  }))
})

const tableHeader = [
  { label: 'Picklist ID', fieldName: 'id', type: 'link' },
  { label: 'Print', fieldName: 'print', type: 'slot', slotName:'printing' },
  { label: 'Movement Code', fieldName: 'movementcode' },
  { label: 'Picklist Type', fieldName: 'picklisttype' },
  { label: 'Print Count', fieldName: 'printcount' },
  { label: 'Primary Assignee', fieldName: 'primaryassignee' },
  { label: 'Status', fieldName: 'status', type: 'slot' },
  { label: 'Created By', fieldName: 'createdby' },
  { label: 'Created Date', fieldName: 'created_at', type: 'date' },
]

watch(
  () => selectedDetails.value,
  (val) => {
    if (val) {
      localDetailsData.value = { ...localDetailsData.value, ...val }
    } else {
      localDetailsData.value = {
        id: 0,
        receiptno: '',
        supname: '',
        receiptdate: '',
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

const printPicklist = (row) => {
    if (!row.id) return;
    printingRowId.value = row.id
    const url = route("wms.storage.stock-transfer.picklist.print", { id: row.id });

    const iframe = printFrame.value || document.getElementById('printFrame');

    if (iframe) {
        iframe.src = url;
    } else {
        printingRowId.value = null
        console.error("Print iframe not found");
    }
};

const openLink = (row) => {
 emit('triggerTopRightButton', 'Manage', row)
}




</script>
