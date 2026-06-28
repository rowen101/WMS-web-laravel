<template>
    <WmsLayout>
        <CardBox is-form @submit.prevent="handleSubmit">
            <SectionTitleLineWithButton
                :icon="'mdiTruckDelivery'"
                :title="
                    props.action === 'Add'
                        ? 'Add Received Shipment'
                        : 'Update Received Shipment'
                "
                main
            >
                <BaseButton
                    @click="emit('triggerTopRightButton', 'Lists')"
                    :icon="'mdiViewList'"
                    label="Receipt List"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>

            <!-- Tabs Header -->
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
                        label="Delivery Details"
                        name="delivery"
                        :active-tab="activeTab"
                        @click.prevent="activeTab = 'delivery'"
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

            <!-- Header Information Tab -->
            <div
                v-show="activeTab === 'header'"
                class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
            >
                <div>
                    <FormField
                        help="Auto Generate"
                        label="Receipt no."
                        :error="!!form.errors.receiptno"
                        :error-messages="form.errors.receiptno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.receiptno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="PO Number"
                        :error="!!form.errors.poheader_id"
                        :error-messages="form.errors.poheader_id"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.poheader_id"
                            :options="poOptions"
                            text-by="label"
                            value-by="id"
                            placeholder="Select PO"
                            @update:model-value="handlePoChange"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Supplier"
                        :error="!!form.errors.supplier_id"
                        :error-messages="form.errors.supplier_id"
                        required
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.supplier_id"
                            :options="supplierOptions"
                            text-by="supname"
                            value-by="id"
                            placeholder="Select Supplier"
                            @update:model-value="handleSupplierChange"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Receipt Date"
                        :error="!!form.errors.receiptdate"
                        :error-messages="form.errors.receiptdate"
                        required
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.receiptdate"
                            type="date"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Reference Number"
                        :error="!!form.errors.referenceno"
                        :error-messages="form.errors.referenceno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.referenceno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Document Number"
                        :error="!!form.errors.documentno"
                        :error-messages="form.errors.documentno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.documentno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Document Date"
                        :error="!!form.errors.documentdate"
                        :error-messages="form.errors.documentdate"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.documentdate"
                            type="date"
                        />
                    </FormField>
                </div>

                <div>
                    <FormField
                        label="Status"
                        :error="!!form.errors.status"
                        :error-messages="form.errors.status"
                    >
                        <FormControl
                            disabled
                            :options="statusOptions"
                            v-model="form.status"
                            class="w-32"
                        />
                    </FormField>
                </div>
                <div class="md:col-span-2">
                    <FormField
                        label="Remarks"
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
                </div>
            </div>

            <!-- Delivery Details Tab -->
            <div
                v-show="activeTab === 'delivery'"
                class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
            >
                <div>
                    <FormField
                        label="Delivery Number"
                        :error="!!form.errors.deliveryno"
                        :error-messages="form.errors.deliveryno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.deliveryno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Trucker"
                        :error="!!form.errors.trucker"
                        :error-messages="form.errors.trucker"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.trucker"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Plate Number"
                        :error="!!form.errors.plateno"
                        :error-messages="form.errors.plateno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.plateno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="CV Number"
                        :error="!!form.errors.cvno"
                        :error-messages="form.errors.cvno"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.cvno"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Driver"
                        :error="!!form.errors.driver"
                        :error-messages="form.errors.driver"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.driver"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Arrival Date & Time"
                        :error="!!form.errors.arrivaldate"
                        :error-messages="form.errors.arrivaldate"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.arrivaldate"
                            type="datetime-local"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Unloading Start"
                        :error="!!form.errors.unloadingstart"
                        :error-messages="form.errors.unloadingstart"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.unloadingstart"
                            type="datetime-local"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Unloading Finish"
                        :error="!!form.errors.unloadingfinish"
                        :error-messages="form.errors.unloadingfinish"
                    >
                        <FormControl
                            :disabled="isStatusLocked"
                            v-model="form.unloadingfinish"
                            type="datetime-local"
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
                                :disabled="isStatusLocked || !!form.poheader_id"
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
                    />

                    <!-- Items Table with Sub-row Support for Cold Storage -->
                    <div
                        tabindex="0"
                        class="paste-target"
                        @focus="onTableFocus"
                        @click="focusPasteInput"
                        @paste="handlePasteDirect"
                    >
                        <CoreTable
                            v-if="form.details.length > 0"
                            :key="`items-table-${form.details.length}-${Date.now()}`"
                            :table-rows="form.details"
                            :table-header="itemTableHeader"
                            table-name="receipt-items"
                            :is-paginated="false"
                            :show-total-row="false"
                            :show-total="false"
                            :show-download-csv="false"
                            :has-sub-rows="isWarehouseCold"
                            :is-expanded="true"
                        >
                            <!-- Item Code Template -->
                            <template #itemcode="{ slotProp }">
                                <span
                                    v-if="!slotProp.isSubRow"
                                    class="font-bold"
                                >
                                    {{ slotProp.itemcode }}
                                </span>
                            </template>

                            <!-- Description Template -->
                            <template #description="{ slotProp }">
                                <span
                                    :class="
                                        slotProp.isSubRow
                                            ? 'text-gray-600 italic'
                                            : 'font-medium'
                                    "
                                >
                                    {{
                                        slotProp.isSubRow
                                            ? `${slotProp.parentItem?.description ?? ""} (split lot)`
                                            : slotProp.description
                                    }}
                                </span>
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

                            <!-- Quantity Received Template -->
                            <template #qtyreceived="{ slotProp }">
                                <div class="flex items-center gap-1">
                                    <FormControl
                                        v-model="slotProp.qtyreceived"
                                        :disabled="
                                            isStatusLocked || !!form.poheader_id
                                        "
                                        type="text"
                                        class="w-20"
                                        @keypress="enforceNumericInput"
                                        @click.stop
                                        @change="
                                            (val) =>
                                                handleQuantityChange(
                                                    slotProp,
                                                    val,
                                                )
                                        "
                                    />
                                </div>
                            </template>

                            <!-- Total Weight Template (Cold Storage Only) -->
                            <template #total_unitweight="{ slotProp }">
                                <div class="flex items-center gap-1">
                                    <FormControl
                                        v-model="slotProp.total_unitweight"
                                        :disabled="
                                            isStatusLocked || !!form.poheader_id
                                        "
                                        type="text"
                                        class="w-24"
                                        @keypress="enforceNumericInput"
                                        @click.stop
                                        @change="
                                            (val) =>
                                                handleWeightChange(
                                                    slotProp,
                                                    val,
                                                )
                                        "
                                    />
                                    <span
                                        class="text-xs text-gray-500 font-bold"
                                        >KG</span
                                    >
                                </div>
                            </template>

                            <!-- Action Template -->
                            <template #action="{ slotProp }">
                                <div class="flex gap-2 justify-center">
                                    <!-- Delete/Remove Button -->
                                    <button
                                        v-if="!slotProp.isSubRow"
                                        type="button"
                                        @click.stop="removeItem(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="px-3 py-1 rounded-full border border-red-200 text-red-500 text-xs hover:bg-red-50 transition-colors disabled:opacity-50"
                                    >
                                        Delete
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click.stop="removeItem(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="px-3 py-1 rounded-full border border-red-100 text-red-400 text-xs hover:bg-red-50 transition-colors disabled:opacity-50"
                                    >
                                        ✕ Remove
                                    </button>

                                    <!-- Sub-Lot Button -->
                                    <button
                                        v-if="
                                            isWarehouseCold &&
                                            !slotProp.isSubRow
                                        "
                                        type="button"
                                        @click.stop="addSubRow(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="flex flex-col items-center justify-center w-10 h-10 rounded-full border border-blue-200 text-blue-500 hover:bg-blue-50 transition-colors disabled:opacity-50"
                                        title="Add Sub-Lot"
                                    >
                                        <span class="text-[10px] leading-tight"
                                            >+</span
                                        >
                                        <span class="text-[8px] leading-tight"
                                            >Sub-Lot</span
                                        >
                                    </button>
                                </div>
                            </template>

                            <!-- Custom Row Class for Sub-rows -->
                            <template #row-class="{ slotProp }">
                                {{
                                    slotProp.isSubRow
                                        ? "bg-[#fefcf5]/50 border-b border-gray-100 dark:bg-slate-900/40 dark:border-slate-700"
                                        : "bg-white border-b border-gray-100 dark:bg-slate-800 dark:border-slate-700"
                                }}
                            </template>

                            <!-- Custom Cell Class -->
                            <template #cell-class="{ slotProp, column }">
                                {{
                                    !slotProp.isSubRow &&
                                    column.fieldName === "itemcode"
                                        ? "border-l-4 border-[#1e6f5c]"
                                        : ""
                                }}
                            </template>
                        </CoreTable>

                        <!-- Summary Section -->
                        <div
                            v-if="form.details.length > 0"
                            class="mt-4 bg-gray-50/50 dark:bg-slate-800/60 rounded-xl p-4 border border-gray-100 dark:border-slate-700 shadow-sm"
                        >
                            <div class="flex flex-wrap justify-around gap-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-xl">📦</span>
                                    <span
                                        class="text-sm font-medium text-gray-700 dark:text-slate-200"
                                    >
                                        Total Item:
                                        <span class="text-lg font-bold">{{
                                            form.details.length
                                        }}</span>
                                    </span>
                                </div>
                                <div
                                    v-if="isWarehouseCold"
                                    class="flex items-center gap-2"
                                >
                                    <span class="text-xl">🧊</span>
                                    <span
                                        class="text-sm font-medium text-gray-700 dark:text-slate-200"
                                    >
                                        Total Sub-Lots:
                                        <span class="text-lg font-bold">{{
                                            totalSubLots
                                        }}</span>
                                    </span>
                                </div>
                                <div
                                    v-if="isWarehouseCold"
                                    class="flex items-center gap-2 ml-auto"
                                >
                                    <span class="text-xl">⚖️</span>
                                    <span
                                        class="text-sm font-medium text-gray-700 dark:text-slate-200"
                                    >
                                        Combined Stock Weight (KG):
                                        <span
                                            class="text-lg font-bold text-blue-600 dark:text-blue-400"
                                            >{{
                                                formatNumber(
                                                    form.total_receivedweight,
                                                )
                                            }}
                                            KG</span
                                        >
                                    </span>
                                </div>
                            </div>
                            <div
                                v-if="isWarehouseCold"
                                class="mt-3 text-[11px] text-gray-500 dark:text-slate-400 italic flex items-center gap-1"
                            >
                                <span
                                    >💡 Tip: Click "Add Sub-Lot" on any parent
                                    row to add multiple sublots with different
                                    quantity/weight — perfect for split batches,
                                    pallets, or varied unit weights.</span
                                >
                            </div>
                        </div>

                        <!-- Aggregated Table -->
                        <div
                            v-if="isWarehouseCold && form.details.length > 0"
                            class="mt-8"
                        >
                            <div class="flex items-center justify-between mb-4">
                                <h3
                                    class="text-lg font-bold text-[#1e3a5a] dark:text-slate-100 flex items-center gap-2"
                                >
                                    <span>🏠</span> Cold Storage Inventory
                                    (Aggregated by Item)
                                </h3>
                                <span
                                    class="text-[10px] text-gray-400 dark:text-slate-400 bg-gray-50 dark:bg-slate-800/60 px-2 py-1 rounded"
                                    >total weight = sum of all lots</span
                                >
                            </div>
                            <CoreTable
                                :table-rows="aggregatedRows"
                                :table-header="aggregatedTableHeader"
                                table-name="aggregated-items"
                                :is-paginated="false"
                                :show-total="false"
                                :show-download-csv="false"
                                table-class="min-w-full divide-y divide-gray-200 dark:divide-slate-700"
                            />
                        </div>

                        <div
                            v-else-if="form.details.length === 0"
                            class="text-center py-8 text-gray-500 dark:text-slate-400 border border-dashed dark:border-slate-700 rounded-lg cursor-pointer"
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
                    icon="mdiContentSave"
                    label="Save"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                />
            </BaseButtons>
        </CardBox>

        <!-- Add Item Modal - Uses AddEditForm for both regular and cold storage -->
        <Modal
            :show="showAddItemModal"
            maxWidth="2xl"
            @close="showAddItemModal = false"
        >
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <h2 class="text-lg font-medium text-gray-900">
                        Add Items
                        {{ isWarehouseCold ? "- Cold Storage Items" : "" }}
                    </h2>
                    <button
                        type="button"
                        class="px-2 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50"
                        @click="showAddItemModal = false"
                    >
                        ✕
                    </button>
                </div>
                <AddEditForm
                    :existing-items="form.details"
                    :warehouses="warehouses"
                    :current-warehouse="form.warehouse_id || currentWarehouse"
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
import SkeletonLoader from "@/Components/SkeletonLoader.vue";
import axios from "axios";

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
    suppliers: {
        type: Array,
        default: () => [],
    },
    purchaseOrders: {
        type: Array,
        default: () => [],
    },
    currentWarehouse: {
        type: [String, Number],
        default: null,
    },
    flash: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const page = usePage();
