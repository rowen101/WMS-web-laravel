<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiListBox'"
                title="Put Away"
                main
            >
                <div>
                    <BaseButton
                        :icon="'mdiAutoMode'"
                        label="Auto Putaway"
                        color="info"
                        small
                        class="mr-2"
                        :disabled="!hasAutoPutawaySelection"
                        @click="SystemAllocation"
                    />
                    <BaseButton
                        :disabled="!hasPutawaySelection"
                        @click="onPutaway"
                        :icon="'mdiContentSave'"
                        label="Put away"
                        color="info"
                        small
                    />
                </div>
            </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="client_code,client_name,is_active,created_at"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
                :show-page-info="false"
            >
                <template #location="{ slotProp }">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <FormControl
                                :modelValue="
                                    rowLocations[slotProp.rowKey] || ''
                                "
                                @update:modelValue="
                                    (value) =>
                                        updateRowLocation(
                                            slotProp.rowKey,
                                            value,
                                        )
                                "
                                :placeholder="
                                    slotProp.loccode || 'Enter location'
                                "
                                :has-action="true"
                                :action-icon="
                                    rowLocations[slotProp.rowKey]
                                        ? 'mdiCloseBox'
                                        : 'mdiClipboardSearchOutline'
                                "
                                :action-button-class="
                                    rowLocations[slotProp.rowKey]
                                        ? 'px-4 py-2 bg-red-500 hover:bg-red-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none'
                                        : 'px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none'
                                "
                                :action-icon-class="
                                    rowLocations[slotProp.rowKey]
                                        ? 'text-white'
                                        : 'text-white'
                                "
                                @action-click="
                                    () =>
                                        rowLocations[slotProp.rowKey]
                                            ? handleClearLocation(
                                                  slotProp.rowKey,
                                              )
                                            : handleLocationSearch(slotProp)
                                "
                                :disabled="slotProp.autoputaway"
                                class="flex-1"
                            />
                        </div>
                    </div>
                </template>
                <template #autoputaway="{ slotProp }">
                    <Checkbox
                        v-model="slotProp.autoputaway"
                        @change="() => handleAutoPutawayChange(slotProp)"
                    />
                </template>
                <template #status="{ slotProp }">
                    <span
                        :class="{
                            'text-green-600': slotProp.status === 'O',
                            'text-red-600': slotProp.status === 'C',
                        }"
                    >
                        {{ slotProp.status === "G" ? "Good" : "Damage" }}
                    </span>
                </template>
            </CoreTable>

        </CardBox>

        <AsideDrawer
            title="Select Location"
            :is-open="showAddItemModal"
            @closeDrawer="closeLocationModal"
            class="shadow-lg shadow-blue-500/50"
            width-class="w-full max-w-2xl"
        >
            <AddEditForm
                :warehouse-id="
                    currentWarehouseId ||
                    page.props.auth?.warehouse?.id ||
                    page.props.auth?.user?.warehouse_id ||
                    0
                "
                :existing-locations="existingLocations"
                :current-row="currentLocationSearchRow"
                :is-warehouse-cold="isWarehouseCold"
                @close="closeLocationModal"
                @save="handleAddItems"
            />
        </AsideDrawer>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Are you sure you want to put away this batch?"
            confirmText="Yes, Confirm"
            cancelText="Cancel"
            @confirm="confirmBatch"
            @cancel="onCancelDelete"
        />

        <SwalConfirm
            v-model="isAutoConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="You want to process Auto Putaway for selected items?"
            confirmText="Yes, Process"
            cancelText="Cancel"
            @confirm="confirmAutoPutaway"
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
import FormControl from "@/Components/FormControl.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import AddEditForm from "./widgets/AddEditForm.vue";
import AsideDrawer from "@/Components/AsideDrawer.vue";
import Checkbox from "@/Components/Checkbox.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const page = usePage();
const isConfirming = ref(false);
const isConfirmOpen = ref(false);
const isAutoConfirmOpen = ref(false);
const showAddItemModal = ref(false);
const showDetailsModal = ref(false);
const form = useForm({
    _token: page.props.csrf_token,
});

const autoItemsToProcess = ref([]);

