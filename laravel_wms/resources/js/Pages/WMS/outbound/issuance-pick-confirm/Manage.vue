<template>
    <WmsLayout>
        <CardBox>
            <SectionTitleLineWithButton
                :icon="'mdiShippingPallet'"
                title="Issuance Pick Confirm"
                main
            >
                <div>
                    <BaseButton
                        :icon="'mdiContentSave'"
                        label="Save"
                        color="info"
                        small
                        class="mr-2"
                        :disabled="!hasSelection"
                        @click="handleSubmit"
                    />
                    <BaseButton
                        @click="emit('triggerTopRightButton', 'Lists')"
                        :icon="'mdiViewList'"
                        label="Issuance List"
                        color="contrast"
                        small
                    />
                </div>
            </SectionTitleLineWithButton>
            <!-- Tabs Header -->
            <div
                class="mb-6 border-b border-gray-200 dark:border-gray-700 overflow-x-auto"
            >
                <ul
                    class="mb-5 flex flex-wrap-mb-px text-sm font-medium text-center whitespace-nowrap"
                >
                    <li class="mr-2">
                        <Tab
                            label="Header Information"
                            name="header"
                            :active-tab="activeTab"
                            @click.prevent="activeTab = 'header'"
                        />
                    </li>
                    <li class="mr-2">
                        <Tab
                            label="Item Details"
                            name="items"
                            :active-tab="activeTab"
                            @click.prevent="activeTab = 'items'"
                        />
                    </li>
                </ul>
            </div>
            <!-- Header Information Tab -->
            <div
                v-show="activeTab === 'header'"
                class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
            ></div>

            <!-- Order Request Tab -->
            <div
                v-show="activeTab === 'header'"
                class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
            >
                <!-- Left Column -->
                <div class="space-y-4">
                    <FormField
                        label="ISSUANCENO"
                        :error="!!form.errors.issuanceno"
                        :error-messages="form.errors.issuanceno"
                    >
                        <FormControl
                            disabled
                            v-model="form.issuanceno"
                            placeholder="issuance Number - Auto Generated"
                            readonly
                        />
                    </FormField>

                    <FormField label="CUSTOMER NAME">
                        <FormControl
                            v-model="form.customer_id"
                            :options="customerOptions"
                            text-by="label"
                            disabled
                            value-by="id"
                            placeholder="Select Customer"
                            @update:model-value="handleCustomerChange"
                        />
                    </FormField>

                    <FormField label="TRANSDATE">
                        <FormControl
                            disabled
                            v-model="form.transdate"
                            type="date"
                        />
                    </FormField>

                    <FormField label="REMARKS">
                        <FormControl
                            disabledv-model="form.remarks"
                            type="textarea"
                            rows="3"
                        />
                    </FormField>
                </div>

                <!-- Right Column -->
                <div class="space-y-4">
                    <FormField label="REFERENCECODE">
                        <FormControl disabled v-model="form.referenceno" />
                    </FormField>

                    <FormField label="DOCUMENTNO">
                        <FormControl disabled v-model="form.documentno" />
                    </FormField>

                    <FormField label="DUEDATE">
                        <FormControl
                            disabled
                            v-model="form.duedate"
                            type="date"
                        />
                    </FormField>
                    <FormField label="STATUS">
                        <FormControl
                            disabled
                            v-model="form.status"
                            type="text"
                            rows="3"
                        />
                    </FormField>
                </div>
            </div>

            <!-- Item Details Tab -->
            <div v-show="activeTab === 'items'" class="mb-2">
                <div v-if="isLoading">
                    <SkeletonLoader type="table" :item-count="5" />
                </div>
                <div v-else>
                    <CoreTable
                        v-if="form.details.length > 0"
                        :key="`items-table-${form.details.length}-${Date.now()}`"
                        :table-rows="form.details"
                        :table-header="itemTableHeader"
                        table-name="receipt-items"
                        :is-paginated="false"
                        :show-total-row="true"
                        :total-columns="[
                            'qtyordered',
                            'qtyserved',
                            'qtybalance',
                            'qtyallocated',
                        ]"
                        :show-total="false"
                        :show-download-csv="false"
                    >
                        <template #action="{ slotProp }">
                            <Checkbox
                                :value="slotProp.id"
                                v-model="slotProp.colIsSelect"
                            />
                        </template>
                    </CoreTable>

                    <div
                        v-else
                        class="text-center py-8 text-gray-500 border border-dashed rounded-lg cursor-pointer"
                    >
                        No items added. Click "Add Items" to add items or paste
                        data here.
                    </div>
                </div>
            </div>
        </CardBox>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Do you want to Proceed?"
            text="Are you sure you want to confirm this pick?"
            confirmText="Yes, Confirm"
            cancelText="Cancel"
            @confirm="onConfirmSave"
            @cancel="onCancelDelete"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, watch, computed, onMounted, nextTick } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import FormControl from "@/Components/FormControl.vue";