const activeTab = ref("header");
const showAddItemModal = ref(false);
const isConfirmOpen = ref(false);
const itemToDelete = ref(null);
const isLoading = ref(false);
const pasteInputRef = ref(null);
const scannedQrResult = ref(null);
const qrScanLoading = ref(false);

let nextSubId = 1000;



// Helper to enforce numeric input only
const enforceNumericInput = (event) => {
    const charCode = event.which ? event.which : event.keyCode;
    // Allow digits (48-57) and dot (46)
    if (charCode !== 46 && charCode > 31 && (charCode < 48 || charCode > 57)) {
        event.preventDefault();
        return;
    }
    // Prevent multiple dots
    if (charCode === 46) {
        const val = event.target.value;
        if (val && val.includes(".")) {
            event.preventDefault();
        }
    }
};

// Main form for receipt data
const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
    receiptno: "",
    supplier_id: null,
    poheader_id: null,
    receiptdate: new Date().toISOString().split("T")[0],
    receipttype: "R01",
    referenceno: "",
    documentno: "",
    documentdate: "",
    deliveryno: "",
    trucker: "",
    plateno: "",
    cvno: "",
    driver: "",
    arrivaldate: "",
    unloadingstart: "",
    unloadingfinish: "",
    remarks: "",
    recordsource: "WEB",
    status: "O",
    createdby: page.props.auth?.user?.name || "",
    details: [],
});

