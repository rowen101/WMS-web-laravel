<template>
  <div v-if="isWarehouseCold" class="labels-wrapper">
    <div v-for="(item, index) in items" :key="index" class="label-item">
      <div class="label-card">
        <div class="label-row top-row">
          <div class="qr-box">
            <qrcode-vue :value="item.labelno" :size="48" level="H" />
          </div>
          <div class="big-number">{{ item.labelno }}</div>
        </div>

        <div class="label-row meta-row">
          <div class="meta-left">Warehouse: {{ item.warehouseCode }}</div>
          <div class="meta-right">Receipt: {{ item.receiptno }}</div>
        </div>

        <div class="label-row item-row">
          <div class="item-code">{{ item.itemCode }}</div>
          <div class="item-desc">{{ item.description }}</div>
        </div>

        <div class="label-row detail-row">
          <div class="detail-col">Lot: {{ item.lotnum }}</div>
          <div class="detail-col">Qty: {{ Math.floor(item.quantity) }} {{ item.quantityuom }}</div>
          <div class="detail-col">Exp: {{ item.expirydate }}</div>
        </div>

        <div class="label-row detail-row">
          <div class="detail-col">Mfr: {{ item.manufacturingdate }}</div>
          <div class="detail-col">Date: {{ item.createdate }}</div>
          <div class="detail-col">CV: {{ item.cvno }}</div>
        </div>

        <div class="label-row footer-row">
          <div class="footer-left">By: {{ item.createdby }}</div>
          <div class="footer-right">Remarks: {{ item.remarks }}</div>
        </div>
      </div>
    </div>
  </div>

  <div v-else class="receipts-wrapper">
    <div v-for="(item, index) in items" :key="index" class="print-item">
      <div class="receipt-container">
        <div class="header">
          <div class="receipt-no">Receipt No: {{ item.receiptno }}</div>

          <div class="pallet-tag">PALLET TAG</div>
          <div class="warehouse">Warehouse: {{ item.warehouseCode }}</div>
        </div>

        <div class="main-grid">
          <div class="qr-code-section">
            <qrcode-vue :value="item.labelno" :size="110" level="H" />
          </div>
          <div class="barcode-top-left">{{ item.labelno }}</div>
          <div class="barcode-top-right">{{ item.lotnum }}</div>

          <div class="quantity-section">
            <div class="quantity-number">{{ Math.floor(item.quantity) }}</div>
            <div class="quantity-unit">{{ item.quantityuom }}</div>
          </div>

          <div class="cv-section">
             <span class="cv-label">CV No: </span>{{ item.cvno }}
          </div>

          <div class="barcode-middle-right">{{ item.itemCode }}</div>

          <div class="product-details-section">
            <div class="product-name">{{ item.description }}</div>
          </div>
          <div class="supplier">{{ item.supname }}</div>
        </div>

        <div class="footer">
          <div class="printed-by">Printed by: {{ item.createdby }}</div>
          <div class="expire-date">Expire Date: {{ item.expirydate }}</div>
          <div class="mfr-date">Mfr Date: {{ item.manufacturingdate }}</div>
          <div class="receipt-date">Receipt Date: {{ item.createdate }}</div>
          <div class="remarks">Remarks: {{ item.remarks }}</div>
        </div>
      </div>
      <div v-if="index % 2 === 0 && index < items.length - 1" class="label-separator">
        <div class="sensor-mark left"></div>
        <div class="dotted-line"></div>
        <div class="sensor-mark right"></div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import QrcodeVue from 'qrcode.vue'

const props = defineProps<{
  items: any[]
}>()

const page = usePage()
const currentWarehouseObj = computed(() => (page.props as any).auth?.warehouse || {})
const isWarehouseCold = computed(() => {
  return currentWarehouseObj.value?.warehouse_type === 'cold'
})

onMounted(() => {
  // Automatically trigger print dialog when the component is loaded in the iframe
  setTimeout(() => {
    window.print()
  }, 500)
})
</script>

<style>
/* Global override for this page to force light mode background */
html,
body {
  background-color: white !important;
  color: black !important;
}

/* Also override if the app is in dark mode (usually by a 'dark' class on html) */
html.dark,
html.dark body {
  background-color: white !important;
  color: black !important;
}
</style>

<style scoped>
/* Ensure light mode for printing and preview regardless of dark mode settings */
.labels-wrapper {
  background-color: white !important;
  color: black !important;
  min-height: 100vh;
}