import FormField from "@/Components/FormField.vue";
import BaseButton from "@/Components/BaseButton.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButtons from "@/Components/BaseButtons.vue";
import CardBox from "@/Components/CardBox.vue";
import Tab from "@/Components/Tab.vue";
import CoreTable from "@/Components/CoreTable.vue";
import Modal from "@/Components/Modal.vue";
import { toast } from "vue3-toastify";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import Checkbox from "@/Components/Checkbox.vue";
import SkeletonLoader from "@/Components/SkeletonLoader.vue";

const props = defineProps({
    action: {
        type: String,
        default: "Manage",
    },
    formdata: {
        type: Object,
        default: null,
    },
    warehouses: {
        type: Array,
        default: () => [],
    },
    customers: {
        type: Array,
        default: () => [],
    },
    currentWarehouse: {
        type: [String, Number],
        default: null,
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const page = usePage();
const activeTab = ref("header");
const showAddItemModal = ref(false);
const pasteInputRef = ref(null);
const isConfirmOpen = ref(false);
const itemToDelete = ref(null);
const isLoading = ref(false);
const selectedAllocationItem = ref(null);

// Store checked rows
const checkedRows = ref(new Set());
const autoSelected = ref(new Set());

const systemAllocationForm = useForm({
    issuanceDetailIds: [],
    warehouseId: page.props.auth?.warehouse?.id,
    userId: page.props.auth?.user?.id || null,
});

const hasSelection = computed(() => {
    return form.details.some((detail) => detail.colIsSelect);
});

// Main form for issuance data
const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
    issuanceno: "",
    itemmaster_id: 0,
    customer_id: null,
    transdate: new Date().toISOString().split("T")[0],
    duedate: new Date().toISOString().split("T")[0],
    issuancetype: "STD",
    referenceno: "",
    documentno: "",
    remarks: "",
    status: props.formdata?.status,
    createdby: page.props.auth?.user?.name || "",
    details: [], // This will be sent as 'Details' in the submitData
});

const isStatusLocked = computed(() => ["C", "X"].includes(form.status));

const customerOptions = computed(() => {
    return props.customers.map((c) => ({
        id: c.id,
        label: `${c.cuscode || c.id} - ${c.cusname}`,
    }));
});

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return (
        String(currentWarehouseObj.value?.warehouse_type || "").toLowerCase() ===
        "cold"
    );
});
// Item table configuration
const itemTableHeader = computed(() => {
    const headers = [
    { label: "#", fieldName: "index", type: "index" },
    { label: "Confirm", fieldName: "action", type: "slot", slotName: "action" },
    { label: "Inv No", fieldName: "inventory_id" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "UOM", fieldName: "qtyuom", type: "input", inputType: "text" },
    { label: "Order Qty", fieldName: "qtyordered" },
    { label: "Allocated Qty", fieldName: "qtyallocated" },
    { label: "Served Qty", fieldName: "qtyserved" },
    { label: "Balance Qty", fieldName: "qtybalance" },
];
if( isWarehouseCold.value) {
    headers.splice(6, 0, { label: "Total Unit Weight", fieldName: "total_unitweight" });
}
return headers;
});


const onConfirmSave = () => {
    const selectedItems = form.details.filter((detail) => detail.colIsSelect);

    if (selectedItems.length === 0) {
        toast.warning("Please select at least one item to confirm.");
        return;
    }

    const pickConfirmForm = useForm({
        items: selectedItems,
        issuanceno: form.issuanceno,
    });

    pickConfirmForm.post(route("wms.outbound.issuance-pick-confirm.store"), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Items confirmed successfully.");
            emit("triggerTopRightButton", "Lists");
        },
        onError: (errors) => {
            console.error("Error confirming items:", errors);
            toast.error("Failed to confirm items. Please check the form.");
        },
    });
};

const onCancelDelete = () => {
    itemToDelete.value = null;
};