// Table header configuration
const itemTableHeader = computed(() => {
    const headers = [
        {
            label: "Item Code",
            fieldName: "itemcode",
            type: "slot",
            slotName: "itemcode",
        },
        {
            label: "Description",
            fieldName: "description",
            type: "slot",
            slotName: "description",
        },
        { label: "UOM", fieldName: "qtyuom", type: "slot", slotName: "uom" },
        {
            label: "Quantity",
            fieldName: "qtyreceived",
            type: "slot",
            slotName: "qtyreceived",
        },
    ];

    if (isWarehouseCold.value) {
        headers.push({
            label: "Total Weight (KG)",
            fieldName: "total_unitweight",
            type: "slot",
            slotName: "total_unitweight",
        });
    }

    headers.push({
        label: "Actions",
        fieldName: "action",
        type: "slot",
        slotName: "action",
    });

    return headers;
});

// Aggregated table header
const aggregatedTableHeader = [
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "Total Quantity (Units/Batches)", fieldName: "total_qty" },
    { label: "Total Weight (KG)", fieldName: "total_weight" },
    { label: "Unit of Weight", fieldName: "weight_uom" },
];

// Computed for total sub-lots
const totalSubLots = computed(() => {
    return form.details.reduce(
        (sum, item) => sum + (item.subRows ? item.subRows.length : 0),
        0,
    );
});

