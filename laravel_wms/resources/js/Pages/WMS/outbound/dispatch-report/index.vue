<template>
  <WmsLayout>
    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiPrinter'" title="Dispatch Report" main>
        <div class="flex gap-2">
          <BaseButton
            @click="printSelected"
            :icon="'mdiPrinter'"
            label="Print Selected"
            color="contrast"
            rounded-full
            small
            :disabled="!hasSelectedDispatches"
          />
        </div>
      </SectionTitleLineWithButton>

      <CoreTable
        v-if="tableRows.length > 0"
        :key="tableRows.length"
        :table-rows="tableRows"
        :table-header="tableHeader"
        table-name="dispatch-report"
        :is-paginated="true"
        :rows-per-page="10"
        :show-total-row="false"
        :show-download-csv="false"
        :show-page-info="false"
        :show-total="false"
        csv-filename="dispatch-report"
        class="rounded-xl overflow-hidden"
      >
        <!-- Custom checkbox column - Now using consistent slot pattern -->
        <template #checkbox="{ slotProp }">
          <Checkbox
            v-model="slotProp.checked"
            @change="handleCheckboxChange(slotProp)"
          />
        </template>

        <!-- Custom status column with badge -->
        <template #status="{ row }">
          <span v-if="row" :class="getStatusClass(row.status)" class="px-2 py-1 rounded-full text-xs font-semibold">
            {{ getStatusText(row.status) }}
          </span>
          <span v-else>-</span>
        </template>

        <!-- Custom action buttons -->
        <template #actions="{ row }">
          <div v-if="row" class="flex gap-2" @click.stop>
            <button
              @click="viewDispatch(row)"
              class="text-blue-600 hover:text-blue-800"
              title="View Details"
            >
              <i class="fas fa-eye"></i>
            </button>
            <button
              @click="printSingle(row)"
              class="text-gray-600 hover:text-gray-800"
              title="Print"
            >
              <i class="fas fa-print"></i>
            </button>
          </div>
        </template>
      </CoreTable>

      <div v-else class="text-center py-8 text-gray-500">
        No open dispatches found
      </div>
    </CardBox>

    <!-- Hidden iframe for printing -->
    <iframe ref="printFrame" id="printFrame" style="position:fixed; left:-10000px; top:0; width:1000px; height:1000px; border:none;"></iframe>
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
import Checkbox from '@/Components/Checkbox.vue'
import service from "@/Components/Toast/service";

const props = defineProps({
  dispatches: {
    type: Array,
    default: () => [],
  },
  appSettings: {
    type: Object,
    default: () => [],
  }
})

// State - Using Set() like the Putaway component
const checkedRows = ref(new Set())
const printFrame = ref(null)
const printing = ref(false)

// Table configuration - Updated checkbox column
const tableHeader = [
  { label: "", fieldName: "checkbox", type: "slot", slotName: "checkbox", sortable: false },
  { label: "Dispatch No", fieldName: "dispatchno", sortable: true, width: "120px" },
  { label: "Dispatch Date", fieldName: "dispatchdate", type: "date", sortable: true, width: "100px" },
  { label: "Driver", fieldName: "driver", sortable: true, width: "120px" },
  { label: "Plate No", fieldName: "plateno", sortable: true, width: "100px" },
  { label: "Trucker", fieldName: "truckercode", sortable: true, width: "120px" },
  { label: "Waybill No", fieldName: "waybillno", sortable: true, width: "120px" },
  { label: "Weight (kg)", fieldName: "weight", type: "number", sortable: true, class: "text-right", width: "100px" },
  { label: "Volume (m³)", fieldName: "volume", type: "number", sortable: true, class: "text-right", width: "100px" },
  { label: "Status", fieldName: "status", type: "slot", slotName: "status", sortable: true, width: "100px" },
  { label: "Remarks", fieldName: "remarks", sortable: true, width: "150px" },
]

// Computed property for hasSelectedDispatches - Using Set size like Putaway
const hasSelectedDispatches = computed(() => {
  return checkedRows.value.size > 0
})

// Format data for CoreTable - Now using Set for checked state
const tableRows = computed(() => {
  const rows = Array.isArray(props.dispatches)
    ? props.dispatches
    : props.dispatches?.data ?? []

  return rows.map((dispatch) => ({
    ...dispatch,
    id: dispatch.id,
    dispatchno: dispatch.dispatchno || '-',
    dispatchdate: dispatch.dispatchdate || null,
    driver: dispatch.driver || '-',
    plateno: dispatch.plateno || '-',
    truckercode: dispatch.truckercode || '-',
    waybillno: dispatch.waybillno || '-',
    weight: dispatch.weight || 0,
    volume: dispatch.volume || 0,
    status: dispatch.status || 'O',
    remarks: dispatch.remarks || '-',
    original_data: dispatch,
    checked: checkedRows.value.has(dispatch.id) // Initialize checked state from Set
  }))
})

