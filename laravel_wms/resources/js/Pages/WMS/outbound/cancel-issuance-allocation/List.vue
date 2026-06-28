<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Cancel Issuance Allocation" main>
                <BaseButton
                    @click="onConfirmDelete"
                     :disabled="!hasCancelSelection"
                    :icon="'mdiDelete'"
                    label="Cancel Issuance Allocation"
                    color="danger"
                    small
                />
            </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="userHeader"
                searchable-fields="issuanceno,cusname,itemcode,description,loccode,lotnum,created_at"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
            >
                <template #CheckBatch="{ slotProp }">
                    <Checkbox
                        v-model:checked="slotProp.checked"
                        @update:checked="handleCheckboxChange(slotProp)"
                    />
                </template>

            </CoreTable>
   
        </CardBox>


       <SwalConfirm
        v-model="isConfirmOpen"
        type="warning"
        title="Are you sure?"
        text="Are you sure you want to cancel the selected issuance allocations?"
        confirmText="Yes, Cancel"
        cancelText="Cancel"
        @confirm="cancel"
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

const hasCancelSelection = computed(() => {
    return checkedRows.value.size > 0;
});

const tableRows = computed(() => {

    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data ?? [];
    return rows.map((r) => ({
        ...r,
        checked: checkedRows.value.has(r.id),
        qtyorder: parseFloat(r.qtyorder) || 0,
        qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
    }));

});

const userHeader = [
    { label: "Confirm?", fieldName: "checkbox", type: 'slot', slotName: 'CheckBatch' },
    { label: "Issuance No", fieldName: "issuanceno", type: "link" },
    { label: "Ref No", fieldName: "type" },
    { label: "Customer", fieldName: "cusname" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Discription", fieldName: "description" },
    { label: "Location", fieldName: "loccode" },
    { label: "Qty Ordered", fieldName: "qtyorder", type: "number" },
    { label: "Qty Allocated", fieldName: "qtyconfirmed", type: "number" },
    { label: "UOM", fieldName: "moveuom" },
    { label: "Lot Number", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Inv Status", fieldName: "inventorystatus" },
    { label: "Created At", fieldName: "created_at", type: "datetime" },
];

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
const cancel = async () => {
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
        router.delete(route('wms.outbound.cancel-issuance-allocation.batch-destroy'), {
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
    form.receiptno = row?.issuanceno ?? "";
    form.supname = row?.cusname ?? "";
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