// Computed for aggregated rows
const aggregatedRows = computed(() => {
    const agg = {};
    form.details.forEach((item) => {
        if (!agg[item.itemcode]) {
            agg[item.itemcode] = {
                itemcode: item.itemcode,
                description: item.description,
                total_qty: 0,
                total_weight: 0,
                weight_uom: "KILOGRAMS",
            };
        }

        // Add parent
        agg[item.itemcode].total_qty += parseFloat(item.qtyreceived) || 0;
        agg[item.itemcode].total_weight += parseFloat(item.totalweight) || 0;

        // Add sub-rows
        if (item.subRows) {
            item.subRows.forEach((sub) => {
                agg[item.itemcode].total_qty +=
                    parseFloat(sub.qtyreceived) || 0;
                agg[item.itemcode].total_weight +=
                    parseFloat(sub.totalweight) || 0;
            });
        }
    });

    return Object.values(agg).map((row) => ({
        ...row,
        total_qty: row.total_qty.toFixed(2),
        total_weight: `${row.total_weight.toFixed(2)} kg`,
    }));
});

// Helper function to format numbers
const formatNumber = (value) => {
    if (value === undefined || value === null) return "0.00";
    return parseFloat(value).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const getFirstErrorMessage = (errors) => {
    if (!errors) return "";
    if (typeof errors === "string") return errors;
    if (Array.isArray(errors))
        return (errors.find((e) => typeof e === "string") || "") ?? "";
    if (typeof errors.message === "string" && errors.message)
        return errors.message;

    const keys = Object.keys(errors);
    for (const key of keys) {
        const val = errors[key];
        if (typeof val === "string" && val) return val;
        if (Array.isArray(val) && typeof val[0] === "string") return val[0];
    }

    return "";
};

const mapPoStatusToReceiptStatus = (poStatus) => {
    const statusMapping = {
        OPEN: "O",
        PENDING: "P",
        COMPLETED: "C",
        CANCELLED: "X",
    };
    return statusMapping[poStatus] || "O";
};

const statusOptions = [
    { text: "Open", value: "O" },
    { text: "Pending", value: "P" },
    { text: "Completed", value: "C" },
    { text: "Cancelled", value: "X" },
];

const isStatusLocked = computed(() => ["P", "C", "I"].includes(form.status));

const poOptions = computed(() => {
    return props.purchaseOrders.map((po) => ({
        id: po.id,
        label: po.pono,
    }));
});

const handlePoChange = (poId) => {
    const selectedPo = props.purchaseOrders.find((po) => po.id === poId);
    if (selectedPo) {
        form.supplier_id = selectedPo.supplier_id;
        form.referenceno = selectedPo.referenceno;
        form.documentno = selectedPo.documentno;
        form.remarks = selectedPo.remarks;
        form.status = mapPoStatusToReceiptStatus(selectedPo.status) || "O";
        form.deliveryno = selectedPo.deliveryno;
        form.trucker = selectedPo.trucker;
        form.plateno = selectedPo.plateno;
        form.cvno = selectedPo.cvno;
        form.driver = selectedPo.driver;

        if (selectedPo.poDetails && selectedPo.poDetails.length > 0) {
            form.details = selectedPo.poDetails.map((detail, index) => {
                const qtyreceived = parseFloat(detail.qtypo) || 0;
                const unitweight =
                    parseFloat(detail.itemMaster?.unitweight) || 0;
                const totalweight = qtyreceived * unitweight;

                return {
                    id: `temp-po-${detail.id}-${Date.now()}-${index}`,
                    itemmaster_id: detail.itemmaster_id,
                    itemcode: detail.itemMaster?.itemcode || "",
                    description:
                        detail.description ||
                        detail.itemMaster?.description ||
                        "",
                    qtyreceived: qtyreceived,
                    eachuom: detail.itemMaster?.eachuom || "",
                    handlingunit:
                        detail.handlingunit ||
                        detail.itemMaster?.handlingunit ||
                        "",
                    qtyuom:
                        detail.qtyuom ||
                        detail.handlingunit ||
                        detail.itemMaster?.handlingunit ||
                        detail.itemMaster?.eachuom ||
                        "EA",
                    qtyconfirmed: 0,
                    unitweight: unitweight,
                    totalweight: totalweight,
                    total_unitweight: totalweight,
                    podetail_id: detail.id,
                    subRows: [],
                };
            });
            if (isWarehouseCold.value) {
                form.details = groupSameItemAsSubLots(form.details);
            }
            updateHeaderTotalWeight();
            toast.success("Loaded details from PO " + selectedPo.pono);
        }
    }
};

const supplierOptions = computed(() => {
    return props.suppliers.map((s) => ({
        id: s.id,
        label: `${s.supcode} - ${s.supname}`,
    }));
});

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return (
        String(currentWarehouseObj.value?.warehouse_type || "").toLowerCase() ===
        "cold"
    );
});

const asNumber = (value, fallback = 0) => {
    const n = parseFloat(value);
    return Number.isFinite(n) ? n : fallback;
};

const ensureSubRows = (item) => {
    if (!Array.isArray(item.subRows)) item.subRows = [];
    return item.subRows;
};

const getUomOptions = (row) => {
    const base = row?.isSubRow ? row?.parentItem : row;
    const options = [base?.handlingunit, base?.eachuom, base?.qtyuom].filter(
        Boolean,
    );

    return [...new Set(options)];
};