// Store checked rows
const checkedRows = ref(new Set());
const autoPutawaySelected = ref(new Set());

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const hasPutawaySelection = computed(() => {
    return Object.values(rowLocations.value).some(
        (location) => location && location.trim() !== "",
    );
});
// Store location data for each row
const rowLocations = ref({});
const rowLocationIds = ref({});
const currentLocationSearchRow = ref(null);
const currentWarehouseId = ref(0);

const itemTableHeader = computed(() => {
    const headers = [
        { label: "#", fieldName: "index", type: "index" },
        {
            label: "Location",
            fieldName: "location",
            type: "slot",
            slotName: "location",
        },
        {
            label: "AutoPut",
            fieldName: "autoput",
            type: "slot",
            slotName: "autoputaway",
        },
        {  label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Discription", fieldName: "description" },
        { label: "Qty", fieldName: "quantity", type: "number" },
        { label: "UOM", fieldName: "quantityuom" },
        { label: "Lot No", fieldName: "lotnum" },
        { label: "Expiry Date", fieldName: "expirydate", type: "date" },
        { label: "Mfg Date", fieldName: "manufacturingdate", type: "date" },
        {
            label: "Status",
            fieldName: "status",
            type: "slot",
            slotName: "status",
        },
        { label: "Receipt No", fieldName: "receiptno" },
        { label: "Receipt Date", fieldName: "receiptdate", type: "date" },
        { label: "Supplier", fieldName: "supname" },

        { label: "Location", fieldName: "location" },
    ];

    if (isWarehouseCold.value) {
        headers.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }

    return headers;
});

// Debounce helper
const debounce = (fn, delay) => {
    let timeoutId;
    return (...args) => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fn(...args), delay);
    };
};

// Validate location
const validateLocation = debounce(async (rowKey, value) => {
    const row = tableRows.value.find((r) => r.rowKey === rowKey);
    const warehouseId = row
        ? row.warehouse_id
        : page.props.auth?.user?.warehouse_id || 0;

    try {
        const response = await axios.get(
            route("wms.wm.locations.is-active", {
                warehouseId: warehouseId,
                loccode: value,
            }),
        );
        if (response.data && response.data.id) {
            rowLocationIds.value[rowKey] = response.data.id;
        }
    } catch (error) {
        if (rowLocations.value[rowKey] === value) {
            rowLocations.value[rowKey] = "";
            delete rowLocationIds.value[rowKey];
            rowLocations.value = { ...rowLocations.value };
            service().error(`Location "${value}" is invalid.`);
        }
    }
}, 800);

// Function to update row location
// Function to update row location
const updateRowLocation = (rowKey, value) => {

    // Use Vue's reactive update
    rowLocations.value = {
        ...rowLocations.value,
        [rowKey]: value,
    };


    if (value && value.trim() !== "") {
        validateLocation(rowKey, value);
    } else {
        delete rowLocationIds.value[rowKey];
        // Force reactivity for rowLocationIds as well
        rowLocationIds.value = { ...rowLocationIds.value };
    }
};

const handleAutoPutawayChange = (row) => {
    const rowKey =
        row.rowKey || row.id || row.receiptdetail_id || row.movement_id;
    if (!rowKey) return;

    if (row.autoputaway) {
        autoPutawaySelected.value.add(rowKey);
        rowLocations.value[rowKey] = "";
        delete rowLocationIds.value[rowKey];
        rowLocations.value = { ...rowLocations.value };
    } else {
        autoPutawaySelected.value.delete(rowKey);
    }
};
const SystemAllocation = () => {
    const selectedRows = tableRows.value.filter((row) => row.autoputaway);

    if (selectedRows.length === 0) {
        service().warning("Please select at least one row for Auto Putaway");
        return;
    }

    autoItemsToProcess.value = selectedRows.map((row) => ({
        inventory_id: row.inventory_id,
        warehouse_id:
            row.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
        location_id: row.location_id,
    }));

    isAutoConfirmOpen.value = true;
};

