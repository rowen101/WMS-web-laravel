<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Batch Lot Update" main>
                <BaseButton
                    @click="updateBatch"
                    :icon="'mdiUpdate'"
                    label="Update"
                    color="info"
                    small
                    :disabled="selectedRows.length === 0"
                />
            </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="items"
                :table-header="userHeader"
                :is-paginated="true"
                :checkable="false"
            >
                <template #col-confirm="{ slotProp }">
                    <div class="flex justify-center">
                        <input
                            type="checkbox"
                            v-model="slotProp.isChecked"
                            class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                        >
                    </div>
                </template>
                <template #col-new_lotnum="{ slotProp }">
                    <FormControl
                        v-model="slotProp.newLotNum"
                        :disabled="!slotProp.isChecked"
                        @keyup.enter="fetchDates(slotProp)"
                        placeholder="Enter Lot Num"
                        class="w-full"
                    />
                </template>
                <template #col-quantity="{ slotProp }">
                    {{ Math.floor(slotProp.quantity) }}
                </template>
                <template #col-new_expirydate="{ slotProp }">
                    <FormControl
                        v-model="slotProp.newExpiryDate"
                        :readonly="true"
                        type="date"
                        class="w-full"
                    />
                </template>
            </CoreTable>
         
        </CardBox>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Are you sure you want to update the selected batches?"
            confirmText="Yes, Update"
            cancelText="Cancel"
            @confirm="confirmUpdate"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import AsideDrawer from "@/Components/AsideDrawer.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
import BaseButtons from "@/Components/BaseButtons.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import axios from "axios";

// Define props
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const showDetails = ref(false);
const isConfirmOpen = ref(false);
const page = usePage();
// Items ref to hold mutable table data
const items = ref([]);

// Watch props.masterlist to initialize items
watch(() => props.masterlist, (newVal) => {
    const data = Array.isArray(newVal) ? newVal : newVal?.data ?? [];
    items.value = data.map(item => ({
        ...item,
        isChecked: false,
        newLotNum: "",
        newExpiryDate: ""
    }));
}, { immediate: true, deep: true });

const selectedRows = computed(() => items.value.filter(item => item.isChecked));

const form = useForm({
    items: [],
});

const userHeader = [
    { label: "Confirm?", type: "slot", slotName: "col-confirm" },
    { label: "Receipt No", fieldName: "receiptno" },
    { label: "Label No", fieldName: "labelno" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "Location", fieldName: "loccode" },
    { label: "Lot Num", fieldName: "lotformat" },
    { label: "New Lotnum", type: "slot", slotName: "col-new_lotnum" },
    { label: "Qty", type: "slot", slotName: "col-quantity" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "New ExpiryDate", type: "slot", slotName: "col-new_expirydate" },

];



const fetchDates = async (row) => {
    if (!row.newLotNum) return;

    try {
        const response = await axios.get(route('wms.inbound.batch-tagging.get-item-dates'), {
            params: {
                lotno: row.newLotNum,
                itemcode: row.itemcode
            }
        });

        if (response.data) {
            // Handle date format "YYYY-MM-DD HH:mm:ss" or "YYYY-MM-DDTHH:mm:ss"
            const expDate = response.data.ExpiryDate;
            row.newExpiryDate = expDate ? expDate.split(' ')[0].split('T')[0] : '';
            service().success("Dates retrieved successfully");
        }
    } catch (error) {
        console.error(error);
        service().error(error.response?.data?.message || "Failed to fetch dates");
    }
};

const updateBatch = () => {
    if (selectedRows.value.length === 0) {
        service().error("Please select at least one batch to update.");
        return;
    }

    const hasEmptyLotNum = selectedRows.value.some(row => !row.newLotNum || String(row.newLotNum).trim() === "");
    if (hasEmptyLotNum) {
        service().error("Please enter New Lotnum for all selected rows.");
        return;
    }

    const hasEmptyExpiry = selectedRows.value.some(row => !row.newExpiryDate || String(row.newExpiryDate).trim() === "");
    if (hasEmptyExpiry) {
        service().error("Please ensure New ExpiryDate is fetched/entered for all selected rows.");
        return;
    }

    isConfirmOpen.value = true;
};

const confirmUpdate = () => {
    // Prepare items for bulk update
    form.items = selectedRows.value.map(row => ({
        id: row.id,
        lotnum: row.newLotNum,
        expirydate: row.newExpiryDate
    }));

    form.post(route('wms.maintenance.batchlotupdate.update'), {
        preserveScroll: true,
        onSuccess: () => {
            service().success("Batches updated successfully!");
            // Reset selection
            items.value.forEach(item => item.isChecked = false);
        },
        onError: (errors) => {
            const errs = Object.values(errors || {});
            if (errs.length) service().error(errs[0]);
            else service().error("Failed to update batches");
        },
    });
};
</script>