const groupSameItemAsSubLots = (items) => {
    const grouped = [];
    const byItemCode = new Map();

    items.forEach((item) => {
        const code = String(item.itemcode ?? "").trim();
        if (!code) {
            grouped.push(item);
            return;
        }

        const existing = byItemCode.get(code);
        if (!existing) {
            byItemCode.set(code, item);
            grouped.push(item);
            return;
        }

        const subRows = ensureSubRows(existing);

        subRows.push({
            id: item.id ?? `sub-${Date.now()}-${nextSubId++}`,
            qtyreceived: asNumber(item.qtyreceived, 0),
            totalweight: asNumber(item.totalweight ?? item.total_unitweight, 0),
            total_unitweight: asNumber(
                item.total_unitweight ?? item.totalweight,
                0,
            ),
            parentId: existing.id,
        });

        if (Array.isArray(item.subRows) && item.subRows.length > 0) {
            item.subRows.forEach((s) => {
                subRows.push({
                    id: s.id ?? `sub-${Date.now()}-${nextSubId++}`,
                    qtyreceived: asNumber(s.qtyreceived, 0),
                    totalweight: asNumber(
                        s.totalweight ?? s.total_unitweight,
                        0,
                    ),
                    total_unitweight: asNumber(
                        s.total_unitweight ?? s.totalweight,
                        0,
                    ),
                    parentId: existing.id,
                });
            });
        }
    });

    return grouped;
};

const normalizeLoadedDetails = (details) => {
    const parents = [];
    const parentById = new Map();
    const pendingSubLots = [];
    const orphans = [];

    details.forEach((detail, idx) => {
        const qtyreceived = asNumber(detail.qtyreceived, 0);
        const computedUnitWeight = asNumber(
            detail.unitweight ?? detail.itemMaster?.unitweight,
            0,
        );
        const totalweight = asNumber(
            detail.totalweight ?? detail.total_unitweight,
            qtyreceived * computedUnitWeight,
        );

        const item = {
            id:
                detail.id ||
                `detail-${detail.itemmaster_id}-${Date.now()}-${idx}`,
            itemmaster_id: detail.itemmaster_id,
            itemcode: detail.itemcode ?? detail.itemMaster?.itemcode ?? "",
            description:
                detail.description ?? detail.itemMaster?.description ?? "",
            qtyreceived,
            handlingunit:
                detail.handlingunit ?? detail.itemMaster?.handlingunit ?? "",
            eachuom: detail.eachuom ?? detail.itemMaster?.eachuom ?? "",
            qtyuom:
                detail.qtyuom ??
                detail.eachuom ??
                detail.handlingunit ??
                detail.itemMaster?.handlingunit ??
                detail.itemMaster?.eachuom ??
                "EA",
            qtyconfirmed: asNumber(detail.qtyconfirmed, 0),
            unitweight: detail.unitweight ?? computedUnitWeight,
            totalweight,
            total_unitweight: totalweight,
            podetail_id: detail.podetail_id || null,
            subRows: Array.isArray(detail.subRows)
                ? detail.subRows.map((s, sIdx) => ({
                      id: s.id || `sub-${Date.now()}-${nextSubId++}-${sIdx}`,
                      qtyreceived: asNumber(s.qtyreceived, 0),
                      totalweight: asNumber(
                          s.totalweight ?? s.total_unitweight,
                          0,
                      ),
                      total_unitweight: asNumber(
                          s.total_unitweight ?? s.totalweight,
                          0,
                      ),
                      parentId: item.id,
                  }))
                : [],
        };

        const parentDetailId =
            detail.parent_detail_id ??
            detail.parentDetailId ??
            detail.parent_detailid;
        if (parentDetailId) {
            pendingSubLots.push({
                parentDetailId: String(parentDetailId),
                item,
            });
        } else {
            parents.push(item);
            parentById.set(String(item.id), item);
        }
    });

    pendingSubLots.forEach(({ parentDetailId, item }) => {
        const parent = parentById.get(parentDetailId);
        if (!parent) {
            orphans.push(item);
            return;
        }

        ensureSubRows(parent).push({
            id: item.id,
            qtyreceived: item.qtyreceived,
            totalweight: item.totalweight,
            total_unitweight: item.total_unitweight ?? item.totalweight,
            parentId: parent.id,
        });

        if (Array.isArray(item.subRows) && item.subRows.length > 0) {
            item.subRows.forEach((s) =>
                ensureSubRows(parent).push({ ...s, parentId: parent.id }),
            );
        }
    });

    if (isWarehouseCold.value) {
        return groupSameItemAsSubLots([...parents, ...orphans]);
    }

    return [...parents, ...orphans];
};

// Handle quantity change
const handleQuantityChange = (row) => {
    if (!row.isSubRow) {
        const parent = form.details.find((d) => d.id === row.id);
        if (parent) {
            parent.qtyreceived = row.qtyreceived;
        }
    } else {
        // Sub row
        const subRowId = row.subRowId ?? row.id;
        if (row.parentItem) {
            // Update the actual subRow in parent
            const subRow = row.parentItem.subRows?.find(
                (s) => s.id === subRowId,
            );
            if (subRow) {
                subRow.qtyreceived = row.qtyreceived;
            }
        }
    }
    updateHeaderTotalWeight();
};

