<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiTransfer'" title="Stock Transfer" main>
                <BaseButton
                    :loading="isConfirming"
                    :disabled="!hasStockConfirmSelection || isConfirming"
                    @click="onStockTransfer"
                    :icon="'mdiContentSave'"
                    label="Save"
                    color="info"
                    small
                />
            </SectionTitleLineWithButton>

            <div class="mb-4 flex gap-2">
                <div class="w-42 max-w-md">
                    <FormControl
                        v-model="searchQuery"
                        :placeholder="isWarehouseCold ? 'Search Pallet #, Itemcode, Location ...' : 'Search Batches, Itemcode, Location ...'"
                        :icon="'mdiMagnify'"
                        @keyup.enter="retrieveBatches"
                    />
                </div>
                <BaseButton
                    @click="retrieveBatches"
                    color="info"
                    :icon="'mdiDatabaseSearch'"
                />
            </div>

            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
            >
                <template #actions="{ slotProp }">
                    <div class="flex items-center justify-center gap-2">
                        <BaseButton
                            small
                            color="info"
                            :icon="'mdiBankTransfer'"
                            title="Transfer to location"
                            @click.stop="openTransferToLocation(slotProp)"
                        />
                        <BaseButton
                            small
                            color="contrast"
                            :icon="'mdiSwapHorizontal'"
                            :title="isWarehouseCold ? 'Transfer BL to BL' : 'Transfer Pallet to Pallet'"
                            @click.stop="openTransferBlToBl(slotProp)"
                        />
                    </div>
                </template>
                <template #location="{ slotProp }">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <FormControl
                                :modelValue="rowLocations[slotProp.rowKey] || ''"
                                @update:modelValue="(value) => updateRowLocation(slotProp.rowKey, value)"
                                :placeholder="slotProp.loccode || 'Enter location'"
                                :has-action="true"
                                :action-icon="rowLocations[slotProp.rowKey] ? 'mdiCloseBox' : 'mdiClipboardSearchOutline'"
                                :action-button-class="rowLocations[slotProp.rowKey] ? 'px-4 py-2 bg-red-500 hover:bg-red-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none' : 'px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none'"
                                :action-icon-class="rowLocations[slotProp.rowKey] ? 'text-white' : 'text-white'"
                                @action-click="() => rowLocations[slotProp.rowKey] ? handleClearLocation(slotProp.rowKey) : handleLocationSearch(slotProp)"
                                class="flex-1"
                            />
                        </div>

                    </div>
                </template>

                <template #status="{ slotProp }">
                    <span :class="{
                        'text-green-600': slotProp.status === 'O',
                        'text-red-600': slotProp.status === 'C'
                    }">
                        {{ slotProp.status === 'G' ? 'Good' : 'Damage' }}
                    </span>
                </template>

            </CoreTable>
        
        </CardBox>

        <Modal :show="showTransferModal" maxWidth="4xl" :closeable="false"  @close="closeTransferModal">
            <div class="p-6" v-show="!isTransferLocationSearchOpen">
                <h2 class="text-lg font-medium text-gray-900 mb-4 flex items-center gap-2">
                    <span class="mdi mdi-bank-transfer text-blue-600 text-xl"></span>
                    Transfer Inventory {{ isWarehouseCold ? 'Pallet' : 'Batch' }} To Location
                </h2>
                <TransferBatchModal
                    v-if="currentLocationSearchRow"
                    :inventory="currentLocationSearchRow"
                    :warehouse-id="currentWarehouseId"
                    @close="closeTransferModal"
                    @location-modal-toggle="handleTransferLocationModalToggle"
                    @save="handleTransferSave"
                />
            </div>
        </Modal>

        <Modal :show="showTransferBatchtoBatchModal" maxWidth="4xl"  @close="closeTransferBatchtoBatchModal">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4 flex items-center gap-2">
                    <span class="mdi mdi-bank-transfer text-blue-600 text-xl"></span>
                    Transfer Inventory {{ isWarehouseCold ? 'Pallet to Pallet' : 'Batch to Batch' }}
                </h2>
                <TransferBatchtoBatchModal
                    v-if="currentLocationSearchRow"
                    :inventory="currentLocationSearchRow"
                    :warehouse-id="currentWarehouseId"
                    @close="closeTransferBatchtoBatchModal"
                    @save="handleTransferBatchtoBatchSave"
                />
            </div>
        </Modal>

        <Modal :show="showAddItemModal" maxWidth="2xl" @close="closeLocationModal">
            <div class="p-6  dark:text-gray-300">
                <h2 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                    Select Target Location
                </h2>
                <AddEditForm
                    v-if="showAddItemModal"
                    :warehouse-id="currentWarehouseId"
                    :existing-locations="existingLocations"
                    :current-row="currentLocationSearchRow"
                    :exclude-location="currentLocationSearchRow?.loccode"
                    :is-warehouse-cold="isWarehouseCold"
                    @close="closeLocationModal"
                    @save="handleAddItems"
                />
            </div>
        </Modal>

         <Modal :show="showDetailsModal" maxWidth="2xl" @close="closeDetailsModal">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Details for Row {{ currentLocationSearchRow?.labelno || '' }}
                </h2>
                <div class="mt-4">

                    <p class="text-gray-700">
                        <strong>Item Code:</strong> {{ currentLocationSearchRow?.itemcode || 'N/A' }}
                    </p>
                    <p class="text-gray-700">
                        <strong>Description:</strong> {{ currentLocationSearchRow?.description || 'N/A' }}
                    </p>
                </div>
                  <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
      <BaseButton
        @click="closeDetailsModal"
        color="danger"
        label="Cancel"
      />

    </div>
            </div>
        </Modal>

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
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import FormControl from "@/Components/FormControl.vue";
import { toast } from "vue3-toastify";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import Modal from "@/Components/Modal.vue";
import AddEditForm from "./widgets/AddEditForm.vue";
import TransferBatchModal from "./widgets/TransferBatchModal.vue";
import TransferBatchtoBatchModal from "./widgets/TransferBatchtoBatchModal.vue";
import BaseIcon from "@/Components/BaseIcon.vue";

// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    }
});

const page = usePage();
const searchQuery = ref(props.filters?.search || '');
const localMasterlist = ref(props.masterlist);

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

watch(() => props.masterlist, (newVal) => {
    localMasterlist.value = newVal;
});

const isConfirming = ref(false);
const isConfirmOpen = ref(false)
const showAddItemModal = ref(false);
const showDetailsModal = ref(false);
const showTransferModal = ref(false);
const isTransferLocationSearchOpen = ref(false);
const showTransferBatchtoBatchModal = ref(false);
const form = useForm({
    _token: page.props.csrf_token,
});

// Store checked rows
const checkedRows = ref(new Set());

// Store location data for each row
const rowLocations = ref({});
const rowLocationIds = ref({});
const currentLocationSearchRow = ref(null);
const currentWarehouseId = ref(0);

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
    const row = tableRows.value.find(r => r.rowKey === rowKey);
    const warehouseId = row ? row.warehouse_id : (page.props.auth?.user?.warehouse_id || 0);

    try {
        const response = await axios.get(route('wms.wm.locations.is-active', { warehouseId: warehouseId, loccode: value }));
        if (response.data && response.data.id) {
             rowLocationIds.value[rowKey] = response.data.id;
        }
    } catch (error) {
        if (rowLocations.value[rowKey] === value) {
            rowLocations.value[rowKey] = '';
            delete rowLocationIds.value[rowKey];
            rowLocations.value = { ...rowLocations.value };
            toast.error(`Location "${value}" is invalid.`);
        }
    }
}, 800);

const openTransferToLocation = (row) => {
    currentLocationSearchRow.value = { ...row }
    currentWarehouseId.value = row.warehouse_id || (page.props.auth?.user?.warehouse_id || 0)
    isTransferLocationSearchOpen.value = false
    showTransferModal.value = true
}

