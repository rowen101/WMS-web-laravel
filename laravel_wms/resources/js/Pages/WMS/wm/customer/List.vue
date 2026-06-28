<template>
  <WmsLayout>



        <CardBox class="flex-1 p-6" has-table>
               <SectionTitleLineWithButton :icon="'mdiAccount'" title="Customers" main>
          <BaseButton @click="onAddNew" :icon="'mdiFileDocumentPlus'" label="Add Customer" color="contrast" rounded-full small />
        </SectionTitleLineWithButton>
          <CoreTable
                     :table-rows="tableRows"
                     :table-header="tableHeader"
                     table-name="customers"
                     searchable-fields="cuscode,cusname,leadtime,stockfreshness,status"
                     :is-paginated="true"
                     show-filter-modal
                     @openLink="openLink"
                      :show-page-info="false"
                         :show-download-csv="false"
                     >
                     <template #row-action="scope">
          <span
            v-if="scope.slotProp.isactive === 'A' || scope.slotProp.isactive === 'active'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
            title="Active"
          >
            Active
          </span>
          <span
            v-else-if="scope.slotProp.isactive === 'I' || scope.slotProp.isactive === 'inactive'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
            title="Inactive"
          >
            Inactive
          </span>
          <span
            v-else-if="scope.slotProp.isactive === 'C' || scope.slotProp.isactive === 'closed'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
            title="Closed"
          >
            Close
          </span>
          <span
            v-else-if="scope.slotProp.isactive === 'O' || scope.slotProp.isactive === 'open'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
            title="Open"
          >
            Open
          </span>
          <span
            v-else-if="scope.slotProp.isactive === 'P' || scope.slotProp.isactive === 'pending'"
            class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200"
            title="Pending"
          >
            Pending
          </span>
          <span
            v-else
            class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
            :title="scope.slotProp.isactive || 'Unknown'"
          >
            {{ scope.slotProp.isactive || 'Unknown' }}
          </span>
        </template>
                    </CoreTable>

        </CardBox>


    <!-- Right slide panel -->
    <AsideDrawer :title="drawerTitle" :is-open="showDetails" @closeDrawer="showDetails = false" class="shadow-lg shadow-blue-500/50">
      <!-- Moved Details.vue content here -->
      <div class="space-y-6">
        <!-- Basic Information Section -->
        <div>
          <div class="grid gap-4">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Customer Code</label>
              <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ form.cuscode }}</p>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Customer Name</label>
              <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ form.cusname }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Lead Time</label>
                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ form.leadtime }}</p>
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Stock Freshness</label>
                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ form.stockfreshness }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Status Section -->
        <div>
          <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4 border-b pb-2">Status</h3>
          <div>
            <VaBadge
              :color="form.status === 'A' ? 'success' : 'danger'"
              :text="form.status === 'A' ? 'Active' : 'Inactive'"
            />
          </div>
        </div>

        <!-- Actions -->
        <div class="pt-4 flex flex-col gap-3">
          <BaseButton @click="manageRecord" color="info" label="Manage Customer" class="w-full" />
          <BaseButton @click="closeDetails" color="secondary" label="Close" class="w-full" outline />
        </div>
      </div>
    </AsideDrawer>
  </WmsLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import AsideDrawer from '@/Components/AsideDrawer.vue'
import { VaBadge } from 'vuestic-ui'
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
  masterlist: {
    type: [Array, Object],
    default: () => [],
  },
})

const emit = defineEmits(['triggerTopRightButton'])
const page = usePage()
const showDetails = ref(false)
const selectedDetails = ref(null)

const form = useForm({
  _token: page.props.csrf_token,
  id: 0,
  warehouse_id: page.props.auth?.warehouse?.id,
  cuscode: '',
  cusname: '',
  leadtime: 0,
  stockfreshness: 0,
  status: 'A',
})

const drawerTitle = computed(() =>
  (selectedDetails.value && selectedDetails.value.id === 0) ? 'Manage Customer' : 'Manage Customer'
)
const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === 1 || s === "ACTIVE") return "A";
    if (s === false || s === 0 || s === 0 || s === "INACTIVE") return "I";
    return s;
};
const tableRows = computed(() => {
  const list = Array.isArray(props.masterlist) ? props.masterlist : (props.masterlist?.data || [])
  return list.map((c) => ({
    id: c.id,
    cuscode: c.cuscode,
    cusname: c.cusname,
    leadtime: c.leadtime,
    stockfreshness: c.stockfreshness,
    status: c.status,
    isactive: normalizeStatus(c?.isactive ?? c?.status),
    createdby: c.createdby,
    created_at: c.created_at,
  }))
})

const tableHeader = [
  { label: 'Code', fieldName: 'cuscode', type: 'link' },
  { label: 'Name', fieldName: 'cusname' },
  { label: 'Lead Time', fieldName: 'leadtime' },
  { label: 'Freshness', fieldName: 'stockfreshness' },
  { label: 'Status', fieldName: 'status', type: 'slot' },
  { label: 'Created By', fieldName: 'createdby' },
  { label: 'Created Date', fieldName: 'created_at', type: 'date' },
]

// Watch for changes in selectedDetails to update form
watch(
  () => selectedDetails.value,
  (val) => {
    if (val) {
      form.id = val.id
      form.cuscode = val.cuscode
      form.cusname = val.cusname
      form.leadtime = val.leadtime
      form.stockfreshness = val.stockfreshness
      form.status = val.status
    } else {
      // Reset to default when closing
      form.reset()
      form.warehouse_id = page.props.auth?.warehouse?.id
    }
  }
)

const onAddNew = () => {
  emit('triggerTopRightButton', 'Add')
}

const openLink = (row) => {
  selectedDetails.value = row
  showDetails.value = true
}

const onUpdateCustomer = () => {
  showDetails.value = false
  selectedDetails.value = null
}

// Functions from Details.vue
const closeDetails = () => {
  showDetails.value = false
  selectedDetails.value = null
}

const manageRecord = () => {
  emit('triggerTopRightButton', 'Manage', form)
}
</script>

<style scoped>
.menu-list-container {
  position: relative;
  display: flex;
  height: 100vh;
}

.main-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding-right: 1rem;
  overflow-y: auto;
}

.slide-panel {
  position: fixed;
  top: 0;
  right: 0;
  height: 100vh;
  z-index: 1000;
  overflow-y: auto;
  box-shadow: -2px 0 8px rgba(0, 0, 0, 0.1);
}
</style>
