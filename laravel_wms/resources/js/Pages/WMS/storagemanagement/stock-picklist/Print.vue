<template>
    <div class="print-container p-4 bg-white text-black font-sans">
        <!-- Header -->
        <div class="flex justify-between items-start mb-2">
            <div>
                <h1 class="text-2xl font-bold">Stock Transfer Picklist</h1>
                <p class="text-sm mt-1">{{ warehouseName }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm">{{ date }}</p>
            </div>
        </div>

        <!-- ID Number -->
        <div class="flex justify-end mb-6">
            <p class="text-sm font-bold">ID No.: {{ header.id }}</p>
        </div>

        <!-- Table Header -->
        <div class="border-b-2 border-black mb-4">
            <div class="grid gap-2 pb-2 text-sm font-semibold" :style="gridStyle">
                <div class="col-span-1">#</div>
                <div class="col-span-1">From Loc</div>
                <div class="col-span-1">To Loc</div>
                <div class="col-span-1">{{ isWarehouseCold ? 'From Pallet #' : 'From bl #' }}</div>
                <div class="col-span-1">{{ isWarehouseCold ? 'To Pallet #' : 'To bl #' }}</div>
                <div class="col-span-1">Lot No</div>
                <div class="col-span-1">Expiry Date</div>
                <div class="col-span-1">Qty</div>
                <div v-if="isWarehouseCold" class="col-span-1">Total Unit Weight</div>
                <div class="col-span-1">Remarks</div>
            </div>
        </div>

        <!-- Items -->
        <template v-for="(item, index) in details" :key="item.id">
               <div class="mb-6" :class="{ 'page-break-before': shouldBreakPage(index) }">
                <p class="text-sm font-semibold mb-2">Item: {{ item.itemcode }} - {{ item.description }}</p>
                <div class="grid gap-2 text-sm items-center" :style="gridStyle">
                    <div class="col-span-1">{{ index + 1 }}</div>
                    <div class="col-span-1 break-words">{{ item.locationfrom }}</div>
                    <div class="col-span-1 break-words">{{ item.locationto }}</div>
                    <div class="col-span-1 break-words">{{ item.labelno }}</div>
                    <div class="col-span-1">{{ item.labelno }}</div>
                    <div class="col-span-1 break-words">{{ item.lotnum }}</div>
                    <div class="col-span-1">{{ formatDate(item.expirydate) }}</div>
                    <div class="col-span-1">{{ item.moveqty }} {{ isWarehouseCold ? '' : item.moveuom }}</div>
                    <div v-if="isWarehouseCold" class="col-span-1">{{ formatNumber(item.total_unitweight) }} {{ item.moveuom }}</div>
                    <div class="col-span-1 border-b border-black min-h-[1rem] break-words">{{ item.remarks || item.remark || '' }}</div>
                </div>
            </div>
        </template>

        <!-- Footer -->
        <div class="border-t-2 border-black pt-2 mt-8">
            <div class="grid gap-2 text-sm font-semibold" :style="gridStyle">
                <div class="col-span-2">
                    Item Count {{ details.length }}
                </div>
                <div class="col-span-4 text-right">
                    Grand Total Quantity >>>
                </div>
                <div class="col-span-1">
                    {{ totalQuantity }}
                </div>
                <div class="col-span-1"></div>
                <div v-if="isWarehouseCold" class="col-span-1"></div>
            </div>
        </div>
        <!-- Assignees -->
         <!-- Assignees - Now appears at bottom of every page -->
        <div class="assignees-footer mt-16 flex justify-between text-sm">
            <div class="w-5/12">
                <p class="font-bold mb-6">Primary Assignee:</p>
                <div class="border-b border-black pb-1 min-h-[1.5rem]">{{ header.primaryassignee }}</div>
            </div>
            <div class="w-5/12">
                <p class="font-bold mb-6">Secondary Assignee:</p>
                <div class="border-b border-black pb-1 min-h-[1.5rem]">{{ header.secondaryassignee }}</div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { usePage } from "@inertiajs/vue3";

const page = usePage();
const props = defineProps({
    header: Object,
    details: Array,
    date: String,
    warehouseName: String
});
// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const gridStyle = computed(() => {
    if (isWarehouseCold.value) {
        return {
            gridTemplateColumns: '2rem 4.5rem 4.5rem 5.5rem 5.5rem 4.5rem 4rem 3rem 5.5rem 1fr'
        };
    }
    return {
        gridTemplateColumns: '2rem 5rem 5rem 6.5rem 6.5rem 5rem 4.5rem 4rem 1fr'
    };
});

const totalQuantity = computed(() => {
    return props.details.reduce((sum, item) => sum + (parseFloat(item.moveqty) || 0), 0);
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return dateString;
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        return `${day}/${month}`;
    } catch (e) {
        return dateString;
    }
};

const formatNumber = (value) => {
    const num = Number(value);
    if (!Number.isFinite(num)) return '';
    return num.toFixed(2);
};

// Calculate if a page break should occur before this item
const shouldBreakPage = (index) => {
    // You can adjust this logic based on your needs
    // For example, break every 10 items or based on content height
    if (index === 0) return false;
    return index % 10 === 0; // Break every 10 items
};

onMounted(() => {
    window.print();
});
</script>
<style scoped>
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

@media print {
  body, html, .print-container {
    background-color: white !important;
    color: black !important;
    min-height: auto !important;
  }

  @page {
    size: A4;
    margin: 1cm;
  }

  body {
    margin: 0;
    padding: 0;
  }

  .print-container {
    width: 100%;
    max-width: 100%;
  }

  /* Ensure assignees appear at bottom of each page */
  .assignees-footer {
    position: running(footer);
  }

  /* Force assignees to appear on every page */
  .assignees-footer {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: white;
    padding: 1rem;
    margin-top: 0;
  }

  /* Add margin to the last content to prevent overlap with fixed footer */
  .items-container:last-child {
    margin-bottom: 120px;
  }

  /* Handle page breaks */
  .page-break-before {
    page-break-before: always;
    break-before: page;
  }

  /* Ensure the table header doesn't break awkwardly */
  .border-b-2 {
    page-break-after: avoid;
  }

  /* Keep item rows together */
  .mb-6 {
    page-break-inside: avoid;
    break-inside: avoid;
  }
}
</style>