// Handle weight change
const handleWeightChange = (row) => {
    if (!row.isSubRow) {
        const parent = form.details.find((d) => d.id === row.id);
        if (parent) {
            const v = row.total_unitweight ?? row.totalweight;
            parent.total_unitweight = v;
            parent.totalweight = v;
        }
        updateHeaderTotalWeight();
    } else {
        // Update the actual subRow in parent
        if (row.parentItem) {
            const subRowId = row.subRowId ?? row.id;
            const subRow = row.parentItem.subRows?.find(
                (s) => s.id === subRowId,
            );
            if (subRow) {
                const v = row.total_unitweight ?? row.totalweight;
                subRow.total_unitweight = v;
                subRow.totalweight = v;
            }
        }
        updateHeaderTotalWeight();
    }
};

// Cold Storage specific methods
const addSubRow = (parentItem) => {
    if (!parentItem.subRows) {
        parentItem.subRows = [];
    }

    const newSubRow = {
        id: `sub-${Date.now()}-${nextSubId++}`,
        qtyreceived: 1,
        totalweight: parentItem.unitweight || 1,
        total_unitweight: parentItem.unitweight || 1,
        parentId: parentItem.id,
    };

    parentItem.subRows.push(newSubRow);
    updateHeaderTotalWeight();
};

// Update header total weight based on all items and sub-rows
const updateHeaderTotalWeight = () => {
    if (isWarehouseCold.value && form.details && form.details.length > 0) {
        let totalWeight = 0;
        form.details.forEach((item) => {
            totalWeight +=
                parseFloat(item.total_unitweight ?? item.totalweight) || 0;
            if (item.subRows && item.subRows.length > 0) {
                item.subRows.forEach((sub) => {
                    totalWeight +=
                        parseFloat(sub.total_unitweight ?? sub.totalweight) ||
                        0;
                });
            }
        });
        form.total_receivedweight = totalWeight;
    } else if (isWarehouseCold.value) {
        form.total_receivedweight = 0;
    }
};

// Handle supplier change
const handleSupplierChange = (supplierId) => {
    const selectedSupplier = props.suppliers.find((s) => s.id === supplierId);
    if (selectedSupplier) {

    }
};

// Handle adding items from modal (works for both regular and cold storage)
const handleAddItems = (items) => {
    if (!items || items.length === 0) {
        toast.warning("No items selected to add.");
        showAddItemModal.value = false;
        return;
    }

    const newParents = [];

    items.forEach((item, index) => {
        const unitweight = isWarehouseCold.value
            ? parseFloat(item.unitweight) || 0
            : 0;
        const qtyreceived = isWarehouseCold.value ? 1 : 0;
        const totalweight = qtyreceived * unitweight;
        const itemcode = item.itemcode;

        if (isWarehouseCold.value) {
            const existing = form.details.find((d) => d.itemcode === itemcode);
            if (existing) {
                ensureSubRows(existing).push({
                    id: `sub-${Date.now()}-${nextSubId++}-${index}`,
                    qtyreceived: 1,
                    totalweight: (parseFloat(existing.unitweight) || 0) * 1,
                    total_unitweight:
                        (parseFloat(existing.unitweight) || 0) * 1,
                    parentId: existing.id,
                });
                return;
            }
        }

        newParents.push({
            id: `temp-${Date.now()}-${index}-${Math.random()}`,
            itemmaster_id: item.itemmaster_id || item.id,
            itemcode: itemcode,
            description: item.description,
            qtyreceived: qtyreceived,
            eachuom: item.eachuom || "EA",
            handlingunit: item.handlingunit || "",
            qtyuom:
                item.handlingunit &&
                item.eachuom &&
                item.handlingunit !== item.eachuom
                    ? item.handlingunit
                    : item.eachuom || item.handlingunit || "EA",
            qtyconfirmed: 0,
            unitweight: unitweight,
            totalweight: totalweight,
            total_unitweight: totalweight,
            podetail_id: null,
            subRows: [],
        });
    });

    form.details = [...form.details, ...newParents];
    updateHeaderTotalWeight();
    toast.success(`Added ${items.length} item(s) to the receipt.`);
    showAddItemModal.value = false;
};

// Remove item from details
const removeItem = (item) => {
    itemToDelete.value = item;
    isConfirmOpen.value = true;
};

const onConfirmDelete = () => {
    if (itemToDelete.value) {
        if (itemToDelete.value.isSubRow) {
            const parent = itemToDelete.value.parentItem;
            const subRowId =
                itemToDelete.value.subRowId ?? itemToDelete.value.id;
            if (parent && Array.isArray(parent.subRows)) {
                const idx = parent.subRows.findIndex((s) => s.id === subRowId);
                if (idx > -1) {
                    parent.subRows.splice(idx, 1);
                    updateHeaderTotalWeight();
                } else {
                    toast.error("Sub-lot not found");
                }
            } else {
                const foundParent = form.details.find(
                    (d) =>
                        Array.isArray(d.subRows) &&
                        d.subRows.some((s) => s.id === subRowId),
                );
                if (foundParent) {
                    const idx = foundParent.subRows.findIndex(
                        (s) => s.id === subRowId,
                    );
                    if (idx > -1) {
                        foundParent.subRows.splice(idx, 1);
                        updateHeaderTotalWeight();
                        toast.success("Sub-lot removed");
                    } else {
                        toast.error("Sub-lot not found");
                    }
                } else {
                    toast.error("Sub-lot not found");
                }
            }
        } else {
            const index = form.details.findIndex(
                (detail) => detail.id === itemToDelete.value.id,
            );
            if (index > -1) {
                form.details.splice(index, 1);
                updateHeaderTotalWeight();
                toast.success("Item removed from receipt.");
            } else {
                toast.error("Item not found in receipt.");
            }
        }
        itemToDelete.value = null;
    }
    isConfirmOpen.value = false;
};

