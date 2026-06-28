<template>
    <WmsLayout>
        <CardBox is-form @submit.prevent="handleSubmit">
            <SectionTitleLineWithButton
                :icon="'mdiTruckDelivery'"
                :title="
                    props.action === 'Add'
                        ? 'Add Issuance Request'
                        : 'Update Issuance Request'
                "
                main
            >
                <BaseButton
                    @click="emit('triggerTopRightButton', 'Lists')"
                    :icon="'mdiViewList'"
                    label="Issuance List"
                    color="contrast"
                    rounded-full
                    small
                />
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
                            :disabled="isStatusLocked"
                            v-model="form.issuanceno"
                            placeholder="issuance Number - Auto Generated"
                            readonly
                        />
                    </FormField>

                    <FormField
                        label="CUSTOMER NAME"
                        :error="!!form.errors.customer_id"
                        :error-messages="form.errors.customer_id"
                        required
                    >
                        <FormControl
                            v-model="form.customer_id"
                            :options="customerOptions"
                            text-by="label"
                            value-by="id"
                            :disabled="isStatusLocked"
                            placeholder="Select Customer"
                            @update:model-value="handleCustomerChange"
                        />
                    </FormField>

                    <FormField
                        label="TRANSDATE"
                        :error="!!form.errors.transdate"
                        :error-messages="form.errors.transdate"
                        required
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.transdate"
                            type="date"
                        />
                    </FormField>

                    <FormField
                        label="REMARKS"
                        :error="!!form.errors.remarks"
                        :error-messages="form.errors.remarks"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.remarks"
                            type="textarea"
                            rows="3"
                        />
                    </FormField>

                     <FormField label="Status" :error="!!form.errors.status" :error-messages="form.errors.status" >
                <FormControl disabled :options="statusOptions" v-model="form.status" class="w-32" />
            </FormField>
                </div>

                <!-- Right Column -->
                <div class="space-y-4">
                    <FormField
                        label="REFERENCECODE"
                        :error="!!form.errors.referenceno"
                        :error-messages="form.errors.referenceno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.referenceno"
                        />
                    </FormField>

                    <FormField
                        label="DOCUMENTNO"
                        :error="!!form.errors.documentno"
                        :error-messages="form.errors.documentno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.documentno"
                        />
                    </FormField>

                    <FormField
                        label="DUEDATE"
                        :error="!!form.errors.duedate"
                        :error-messages="form.errors.duedate"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.duedate"
                            type="date"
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
                    <!-- Add Items Button and Paste Notice -->
                    <div class="mb-4 flex justify-between items-center">
                        <div>
                            <BaseButton
                                @click="showAddItemModal = true"
                                :icon="'mdiPlusBox'"
                                label="Add Items"
                                color="info"
                                small
                                :disabled="isStatusLocked"
                            />
                        </div>
                        <div class="text-sm text-gray-500">
                            Tip: Click on the table below and paste
                            tab-delimited data
                        </div>
                    </div>

                    <!-- Hidden textarea for paste handling -->
                    <textarea
                        ref="pasteInputRef"
                        class="absolute opacity-0 w-0 h-0"
                        @paste="handlePaste"
                        :disabled="isStatusLocked"
                    />

                    <!-- Items Table -->
                    <div
                        tabindex="0"
                        class="paste-target"
                        @focus="onTableFocus"
                        @click="focusPasteInput"
                        @paste="handlePasteDirect"
                        :disabled="isStatusLocked"
                    >
                        <CoreTable
                            v-if="form.details.length > 0"
                            :key="`items-table-${form.details.length}-${Date.now()}`"
                            :table-rows="form.details"
                            :table-header="itemTableHeader"
                            table-name="receipt-items"
                            :is-paginated="false"
                            :show-total-row="true"
                            :total-columns="totalColumns"
                            :show-total="false"
                            :show-download-csv="false"
                        >
                            <template #qtyordered="{ slotProp }">
                                <FormControl
                                    v-model="slotProp.qtyordered"
                                    type="number"
                                    step="0.01"
                                    :min="0"
                                    class="w-24 px-2 py-1 rounded border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                    @update:model-value="
                                        () => recomputeRowTotalUnitWeight(slotProp)
                                    "
                                    @click.stop
                                    :disabled="isStatusLocked"
                                />
                            </template>

                             <!-- UOM Template -->
                            <template #uom="{ slotProp }">
                                <div
                                    v-if="slotProp.isSubRow"
                                    class="text-gray-600"
                                >
                                    {{ slotProp.parentItem?.qtyuom ?? "" }}
                                </div>
                                <div v-else>
                                    <FormControl
                                        v-model="slotProp.qtyuom"
                                        :disabled="
                                            isStatusLocked || !!form.poheader_id
                                        "
                                        :options="getUomOptions(slotProp)"
                                        input-class="w-24"
                                        @click.stop
                                    />
                                </div>
                            </template>

                            <template #total_unitweight="{ slotProp }">
                                <div class="flex items-center gap-1">
                                    <FormControl
                                        v-model="slotProp.total_unitweight"
                                        type="text"
                                        class="w-24 px-2 py-1 rounded border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                        @keypress="enforceNumericInput"
                                        @click.stop
                                        :disabled="isStatusLocked"
                                        @change="
                                            () =>
                                                handleTotalWeightChange(
                                                    slotProp,
                                                )
                                        "
                                    />
                                    <span
                                        class="text-xs text-gray-500 font-bold"
                                        >KG</span
                                    >
                                </div>
                            </template>

                            <template #lotnumrequired="{ slotProp }">
                                <FormControl
                                    v-model="slotProp.lotnumrequired"
                                    :disabled="isStatusLocked"
                                    type="text"
                                    class="w-44 px-2 py-1 rounded border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                    @click.stop
                                />
                            </template>

                            <template #action="{ slotProp }">
                                <BaseButton
                                    :icon="'mdiDelete'"
                                    size="20"
                                    color="danger"
                                    @click="removeItem(slotProp)"
                                    :disabled="isStatusLocked"
                                />
                            </template>
                        </CoreTable>

                        <div
                            v-else
                            class="text-center py-8 text-gray-500 border border-dashed rounded-lg cursor-pointer"
                        >
                            No items added. Click "Add Items" to add items or
                            paste data here.
                        </div>
                    </div>
                </div>
            </div>

            <BaseButtons class="mt-6 flex justify-end">
                <BaseButton
                    type="submit"
                    color="info"
                    label="Save"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                />

            </BaseButtons>
        </CardBox>

        <!-- Add Item Modal -->
        <Modal
            :show="showAddItemModal"
            maxWidth="2xl"
            @close="showAddItemModal = false"
        >
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Add Items
                </h2>
                <AddEditForm
                    :existing-items="form.details"
                    @close="showAddItemModal = false"
                    @save="handleAddItems"
                />
            </div>
        </Modal>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Are you sure you want to remove this item?"
            confirmText="Yes, Remove"
            cancelText="Cancel"
            @confirm="onConfirmDelete"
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
import AddEditForm from "./widgets/AddEditForm.vue";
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