const openTransferBlToBl = (row) => {
    currentLocationSearchRow.value = { ...row }
    currentWarehouseId.value = row.warehouse_id || (page.props.auth?.user?.warehouse_id || 0)
    showTransferBatchtoBatchModal.value = true
}

const handleTransferSave = (data) => {
    // Implement transfer logic here
    router.post(route('wms.storage.stock-transfer.location'), { // Assuming a store route exists or needs creation
        inventory_id: data?.inventory?.inventory_id ?? data?.inventory?.id,
        location_id: data?.location?.id ?? data?.location?.Id,
        quantity: data.quantity,
        total_unitweight: data.total_unitweight ?? 0,
        type: 'BatchToLocation'
    }, {
        onSuccess: () => {
             toast.success("Transfer successful");
             showTransferModal.value = false;
             retrieveBatches(); // Refresh list
        },
        onError: (errors) => {
            const firstError = (errors && (errors.error || errors.message || Object.values(errors)[0])) || 'Unknown error'
            toast.error("Transfer failed: " + firstError);
        }
    });
};

const handleTransferBatchtoBatchSave = (data) => {
    router.post(route('wms.storage.stock-transfer.batchtobatch'), {
        inventory_id: data.inventory.inventory_id,
        target_inventory_id: data.targetLabel.inventory_id,
        quantity: data.quantity
    }, {
        onSuccess: () => {
             toast.success("Batch transfer successful");
             showTransferBatchtoBatchModal.value = false;
             retrieveBatches();
        },
        onError: (errors) => {
            toast.error("Transfer failed: " + (errors.message || errors.error || 'Unknown error'));
        }
    });
};

const closeTransferModal = () => {
    showTransferModal.value = false;
    currentLocationSearchRow.value = null;
    isTransferLocationSearchOpen.value = false;
};

const handleTransferLocationModalToggle = (isOpen) => {
    isTransferLocationSearchOpen.value = isOpen;
};

const closeTransferBatchtoBatchModal = () => {
    showTransferBatchtoBatchModal.value = false;
    currentLocationSearchRow.value = null;
};

// Function to update row location
const updateRowLocation = (rowKey, value) => {
    rowLocations.value[rowKey] = value;
    // Force reactivity
    rowLocations.value = { ...rowLocations.value };

    if (value && value.trim() !== '') {
        validateLocation(rowKey, value);
    } else {
        delete rowLocationIds.value[rowKey];
    }
}
const onStockTransfer = async () => {
    const rowsToSave = [];
    const currentUser = page.props.auth?.user?.name || 'System';

    for (const [rowKey, locCode] of Object.entries(rowLocations.value)) {
        if (!locCode || locCode.trim() === '') continue;

        const row = tableRows.value.find(r => r.rowKey === rowKey);
        if (!row) continue;


        let locationId = rowLocationIds.value[rowKey];

        if (!locationId) {
             // Try to fetch immediately
             try {
                const warehouseId = row.warehouse_id || page.props.auth?.user?.warehouse_id || 0;
                const response = await axios.get(route('wms.wm.locations.is-active', { warehouseId: warehouseId, loccode: locCode }));
                if (response.data && response.data.id) {
                    locationId = response.data.id;
                    rowLocationIds.value[rowKey] = locationId;
                }
             } catch (e) {
                 toast.error(`Invalid location "${locCode}" for item ${row.itemcode}`);
                 return;
             }
        }

        if (!locationId) {
             toast.error(`Location ID missing for item ${row.itemcode}`);
             return;
        }

        rowsToSave.push({ row, locationId });
    }

    if (rowsToSave.length === 0) {
        toast.warning("Please enter locations for items to stock tranfer.");
        return;
    }

    const promises = rowsToSave.map(({ row, locationId }) => {
         const payload = {

            warehouse_id: row.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
            inventory_id: row.inventory_id,
            locationto_id: locationId,
            receiptdetail_id: row.receiptdetail_id || null,
            issuancedetail_id: 0,
            transaction_id: 0,
            picklist_id: 0,
            labelto_id: row.label_id,
            status: 'O',
            processingtype: 'Web',
            movementcode: 'ST',
            moveqty: row.quantity,
            moveuom: row.qtyuom || row.quantityuom,
            total_unitweight: row.total_unitweight || 0,
            rdescripition: row.rdescription || '',
            lotnum: row.lotnum,
            expirydate: row.expirydate,
            manufacturingdate: row.manufacturingdate,
            movedby: currentUser,
            createdby: currentUser,
            moveupdatetime: new Date().toISOString(),
            movedowndatetime: new Date().toISOString(),
         };
         return axios.post(route('wms.movements.store'), payload);
    });

    try {
        await Promise.all(promises);
        toast.success("Stock trandfer successful!");
        rowLocations.value = {};
        rowLocationIds.value = {};
        router.reload();
    } catch (e) {
        toast.error("Error during stock transfer.");
        console.error(e);
    }
}
const handleClearLocation = (rowKey) => {
    updateRowLocation(rowKey, '');
}
const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "O") return "O";
    if (s === false || s === 0 || s === "C") return "C";
    return s;
};