// Selected dispatches based on checked rows
const selectedDispatches = computed(() => {
  if (!tableRows.value.length) return []
  return tableRows.value.filter(d => d && checkedRows.value.has(d.id))
})

// Handle checkbox change - Using Set methods like Putaway component
const handleCheckboxChange = (row) => {
  if (!row || !row.id) return

  if (row.checked) {
    checkedRows.value.add(row.id)
  } else {
    checkedRows.value.delete(row.id)
  }
}

// Methods
const formatNumber = (value) => {
  if (value === null || value === undefined) return '0'
  return Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatDate = (date) => {
  if (!date) return '-'
  try {
    return new Date(date).toLocaleDateString()
  } catch (e) {
    return '-'
  }
}

const getStatusClass = (status) => {
  const statusMap = {
    'O': 'bg-green-100 text-green-800',
    'active': 'bg-green-100 text-green-800',
    'Open': 'bg-green-100 text-green-800',
    'C': 'bg-gray-100 text-gray-800',
    'Closed': 'bg-gray-100 text-gray-800',
    'CANCELLED': 'bg-red-100 text-red-800',
    'P': 'bg-yellow-100 text-yellow-800',
    'Processing': 'bg-yellow-100 text-yellow-800'
  }
  return statusMap[status] || 'bg-gray-100 text-gray-800'
}

const getStatusText = (status) => {
  const statusMap = {
    'O': 'Open',
    'active': 'Open',
    'Open': 'Open',
    'C': 'Closed',
    'Closed': 'Closed',
    'CANCELLED': 'Cancelled',
    'P': 'Processing',
    'Processing': 'Processing'
  }
  return statusMap[status] || status
}

const viewDispatch = (row) => {
  if (!row || !row.id) return
  router.visit(`/wms/outbound/dispatch-plan/${row.id}`)
}

const printSingle = (row) => {
  if (!row || !row.original_data) return
  printSelectedDispatches([row.original_data])
}

const printSelected = async () => {
  if (checkedRows.value.size === 0) {
    service().warning("Please select at least one dispatch to print")
    return
  }

  printSelectedDispatches(selectedDispatches.value)
}

const printSelectedDispatches = (dispatches) => {
  if (!dispatches || !dispatches.length) {
    service().warning('No dispatches to print.')
    return
  }

  printing.value = true

  // Build print HTML
  const printContent = generatePrintHTML(dispatches)
  const iframe = printFrame.value

  if (!iframe) {
    console.error('Print iframe not found')
    printing.value = false
    service().error('Unable to print. Please try again.')
    return
  }

  const doc = iframe.contentWindow.document

  doc.open()
  doc.write(printContent)
  doc.close()

  iframe.contentWindow.onload = () => {
    try {
      iframe.contentWindow.print()
      service().success(`Printing ${dispatches.length} dispatch(es)...`)
    } catch (e) {
      console.error('Print error:', e)
      service().error('Error printing. Please try again.')
    } finally {
      printing.value = false
    }
  }
}

const generatePrintHTML = (dispatches) => {
  const today = new Date().toLocaleString()
  const appName = props.appSettings?.appname || '3G LOGISTICS AND COLD STORAGE INC.'
  const appAddress = props.appSettings?.address || 'Hernan Cortes Extension, Banilad, Mandaue City'
  const appWarehouse = props.appSettings?.warehouse || 'Main Warehouse'
  const appPhone = props.appSettings?.phone || ''

  let html = `<!DOCTYPE html>
  <html>
  <head>
    <title>3G Logistics - Dispatch Report</title>
    <meta charset="UTF-8">
    <style>
      * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
      }
      body {
        font-family: 'Courier New', monospace;
        padding: 20px;
        background: white;
      }
      .company-header {
        text-align: center;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #000;
      }
      .company-header h1 {
        font-size: 20px;
        margin: 0;
      }
      .company-header h2 {
        font-size: 16px;
        margin: 5px 0;
      }
      .company-header p {
        font-size: 12px;
        margin: 2px 0;
      }
      .dispatch-box {
        border: 1px solid #000;
        padding: 15px;
        margin-bottom: 30px;
        page-break-after: always;
      }
      .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 11px;
      }
      .info-label {
        font-weight: bold;
        min-width: 120px;
      }
      table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
        font-size: 10px;
      }
      th, td {
        border: 1px solid black;
        padding: 6px;
        text-align: left;
        vertical-align: top;
      }
      th {
        background-color: #f2f2f2;
        font-weight: bold;
      }
      .text-right {
        text-align: right;
      }
      .signature-section {
        margin-top: 30px;
        display: flex;
        justify-content: space-between;
        font-size: 10px;
      }
      .signature-section div {
        flex: 1;
      }
      .footer-note {
        margin-top: 20px;
        font-size: 9px;
        text-align: center;
        border-top: 1px dashed #ccc;
        padding-top: 10px;
      }
      @media print {
        body {
          padding: 0;
          margin: 0;
        }
        .dispatch-box {
          page-break-after: always;
        }
      }
    </style>
  </head>
  <body>`

  dispatches.forEach(dispatch => {
    if (!dispatch) return

    const items = dispatch.Details || []
    const totalWeight = items.reduce((sum, item) => sum + (parseFloat(item.qtyserved) || 0) * (parseFloat(item.unitweight) || 0), 0)
    const totalQty = items.reduce((sum, item) => sum + (parseFloat(item.qtyserved) || 0), 0)

    html += `
    <div class="dispatch-box">
      <div class="company-header">
        <h1>${appName.toUpperCase()}</h1>
        <p>${appAddress}</p>
        ${appPhone ? `<p>Tel: ${appPhone}</p>` : ''}
        <h2>DISPATCHING FORM</h2>
      </div>

      <div class="info-row">
        <span><span class="info-label">DISPATCH SERIES:</span> ${dispatch.dispatchno || '-'}</span>
        <span><span class="info-label">DISPATCHING NO.:</span> ${dispatch.dispatchno || '-'}</span>
      </div>
      <div class="info-row">
        <span><span class="info-label">CUSTOMER:</span> ${dispatch.customer_name || 'Walk-in Customer'}</span>
        <span><span class="info-label">TEL. NO.:</span> ${dispatch.phone || '-'}</span>
      </div>
      <div class="info-row">
        <span><span class="info-label">DRIVER:</span> ${dispatch.driver || '-'}</span>
        <span><span class="info-label">VEHICLE:</span> ${dispatch.trucktype || '-'}</span>
      </div>
      <div class="info-row">
        <span><span class="info-label">DELIVERY DATE & TIME:</span> ${formatDate(dispatch.deliverydate) || formatDate(dispatch.dispatchdate)}</span>
        <span><span class="info-label">PLATE NO.:</span> ${dispatch.plateno || '-'}</span>
      </div>
      <div class="info-row">
        <span><span class="info-label">WAYBILL NO.:</span> ${dispatch.waybillno || '-'}</span>
        <span><span class="info-label">REMARKS:</span> ${dispatch.remarks || '-'}</span>
      </div>

      <table>
        <thead>
          <tr>
            <th>ITEM CODE</th>
            <th>DESCRIPTION</th>
            <th class="text-right">QTY</th>
            <th>UNIT</th>
            <th class="text-right">TOTAL WEIGHT</th>
          </tr>
        </thead>
        <tbody>`

    if (items.length === 0) {
      html += `<tr><td colspan="5" class="text-center">No items found</td></tr>`
    } else {
      items.forEach(item => {
        if (!item) return
        html += `
          <tr>
            <td>${item.item_code || item.itemmaster_id || '-'}</td>
            <td>${item.description || '-'}</td>
            <td class="text-right">${formatNumber(item.qtyserved)}</td>
            <td>${item.qtyuom || 'KG'}</td>
            <td class="text-right">${formatNumber((parseFloat(item.qtyserved) || 0) * (parseFloat(item.unitweight) || 0))} kg</td>
          </tr>`
      })
    }

    html += `
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2"><strong>TOTAL:</strong></td>
            <td class="text-right"><strong>${formatNumber(totalQty)}</strong></td>
            <td></td>
            <td class="text-right"><strong>${formatNumber(totalWeight)} KG</strong></td>
          </tr>
        </tfoot>
      </table>

      <div class="signature-section">
        <div>Checked By: _________________</div>
        <div>Verified by: _________________</div>
        <div>Items Received in good condition by: _________________</div>
      </div>
      <div class="footer-note">
        Date Printed: ${today}
      </div>
    </div>`
  })

  html += `
    </body>
  </html>`

  return html
}

onMounted(() => {
  console.log('Dispatch Report mounted with:', props.dispatches?.length || 0, 'dispatches')
})
</script>

<style scoped>
/* Ensure checkboxes are clickable */
:deep(.core-table tbody tr) {
  cursor: default !important;
}

:deep(.core-table td) {
  user-select: none;
}

/* Make checkboxes have proper z-index */
input[type="checkbox"] {
  cursor: pointer;
  pointer-events: auto;
}
</style>
