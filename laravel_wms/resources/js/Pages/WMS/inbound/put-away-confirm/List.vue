<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiPallet'" title="Confirm Putaway" main>
                <BaseButton
                  :disabled="!hasPutawaySelection || isConfirming"
                  :loading="isConfirming"
                    @click="confirmPutaway"
                    icon="mdiContentSave"
                    label="Putaway Confirm"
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
        text="Are you sure you want to confirm this putaway?"
        confirmText="Yes, Confirm"
        cancelText="Cancel"
        @confirm="confirmPutaway"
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
const form = useForm({
    _token: page.props.csrf_token,
    id: null,
    supcode: "",
    supname: "",
    status: "O",
});

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});
// Store checked rows
const checkedRows = ref(new Set());

const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "O") return "O";
    if (s === false || s === 0 || s === "C") return "C";
    return s;
};
const hasPutawaySelection = computed(() => {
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
        loccode: r.locationto || '',
        total_unitweight: parseFloat(r.total_unitweight) || 0,


    }));

});
const itemTableHeader = computed(() => {

const userHeader = [
    { label: "Confirm?", fieldName: "checkbox", type: 'slot', slotName: 'CheckBatch' },
  { label: isWarehouseCold.value ? "Pallet No" : "Label No", fieldName: "labelno" },
 { label: "PicklistID", fieldName: "picklist_id" },
    { label: "Receiptno", fieldName: "receiptno" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Discription", fieldName: "description" },
    { label: "Qty Received", fieldName: "qtyreceived", type: "number" },
    { label: "UOM", fieldName: "moveuom" },
    { label: "Lot Number", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Locationto", fieldName: "locationto" },
    { label: "Loc Type", fieldName: "locationtotype" },
    { label: "Inv Status", fieldName: "inventorystatus" },
    { label: "Created At", fieldName: "transactiondate", type: "date" },
];
    if (isWarehouseCold.value) {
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



// Confirm batch function
const confirmPutaway = async () => {
    if (checkedRows.value.size === 0) {
        service().warning("Please select at least one item to confirm");
        return;
    }

    if (isConfirming.value) return;
    isConfirming.value = true;

    try {
        const checkedRowsData = tableRows.value.filter(row => checkedRows.value.has(row.id));

        const batch_items = checkedRowsData.map(row => ({
            id: row.id,
            warehouse_id: row.warehouse_id,
            receiptdetail_id: row.receiptdetail_id,
            receiptno: row.receiptno,
            itemcode: row.itemcode,
            moveqty: row.moveqty,
            moveuom: row.moveuom,
            lotnum: row.lotnum,
            expirydate: row.expirydate,
            manufacturingdate: row.manufacturingdate,
            createdby: page.props.auth?.user?.name || 'Unknown',
            loccode: row.locationto,
            total_unitweight: row.total_unitweight || 0,
        }));

        const data = {
            batch_items: batch_items
        };

        // console.log('Sending data:', data); // For debugging

        router.post(route('wms.inbound.put-away.confirm'), data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (response) => {
                if (response.props.flash?.success) {
                    service().success(response.props.flash.success);
                } else {
                    service().success("Batch confirmed successfully!");
                }
                checkedRows.value.clear();
                router.reload({ only: ['masterlist'] });
            },
            onError: (errors) => {
                console.error('Error response:', errors); // For debugging

                if (errors && typeof errors === 'object') {
                    const errorMessages = Object.values(errors).flat();
                    if (errorMessages.length > 0) {
                        service().error(errorMessages[0]);
                    } else {
                        service().error("Failed to confirm batch");
                    }
                } else if (typeof errors === 'string') {
                    service().error(errors);
                } else {
                    service().error("Failed to confirm batch. Please try again.");
                }
            },
            onFinish: () => {
                isConfirming.value = false;
                isConfirmOpen.value = false;
            }
        });

    } catch (error) {
        console.error('Unexpected error:', error);
        service().error("Failed to confirm batch: " + error.message);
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

const drawerTitle = computed(() => {
    const isEditing = !!(form.id && form.id !== 0);
    return isEditing ? "Edit Supplier" : "Add Supplier";
});

const openAddClient = () => {
    form.id = null;
    form.supcode = "";
    form.supname = "";
    form.status = true;
    showDetails.value = true;
};

const submit = () => {
    if (!form.supname) {
        service().error("Supplier name is required");
        return;
    }
    if (!form.supcode) {
        service().error("Supplier code is required");
        return;
    }

    const toast = service();

    if (form.id) {
        form.put(route('wms.wm.suppliers.update', form.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully updated!");
                showDetails.value = false;
                router.visit(route('wms.wm.suppliers.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to update supplier");
            },
            onFinish: () => {
                form.reset();
            },
        });
    } else {
        form.post(route('wms.wm.suppliers.store'), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully created!");
                showDetails.value = false;
                router.visit(route('wms.wm.suppliers.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to create supplier");
            },
            onFinish: () => {
                form.reset();
            },
        });
    }
};

const closeDetails = () => {
    showDetails.value = false;
    form.reset();
};
</script>
