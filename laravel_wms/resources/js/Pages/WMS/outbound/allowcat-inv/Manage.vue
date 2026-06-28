<template>
    <WmsLayout>
        <CardBox is-form @submit.prevent="handleSubmit">
            <SectionTitleLineWithButton
                :icon="'mdiShippingPallet'"
                title="Allocated Inventory"
                main
            >
                <BaseButton
                    @click="emit('triggerTopRightButton', 'Lists')"
                    :icon="'mdiViewList'"
                    label="Issuance List"
                    color="contrast"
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
                            disabled
                            v-model="form.remarks"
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
                    <div class="flex justify-end mb-2">
                        <BaseButton
                            :icon="'mdiAutoMode'"
                            label="System Allocate"
                            color="info"
                            small
                            :disabled="!canSystemAllocate"
                            @click="SystemAllocation"
                        />
                    </div>

                    <CoreTable
                        v-if="form.details.length > 0"
                        :key="`items-table-${form.details.length}-${Date.now()}`"
                        :table-rows="form.details"
                        :table-header="itemTableHeader"
                        table-name="allowcat-items"
                        :is-paginated="false"
                        :show-total-row="true"
                        :total-columns="[
                            'qtyordered',
                            'qtyserved',
                            'qtybalance',
                            'qtyallocated',
                            'qtypicked',
                            'total_unitweight'
                        ]"
                        :show-total="false"
                        :show-download-csv="false"
                    >
                        <template #action="{ slotProp }">
                            <BaseButton
                                v-if="calcBalanceQty(slotProp) > 0"
                                :icon="'mdiTransitTransfer'"
                                label="User Allocation"
                                small
                                color="info"
                                @click="allocateItem(slotProp)"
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

        <!-- Allocate Inventory Modal -->
        <Modal
            :show="showAddItemModal"
            maxWidth="3xl"
            @close="showAddItemModal = false"
        >
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Issuance Allocation of Stocks
                </h2>
              <AddEditAllocate
                :warehouse-id="form.warehouse_id"
                :issuance-no="form.issuanceno"
                :issuancedetail="selectedAllocationItem?.id"
                :lotnumrequired="selectedAllocationItem?.lotnumrequired"
                :customer-name="getCustomerName(form.customer_id)"
                :item="selectedAllocationItem"
                :qtybalance="selectedAllocationItem?.balanceqty"
                :each-uom="selectedAllocationItem?.eachuom || selectedAllocationItem?.qtyuom || 'PCS'"
                :handling-unit="selectedAllocationItem?.handlingunit || 'BOX'"
                :conversion-rate="selectedAllocationItem?.conversion_rate || 12"
                @close="showAddItemModal = false"
                @allocate="onAllocation"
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
import AddEditAllocate from "./widgets/addEditAllocate.vue";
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

const systemAllocationForm = useForm({
    issuanceDetailIds: [],
    warehouseId: page.props.auth?.warehouse?.id,
    userId: page.props.auth?.user?.id || null,
});

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return (
        String(
            currentWarehouseObj.value?.warehouse_type || "",
        ).toLowerCase() === "cold"
    );
});

const calcBalanceQty = (row) => {
    const ordered = parseFloat(row?.qtyordered) || 0;
    const served = parseFloat(row?.qtyserved) || 0;
    const picked = parseFloat(row?.qtypicked) || 0;
    const allocated = parseFloat(row?.qtyallocated) || 0;
    const progress = Math.max(allocated, picked);

    // For cold warehouse, calculate based on weight
    if (isWarehouseCold.value) {
        const totalUnitWeight = parseFloat(row?.total_unitweight) || 0;
        if (totalUnitWeight > 0) {
            // Convert quantity to weight-based balance
            const orderedWeight = ordered * totalUnitWeight;
            const servedWeight = served * totalUnitWeight;
            const progressWeight = progress * totalUnitWeight;
            const remainingWeight = Math.max(0, orderedWeight - servedWeight - progressWeight);
            // Convert back to quantity based on unit weight
            return Math.floor(remainingWeight / totalUnitWeight);
        }
    }

    // Default quantity-based calculation
    return Math.max(0, ordered - served - progress);
};

const canSystemAllocate = computed(() => {
    if (!form.details.length) return false;
    return form.details.some((detail) => {
        const balance = calcBalanceQty(detail);
        const picked = parseFloat(detail.qtypicked) || 0;
        return balance > 0 && picked <= 0;
    });
});

