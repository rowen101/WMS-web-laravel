<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Cancel Labeling" main>
                <BaseButton
                    @click="onConfirmDelete"
                     :disabled="!hasCancelSelection"
                    :icon="'mdiDelete'"
                    label="Cancel"
                    color="danger"
                    small
                />
            </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="client_code,client_name,is_active,created_at"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
            >
                <template #CheckBatch="{ slotProp }">
                    <Checkbox
                        v-model="slotProp.checked"
                        @change="handleCheckboxChange(slotProp)"
                    />
                </template>

            </CoreTable>

        </CardBox>

        <AsideDrawer
            :title="drawerTitle"
            :is-open="showDetails"
            @closeDrawer="showDetails = false"
            class="shadow-lg shadow-blue-500/50"
        >
            <FormField label="Receipt No">
                <FormControl v-model="form.receiptno" />
            </FormField>

            <FormField label="Supplier Code">
                <FormControl v-model="form.supcode" />
            </FormField>

            <FormField label="Active">
                <Checkbox v-model:checked="form.status" />
            </FormField>
            <BaseButtons>
                <BaseButton
                    :icon="'mdiContentSave'"
                    color="info"
                    rounded-full
                    small
                    label="Save"

                    @click="submit"
                />
                <BaseButton
                    :icon="'mdiClose'"
                    color="danger"
                    rounded-full
                    small
                    label="Cancel"
                    @click="closeDetails"
                />
            </BaseButtons>
        </AsideDrawer>
       <SwalConfirm
        v-model="isConfirmOpen"
        type="warning"
        title="Are you sure?"
        text="Are you sure you want to cancel this batch?"
        confirmText="Yes, Cancel"
        cancelText="Cancel"
        @confirm="cancelBatch"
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

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const hasCancelSelection = computed(() => {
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
        qtyreceived: parseFloat(r.qtyreceived) || 0,
        qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
        qtyuom: r.qtyuom || '',
        lotnum: r.lotnum || '',
        expirydate: r.expirydate || null,
        manufacturingdate: r.manufacturingdate || null,
        loccode: r.loccode || '',
        pallet_id: r.pallet_id || null,
        pallet_series_code: r.pallet_series_code || "",
        total_unitweight: parseFloat(r.total_unitweight) || 0,


    }));

});

const itemTableHeader = computed(() => {
    const headers = [
       {
        label: "Confirm?",
        fieldName: "checkbox",
        type: "slot",
        slotName: "CheckBatch",
    },
    { label: "Receipt No", fieldName: "receiptno", type: "link" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Discription", fieldName: "description" },
    { label: "Qty", fieldName: "qtyconfirmed", type: "number" },
    { label: "UOM", fieldName: "moveuom" },
    { label: "Lot Number", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Inv Status", fieldName: "inventorystatus" },
    { label: "Created At", fieldName: "created_at", type: "datetime" },
]
    if (isWarehouseCold.value) {
        headers.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }

    return headers;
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
const cancelBatch = async () => {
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

        console.log('Sending data:', data); // For debugging

        // Use router.delete() since it's a DELETE route
        router.delete(route('wms.inbound.cancel-labeling.destroy'), {
            data: data,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (response) => {
                if (response.props.flash?.success) {
                    service().success(response.props.flash.success);
                } else {
                    service().success("Batch cancelled successfully!");
                }
                checkedRows.value.clear();
                router.reload({ only: ['tableRows'] });
            },
            onError: (errors) => {
                console.error('Error response:', errors); // For debugging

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
        console.error('Unexpected error:', error);
        service().error("Failed to cancel batch: " + error.message);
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