// Main form for issuance data
const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
    issuanceno: "",
    customer_id: null,
    transdate: new Date().toISOString().split("T")[0],
    duedate: new Date().toISOString().split("T")[0],
    issuancetype: "I01",
    referenceno: "",
    documentno: "",
    remarks: "",
    status: "O",
    createdby: page.props.auth?.user?.name || "",
    details: [], // This will be sent as 'Details' in the submitData
});

// Create a separate form for the bulk items API call
const bulkItemsForm = useForm({
    warehouse_id: page.props.auth?.warehouse?.id,
    itemCodes: [],
});

const statusOptions = [
    { text: "Open", value: "O" },
    { text: "Pending", value: "P" },
    { text: "Completed", value: "C" },
    { text: "Cancelled", value: "X" },
];

const isStatusLocked = computed(() => ["P", "C", "X"].includes(form.status));

const customerOptions = computed(() => {
    return props.customers.map((c) => ({
        id: c.id,
        label: `${c.cuscode || c.id} - ${c.cusname}`,
    }));
});

// Item table configuration
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return (
        String(currentWarehouseObj.value?.warehouse_type || "").toLowerCase() ===
        "cold"
    );
});

const getUomOptions = (row) => {
    const base = row?.parentItem ? row?.parentItem : row;
    const options = [base?.handlingunit, base?.eachuom, base?.qtyuom].filter(
        Boolean,
    );

    return [...new Set(options)];
};