const confirmAutoPutaway = () => {
    if (!autoItemsToProcess.value.length) {
        isAutoConfirmOpen.value = false;
        return;
    }

    const items = autoItemsToProcess.value;

    router.post(
        route("wms.inbound.put-away.auto"),
        { items },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (pageResponse) => {
                const message =
                    pageResponse?.props?.flash?.success ||
                    "Auto Putaway completed successfully!";
                service().success(message);
                router.reload({ only: ["masterlist"] });
                isAutoConfirmOpen.value = false;
                autoItemsToProcess.value = [];
            },
            onError: (errors) => {

                const errs =
                    errors && typeof errors === "object"
                        ? Object.values(errors).flat()
                        : [];
                if (errs.length > 0) {
                    service().error(errs[0]);
                } else if (typeof errors === "string") {
                    service().error(errors);
                } else {
                    service().error(
                        "Failed to process Auto Putaway. Please try again.",
                    );
                }
                isAutoConfirmOpen.value = false;
            },
        },
    );
};
const onPutaway = async () => {
    const rowsToSave = [];
    const currentUser = page.props.auth?.user?.name || "System";

    for (const [rowKey, locCode] of Object.entries(rowLocations.value)) {
        if (!locCode || locCode.trim() === "") continue;

        const row = tableRows.value.find((r) => r.rowKey === rowKey);
        if (!row) continue;

        let locationId = rowLocationIds.value[rowKey];

        if (!locationId) {
            // Try to fetch immediately
            try {
                const warehouseId =
                    row.warehouse_id ||
                    page.props.auth?.user?.warehouse_id ||
                    0;
                const response = await axios.get(
                    route("wms.wm.locations.is-active", {
                        warehouseId: warehouseId,
                        loccode: locCode,
                    }),
                );
                if (response.data && response.data.id) {
                    locationId = response.data.id;
                    rowLocationIds.value[rowKey] = locationId;
                }
            } catch (e) {
                service().error(
                    `Invalid location "${locCode}" for item ${row.itemcode}`,
                );
                return;
            }
        }

        if (!locationId) {
            service().error(`Location ID missing for item ${row.itemcode}`);
            return;
        }

        rowsToSave.push({ row, locationId });
    }

    if (rowsToSave.length === 0) {
        service().warning("Please enter locations for items to put away.");
        return;
    }

    const promises = rowsToSave.map(({ row, locationId }) => {
        const payload = {
            warehouse_id:
                row.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
            inventory_id: row.inventory_id,
            locationto_id: locationId,
            receiptdetail_id: row.receiptdetail_id || null,
            issuancedetail_id: 0,
            transaction_id: 0,
            picklist_id: 0,
            labelto_id: row.label_id,
            status: "O",
            processingtype: "Web",
            movementcode: "PA",
            moveqty: row.quantity,
            moveuom: row.qtyuom || row.quantityuom,
            lotnum: row.lotnum,
            expirydate: row.expirydate,
            manufacturingdate: row.manufacturingdate,
            movedby: currentUser,
            createdby: currentUser,
            moveupdatetime: new Date().toISOString(),
            movedowndatetime: new Date().toISOString(),
            total_unitweight: row.total_unitweight || 0,
        };
        return axios.post(route("wms.movements.store"), payload);
    });

    try {
        await Promise.all(promises);
        service().success("Put away successful!");
        rowLocations.value = {};
        rowLocationIds.value = {};
        router.reload();
    } catch (e) {
        service().error("Error during put away.");

    }
};
const handleClearLocation = (rowKey) => {
    updateRowLocation(rowKey, "");
};
const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "O") return "O";
    if (s === false || s === 0 || s === "C") return "C";
    return s;
};

const tableRows = computed(() => {
    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : (props.masterlist?.data ?? []);
    return rows.map((r, index) => {
        // Create a unique row key
        const baseKey =
            r.id ||
            r.receiptdetail_id ||
            r.movement_id ||
            Math.random().toString(36).substr(2, 9);
        const rowKey = `${baseKey}_${index}`;

        return {
            ...r,
            rowKey, // Ensure rowKey is set
            autoputaway: !!r.autoputaway,
            status: normalizeStatus(r?.status ?? r?.status),
            movement_id: r.movement_id || r.id || 0,
            receiptdetail_id: r.receiptdetail_id || 0,
            warehouse_id:
                r.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
            receiptno: r.receiptno || "",
            itemcode: r.itemcode || "",
            qtyreceived: parseFloat(r.qtyreceived) || 0,
            qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
            qtyuom: r.qtyuom || "",
            lotnum: r.lotnum || "",
            expirydate: r.expirydate || null,
            manufacturingdate: r.manufacturingdate || null,
            total_unitweight: parseFloat(r.total_unitweight) || 0,
        };
    });
});