const tableRows = computed(() => {
    const rows = Array.isArray(localMasterlist.value)
        ? localMasterlist.value
        : localMasterlist.value?.data ?? [];
    return rows.map((r, index) => {
        // Create a unique row key
        const baseKey = r.id || r.receiptdetail_id || r.movement_id || Math.random().toString(36).substr(2, 9);
        const rowKey = `${baseKey}_${index}`;

        return {
            ...r,
            rowKey, // Ensure rowKey is set
            status: normalizeStatus(r?.status ?? r?.status),
            movement_id: r.movement_id || r.id || 0,
            receiptdetail_id: r.receiptdetail_id || 0,
            warehouse_id: r.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
            receiptno: r.receiptno || '',
            itemcode: r.itemcode || '',
            qtyreceived: parseFloat(r.qtyreceived) || 0,
            qtyconfirmed: parseFloat(r.qtyconfirmed) || 0,
            qtyuom: r.qtyuom || '',
            lotnum: r.lotnum || '',
            expirydate: r.expirydate || null,
            manufacturingdate: r.manufacturingdate || null,
        };
    });
});

const hasStockConfirmSelection = computed(() => {
    return Object.values(rowLocations.value).some((locCode) => {
        if (typeof locCode !== 'string') return false
        return locCode.trim().length > 0
    });
});
const itemTableHeader = computed(() => {
const headers = [
    { label: "#", fieldName: "index", type: "index" },
    { label: "Actions", fieldName: "actions", type: 'slot', slotName: 'actions' },
    { label: "LocationTo", fieldName: "location", type: 'slot', slotName: 'location' },
    { label: "LocationFrom", fieldName: "loccode" },
    { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "Qty", fieldName: "quantity", type: "number" },
    { label: "UOM", fieldName: "quantityuom" },
    { label: "Lot Number", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Mfg Date", fieldName: "manufacturingdate", type: "date" },
    { label: "Status", fieldName: "status", type: "slot", slotName: "status" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created At", fieldName: "created_at", type: "date" },
];

  if (isWarehouseCold.value) {
      headers.splice(3, 0, {
            label: "Room",
            fieldName: "rdescription",
        });
        headers.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }

    return headers;
});

// Handle location selection from modal - ONLY for the current row
const handleAddItems = (item) => {


    if (!item || !currentLocationSearchRow.value) {
        toast.warning('No location selected or no row context.');
        showAddItemModal.value = false;
        return;
    }

    const row = currentLocationSearchRow.value;
    const locCode = item.locCode || item.LocCode || item.loccode || '';

    // Get the row key from the current row
    const rowKey = row.rowKey || row.id || row.receiptdetail_id || row.movement_id;

    if (!rowKey) {
        toast.warning('Could not identify row for location assignment.');
        showAddItemModal.value = false;
        return;
    }

    // Update ONLY the current row's location
    updateRowLocation(rowKey, locCode);

    toast.success(`Location "${locCode}" assigned to row ${row.labelno} successfully.`);
    closeLocationModal();
}

// Handle search icon click - store which row was clicked
const handleLocationSearch = (slotProp) => {

    currentLocationSearchRow.value = { ...slotProp };
    currentWarehouseId.value = slotProp.warehouse_id || page.props.auth?.user?.warehouse_id || 0;
    showAddItemModal.value = true;
}

// Close modal and reset current row
const closeLocationModal = () => {
    showAddItemModal.value = false;
    currentLocationSearchRow.value = null;
}
const closeDetailsModal = () => {
    showDetailsModal.value = false;
    currentLocationSearchRow.value = null;
}
// Add computed property to get all currently assigned locations
const existingLocations = computed(() => {
    const assignedLocations = [];

    // Get all assigned location codes
    Object.keys(rowLocations.value).forEach(rowKey => {
        const locCode = rowLocations.value[rowKey];
        if (locCode && locCode.trim() !== '') {
            // Only include if it's not the current row being edited
            const isCurrentRow = currentLocationSearchRow.value &&
                (currentLocationSearchRow.value.rowKey === rowKey ||
                 currentLocationSearchRow.value.id === rowKey);

            if (!isCurrentRow) {
                assignedLocations.push({
                    locCode: locCode,
                    rowKey: rowKey
                });
            }
        }
    });


    return assignedLocations;
});

const onConfirmDelete = () => {
    // Check if all checked rows have locations
    const rowsWithoutLocations = checkedRows.value.filter(row =>
        (!rowLocations.value[row.rowKey] || rowLocations.value[row.rowKey].trim() === '')
    );

    if (checkedRows.value.length === 0) {
        toast.warning("Please select at least one item to confirm");
        return;
    }

    if (rowsWithoutLocations.length > 0) {
        toast.warning("Please assign locations to all selected items before confirming");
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
        toast.warning("Please select at least one item to confirm");
        return;
    }

    if (isConfirming.value) return;
    isConfirming.value = true;

    try {
        // Get the checked rows data
        const checkedRowsData = tableRows.value.filter(row => checkedRows.value.has(row.id));
        const currentUser = page.props.auth?.user?.name || 'System';

        const promises = checkedRowsData.map(row => {
            const locationId = rowLocationIds.value[row.rowKey];

            if (!locationId) {
                throw new Error(`Location ID missing for item ${row.itemcode}`);
            }

            const payload = {
                warehouse_id: row.warehouse_id || page.props.auth?.user?.warehouse_id || 0,
                inventory_id: row.inventory_id, // Ensure this exists in your data
                locationto_id: locationId,
                movementcode: 'PA',
                moveqty: row.quantity || 0,
                moveuom: row.qtyuom || row.quantityuom || '',
                moveupdatetime: new Date().toISOString(),
                movedby: currentUser,
                createdby: currentUser,
                // Optional fields mapped from row if available
                receiptdetail_id: row.receiptdetail_id || null,
                lotnum: row.lotnum || null,
                expirydate: row.expirydate || null,
                manufacturingdate: row.manufacturingdate || null,
            };

            return axios.post(route('wms.movements.store'), payload);
        });

        await Promise.all(promises);

        toast.success("Batch confirmed successfully!");
        checkedRows.value.clear();
        rowLocations.value = {};
        rowLocationIds.value = {};
        isConfirmOpen.value = false;

        // Reload to refresh the list
        router.reload();

    } catch (error) {
        toast.error(error.response?.data?.message || error.message || "Failed to confirm batch");
    } finally {
        isConfirming.value = false;
    }
};

const openLink = (row) => {
    currentLocationSearchRow.value = { ...row };
    showDetailsModal.value = true;
};

const retrieveBatches = () => {
    axios.get(route('wms.storage.stock-transfer.index'), {
        params: { search: searchQuery.value },
        headers: {
            'X-Inertia': true,
            'X-Inertia-Version': page.version
        }
    }).then(response => {
        const props = response.data?.props;
        if (props) {
            // Controller returns 'inventory', which is passed as 'masterlist' to this component
            localMasterlist.value = props.inventory || props.masterlist || [];
        }
    }).catch(error => {
        console.error(error);
        service().error("Failed to retrieve batches");
    });
};
</script>