.labels-wrapper {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-top: 10px;
  background-color: white !important;
  align-items: center;
}
.label-item {
  display: flex;
  justify-content: center;
  width: 100%;
}
.label-card {
  background-color: white !important;
  color: black !important;
  font-family: Bahnschrift Condensed, Arial, sans-serif;
  width: 4in;
  height: 2in;
  border: 2px solid #000;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
  padding: 6px 8px;
  gap: 4px;
}

.label-row {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 100%;
}

.top-row {
  justify-content: space-between;
}

.qr-box {
  width: 54px;
  height: 54px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #000;
  padding: 2px;
}

.big-number {
  font-size: 26px;
  font-weight: bold;
  letter-spacing: 1px;
  text-align: right;
  flex: 1;
}

.meta-row {
  font-size: 10px;
  justify-content: space-between;
  border-top: 1px solid #000;
  padding-top: 2px;
}

.item-row {
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
}

.item-code {
  font-size: 11px;
  font-weight: bold;
}

.item-desc {
  font-size: 10px;
  line-height: 1.1;
  max-height: 2.4em;
  overflow: hidden;
}

.detail-row {
  font-size: 9px;
  justify-content: space-between;
}

.detail-col {
  flex: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.footer-row {
  font-size: 8px;
  border-top: 1px solid #000;
  padding-top: 2px;
  justify-content: space-between;
}

.footer-left,
.footer-right {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.receipts-wrapper {
  background-color: white !important;
  color: black !important;
  min-height: 100vh;
}

.receipts-wrapper {
  display: flex;
  flex-direction: column;
  gap: 40px; /* Space between receipts */
  margin-top: 20px;
  background-color: white !important;
  align-items: center; /* Center labels horizontally */
}
.receipt-container {
  background-color: white !important;
  color: black !important;
  font-family: Bahnschrift Condensed;
  width: 700px; /* Adjusted width to better match the landscape image */
  border: 2px solid #000;
  display: flex;
  flex-direction: column;
  box-sizing: border-box; /* Include padding and border in the element's total width and height */
  /* Remove padding from container, add to individual sections for better control */
}

.label-separator {
  width: 700px;
  height: 17px;
  display: flex;
  align-items: center;
  position: relative;
  margin: 10px 0;
  background-color: white !important;
}

.dotted-line {
  flex-grow: 1;
  border-top: 3px dotted #000;
  height: 0;
}

.sensor-mark {
  width: 40px;
  height: 15px;
  background-color: #000 !important;
  position: absolute;
}

.sensor-mark.left {
  left: 0;
}

.sensor-mark.right {
  right: 0;
}

.header {
  display: grid;
  grid-template-columns: 2fr 1fr 2fr; /* Adjust column width as needed */
  border-bottom: 2px solid #000;
  padding: 10px;
  text-align: center;
  font-weight: bold;
  background-color: white !important;
}

.receipt-no, .pallet-tag, .warehouse {
  color: black !important;
}

.receipt-no {
  text-align: left;
  font-family: Bahnschrift Condensed;
}

.pallet-tag {
  text-align: center;
  font-size: 1.2em;
  font-family: Bahnschrift Condensed;
}

.warehouse {
  text-align: right;
  font-family: Bahnschrift Condensed;
}

.main-grid {
  display: grid;
  grid-template-columns: 1fr 2fr 2fr; /* QR, Barcode1/Qty, Barcode2/Product */
  grid-template-rows: 1.5fr 1fr 1fr; /* Top, Middle, Bottom sections */
  flex-grow: 1; /* Allow it to take available space */
  background-color: white !important;
}

.qr-code-section {
  grid-column: 1 / 2; /* Stays in column 1 */
  display: flex;
  justify-content: center;
  align-items: center;
  border-right: 2px solid #000;
  border-bottom: 2px solid #000;
  background-color: white !important;
}

.qr-code-placeholder {
  width: 120px; /* Adjust size as needed */
  height: 120px; /* Adjust size as needed */
  background-color: #eee !important; /* Placeholder background */
  border: 1px dashed #999;
}

.barcode-top-left {
  height: 120px;
  grid-column: 2 / 3;
  grid-row: 1 / 2;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 2em;
  font-weight: bold;
  border-right: 2px solid #000;
  border-bottom: 2px solid #000;
  margin-right: 16px;
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.barcode-top-right {
  grid-column: 3 / 4;
  grid-row: 1 / 2;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 2em;
  font-weight: bold;
  border-bottom: 2px solid #000;
  margin-left: -18px; /* Adjusted to align with the grid */
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.quantity-section {
  grid-column: 1 / 3; /* Changed to span two columns to occupy the left side */
  grid-row: 2 / span 2; /* Spans rows 2 and 3 */
  display: flex;
  flex-direction: row; /* Keep number and CV side by side */
  justify-content: center; /* Center horizontally */
  align-items: center;
  font-weight: bold;
  font-size: 3em; /* Larger for the number */
  border-right: 2px solid #000;
  padding: 10px;
  margin-right: 16px;
  color: black !important;
}

.quantity-number {
  font-size: 3.5em; /* Make the '2' significantly larger */
  margin-right: 20px; /* Space between number and CV */
  font-family: Bahnschrift Condensed;
  /* Make the number bold */
  color: black !important;
}

.quantity-unit {
  font-size: 1em; /* Keep 'CV' at a more standard size */
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.cv-section {
  grid-column: 1 / 3;
  grid-row: 4 / 5;
  display: flex;
  align-items: center;
  padding-left: 20px;
  font-weight: bold;
  font-size: 1.5em;
  border-top: 2px solid #000;
  margin-right: 16px;
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.cv-label {
  margin-right: 10px;
}

.barcode-middle-right {
  grid-column: 3 / span 2; /* Spans column 2 and 3 */
  grid-row: 2 / 3;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 2.5em; /* Adjust size as needed */
  font-weight: bold;
  border-bottom: 2px solid #000;
  margin-left: -18px;
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.product-details-section {
  grid-column: 3 / span 2;
  grid-row: 3 / 4;
  display: flex;
  flex-direction: column;
  justify-content: center; /* Center vertically */
  padding-left: 20px; /* Add some padding from the left border */
  border-bottom: 2px solid #000;
  margin-left: -16px;
  color: black !important;
}
.supplier {
  grid-column: 3 / span 2; /* Spans column 2 and 3 */
  grid-row: 4 / 4;
  display: flex;
  justify-content: center;
  align-items: center;
  border-left: 2px solid #000;
  height: 75px;
  margin-left: -18px;
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.product-name {
  font-weight: bold;
  font-size: 1.2em;
  margin-bottom: 5px;
  color: black !important;
}

.supplier {
  font-weight: bold;
  font-size: 1.2em;
  color: black !important;
}

.footer {
  display: grid;
  grid-template-columns: 2fr 1.5fr 1.5fr 1.5fr 2fr; /* Adjust column widths */
  border-top: 2px solid #000;
  padding: 0 10px; /* Remove vertical padding from here, add to individual items if needed */
  font-size: 0.8em;
  gap: 0; /* Set gap to 0 to make borders connect */
  height: 50px; /* Fixed height for the footer to match the image proportion */
  align-items: center; /* Vertically center content */
  background-color: white !important;
}

.printed-by,
.expire-date,
.mfr-date,
.receipt-date,
.remarks {
  display: flex; /* Use flexbox for centering content within each cell */
  justify-content: flex-start; /* Default alignment */
  align-items: center; /* Vertically center text */
  white-space: nowrap; /* Prevent wrapping for dates and remarks */
  padding: 0 10px; /* Add internal padding to separate text from borders */
  height: 100%; /* Ensure content takes full height of the row */
  box-sizing: border-box; /* Include padding and border in the element's total width and height */
  font-family: Bahnschrift Condensed;
  color: black !important;
}

.printed-by {
  border-right: 2px solid #000; /* Border after Printed By */
  margin-right: 2px;
}

.expire-date {
  text-align: center;
  justify-content: center; /* Center content horizontally */
  border-right: 2px solid #000; /* Border after Expire Date */
}

.mfr-date {
  text-align: center;
  justify-content: center; /* Center content horizontally */
  border-right: 2px solid #000; /* Border after Mfr Date */
}

.receipt-date {
  text-align: center;
  justify-content: center; /* Center content horizontally */
  border-right: 2px solid #000; /* Border after Receipt Date */
}

.remarks {
  text-align: right;
  justify-content: flex-end; /* Align to the right for Remarks */
}

/* Print specific styles */
@media print {
  body, html, .receipts-wrapper, .labels-wrapper {
    background-color: white !important;
    color: black !important;
    min-height: auto !important; /* Remove min-height during print */
  }
  .labels-wrapper {
    margin: 0;
    padding: 0;
    gap: 0;
  }
  .label-card {
    page-break-inside: avoid;
  }
  .label-item {
    page-break-after: always;
  }
  .receipts-wrapper {
      margin: 0;
      padding: 0;
      gap: 0; /* Gap is handled by label-separator */
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .print-item {
      margin-bottom: 0;
      page-break-inside: avoid;
    }
    .receipt-container {
      margin-bottom: 0;
      border: 2px solid #000 !important;
    }
    /* Force page break after every 2nd label to fit 2 per page */
    .print-item:nth-child(2n):not(:last-child) {
      page-break-after: always;
    }
  }
</style>