const itemTableHeader = computed(() => {
    const headers = [
        { label: "#", fieldName: "index", type: "index" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Description", fieldName: "description" },
        { label: "UOM", fieldName: "qtyuom", type: "slot", slotName: "uom" },
        {
            label: "Qty Order",
            fieldName: "qtyordered",
            type: "slot",
            slotName: "qtyordered",
        },
        { label: "Qty Allocated", fieldName: "qtyallocated" },
        { label: "Qty Confirmed", fieldName: "qtypicked" },
        { label: "Qty Served", fieldName: "qtyserved" },
    ];

    if (isWarehouseCold.value) {
        headers.push({
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
            type: "slot",
            slotName: "total_unitweight",
        });
    }

    headers.push({
        label: "lotnum (optional)",
        fieldName: "lotnumrequired",
        type: "slot",
        slotName: "lotnumrequired",
    });
    headers.push({
        label: "Action",
        fieldName: "action",
        type: "slot",
        slotName: "action",
    });

    return headers;
});

const totalColumns = computed(() => {
    const cols = ["qtyordered", "qtyserved", "qtyallocated", "qtypicked"];
    if (isWarehouseCold.value) cols.push("total_unitweight");
    return cols;
});

const formatWeight = (value) => {
    const n = parseFloat(value);
    if (!Number.isFinite(n)) return "0.00";
    return n.toFixed(2);
};

const enforceNumericInput = (event) => {
    const charCode = event.which ? event.which : event.keyCode;
    if (charCode !== 46 && charCode > 31 && (charCode < 48 || charCode > 57)) {
        event.preventDefault();
        return;
    }
    if (charCode === 46) {
        const val = event.target.value;
        if (val && val.includes(".")) {
            event.preventDefault();
        }
    }
};

const handleTotalWeightChange = (row) => {
    if (!row) return;
    row.total_weight_manual = true;
    const n = parseFloat(row.total_unitweight);
    row.total_unitweight = Number.isFinite(n) ? n : 0;
};

const recomputeRowTotalUnitWeight = (row) => {
    if (!isWarehouseCold.value || !row) return;
    if (row.total_weight_manual) return;
    const qty = parseFloat(row.qtyordered) || 0;
    const unitweight = parseFloat(row.unitweight) || 0;
    row.total_unitweight = qty * unitweight;
};

// Handle customer change
const handleCustomerChange = (customerId) => {
    const selectedCustomer = props.customers.find((c) => c.id === customerId);
    if (selectedCustomer) {


        const baseDate = form.transdate ? new Date(form.transdate) : new Date();
        const leadtime =
            typeof selectedCustomer.leadtime === "number"
                ? selectedCustomer.leadtime
                : parseInt(selectedCustomer.leadtime || 0, 10);

        if (!Number.isNaN(leadtime) && leadtime >= 0) {
            baseDate.setDate(baseDate.getDate() + leadtime);
            form.duedate = baseDate.toISOString().split("T")[0];
        }
    }
};

// Handle adding items from modal - FIXED VERSION
const handleAddItems = (items) => {


    if (!items || items.length === 0) {
        toast.warning("No items selected to add.");
        showAddItemModal.value = false;
        return;
    }

    // Generate unique IDs for new items
    const currentLength = form.details.length;
    const newItems = items.map((item, index) => ({
        id: `temp-${Date.now()}-${index}`,
        itemmaster_id: item.itemmaster_id || item.id,
        itemcode: item.itemcode,
        description: item.description,
        qtyordered: 0,
        qtyuom: item.eachuom || "EA",
        eachuom: item.eachuom || "EA",
        handlingunit: item.handlingunit || null,
        unitweight: parseFloat(item.unitweight ?? item.itemMaster?.unitweight) || 0,
        total_unitweight: 0,
        total_weight_manual: false,
        qtyserved: 0,
        qtyallocated: 0,
        qtypicked: 0,
        lotnumrequired: "",
    }));

    // Add new items to existing items
    form.details = [...form.details, ...newItems];
    form.details.forEach((d) => recomputeRowTotalUnitWeight(d));

    // Show success message
    toast.success(`Added ${items.length} item(s) to the receipt.`);

    // Close modal after a short delay
    setTimeout(() => {
        showAddItemModal.value = false;
    }, 300);
};

// Remove item from details - FIXED VERSION
const removeItem = (item) => {
    itemToDelete.value = item;
    isConfirmOpen.value = true;
};

const onConfirmDelete = () => {
    if (itemToDelete.value) {
        // Find the item by its unique ID
        const index = form.details.findIndex(
            (detail) => detail.id === itemToDelete.value.id,
        );

        if (index > -1) {
            // Remove the item
            form.details.splice(index, 1);

            toast.success("Item removed");
        } else {
            toast.error("Item not found");
        }

        itemToDelete.value = null;
    }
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
            form.issuancetype = header.issuancetype ?? "I01";
            form.documentno = header.documentno ?? "";
            form.remarks = header.remarks ?? "";
            form.status = header.status ?? "O";

            // Map details
            if (Array.isArray(details)) {
                form.details = details.map((detail) => ({
                    id:
                        detail.id ||
                        `detail-${detail.itemmaster_id}-${Date.now()}`,
                    itemmaster_id: detail.itemmaster_id,
                    itemcode:
                        detail.itemcode ?? detail.itemMaster?.itemcode ?? "",
                    description:
                        detail.description ??
                        detail.itemMaster?.description ??
                        "",
                    qtyordered: parseFloat(detail.qtyordered) || 0,
                    qtyuom: detail.qtyuom ?? "",
                    unitweight:
                        parseFloat(
                            detail.unitweight ?? detail.itemMaster?.unitweight,
                        ) || 0,
                    total_unitweight:
                        detail.total_unitweight !== null &&
                        detail.total_unitweight !== undefined
                            ? parseFloat(detail.total_unitweight) || 0
                            : (parseFloat(detail.qtyordered) || 0) *
                              (parseFloat(
                                  detail.unitweight ??
                                      detail.itemMaster?.unitweight,
                              ) || 0),
                    total_weight_manual:
                        detail.total_unitweight !== null &&
                        detail.total_unitweight !== undefined,
                    qtyserved: parseFloat(detail.qtyserved) || 0,
                    qtyallocated: parseFloat(detail.qtyallocated) || 0,
                    qtypicked: parseFloat(detail.qtypicked) || 0,
                    lotnumrequired: detail.lotnumrequired ?? "",
                }));
                form.details.forEach((d) => recomputeRowTotalUnitWeight(d));
            }
        } else if (props.action === "Add") {
            // Reset form for new record
            form.reset();
            form.warehouse_id =
                props.currentWarehouse || page.props.auth?.warehouse?.id;
            form.transdate = new Date().toISOString().split("T")[0];
            form.duedate = new Date().toISOString().split("T")[0];
            form.issuancetype = "I01";
            form.status = "O";
            form.createdby = page.props.auth?.user?.name || "";
            form.details = [];
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    if (isStatusLocked.value) {
        toast.warning("Cannot save changes in current status.");
        return;
    }

    if (!form.details.length) {
        toast.warning("Please add at least one item with quantity.");
        activeTab.value = "items";
        return;
    }

    const hasInvalidQty = form.details.some((detail) => {
        const qty = parseFloat(detail.qtyordered);
        return Number.isNaN(qty) || qty <= 0;
    });

    if (hasInvalidQty) {
        toast.warning(
            "Quantity Request must be greater than zero for all items.",
        );
        activeTab.value = "items";
        return;
    }

    const isEdit =
        !!props.formdata?.id ||
        (props.formdata?.Header && props.formdata.Header.id);
    const issuanceId = isEdit
        ? props.formdata.Header?.id || props.formdata.id
        : null;

    const submitData = {
        warehouse_id: form.warehouse_id,
        customer_id: form.customer_id,
        transdate: form.transdate,
        issuancetype: form.issuancetype,
        duedate: form.duedate,
        referenceno: form.referenceno,
        documentno: form.documentno,
        remarks: form.remarks,
        status: form.status,
        createdby: form.createdby,
        Details: form.details.map((detail) => {
            const detailData = {
                itemmaster_id: parseInt(detail.itemmaster_id) || 0,
                qtyordered: parseFloat(detail.qtyordered) || 0,
                qtyserved: parseFloat(detail.qtyserved) || 0,
                qtyuom: detail.qtyuom || "EA",
                lotnumrequired: detail.lotnumrequired || null,
                description: detail.description || "",
            };

            if (isWarehouseCold.value) {
                detailData.total_unitweight =
                    parseFloat(detail.total_unitweight) || 0;
            }

            // If it's an edit, include the ID for existing details
            if (detail.id && !detail.id.toString().startsWith("temp-")) {
                detailData.id = detail.id;
            }

            return detailData;
        }),
    };

    if (isEdit) {
        // Add updatedby field for updates
        submitData.updatedby = page.props.auth?.user?.name || "";

        form.transform(() => submitData).put(
            `/wms/outbound/issuance-request/${issuanceId}`,
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (pageObj) => {
                    const flash = pageObj?.props?.flash || {};
                    if (flash.error) {
                        toast.error(flash.error);
                        return;
                    }
                    const msg =
                        flash.success ||
                        "Issuance request updated successfully.";
                    toast.success(msg);
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {

                    const messages = [];

                    if (errors && typeof errors === "object") {
                        if (
                            errors.message &&
                            typeof errors.message === "string"
                        ) {
                            messages.push(errors.message);
                        }

                        Object.keys(errors).forEach((key) => {
                            if (key === "message") {
                                return;
                            }

                            const value = errors[key];

                            if (Array.isArray(value)) {
                                value.forEach((msg) => {
                                    if (typeof msg === "string") {
                                        messages.push(msg);
                                    }
                                });
                            } else if (typeof value === "string") {
                                messages.push(value);
                            }
                        });
                    } else if (typeof errors === "string") {
                        messages.push(errors);
                    }

                    if (messages.length > 0) {
                        toast.error(messages.join("\n"));
                    } else {
                        toast.error(
                            "Failed to update issuance request. Please check the form.",
                        );
                    }
                },
            },
        );
    } else {
        form.transform(() => submitData).post(
            "/wms/outbound/issuance-request",
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (pageObj) => {
                    const flash = pageObj?.props?.flash || {};
                    if (flash.error) {
                        toast.error(flash.error);
                        return;
                    }
                    const msg =
                        flash.success ||
                        "Issuance request created successfully.";
                    toast.success(msg);
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {

                    const messages = [];

                    if (errors && typeof errors === "object") {
                        if (
                            errors.message &&
                            typeof errors.message === "string"
                        ) {
                            messages.push(errors.message);
                        }

                        Object.keys(errors).forEach((key) => {
                            if (key === "message") {
                                return;
                            }

                            const value = errors[key];

                            if (Array.isArray(value)) {
                                value.forEach((msg) => {
                                    if (typeof msg === "string") {
                                        messages.push(msg);
                                    }
                                });
                            } else if (typeof value === "string") {
                                messages.push(value);
                            }
                        });
                    } else if (typeof errors === "string") {
                        messages.push(errors);
                    }

                    if (messages.length > 0) {
                        toast.error(messages.join("\n"));
                    } else {
                        toast.error(
                            "Failed to create issuance request. Please check the form.",
                        );
                    }
                },
            },
        );
    }
};

// Paste functionality using Inertia
const focusPasteInput = () => {
    if (isStatusLocked.value) {
        toast.warning("Action not allowed in current status.");
        return;
    }
    if (pasteInputRef.value) {
        pasteInputRef.value.focus();
    }
};

const handlePasteDirect = (event) => {
    event.preventDefault();
    if (pasteInputRef.value) {
        pasteInputRef.value.focus();
    }
};

const handlePaste = async (event) => {
    try {
        isLoading.value = true;
        let pastedText = event.clipboardData?.getData("text") || "";
        event.preventDefault();

        if (!pastedText.trim()) {
            toast.warning("No text pasted.");
            return;
        }

        // Check if warehouse is selected
        if (!form.warehouse_id) {
            toast.warning("Please select a warehouse first.");
            return;
        }

        // Parse the pasted data
        const rows = pastedText.split(/\r\n|\n|\r/).filter((row) => row.trim());
        if (!rows.length) {
            toast.warning("No valid rows found in pasted text.");
            return;
        }

        // Parse each row
        const parsedItems = rows
            .map((row) => {
                // Use tab as delimiter (most common for spreadsheet data)
                const cols = row.split(/\t/).map((col) => col.trim());
                if (cols.length === 0) return null;

                let itemcode = "";
                let description = "";
                let qtyordered = 1;
                let qtyuom = "EA";

                if (cols.length === 1) {
                    // Only item code
                    itemcode = cols[0];
                } else if (cols.length === 2) {
                    // Item code + quantity or description
                    itemcode = cols[0];
                    const secondCol = cols[1];
                    const parsedQty = parseFloat(secondCol);
                    if (!isNaN(parsedQty)) {
                        qtyordered = parsedQty;
                    } else {
                        description = secondCol;
                    }
                } else if (cols.length >= 3) {
                    itemcode = cols[0];
                    description = cols[1];

                    if (cols.length >= 4) {
                        const thirdCol = cols[2];
                        const fourthCol = cols[3];
                        const thirdNum = parseFloat(thirdCol);
                        const fourthNum = parseFloat(fourthCol);

                        if (!isNaN(thirdNum) && isNaN(fourthNum)) {
                            qtyordered = thirdNum;
                            qtyuom = fourthCol || qtyuom;
                        } else if (isNaN(thirdNum) && !isNaN(fourthNum)) {
                            qtyuom = thirdCol;
                            qtyordered = fourthNum;
                        } else if (!isNaN(thirdNum) && !isNaN(fourthNum)) {
                            qtyordered = thirdNum;
                            qtyuom = fourthCol;
                        } else {
                            qtyuom = thirdCol;
                        }
                    } else {
                        const thirdCol = cols[2];
                        const thirdNum = parseFloat(thirdCol);
                        if (!isNaN(thirdNum)) {
                            qtyordered = thirdNum;
                        } else {
                            qtyuom = thirdCol;
                        }
                    }
                }

                if (!itemcode) return null;

                return {
                    itemcode,
                    description,
                    qtyordered,
                    qtyuom,
                };
            })
            .filter((item) => item !== null);

        if (parsedItems.length === 0) {
            toast.warning("No valid item data found in paste.");
            return;
        }

        // Filter out items that already exist in form.details
        const existingItemCodes = form.details.map((detail) => detail.itemcode);
        const uniqueParsedItems = parsedItems.filter(
            (parsed) => !existingItemCodes.includes(parsed.itemcode),
        );

        if (uniqueParsedItems.length === 0) {
            toast.warning("All pasted items already exist in the receipt.");
            return;
        }

        // Get unique item codes for lookup
        const itemCodes = [
            ...new Set(uniqueParsedItems.map((p) => p.itemcode)),
        ];

        // Prepare bulk items form with current warehouse_id
        bulkItemsForm.warehouse_id = form.warehouse_id;
        bulkItemsForm.itemCodes = itemCodes;

        // Make the API call using Inertia's post method
        bulkItemsForm.post("/wms/inbound/receipts/bulk-items", {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (response) => {
                let itemsData = [];
                let notFoundCodes = [];

                // Try to get data from different possible response structures
                if (response.props.flash && response.props.flash.data) {
                    itemsData = response.props.flash.data.items || [];
                    notFoundCodes =
                        response.props.flash.data.notFoundCodes || [];
                } else if (response.props.success && response.props.data) {
                    itemsData = response.props.data.items || [];
                    notFoundCodes = response.props.data.notFoundCodes || [];
                } else if (response.props.items) {
                    itemsData = response.props.items;
                } else if (Array.isArray(response.props)) {
                    itemsData = response.props;
                }

                // Create a map for quick lookup
                const itemMap = new Map();
                itemsData.forEach((item) => {
                    itemMap.set(item.itemcode || item.itemCode, item);
                });

                // Add new items to the form
                const currentLength = form.details.length;
                const newItems = uniqueParsedItems
                    .map((parsed, index) => {
                        const itemData = itemMap.get(parsed.itemcode);

                        // Skip if item not found
                        if (
                            !itemData &&
                            notFoundCodes.includes(parsed.itemcode)
                        ) {
                            return null;
                        }

                        return {
                            id: `temp-${Date.now()}-${index}`,
                            itemmaster_id: itemData?.id || 0,
                            itemcode: parsed.itemcode,
                            description:
                                parsed.description ||
                                itemData?.description ||
                                itemData?.itemdesc ||
                                `Item ${parsed.itemcode}`,
                            qtyordered: parsed.qtyordered,
                            qtyuom: itemData?.eachuom || parsed.qtyuom || "EA",
                            eachuom: itemData?.eachuom || "EA",  // Add this
                            handlingunit: itemData?.handlingunit || null,
                            qtyserved: 0,
                            qtyallocated: 0,
                            qtypicked: 0,
                        };
                    })
                    .filter((item) => item !== null);

                if (newItems.length === 0) {
                    if (notFoundCodes.length > 0) {
                        toast.warning(
                            `No items added. Could not find: ${notFoundCodes.join(", ")}`,
                        );
                    } else {
                        toast.warning("No valid items found to add.");
                    }
                    bulkItemsForm.reset();
                    return;
                }

                // Add new items to existing items
                form.details = [...form.details, ...newItems];

                // Show success message
                const skippedItems =
                    parsedItems.length - uniqueParsedItems.length;
                let message = `Successfully added ${newItems.length} item(s).`;

                if (skippedItems > 0) {
                    message += ` ${skippedItems} duplicate item(s) skipped.`;
                }

                if (notFoundCodes.length > 0) {
                    toast.warning(
                        `${message} Could not find: ${notFoundCodes.join(", ")}`,
                    );
                } else {
                    toast.success(message);
                }

                // Reset bulk items form
                bulkItemsForm.reset();
            },
            onError: (errors) => {


                let errorMessage = "Failed to validate items";
                if (errors.message) {
                    errorMessage = errors.message;
                } else if (errors.warehouse_id) {
                    errorMessage = `Warehouse error: ${errors.warehouse_id.join(", ")}`;
                } else if (errors.itemCodes) {
                    errorMessage = `Item codes error: ${errors.itemCodes.join(", ")}`;
                }

                toast.error(errorMessage);

                // Option: Add items without validation
                const addWithoutValidation = confirm(
                    `${errorMessage}. Add items without validation?`,
                );
                if (addWithoutValidation) {
                    addItemsWithoutValidation(uniqueParsedItems);
                }
            },
        });
    } catch (error) {
    
        toast.error("Error processing pasted data: " + error.message);
    } finally {
        isLoading.value = false;
    }
};

// Helper function to add items without API validation
const addItemsWithoutValidation = (parsedItems) => {
    const currentLength = form.details.length;
    const newItems = parsedItems.map((parsed, index) => ({
        id: `temp-${Date.now()}-${index}`,
        itemmaster_id: 0,
        itemcode: parsed.itemcode,
        description: parsed.description || `Item ${parsed.itemcode}`,
        qtyordered: parsed.qtyordered,
        qtyuom: parsed.qtyuom || "EA",
        qtyserved: 0,
        qtyallocated: 0,
        qtypicked: 0,
        lotnumrequired: "",
    }));

    // Add new items to existing items
    form.details = [...form.details, ...newItems];

    toast.success(`Added ${newItems.length} item(s) without validation.`);
};

const onTableFocus = () => {
    // Table focus handler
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

onMounted(() => {
    showFlashMessages();
});
</script>

<style scoped>
.paste-target {
    cursor: text;
    min-height: 200px;
}

.paste-target:focus {
    outline: 2px dashed #3b82f6;
    outline-offset: 2px;
    border-radius: 4px;
}
</style>
