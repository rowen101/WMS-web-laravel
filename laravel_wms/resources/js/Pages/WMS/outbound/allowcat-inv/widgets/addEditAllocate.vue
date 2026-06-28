<template>
    <div
        class="flex flex-col gap-4 w-full bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100"
    >
        <div class="w-full mb-4 flex items-center gap-2">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-200"
                >Search</span
            >
            <FormControl
                v-model="searchQuery"
                placeholder="Type to filter by location, label or lot no..."
                class="flex-1"
            />
        </div>

        <!-- UOM Conversion Toggle - Only show if handling unit and each UOM are different -->
        <div
            v-if="!isSameUOM"
            class="w-full flex items-center justify-between bg-gray-50 dark:bg-slate-800/60 p-3 rounded-lg border border-gray-200 dark:border-gray-700"
        >
            <div class="flex items-center gap-3">
                <div class="flex items-center">
                    <Checkbox v-model:checked="convertUOM" />
                    <span class="ml-3 text-sm font-medium text-gray-900 dark:text-gray-300">
                        {{ convertUOM ? `Convert to ${requestUOM}` : `Show only ${requestUOM}` }}
                    </span>
                </div>
            </div>
            <div v-if="convertUOM" class="text-xs text-green-600 dark:text-green-400">
                🔄 Showing all inventory converted to {{ requestUOM }}
            </div>
            <div v-else class="text-xs text-blue-600 dark:text-blue-400">
                📦 Showing only inventory in {{ requestUOM }} units
            </div>
        </div>

        <div
            class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-slate-800/60 p-3"
        >
            <div
                class="w-full grid grid-cols-1 md:grid-cols-2 gap-3 text-sm text-gray-700 dark:text-gray-200"
            >
                <div class="space-y-2">
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Issuance No</span
                        >
                        <span class="font-medium break-words">{{
                            issuanceNo || "-"
                        }}</span>
                    </div>
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Customer</span
                        >
                        <span class="font-medium truncate">{{
                            customerName || "-"
                        }}</span>
                    </div>
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Item</span
                        >
                        <span class="font-medium truncate">{{
                            itemDisplay || "-"
                        }}</span>
                    </div>
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >UOM</span
                        >
                        <span class="font-medium truncate">{{
                            requestUOM || "-"
                        }}</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Order Qty</span
                        >
                        <span class="font-medium text-right">{{ orderQty }} {{ requestUOM }}</span>
                    </div>
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Needed Qty</span
                        >
                        <span class="font-medium text-right">{{ props.qtybalance }} {{ requestUOM }}</span>
                    </div>
                    <div class="grid grid-cols-[120px,1fr] gap-2">
                        <span
                            class="font-semibold text-gray-600 dark:text-gray-300"
                            >Request Weight</span
                        >
                        <span class="font-medium text-right">{{
                            Totalunitweight || "-"
                        }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full">
            <div v-if="loading" class="w-full">
                <SkeletonLoader :row-count="5" />
            </div>

            <template v-else>
                <div
                    v-if="!displayItems || displayItems.length === 0"
                    class="w-full text-center py-8 text-gray-500 border border-dashed border-gray-300 rounded-lg dark:text-gray-300 dark:border-gray-700"
                >
                    <div v-if="convertUOM && !isSameUOM && lists.length > 0">
                        ⚠️ No inventory available. Try toggling Unified View OFF to see available {{ requestUOM }} units, or add more stock.
                    </div>
                    <div v-else>
                        No available inventory found
                    </div>
                </div>

                <div
                    v-else
                >
                    <CoreTable
                        :table-rows="displayItems"
                        :table-header="dynamicTableHeader"
                        table-name="allocate-inventory"
                        :is-paginated="true"
                        class="w-full text-gray-900 dark:text-gray-100"
                        :show-total="false"
                        :show-download-csv="false"
                    >
                        <template #row-action="{ slotProp }">
                            <div class="flex items-center justify-center">
                                <input
                                    type="radio"
                                    name="allocate-row"
                                    :checked="isItemSelected(slotProp)"
                                    @change="toggleItemSelection(slotProp)"
                                    :disabled="getRemainingCapacity(slotProp) <= 0"
                                    class="h-4 w-4 text-blue-500 bg-white border-gray-400 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-500"
                                />
                            </div>
                        </template>
                        <template #expiry-date="{ slotProp }">
                            {{ formatDate(slotProp.expirydate) }}
                        </template>
                        <template #quantity-display="{ slotProp }">
                            {{ formatInteger(slotProp.quantityposted) }}
                        </template>
                        <template #freshness-display="{ slotProp }">
                            {{ formatInteger(slotProp.freshness) }}
                        </template>
                        <template #weight-display="{ slotProp }">
                            {{ formatInteger(slotProp.total_unitweight) }}
                        </template>
                        <template #stock-qty="{ slotProp }">
                            <span :class="convertUOM && !isSameUOM ? 'font-bold text-blue-600' : ''">
                                {{ getStockDisplay(slotProp) }}
                            </span>
                        </template>
                        <template #available-qty="{ slotProp }">
                            <span :class="convertUOM && !isSameUOM ? 'font-bold text-green-600' : ''">
                                {{ getAvailableDisplay(slotProp) }}
                            </span>
                        </template>
                    </CoreTable>
                </div>
            </template>
        </div>

        <div
            class="w-full flex flex-col sm:flex-row sm:items-center justify-between mt-4 gap-3"
        >
            <div class="flex items-center">
                <Checkbox v-model:checked="allowSalvage" />
                <span class="ml-2 text-sm text-red-600"
                    >Allow salvaged inventory allocation</span
                >
            </div>

            <div class="flex gap-2 justify-end">
                <BaseButton @click="$emit('close')" color="secondary">
                    Close
                </BaseButton>
                <BaseButton
                    color="info"
                    @click="handleAllocate"
                    :disabled="!selectedRow"
                >
                    Allocate
                </BaseButton>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import CoreTable from "@/Components/CoreTable.vue";
import SkeletonLoader from "@/Components/SkeletonLoader.vue";
import BaseButton from "@/Components/BaseButton.vue";
import Checkbox from "@/Components/Checkbox.vue";
import axios from "axios";
import { toast } from "vue3-toastify";
import FormControl from "@/Components/FormControl.vue";

const props = defineProps({
    warehouseId: {
        type: [Number, String],
        default: null,
    },
    issuanceNo: {
        type: String,
        default: "",
    },
    issuancedetail: {
        type: Number,
        default: 0,
    },
    lotnumrequired: {
        type: String,
        default: "",
    },
    customerName: {
        type: String,
        default: "",
    },
    item: {
        type: Object,
        default: null,
    },
    qtybalance: {
        type: [Number],
        default: 0,
    },
    currentWarehouse: {
        type: [String, Number],
        default: null
    },
    eachUom: {
        type: String,
        default: "PCS"
    },
    handlingUnit: {
        type: String,
        default: "BOX"
    },
    conversionRate: {
        type: Number,
        default: 12
    }
});

const page = usePage();

const isWarehouseCold = computed(() => {
    return (
        String(page.props.auth?.warehouse?.warehouse_type || "").toLowerCase() ===
        "cold"
    );
});

// UOM Conversion state
const convertUOM = ref(false);
const requestUOM = computed(() => props.eachUom || "PCS");
const handlingUOM = computed(() => props.handlingUnit || "BOX");
const conversionRateValue = computed(() => props.conversionRate || 12);

// Check if handling unit and each UOM are the same
const isSameUOM = computed(() => {
    return props.eachUom === props.handlingUnit;
});

// Format number to integer (remove decimals)
const formatInteger = (value) => {
    if (value === null || value === undefined) return 0;
    return Math.round(parseFloat(value));
};

const baseTableHeader = computed(() => {
    const headers = [
        {
            label: "Select",
            fieldName: "action",
            type: "slot",
            slotName: "row-action",
        },
        { label: "Location Type", fieldName: "locationtype" },
        { label: "Location", fieldName: "loccode" },
        { label: isWarehouseCold.value ? "Pallet No" : "Label No", fieldName: "labelno" },
        { label: "Lot No", fieldName: "lotnum" },
        {
            label: "Expiry Date",
            fieldName: "expirydate",
            type: "slot",
            slotName: "expiry-date",
        },
        {
            label: "Quantity",
            fieldName: "quantity-display",
            type: "slot",
            slotName: "quantity-display"
        },
        { label: "UOM", fieldName: "quantityuom" },
        {
            label: "Freshness",
            fieldName: "freshness-display",
            type: "slot",
            slotName: "freshness-display"
        },
    ];

    if (isWarehouseCold.value) {
        headers.splice(8, 0, {
            label: "Total Unit Weight",
            fieldName: "weight-display",
            type: "slot",
            slotName: "weight-display"
        });
    }

    headers.push(
        {
            label: convertUOM.value && !isSameUOM.value ? `Stock (${requestUOM.value})` : "Stock Qty",
            fieldName: "stock-qty",
            type: "slot",
            slotName: "stock-qty"
        },
        {
            label: convertUOM.value && !isSameUOM.value ? `Available (${requestUOM.value})` : "Available Qty",
            fieldName: "available-qty",
            type: "slot",
            slotName: "available-qty"
        }
    );

    return headers;
});

const dynamicTableHeader = computed(() => {
    return [...baseTableHeader.value];
});

const loading = ref(false);
const searchQuery = ref("");
const lists = ref([]);
const allowSalvage = ref(false);
const selectedRow = ref(null);

// Helper: Convert quantity based on UOM
const convertToRequestUOM = (row) => {
    // When conversion is ON and UOMs are different
    if (convertUOM.value && !isSameUOM.value) {
        const rate = conversionRateValue.value;
        const fromUOM = row.quantityuom;
        const toUOM = requestUOM.value;

        // If row is already in target UOM
        if (fromUOM === toUOM) {
            return {
                stockQty: parseFloat(row.quantityposted) || 0,
                availableQty: parseFloat(row.availableqty || row.quantityposted) || 0,
                uom: toUOM
            };
        }

        // Convert from handling unit (BOX) to each UOM (PCS)
        if (fromUOM === handlingUOM.value && toUOM === requestUOM.value) {
            const stockQtyConverted = (parseFloat(row.quantityposted) || 0) * rate;
            const availableQtyConverted = (parseFloat(row.availableqty || row.quantityposted) || 0) * rate;
            return {
                stockQty: stockQtyConverted,
                availableQty: availableQtyConverted,
                uom: toUOM
            };
        }
    }

    // Default: return original values
    return {
        stockQty: parseFloat(row.quantityposted) || 0,
        availableQty: parseFloat(row.availableqty || row.quantityposted) || 0,
        uom: row.quantityuom
    };
};

// Display helpers with integer formatting
const getStockDisplay = (row) => {
    const converted = convertToRequestUOM(row);
    const displayQty = formatInteger(converted.stockQty);
    return `${displayQty} ${converted.uom}`;
};

const getAvailableDisplay = (row) => {
    const converted = convertToRequestUOM(row);
    const displayQty = formatInteger(converted.availableQty);
    return `${displayQty} ${converted.uom}`;
};

const getRemainingCapacity = (row) => {
    const converted = convertToRequestUOM(row);
    return converted.availableQty;
};

const orderQty = computed(() => {
    if (!props.item) return 0;
    let qty = props.item.qtyordered || 0;
    // If order is in handling unit, convert to each UOM for display
    if (props.item.qtyuom === handlingUOM.value && !isSameUOM.value) {
        qty = qty * conversionRateValue.value;
    }
    return formatInteger(qty);
});

const itemDisplay = computed(() => {
    if (!props.item) return "";
    const code = props.item.itemcode || "";
    const description = props.item.description || "";
    if (code && description) {
        return `${code} - ${description}`;
    }
    return code || description;
});

const Totalunitweight = computed(() => {
    if (!props.item) return 0;
    const weight = parseFloat(props.item.total_unitweight);
    return isNaN(weight) ? "-" : Math.round(weight);
});

const isItemSelected = (row) => {
    return selectedRow.value?.id === row.id;
};

const toggleItemSelection = (row) => {
    if (selectedRow.value?.id === row.id) {
        selectedRow.value = null;
    } else {
        const converted = convertToRequestUOM(row);
        selectedRow.value = {
            ...row,
            _convertedStockQty: converted.stockQty,
            _convertedAvailableQty: converted.availableQty,
            _convertedUOM: converted.uom,
            _isConverted: convertUOM.value && !isSameUOM.value,
            _originalUOM: row.quantityuom,
            _originalQty: row.quantityposted,
            _conversionRate: conversionRateValue.value,
            _requestUOM: requestUOM.value
        };
    }
};

const handleAllocate = () => {
    if (!selectedRow.value) return;

    // Ensure availableqty is properly set for the parent component's validation
    const rowData = {
        ...selectedRow.value,
        availableqty: selectedRow.value._isConverted ?
            Math.ceil(selectedRow.value._convertedAvailableQty) :
            (selectedRow.value.availableqty || selectedRow.value.quantityposted || 0),
        quantityuom: selectedRow.value._isConverted ?
            selectedRow.value._convertedUOM :
            selectedRow.value.quantityuom,
        _isConverted: selectedRow.value._isConverted,
        _conversionRate: selectedRow.value._conversionRate
    };

    emit("allocate", rowData);
};

const formatDate = (dateString) => {
    if (!dateString) return "";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return dateString;
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}/${month}/${day}`;
};

// Filter items based on toggle state
const displayItems = computed(() => {
    if (!lists.value || lists.value.length === 0) return [];

    let items = [...lists.value];

    // Apply UOM filtering based on toggle
    if (!convertUOM.value && !isSameUOM.value) {
        // Show only items matching the request UOM
        items = items.filter(item => item.quantityuom === requestUOM.value);
    } else if (convertUOM.value && !isSameUOM.value) {
        // When convertUOM is ON, show only CASEPICK location type
        items = items.filter(item => item.locationtype === "CASEPICK");
    }

    // Apply search filter
    if (searchQuery.value.trim()) {
        const query = searchQuery.value.toLowerCase();
        items = items.filter(
            (item) =>
                (item.loccode && item.loccode.toLowerCase().includes(query)) ||
                (item.labelno && item.labelno.toLowerCase().includes(query)) ||
                (item.lotnum && item.lotnum.toLowerCase().includes(query))
        );
    }

    // Sort by expiry date (FEFO) for better allocation
    items.sort((a, b) => {
        if (!a.expirydate && !b.expirydate) return 0;
        if (!a.expirydate) return 1;
        if (!b.expirydate) return -1;
        return new Date(a.expirydate) - new Date(b.expirydate);
    });

    return items;
});

const fetchInventory = async () => {
    if (!props.warehouseId || !props.item || !props.item.itemcode) {
        lists.value = [];
        return;
    }

    loading.value = true;
    try {
        // If UOMs are the same, always set include_all_uom to 0 (don't try to convert)
        const includeAllUom = (!isSameUOM.value && convertUOM.value) ? 1 : 0;

        const response = await axios.get(
            "/wms/outbound/allocate-inventory/available",
            {
                params: {
                    warehouse_id: props.warehouseId,
                    itemcode: props.item.itemcode,
                    uom: requestUOM.value,
                    allow_salvage: allowSalvage.value ? 1 : 0,
                    lotnum: props.lotnumrequired || null,
                    include_all_uom: includeAllUom,
                },
            },
        );

        if (response.data && response.data.success) {
            const rawData = response.data.data;
            let rows = [];

            if (Array.isArray(rawData)) {
                rows = rawData;
            } else if (rawData && Array.isArray(rawData.items)) {
                rows = rawData.items;
            }

            lists.value = rows;
            selectedRow.value = null;

            if (!lists.value.length) {
                toast.warning("No inventory rows found");
            }
        } else {
            lists.value = [];
        }
    } catch (error) {
        console.error("Error fetching available inventory:", error);
        lists.value = [];
        toast.error("Failed to load inventory data");
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchInventory();
});

// Watch for toggle changes to refresh data
watch(convertUOM, () => {
    fetchInventory();
    selectedRow.value = null;
});

watch(allowSalvage, () => {
    fetchInventory();
    selectedRow.value = null;
});

watch(
    () => props.item,
    () => {
        fetchInventory();
        selectedRow.value = null;
    },
    { deep: true },
);

const emit = defineEmits(["close", "allocate"]);
</script>

<style scoped>
.selected-items-container {
    max-height: 200px;
    overflow-y: auto;
    padding: 0.5rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    background-color: #f9fafb;
}

.chip {
    transition: all 0.2s ease;
}

.chip:hover {
    background-color: #e5e7eb;
}
</style>
