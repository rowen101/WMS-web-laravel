<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiCalendarMonth'" title="Monthly Inventory Ageing" main />

            <div class="mb-4 flex justify-end gap-3 items-end">
                <div>
                    <label class="block text-sm mb-1">Expiry Year</label>
                    <input
                        v-model.number="selectedYear"
                        type="number"
                        min="2000"
                        max="2100"
                        @keydown="handleKeydown"
                        class="w-32 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    />
                </div>
                <div>
                    <BaseButton
                        :icon="'mdiMagnify'"
                        label="Load"
                        color="info"
                        :disabled="isLoading"
                        @click="loadReport"
                    />
                </div>
            </div>

            <div v-if="isLoading" class="text-gray-500 text-center p-8">
                <div class="flex flex-col items-center gap-3">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
                    <span class="text-base">Loading data...</span>
                </div>
            </div>
            <CoreTable

                :table-rows="tableRows"
                :table-header="tableHeader"
                searchable-fields="itemcode,type,description,handlingunit"
                :is-paginated="true"
                :show-download-csv="true"
                :show-total="false"
                show-filter-modal
            />
           
        </CardBox>
    </WmsLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import BaseButton from "@/Components/BaseButton.vue";

const props = defineProps({
    list: { type: [Array, Object], default: () => [] },
    warehouses: { type: Array, default: () => [] },
    selectedWarehouseId: { type: [Number, String], default: null },
    selectedExpiryYear: { type: [Number, String], default: null },
});

const selectedYear = ref(Number(props.selectedExpiryYear || new Date().getFullYear()));
const isLoading = ref(false);
const tableData = ref(Array.isArray(props.list) ? props.list : props.list?.data ?? []);

const tableRows = computed(() => {
    return tableData.value.map((r) => ({ ...r }));
});

const tableHeader = [
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Type", fieldName: "type" },
    { label: "Description", fieldName: "description" },
    { label: "Handling Unit", fieldName: "handlingunit" },
    { label: "Jan", fieldName: "Jan", type: "number" },
    { label: "Feb", fieldName: "Feb", type: "number" },
    { label: "Mar", fieldName: "Mar", type: "number" },
    { label: "Apr", fieldName: "Apr", type: "number" },
    { label: "May", fieldName: "May", type: "number" },
    { label: "Jun", fieldName: "Jun", type: "number" },
    { label: "Jul", fieldName: "Jul", type: "number" },
    { label: "Aug", fieldName: "Aug", type: "number" },
    { label: "Sep", fieldName: "Sep", type: "number" },
    { label: "Oct", fieldName: "Oct", type: "number" },
    { label: "Nov", fieldName: "Nov", type: "number" },
    { label: "Dec", fieldName: "Dec", type: "number" },
];

const loadReport = async () => {
    if (!selectedYear.value) return;

    isLoading.value = true;
    try {
        const response = await fetch(`/wms/reports/monthly-inventory-ageing?expiry_year=${selectedYear.value}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();
        tableData.value = Array.isArray(data) ? data : data.list ?? [];
    } catch (error) {
        console.error('Error loading report:', error);
        tableData.value = [];
    } finally {
        isLoading.value = false;
    }
};

const handleKeydown = (event) => {
    if (event.key === 'Enter') {
        loadReport();
    }
};
</script>
