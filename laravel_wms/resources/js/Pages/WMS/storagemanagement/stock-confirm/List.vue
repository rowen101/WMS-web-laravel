<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Confirm Stock Transfer" main>
                <BaseButton
                   :disabled="!hasStockConfirmSelection || isConfirming"
                  :loading="isConfirming"
                    @click="confirmStockTransfer"
                    icon="mdiContentSave"
                    label="Stock Transfer"
                    color="info"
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
                <template #CheckBatch="{ slotProp }">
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
        text="Are you sure you want to confirm this stock transfer?"
        confirmText="Yes, Confirm"
        cancelText="Cancel"
        @confirm="confirmStockTransfer"
        @cancel="onConfirmStockTransfer"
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
import Checkbox from "@/Components/Checkbox.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import { toast } from "vue3-toastify";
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
const hasStockConfirmSelection = computed(() => {
    return checkedRows.value.size > 0;
});
const tableRows = computed(() => {

    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data ?? [];
    console.log("show", props.masterlist?.data || props.masterlist);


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
        loccode: r.locationto || '',


    }));

});
const itemTableHeader = computed(() => {
    const userHeader = [
    { label: "Confirm?", fieldName: "checkbox", type: 'slot', slotName: 'CheckBatch' },
    { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
   { label: "Location", fieldName: "locationto" },
    { label: "Location Type", fieldName: "locationtotype" },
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


const onConfirmStockTransfer = () => {
    isConfirmOpen.value = false
    }
// Confirm batch function
const confirmStockTransfer = async () => {
    if (checkedRows.value.size === 0) {
        toast.warning("Please select at least one item to confirm");
        return;
    }

    if (isConfirming.value) return;
    isConfirming.value = true;

    try {
        const checkedRowsData = tableRows.value.filter(row => checkedRows.value.has(row.id));

        const batch_items = checkedRowsData.map(row => ({
            id: row.id,
            warehouse_id: row.warehouse_id,
            movementcode: row.movementcode || 'ST',
            labelno: row.labelno,
            loccode: row.locationto,
            inventorystatus: row.inventory_status,
            total_unitweight: Number(row.total_unitweight ?? 0),
            createdby: page.props.auth?.user?.name || 'Unknown'
        }));

        const data = {
            batch_items: batch_items
        };

        // console.log('Sending data:', data); // For debugging

        router.post(route('wms.storage.stock-transfer.confirm-batch'), data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (response) => {
                if (response.props.flash?.success) {
                    toast.success(response.props.flash.success);
                } else {
                    toast.success("Stock Transfer confirmed successfully!");
                }
                checkedRows.value.clear();
                router.reload({ only: ['masterlist'] });
            },
            onError: (errors) => {
                console.error('Error response:', errors); // For debugging

                if (errors && typeof errors === 'object') {
                    const errorMessages = Object.values(errors).flat();
                    if (errorMessages.length > 0) {
                        toast.error(errorMessages[0]);
                    } else {
                        toast.error("Failed to confirm batch");
                    }
                } else if (typeof errors === 'string') {
                    toast.error(errors);
                } else {
                    toast.error("Failed to confirm batch. Please try again.");
                }
            },
            onFinish: () => {
                isConfirming.value = false;
                isConfirmOpen.value = false;
            }
        });

    } catch (error) {
        console.error('Unexpected error:', error);
        toast.error("Failed to confirm batch: " + error.message);
        isConfirming.value = false;
    }
};

const openLink = (row) => {
    form.id = row?.id ?? null;
    form.receiptno = row?.receiptno ?? "";
    form.supname = row?.supname ?? "";
    const v = row?.status;
    form.inventorystatus = v === true || v === 1 || v === "G";
    showDetails.value = true;
};


</script>
