<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Cancel Stock Transfer" main>
                <BaseButton
                   :disabled="!hasStockCancelSelection || isConfirming"
                  :loading="isConfirming"
                    @click="onConfirmDelete"
                    icon="mdiDelete"
                    label="Stock Transfer"
                    color="danger"
                    small
                />
            </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="batchno,receiptno,itemcode,description"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
                 :show-page-info="false"

            >
                <template #CheckPutaway="{ slotProp }">
                    <Checkbox
                        v-model="slotProp.checked"
                        @change="handleCheckboxChange(slotProp)"
                    />
                </template>

            </CoreTable>
            
        </CardBox>


       <SwalConfirm
        v-model="isConfirmOpen"
        type="warning"
        title="Are you sure?"
        text="Are you sure you want to cancel this batch?"
        confirmText="Yes, Cancel"
        cancelText="Cancel"
        @confirm="cancelPutaway"
        @cancel="onCancelDelete"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, computed } from "vue";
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
import Checkbox from "@/Components/Checkbox.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";
// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});


const showDetails = ref(false);
const page = usePage();
const isConfirming = ref(false); // Add loading state
const isConfirmOpen = ref(false)

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});
const form = useForm({
    _token: page.props.csrf_token,
    id: null,
    supcode: "",
    supname: "",
    status: "O",
});

// Store checked rows
const checkedRows = ref(new Set());

const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "O") return "O";
    if (s === false || s === 0 || s === "C") return "C";
    return s;
};

// Computed property to check if any item is checked
const hasStockCancelSelection = computed(() => {
    return checkedRows.value.size > 0;
});

const tableRows = computed(() => {

    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data ?? [];



    return rows.map((r) => ({
        ...r,
        status: normalizeStatus(r?.status ?? r?.status),
        checked: checkedRows.value.has(r.id),
        // Ensure all required batch fields are available
        movement_id: r.movement_id || r.id || 0,
        receiptdetail_id: r.receiptdetail_id || 0,
        warehouse_id: r.warehouse_id || page.props.warehouse_id || 0,
        receiptno: r.receiptno || '',
        itemcode: r.itemcode || '',
        qtyreceived: parseFloat(r.moveqty) || 0,
        qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
        qtyuom: r.moveuom || '',
        lotnum: r.lotnum || '',
        expirydate: r.expirydate || null,
        manufacturingdate: r.manufacturingdate || null,
        loccode: r.loccode || '',


    }));

});

const itemTableHeader = computed(() => {
    const userHeader = [
    { label: "Cancel?", fieldName: "checkbox", type: 'slot', slotName: 'CheckPutaway' },
    { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
    { label: "LocationTo", fieldName: "locationto" },
    { label: "LocationTo Type", fieldName: "locationtotype" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Discription", fieldName: "description" },
    { label: "Qty Received", fieldName: "qtyreceived", type: "number" },
    { label: "UOM", fieldName: "moveuom" },
    { label: "Lot Number", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Inv Status", fieldName: "inventory_status" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created At", fieldName: "created_at", type: "date" },
];

 if (isWarehouseCold.value) {

     userHeader.splice(2, 0, {
            label: "RoomTo",
            fieldName: "toroomDescription",
        });
        userHeader.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }
    return userHeader;
});


// Handle checkbox change
const handleCheckboxChange = (row) => {
    if (row.checked) {
        checkedRows.value.add(row.id);
    } else {
        checkedRows.value.delete(row.id);
    }
};

const onConfirmDelete = (item) => {
    if (checkedRows.value.size === 0) {
        service().warning("Please select at least one item to cancel");
        return;
    }
    isConfirmOpen.value = true
    }
const onCancelDelete = () => {
    isConfirmOpen.value = false
    }
// Cancel batch function
const cancelPutaway = async () => {
    if (checkedRows.value.size === 0) {
        service().warning("Please select at least one item to cancel");
        return;
    }

    if (isConfirming.value) return;
    isConfirming.value = true;

    try {
        const checkedRowsData = tableRows.value.filter(row => checkedRows.value.has(row.id));
        const checkedIds = checkedRowsData.map(row => row.id);

        const warehouseId = checkedRowsData[0]?.warehouse_id;

        if (!warehouseId) {
            service().error("Warehouse ID not found. Please refresh the page and try again.");
            isConfirming.value = false;
            return;
        }

        const data = {
            warehouse_id: warehouseId,
            ids: checkedIds
        };



        // Use router.delete() since it's a DELETE route
        router.delete(route('wms.storage.stock-transfer.cancel.delete'), {
            data: data,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (response) => {
                if (response.props.flash?.success) {
                    service().success(response.props.flash.success);
                } else {
                    service().success("Batch cancelled successfully!");
                }
                isConfirmOpen.value = false
                checkedRows.value.clear();
                router.reload({ only: ['masterlist'] });
            },
            onError: (errors) => {


                if (errors && typeof errors === 'object') {
                    const errorMessages = Object.values(errors).flat();
                    if (errorMessages.length > 0) {
                        service().error(errorMessages[0]);
                    } else {
                        service().error("Failed to cancel batch");
                    }
                } else if (typeof errors === 'string') {
                    service().error(errors);
                } else {
                    service().error("Failed to cancel batch. Please try again.");
                }
            },
            onFinish: () => {
                isConfirming.value = false;
            }
        });

    } catch (error) {

        service().error("Failed to cancel batch: " + error.message);
        isConfirming.value = false;
    }
};


</script>