// Watch for formdata changes to populate form
watch(
    () => props.formdata,
    (val) => {
        if (val) {
            // Handle both Header/Details structure (from API) and flat structure (from List)
            const header = val.Header || val;
            const details = val.Details || val.details || [];
            form.issuanceno = header.issuanceno ?? "";
            form.warehouse_id =
                header.warehouse_id ??
                (props.currentWarehouse || page.props.auth?.warehouse?.id);
            form.customer_id = header.customer_id ?? null;
            form.transdate =
                header.transdate?.split("T")[0] ??
                new Date().toISOString().split("T")[0];
            form.duedate =
                header.duedate?.split("T")[0] ??
                new Date().toISOString().split("T")[0];
            form.referenceno = header.referenceno ?? "";
            form.documentno = header.documentno ?? "";
            form.remarks = header.remarks ?? "";
            form.status =
                (header.status ?? "O") === "P" ? "Processing" : "Open";

            // Map details
            if (Array.isArray(details)) {
                form.details = details.map((detail) => ({
                    id: detail.id,
                    itemmaster_id: detail.itemmaster_id,
                    itemcode:
                        detail.itemcode ?? detail.itemMaster?.itemcode ?? "",
                    description:
                        detail.description ??
                        detail.itemMaster?.description ??
                        "",
                    qtyordered: parseFloat(detail.qtyordered) || 0,
                    qtyallocated: parseFloat(detail.qtyallocated) || 0,
                    qtyserved: parseFloat(detail.qtyserved) || 0,
                    qtybalance: parseFloat(detail.qtybalance) || 0,
                    qtyuom: detail.qtyuom ?? "",
                    qtyserved: parseFloat(detail.qtyserved) || 0,
                    lotnumrequired: detail.lotnumrequired ?? "",
                    picklist_id: detail.picklist_id ?? 0,
                    labelno: detail.labelno ?? "",
                    moveqty: detail.moveqty ?? 0,
                    lotnum: detail.lotnum ?? "",
                    manufacturingdate: detail.manufacturingdate ?? null,
                    expirydate: detail.expirydate ?? null,
                    inventory_id: detail.inventory_id ?? 0,
                    status: detail.status ?? "",
                    colIsSelect: false,
                }));
            }
        } else if (props.action === "Add") {
            // Reset form for new record
            form.reset();
            form.warehouse_id =
                props.currentWarehouse || page.props.auth?.warehouse?.id;
            form.transdate = new Date().toISOString().split("T")[0];
            form.duedate = new Date().toISOString().split("T")[0];
            form.status = "O";
            form.createdby = page.props.auth?.user?.name || "";
            form.details = [];
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    isConfirmOpen.value = true;
};

// Function to clear flash messages to prevent duplicates
const clearFlashMessages = () => {
    if (page.props.flash) {
        page.props.flash = {
            success: null,
            error: null,
            message: null,
            warning: null,
            info: null,
        };
    }
};

// Function to show flash messages
const showFlashMessages = () => {
    if (props.flash) {
        if (props.flash.error) {
            toast.error(props.flash.error);
            clearFlashMessages();
        }

        if (props.flash.success) {
            toast.success(props.flash.success);
            clearFlashMessages();
        }

        if (props.flash.message) {
            toast.info(props.flash.message);
            clearFlashMessages();
        }
    }
};

watch(
    () => props.flash,
    (newFlash) => {
        if (newFlash) {
            setTimeout(() => {
                if (newFlash.error) {
                    toast.error(newFlash.error);
                    clearFlashMessages();
                }
                if (newFlash.success) {
                    toast.success(newFlash.success);
                    clearFlashMessages();
                }
                if (newFlash.message) {
                    toast.info(newFlash.message);
                    clearFlashMessages();
                }
            }, 100);
        }
    },
    { deep: true, immediate: true },
);

const getCustomerName = (customerId) => {
    const customer = props.customers.find((c) => c.id === customerId);
    return customer ? customer.cusname : "";
};

const getItemDisplay = (item) => {
    if (!item) {
        return "";
    }

    const code = item.itemcode || "";
    const description = item.description || "";

    if (code && description) {
        return `${code} - ${description}`;
    }

    return code || description;
};

const getNeededQty = (item) => {
    if (!item) return 0;

    const ordered = parseFloat(item.qtyordered) || 0;
    const allocated = parseFloat(item.allocateqty) || 0;
    const served = parseFloat(item.qtyserved) || 0;

    // Calculate remaining quantity needed
    return Math.max(0, ordered - allocated - served);
};

onMounted(() => {
    showFlashMessages();
});
</script>

<style scoped></style>
