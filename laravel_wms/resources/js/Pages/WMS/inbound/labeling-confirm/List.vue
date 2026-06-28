<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiListBox'"
                title="Confirm Labeling"
                main
            >
                <BaseButton
                    :disabled="!hasConfirmSelection"
                    @click="onConfirm"
                    :icon="'mdiCheckCircleOutline'"
                    label="Confirm"
                    color="info"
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
            text="Are you sure you want to confirm this batch?"
            confirmText="Yes, Confirm"
            cancelText="Cancel"
            @confirm="confirmBatch"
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

// Get current warehouse to check warehouse type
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
const isConfirmOpen = ref(false);
const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "O") return "O";
    if (s === false || s === 0 || s === "C") return "C";
    return s;
};
const hasConfirmSelection = computed(() => {
    return checkedRows.value.size > 0;
});
const tableRows = computed(() => {
    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : (props.masterlist?.data ?? []);
    return rows.map((r) => ({
        ...r,
        status: normalizeStatus(r?.status ?? r?.status),
        checked: checkedRows.value.has(r.id),
        // Ensure all required batch fields are available
        movement_id: r.movement_id || r.id || 0,
        receiptdetail_id: r.receiptdetail_id || 0,
        warehouse_id: r.warehouse_id || page.props.warehouse_id || 0,
        receiptno: r.receiptno || "",
        itemcode: r.itemcode || "",
        qtyreceived: parseFloat(r.qtyreceived) || 0,
        qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
        qtyuom: r.qtyuom || "",
        lotnum: r.lotnum || "",
        expirydate: r.expirydate || null,
        manufacturingdate: r.manufacturingdate || null,
        loccode: r.loccode || "",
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
const onConfirm = (item) => {
    if (checkedRows.value.size === 0) {
        service().warning("Please select at least one item to confirm");
        return;
    }
    isConfirmOpen.value = true;
};
const onCancelDelete = () => {
    isConfirmOpen.value = false;
};
// Confirm batch function
const confirmBatch = async () => {
    if (checkedRows.value.size === 0) {
        service().warning("Please select at least one item to confirm");
        return;
    }

    if (isConfirming.value) return;

    isConfirming.value = true;

    try {
        // Get the checked rows data
        const checkedRowsData = tableRows.value.filter((row) =>
            checkedRows.value.has(row.id),
        );
        const checkedIds = checkedRowsData.map((row) => row.id);

        // Prepare batches array according to your controller's expected format
        const batches = checkedRowsData.map((row) => ({
            movement_id: row.movement_id || 0,
            receiptdetail_id: row.rd_id || 0,
            receiptno: row.receiptno || "",
            warehouse_id: row.warehouse_id || page.props.warehouse_id,
            itemcode: row.itemcode || "",
            qtyreceived: row.qtyreceived || 0,
            qtyconfirmed: row.qtyconfirmed || 0,
            qtyuom: row.moveuom || "",
            lotnum: row.lotnum || "",
            expirydate: row.expirydate || null,
            manufacturingdate: row.manufacturingdate || null,
            createdby: page.props.auth?.user?.name || "",
            loccode: row.loccode || "",
            total_unitweight: row.total_unitweight || 0,

        }));

        // OPTION 1: Using Inertia's router (recommended if you have a route)
        router.post(
            route("wms.inbound.confirm-labeling.confirm"),
            {
                batches: batches,
            },
            {
                preserveScroll: true,
                onSuccess: (response) => {
                    service().success("Batch confirmed successfully!");
                    alert(
                        `Batch confirmed successfully! IDs: ${checkedIds.join(", ")}`,
                    );
                    checkedRows.value.clear();
                },
                onError: (errors) => {
                    const errs = Object.values(errors || {});
                    if (errs.length) {
                        service().error(errs[0]);
                    } else {
                        service().error("Failed to confirm batch");
                    }
                },
                onFinish: () => {
                    isConfirming.value = false;
                },
            },
        );

        // Show success message
        service().success("Batch confirmed successfully!");

        // Clear the checked rows
        checkedRows.value.clear();

        // Refresh the page or table data
        router.visit(window.location.pathname, { preserveScroll: true });
    } catch (error) {
        service().error("Failed to confirm batch: " + error.message);
    } finally {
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
        form.put(route("wms.wm.suppliers.update", form.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully updated!");
                showDetails.value = false;
                router.visit(route("wms.wm.suppliers.index"));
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
        form.post(route("wms.wm.suppliers.store"), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully created!");
                showDetails.value = false;
                router.visit(route("wms.wm.suppliers.index"));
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