const onCancelDelete = () => {
    itemToDelete.value = null;
    isConfirmOpen.value = false;
};

// Paste functionality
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

const onTableFocus = () => {
    // Table focus handler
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

        if (!form.warehouse_id) {
            toast.warning("Please select a warehouse first.");
            return;
        }

        const rows = pastedText.split(/\r\n|\n|\r/).filter((row) => row.trim());
        if (!rows.length) {
            toast.warning("No valid rows found in pasted text.");
            return;
        }

        const parsedItems = rows
            .map((row) => {
                const cols = row.split(/\t/).map((col) => col.trim());
                if (cols.length === 0) return null;

                let itemcode = "";
                let description = "";
                let qtyreceived = 1;
                let eachuom = "EA";

                if (cols.length === 1) {
                    itemcode = cols[0];
                } else if (cols.length === 2) {
                    itemcode = cols[0];
                    const secondCol = cols[1];
                    const parsedQty = parseFloat(secondCol);
                    if (!isNaN(parsedQty)) {
                        qtyreceived = parsedQty;
                    } else {
                        description = secondCol;
                    }
                } else if (cols.length >= 3) {
                    itemcode = cols[0];
                    description = cols[1];
                    const thirdCol = cols[2];
                    const thirdNum = parseFloat(thirdCol);
                    if (!isNaN(thirdNum)) {
                        qtyreceived = thirdNum;
                    } else {
                        eachuom = thirdCol;
                    }
                }

                if (!itemcode) return null;

                return {
                    itemcode,
                    description,
                    qtyreceived,
                    eachuom,
                };
            })
            .filter((item) => item !== null);

        if (parsedItems.length === 0) {
            toast.warning("No valid item data found in paste.");
            return;
        }

        if (isWarehouseCold.value) {
            const newParents = [];

            parsedItems.forEach((parsed, index) => {
                const existing = form.details.find(
                    (d) => d.itemcode === parsed.itemcode,
                );
                if (existing) {
                    const unitweight = parseFloat(existing.unitweight) || 0;
                    const totalweight =
                        parseFloat(parsed.totalweight) ||
                        parsed.qtyreceived * unitweight ||
                        0;
                    ensureSubRows(existing).push({
                        id: `sub-${Date.now()}-${nextSubId++}-${index}`,
                        qtyreceived: parsed.qtyreceived,
                        totalweight: totalweight,
                        total_unitweight: totalweight,
                        parentId: existing.id,
                    });
                } else {
                    const unitweight = 0;
                    const totalweight = parsed.qtyreceived * unitweight;

                    newParents.push({
                        id: `paste-${Date.now()}-${index}`,
                        itemmaster_id: 0,
                        itemcode: parsed.itemcode,
                        description:
                            parsed.description || `Item ${parsed.itemcode}`,
                        qtyreceived: parsed.qtyreceived,
                        eachuom: parsed.eachuom || "EA",
                        qtyconfirmed: 0,
                        unitweight: unitweight,
                        totalweight: totalweight,
                        total_unitweight: totalweight,
                        podetail_id: null,
                        subRows: [],
                    });
                }
            });

            form.details = [...form.details, ...newParents];
            updateHeaderTotalWeight();
            toast.success(`Added ${parsedItems.length} item(s) from paste.`);
            return;
        }

        const existingItemCodes = form.details.map((detail) => detail.itemcode);
        const uniqueParsedItems = parsedItems.filter(
            (parsed) => !existingItemCodes.includes(parsed.itemcode),
        );

        if (uniqueParsedItems.length === 0) {
            toast.warning("All pasted items already exist in the receipt.");
            return;
        }

        const newItems = uniqueParsedItems.map((parsed, index) => {
            const unitweight = 0;
            const totalweight = parsed.qtyreceived * unitweight;

            return {
                id: `paste-${Date.now()}-${index}`,
                itemmaster_id: 0,
                itemcode: parsed.itemcode,
                description: parsed.description || `Item ${parsed.itemcode}`,
                qtyreceived: parsed.qtyreceived,
                eachuom: parsed.eachuom || "EA",
                handlingunit: itemData?.handlingunit || null,
                qtyconfirmed: 0,
                unitweight: unitweight,
                totalweight: totalweight,
                total_unitweight: totalweight,
                podetail_id: null,
                subRows: [],
            };
        });

        form.details = [...form.details, ...newItems];
        updateHeaderTotalWeight();
        toast.success(`Added ${newItems.length} item(s) from paste.`);
    } catch (error) {
        console.error("Paste processing error:", error);
        toast.error("Error processing pasted data: " + error.message);
    } finally {
        isLoading.value = false;
    }
};