const hasAutoPutawaySelection = computed(() => {
    return autoPutawaySelected.value.size > 0;
});

// Handle location selection from modal - ONLY for the current row
// Handle location selection from modal - ONLY for the current row
const handleAddItems = (item) => {

    if (!item || !currentLocationSearchRow.value) {
        service().warning("No location selected or no row context.");
        showAddItemModal.value = false;
        return;
    }

    const row = currentLocationSearchRow.value;
    const locCode = item.LocCode || item.locCode || item.loccode || "";



    // Get the row key from the current row
    const rowKey =
        row.rowKey || row.id || row.receiptdetail_id || row.movement_id;



    if (!rowKey) {
        service().warning("Could not identify row for location assignment.");
        showAddItemModal.value = false;
        return;
    }

    // Update ONLY the current row's location
    updateRowLocation(rowKey, locCode);

    // Force a re-render of the table
    setTimeout(() => {

    }, 100);

    service().success(
        `Location "${locCode}" assigned to row ${row.labelno} successfully.`,
    );
    closeLocationModal();
};

// Handle search icon click - store which row was clicked
const handleLocationSearch = (slotProp) => {
    currentLocationSearchRow.value = { ...slotProp };
    currentWarehouseId.value =
        slotProp.warehouse_id ||
        page.props.auth?.warehouse?.id ||
        page.props.auth?.user?.warehouse_id ||
        0;
    showAddItemModal.value = true;
};

// Close modal and reset current row
const closeLocationModal = () => {
    showAddItemModal.value = false;
    currentLocationSearchRow.value = null;
};
const closeDetailsModal = () => {
    showDetailsModal.value = false;
    currentLocationSearchRow.value = null;
};
// Add computed property to get all currently assigned locations
const existingLocations = computed(() => {
    const assignedLocations = [];

    // Get all assigned location codes
    Object.keys(rowLocations.value).forEach((rowKey) => {
        const locCode = rowLocations.value[rowKey];
        if (locCode && locCode.trim() !== "") {
            // Only include if it's not the current row being edited
            const isCurrentRow =
                currentLocationSearchRow.value &&
                (currentLocationSearchRow.value.rowKey === rowKey ||
                    currentLocationSearchRow.value.id === rowKey);

            if (!isCurrentRow) {
                assignedLocations.push({
                    locCode: locCode,
                    rowKey: rowKey,
                });
            }
        }
    });

    return assignedLocations;
});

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
        const currentUser = page.props.auth?.user?.name || "System";

        const promises = checkedRowsData.map((row) => {
            const locationId = rowLocationIds.value[row.rowKey];

            if (!locationId) {
                throw new Error(`Location ID missing for item ${row.itemcode}`);
            }

            const payload = {
                warehouse_id:
                    row.warehouse_id ||
                    page.props.auth?.user?.warehouse_id ||
                    0,
                inventory_id: row.inventory_id, // Ensure this exists in your data
                locationto_id: locationId,
                movementcode: "PA",
                moveqty: row.quantity || 0,
                moveuom: row.qtyuom || row.quantityuom || "",
                moveupdatetime: new Date().toISOString(),
                movedby: currentUser,
                createdby: currentUser,
                receiptdetail_id: row.receiptdetail_id || null,
                lotnum: row.lotnum || null,
                expirydate: row.expirydate || null,
                manufacturingdate: row.manufacturingdate || null,
            };

            return axios.post(route("wms.movements.store"), payload);
        });

        await Promise.all(promises);

        service().success("Batch confirmed successfully!");
        checkedRows.value.clear();
        rowLocations.value = {};
        rowLocationIds.value = {};
        isConfirmOpen.value = false;

        // Reload to refresh the list
        router.reload();
    } catch (error) {
        service().error(
            error.response?.data?.message ||
                error.message ||
                "Failed to confirm batch",
        );
    } finally {
        isConfirming.value = false;
    }
};

const openLink = (row) => {
    currentLocationSearchRow.value = { ...row };
    showDetailsModal.value = true;
};
</script>
