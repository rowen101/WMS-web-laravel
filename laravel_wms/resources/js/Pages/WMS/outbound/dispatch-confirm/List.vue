<!-- confirm.vue - Dispatch Confirmation -->
<template>
  <WmsLayout>
    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiCheckCircle'" title="Dispatch Confirmation" main>

      </SectionTitleLineWithButton>

      <div class="mb-4 p-3 bg-blue-50 rounded-lg">
        <p class="text-sm text-blue-800">
          <i class="mdi mdi-information-outline mr-2"></i>
          Confirm dispatches to change status from Open (O) to Confirmed (C). Confirmed dispatches will appear in reports.
        </p>
      </div>

      <CoreTable
        v-if="pendingDispatches.length > 0"
        :table-rows="pendingDispatches"
        :table-header="tableHeader"
        table-name="pending-dispatches"
        :is-paginated="true"
        show-filter-modal
      >
        <template #row-action="scope">
          <BaseButton
            @click="confirmDispatch(scope.slotProp)"
            :icon="'mdiCheckCircle'"
            label="Confirm"
            color="success"
            rounded-full
            small
            :loading="confirmingId === scope.slotProp.id"
          />
        </template>

        <template #status-slot="scope">
          <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
            Open
          </span>
        </template>
      </CoreTable>

      <div v-else class="text-gray-500 text-center py-8">
        <p class="mb-4">
          No pending dispatches requiring confirmation.
        </p>
        <BaseButton
          @click="refreshData"
          :icon="'mdiRefresh'"
          label="Refresh"
          color="info"
          rounded-full
          small
        />
      </div>
    </CardBox>

    <!-- Success/Error Toast -->
    <div v-if="toastMessage" :class="toastType === 'success' ? 'bg-green-500' : 'bg-red-500'" class="fixed bottom-4 right-4 text-white px-4 py-2 rounded-lg shadow-lg z-50">
      {{ toastMessage }}
    </div>
  </WmsLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButton from '@/Components/BaseButton.vue'
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'

const props = defineProps({
  dispatches: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['confirm'])

// State
const confirmingId = ref(null)
const toastMessage = ref('')
const toastType = ref('success')
let toastTimeout = null

const tableHeader = [
  { label: 'Dispatch No', fieldName: 'dispatchno', type: 'link' },
  { label: 'Dispatch Date', fieldName: 'dispatchdate', type: 'date' },
  { label: 'Driver', fieldName: 'driver' },
  { label: 'Plate No', fieldName: 'plateno' },
  { label: 'Trucker', fieldName: 'truckercode' },
  { label: 'Waybill No', fieldName: 'waybillno' },
  { label: 'Status', fieldName: 'status', type: 'slot', slotName: 'status-slot' },
  { label: 'Action', fieldName: 'action', type: 'slot' },
]

const pendingDispatches = computed(() => {
  const list = props.dispatches || []
  return list.filter(d => d.status === 'O' || d.status === 'active' || d.status === 'Open')
})

const showToast = (message, type = 'success') => {
  if (toastTimeout) clearTimeout(toastTimeout)
  toastMessage.value = message
  toastType.value = type
  toastTimeout = setTimeout(() => {
    toastMessage.value = ''
  }, 3000)
}

const confirmDispatch = async (dispatch) => {
  confirmingId.value = dispatch.id

  try {
    const response = await fetch(`/wms/outbound/dispatch-plan/${dispatch.id}/confirm`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      },
      body: JSON.stringify({ status: 'C' })
    })

    const data = await response.json()

    if (response.ok) {
      showToast(`Dispatch ${dispatch.dispatchno} confirmed successfully`, 'success')
      emit('confirm', dispatch.id)
      refreshData()
    } else {
      showToast(data.message || 'Failed to confirm dispatch', 'error')
    }
  } catch (error) {
    console.error('Error confirming dispatch:', error)
    showToast('Network error. Please try again.', 'error')
  } finally {
    confirmingId.value = null
  }
}

const refreshData = () => {
  router.reload({ only: ['dispatchHeaders'] })
}

onMounted(() => {
  // Initial load
})
</script>