// Watch for formdata changes to populate form
watch(
    () => props.formdata,
    (val) => {
        if (val) {
            const header = val.Header || val;
            const details = val.Details || val.details || [];
            form.receiptno = header.receiptno ?? "";
            form.warehouse_id =
                header.warehouse_id ??
                (props.currentWarehouse || page.props.auth?.warehouse?.id);
            form.supplier_id = header.supplier_id ?? null;
            form.poheader_id = header.poheader_id ?? null;
            form.receiptdate =
                header.receiptdate?.split("T")[0] ??
                new Date().toISOString().split("T")[0];
            form.receipttype = header.receipttype ?? "R01";
            form.referenceno = header.referenceno ?? "";
            form.documentno = header.documentno ?? "";
            form.documentdate = header.documentdate?.split("T")[0] ?? "";
            form.deliveryno = header.deliveryno ?? "";
            form.trucker = header.trucker ?? "";
            form.plateno = header.plateno ?? "";
            form.cvno = header.cvno ?? "";
            form.driver = header.driver ?? "";
            form.arrivaldate = header.arrivaldate ?? "";
            form.unloadingstart = header.unloadingstart ?? "";
            form.unloadingfinish = header.unloadingfinish ?? "";
            form.remarks = header.remarks ?? "";

            form.status = header.status ?? "O";

            if (Array.isArray(details)) {
                form.details = normalizeLoadedDetails(details);
                updateHeaderTotalWeight();
            }
        } else if (props.action === "Add") {
            form.reset();
            form.warehouse_id =
                props.currentWarehouse || page.props.auth?.warehouse?.id;
            form.receiptdate = new Date().toISOString().split("T")[0];
            form.receipttype = "R01";
            form.status = "O";
            form.createdby = page.props.auth?.user?.name || "";
            form.details = [];
        }
    },
    { immediate: true },
);

// Handle form submission
const handleSubmit = () => {
    if (isStatusLocked.value) {
        toast.warning("Cannot save receipt in current status Closed.");
        return;
    }

    const isEdit =
        !!props.formdata?.id ||
        (props.formdata?.Header && props.formdata.Header.id);
    const receiptId = isEdit
        ? props.formdata.Header?.id || props.formdata.id
        : null;

    // Prepare details with sub-rows flattened for API
    const flattenedDetails = [];
    form.details.forEach((detail) => {
        flattenedDetails.push({
            itemmaster_id: parseInt(detail.itemmaster_id) || 0,
            description: detail.description || "",
            qtyreceived: parseFloat(detail.qtyreceived) || 0,
            qtyuom:
                detail.qtyuom || detail.eachuom || detail.handlingunit || "EA",
            qtyconfirmed: parseFloat(detail.qtyconfirmed) || 0,
            total_unitweight: parseFloat(
                detail.total_unitweight ?? detail.totalweight,
            ) || 0,
            podetail_id: detail.podetail_id || 0,
            id:
                detail.id &&
                !detail.id.toString().startsWith("temp-") &&
                !detail.id.toString().startsWith("paste-")
                    ? detail.id
                    : undefined,
        });

        // Add sub-rows as separate detail entries
        if (detail.subRows && detail.subRows.length > 0) {
            detail.subRows.forEach((sub) => {
                flattenedDetails.push({
                    itemmaster_id: parseInt(detail.itemmaster_id) || 0,
                    description: `${detail.description || ""} (split lot)`,
                    qtyreceived: parseFloat(sub.qtyreceived) || 0,
                    qtyuom:
                        detail.qtyuom ||
                        detail.eachuom ||
                        detail.handlingunit ||
                        "EA",
                    qtyconfirmed: 0,
                    total_unitweight: parseFloat(
                        sub.total_unitweight ?? sub.totalweight,
                    ) || 0,
                    podetail_id: detail.podetail_id || 0,
                    parent_detail_id: detail.id,
                });
            });
        }
    });

    const submitData = {
        warehouse_id: form.warehouse_id,
        supplier_id: form.supplier_id,
        poheader_id: form.poheader_id || 0,
        receiptdate: form.receiptdate,
        receipttype: form.receipttype,
        referenceno: form.referenceno,
        documentno: form.documentno,
        documentdate: form.documentdate,
        deliveryno: form.deliveryno,
        trucker: form.trucker,
        plateno: form.plateno,
        cvno: form.cvno,
        driver: form.driver,
        arrivaldate: form.arrivaldate,
        unloadingstart: form.unloadingstart,
        unloadingfinish: form.unloadingfinish,
        remarks: form.remarks,

        status: form.status,
        createdby: form.createdby,
        Details: flattenedDetails,
    };

    if (isEdit) {
        submitData.modifiedby = page.props.auth?.user?.name || "";

        form.transform(() => submitData).put(
            `/wms/inbound/receipts/${receiptId}`,
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    toast.success("Receipt saved successfully");
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {
                    console.error("Error updating receipt:", errors);
                    const message = getFirstErrorMessage(errors);
                    toast.error(
                        message ||
                            "Failed to update receipt. Please check the form.",
                    );
                },
            },
        );
    } else {
        form.transform(() => submitData).post("/wms/inbound/receipts", {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                toast.success("Receipt saved successfully");
                emit("triggerTopRightButton", "Lists");
            },
            onError: (errors) => {
                console.error("Error creating receipt:", errors);
                const message = getFirstErrorMessage(errors);
                toast.error(
                    message ||
                        "Failed to create receipt. Please check the form.",
                );
            },
        });
    }
};

const showFlashMessages = () => {
    if (props.flash) {
        if (props.flash.error) {
            toast.error(props.flash.error);
        }
        if (props.flash.success) {
            toast.success(props.flash.success);
        }
        if (props.flash.message) {
            toast.info(props.flash.message);
        }
    }
};

watch(
    () => props.flash,
    (newFlash) => {
        if (newFlash) {
            setTimeout(() => {
                if (newFlash.error) toast.error(newFlash.error);
                if (newFlash.success) toast.success(newFlash.success);
                if (newFlash.message) toast.info(newFlash.message);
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