const SystemAllocation = () => {
    if (isStatusLocked.value) {
        toast.warning("Cannot allocate in current status.");
        return;
    }

    if (!form.details.length) {
        toast.warning("No items available for allocation.");
        activeTab.value = "items";
        return;
    }

    const issuanceDetailIds = form.details
        .filter((detail) => {
            const balance = calcBalanceQty(detail);

            return !Number.isNaN(balance) && balance > 0 && detail.id;
        })
        .map((detail) => detail.id);

    if (!issuanceDetailIds.length) {
        toast.warning("No items with remaining balance to allocate.");
        return;
    }

    systemAllocationForm.issuanceDetailIds = issuanceDetailIds;
    systemAllocationForm.warehouseId = form.warehouse_id;
    systemAllocationForm.userId = page.props.auth?.user?.id || null;

    systemAllocationForm.post(
        "/wms/outbound/allocate-inventory/system-allocation",
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

const onAllocation = async (selectedRow) => {
    if (!selectedRow) {
        toast.warning("Please select an inventory row to allocate.");
        return;
    }

    if (!form.warehouse_id) {
        toast.error("Warehouse is missing.");
        return;
    }

    const currentItem = selectedAllocationItem.value;
    const needed = parseFloat(currentItem.qtybalance || 0);
    if (!needed || needed <= 0) {
        toast.warning("No quantity needed for this item.");
        return;
    }

    const row = selectedRow;
    const available = parseFloat(row.availableqty ?? row.quantityposted ?? 0);

    if (!available || available <= 0) {
        toast.warning("Selected inventory has no available quantity.");
        return;
    }

    const moveqty = Math.min(available, needed);

    isLoading.value = true;

    try {
        const locationResponse = await axios.get(
            `/wms/wm/locations/location-type/${form.warehouse_id}/SHIPPING`,
        );

        const location = locationResponse.data;

        const currentUser =
            page.props.auth?.user?.name ||
            page.props.auth?.user?.username ||
            "System";

        const payload = {
            warehouse_id: Number(form.warehouse_id),
            inventory_id: row.id,
            receiptdetail_id: 0,
            issuancedetail_id: Number(currentItem.id) || null,
            transaction_id: 0,
            picklist_id: 0,
            locationto_id: location.id,
            labelto_id: row.label_id ?? null,
            movementcode: "SI",
            moveqty,
            moveuom: row.quantityuom || currentItem.qtyuom || "",
            moveupdatetime: new Date().toISOString(),
            movedowndatetime: null,
            movedby: currentUser,
            status: "O",
            processingtype: "Web",
            createdby: currentUser,
            qtyconfirmed: null,
            lotconfirmed: null,
            lotnum: row.lotnum || null,
            expirydate: row.expirydate || null,
            manufacturingdate: row.manufacturingdate || null,
            inventorystatus: null,
            issuanceno: form.issuanceno || null,
            total_unitweight: row.total_unitweight || 0,
        };

        await axios.post(route("wms.movements.store"), payload);

        toast.success("Inventory allocated successfully.");
        showAddItemModal.value = false;

        // Update local state instead of calling getOrderDetails
        // await getOrderDetails(form.issuanceno)

        const detailIndex = form.details.findIndex(
            (d) => d.id === currentItem.id,
        );
        if (detailIndex !== -1) {
            const detail = form.details[detailIndex];
            // Update allocated quantity
            detail.qtyallocated =
                (parseFloat(detail.qtyallocated) || 0) + moveqty;

            // Recalculate balance using the same logic as calcBalanceQty
            const ordered = parseFloat(detail.qtyordered) || 0;
            const served = parseFloat(detail.qtyserved) || 0;
            const picked = parseFloat(detail.qtypicked) || 0;
            const allocated = parseFloat(detail.qtyallocated) || 0;
            const progress = Math.max(allocated, picked);

            // For cold warehouse, calculate based on weight
            if (isWarehouseCold.value) {
                const totalUnitWeight = parseFloat(detail.total_unitweight) || 0;
                if (totalUnitWeight > 0) {
                    const orderedWeight = ordered * totalUnitWeight;
                    const servedWeight = served * totalUnitWeight;
                    const progressWeight = progress * totalUnitWeight;
                    const remainingWeight = Math.max(0, orderedWeight - servedWeight - progressWeight);
                    detail.qtybalance = Math.floor(remainingWeight / totalUnitWeight);
                } else {
                    detail.qtybalance = Math.max(0, ordered - served - progress);
                }
            } else {
                detail.qtybalance = Math.max(0, ordered - served - progress);
            }
        }

        // Refresh list or data if needed
        // emit('triggerTopRightButton', 'Lists') // Or refresh current item details
    } catch (error) {
        const message =
            error?.response?.data?.message ||
            error?.response?.data?.error ||
            (error instanceof Error
                ? error.message
                : "Failed to allocate inventory.");

        toast.error(message);
    } finally {
        isLoading.value = false;
    }
};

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

// Item table configuration

const itemTableHeader = computed(() => {
    const header = [
        { label: "#", fieldName: "index", type: "index" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Description", fieldName: "description" },
        { label: "UOM", fieldName: "qtyuom", type: "input", inputType: "text" },
        { label: "Order Qty", fieldName: "qtyordered" },
        { label: "Allocated Qty", fieldName: "qtyallocated" },
        { label: "Picked Qty", fieldName: "qtypicked" },
        { label: "Served Qty", fieldName: "qtyserved" },
        { label: "Balance Qty", fieldName: "qtybalance" },
        {
            label: "Action",
            fieldName: "action",
            type: "slot",
            slotName: "action",
        },
    ];
    if (isWarehouseCold.value) {
        header.splice(5, 0, {
            label: "Total unitweight",
            fieldName: "total_unitweight",
        });
    }

    return header;
});

// Handle customer change
const handleCustomerChange = (customerId) => {
    const selectedCustomer = props.customers.find((c) => c.id === customerId);
    if (selectedCustomer) {
        console.log("Selected customer:", selectedCustomer);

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

const allocateItem = (item) => {
    const balance = calcBalanceQty(item);
    const itemEachUOM = item.eachuom || item.qtyuom || "PCS";
    const itemHandlingUnit = item.handlingunit || "BOX";
    const itemConversionRate = item.conversion_rate || 12;

    selectedAllocationItem.value = {
        id: item.id,
        itemmaster_id: item.itemmaster_id,
        itemcode: item.itemcode,
        description: item.description,
        qtyuom: item.qtyuom,
        qtyordered: item.qtyordered,
        allocateqty: item.allocateqty || 0,
        balanceqty: balance,
        qtybalance: balance,
        lotnumrequired: item.lotnumrequired || "",
        total_unitweight: item.total_unitweight || 0,
        eachuom: itemEachUOM,
        handlingunit: itemHandlingUnit,
         conversion_rate: itemConversionRate,
    };
    showAddItemModal.value = true;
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
            form.documentno = header.documentno ?? "";
            form.remarks = header.remarks ?? "";
            form.status =
                (header.status ?? "O") === "P" ? "Processing" : "Open";
            const headerTotalUnitWeight =
                parseFloat(header.total_unitweight) || 0;

            // Map details
            if (Array.isArray(details)) {
                form.details = details.map((detail) => {

                    const qtyordered = parseFloat(detail.qtyordered) || 0;
                    const qtyallocated = parseFloat(detail.qtyallocated) || 0;
                    const qtypicked = parseFloat(detail.qtypicked) || 0;
                    const qtyserved = parseFloat(detail.qtyserved) || 0;
                    const rowTotalUnitWeight =
                        detail.total_unitweight !== null &&
                        detail.total_unitweight !== undefined
                            ? parseFloat(detail.total_unitweight) || 0
                            : headerTotalUnitWeight;

                    let qtybalance;
                    const progress = Math.max(qtyallocated, qtypicked);

                    // For cold warehouse, calculate based on weight
                    if (isWarehouseCold.value && rowTotalUnitWeight > 0) {
                        const orderedWeight = qtyordered * rowTotalUnitWeight;
                        const servedWeight = qtyserved * rowTotalUnitWeight;
                        const progressWeight = progress * rowTotalUnitWeight;
                        const remainingWeight = Math.max(0, orderedWeight - servedWeight - progressWeight);
                        qtybalance = Math.floor(remainingWeight / rowTotalUnitWeight);
                    } else {
                        qtybalance = Math.max(0, qtyordered - qtyserved - progress);
                    }

                    return {
                        id: detail.id,
                        itemmaster_id: detail.itemmaster_id,
                        itemcode:
                            detail.itemcode ??
                            detail.itemMaster?.itemcode ??
                            "",
                        description:
                            detail.description ??
                            detail.itemMaster?.description ??
                            "",
                        qtyordered,
                        total_unitweight: rowTotalUnitWeight,
                        qtyallocated,
                        qtypicked,
                        qtyserved,
                        qtybalance,
                        qtyuom: detail.qtyuom ?? "",
                        lotnumrequired: detail.lotnumrequired ?? "",
                        eachuom: detail.eachuom ?? detail.qtyuom ?? "PCS",
                        handlingunit: detail.handlingunit ?? detail.qtyuom ?? "BOX",
                        conversion_rate: detail.conversion_rate ?? 12,

                    };
                });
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
                onSuccess: () => {
                    toast.success("Issuance request updated successfully.");
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {
                    console.error("Error updating issuance:", errors);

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
                onSuccess: () => {
                    toast.success("Issuance request created successfully.");
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {
                    console.error("Error creating issuance:", errors);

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
    const picked = parseFloat(item.qtypicked) || 0;
    const allocatedOrPicked = Math.max(allocated, picked);

    // For cold warehouse, calculate based on weight
    if (isWarehouseCold.value) {
        const totalUnitWeight = parseFloat(item.total_unitweight) || 0;
        if (totalUnitWeight > 0) {
            const orderedWeight = ordered * totalUnitWeight;
            const servedWeight = served * totalUnitWeight;
            const allocatedWeight = allocatedOrPicked * totalUnitWeight;
            const remainingWeight = Math.max(0, orderedWeight - servedWeight - allocatedWeight);
            // Convert back to quantity based on unit weight
            return Math.floor(remainingWeight / totalUnitWeight);
        }
    }

    // Default quantity-based calculation
    return Math.max(0, ordered - allocatedOrPicked - served);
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

<style scoped></style>
