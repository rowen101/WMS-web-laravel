<template>
    <WmsLayout>
        <CardBox>
            <SectionTitleLineWithButton
                :icon="'mdiTruckDelivery'"
                title="Stock Transfer Picklist"
                main
            >
                <div>
                    <BaseButton
                        :icon="'mdiContentSave'"
                        label="Save"
                        color="info"
                        small
                        class="mr-2"
                        @click="SavePicklist"
                    />
                    <BaseButton
                        @click="emit('triggerTopRightButton', 'Lists')"
                        :icon="'mdiViewList'"
                        label="Stock Transfer List"
                        color="contrast"
                        small
                    />
                </div>
            </SectionTitleLineWithButton>
            <div is-form @submit.prevent="handleSubmit">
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

                <div
                    v-show="activeTab === 'header'"
                    class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
                >
                    <div>
                        <FormField label="Picklist ID">
                            <FormControl v-model="picklistForm.id" disabled />
                        </FormField>
                    </div>
                    <div>
                        <FormField label="Status">
                            <FormControl
                                v-model="picklistForm.status"
                                class="w-32"
                                disabled
                                readonly
                            />
                        </FormField>
                    </div>
                    <div>
                        <FormField label="Movement Code">
                            <FormControl
                                v-model="picklistForm.movementcode"
                                disabled
                            />
                        </FormField>
                    </div>

                    <div>
                        <FormField label="Picklist Type">
                            <FormControl
                                v-model="picklistForm.picklisttype"
                                disabled
                            />
                        </FormField>
                    </div>
                    <div>
                        <FormField label="Picklist Count">
                            <FormControl
                                v-model="picklistForm.printcount"
                                type="number"
                                disabled
                            />
                        </FormField>
                    </div>
                    <div>
                        <FormField label="Primary Assignee">
                            <FormControl
                                v-model="picklistForm.primaryassignee"
                            />
                        </FormField>
                    </div>

                    <div>
                        <FormField label="Secondary Assignee">
                            <FormControl
                                v-model="picklistForm.secondaryassignee"
                            />
                        </FormField>
                    </div>
                    <div class="md:col-span-2">
                        <FormField label="Remarks">
                            <FormControl
                                v-model="picklistForm.printnotes"
                                type="textarea"
                            />
                        </FormField>
                    </div>
                </div>

                <!-- Item Details Tab -->
                <div v-show="activeTab === 'items'" class="mb-2">
                    <CoreTable
                        v-if="tableRows.length > 0"
                        :key="`items-table-${tableRows.length}`"
                        :table-rows="tableRows"
                        :table-header="itemTableHeader"
                        table-name="receipt-items"
                        :is-paginated="false"
                    >
                        <template #include="{ slotProp }">
                            <div class="flex justify-center">
                                <Checkbox
                                    v-model:checked="slotProp.is_selected"
                                />
                            </div>
                        </template>
                        <template #includeHeader>
                            <div class="flex justify-center">
                                <Checkbox
                                    v-model:checked="areAllItemsSelected"
                                />
                            </div>
                        </template>
                    </CoreTable>

                    <div
                        v-else
                        class="text-center py-8 text-gray-500 border border-dashed rounded-lg cursor-pointer"
                    >
                        No items added. Click "Add Items" to add items or paste data here.
                    </div>
                </div>
            </div>
        </CardBox>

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
    <iframe
        ref="printFrame"
        id="printFrame"
        style="
            position: fixed;
            left: -10000px;
            top: 0;
            width: 1000px;
            height: 1000px;
            border: none;
        "
    ></iframe>
</template>

<script setup>
import { ref, watch, computed, onMounted, nextTick } from "vue";
import { useForm, usePage, router } from "@inertiajs/vue3";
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
    picklistHeader: {
        type: Object,
        default: null,
    },
    movementItems: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const showDetails = ref(false);
const selectedDetails = ref(null);
const initialSelectionState = ref(new Map());
const initialHeaderState = ref(null);

const localDetailsData = ref({});

const page = usePage();
const activeTab = ref("header");
const showAddItemModal = ref(false);
const isConfirmOpen = ref(false);
const itemToDelete = ref(null);
const printFrame = ref(null);

// Main form for receipt data
const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
    receiptno: "",
    supplier_id: null,
    poheader_id: null,
    receiptdate: new Date().toISOString().split("T")[0],
    receipttype: "STD",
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
    status: "A",
    createdby: page.props.auth?.user?.name || "",
    details: [],
});

const picklistForm = ref({
    id: "",
    movementcode: "SI",
    picklisttype: "PICKER",
    printcount: 0,
    printnotes: "",
    primaryassignee: "",
    secondaryassignee: "",
    status: "O",
});

watch(
    () => props.picklistHeader,
    (val) => {
        if (val && !Array.isArray(val)) {
            picklistForm.value = {
                id: val.id ?? "",
                movementcode: val.movementcode ?? "",
                picklisttype: val.picklisttype ?? "",
                printcount: val.printcount ?? 0,
                printnotes: val.printnotes ?? "",
                primaryassignee: val.primaryassignee ?? "",
                secondaryassignee: val.secondaryassignee ?? "",
                status: val.status ?? "",
            };
        }
    },
    { immediate: true },
);

watch(
    () => props.movementItems,
    (items) => {
        // Only update details from movementItems in 'Add' mode
        // In 'Manage' mode, details come from the selected record (formdata)
        if (props.action !== "Add") return;

        if (!items || !Array.isArray(items)) {
            form.details = [];
            return;
        }

        form.details = items.map((item) => ({
            id: item.id,
            is_selected: false,
            picklist_id: item.picklist_id || 0,
            receiptno: item.receiptno || item.transactionno,
            issuanceno: item.issuanceno || item.transactionno,
            locationfrom_code: item.locationfrom_code || item.locationfrom,
            locationfrom_type: item.locationfrom_type,
            referenceno: item.referenceno,
            moveqty: item.moveqty,
            qtyreceived: item.moveqty,
            labelno: item.labelno,
            warehouse_id: item.warehouse_id,
            itemcode: item.itemcode,
            description: item.description,
            lotnum: item.lotnum,
            manufacturingdate: item.manufacturingdate,
            locationto_code: item.locationto_code || item.locationto,
            locationto_type: item.locationto_type,
            total_unitweight: item.total_unitweight || 0,
            moveuom: item.moveuom,
            expirydate: item.expirydate,
            locationgroup: item.locationgroup,
            isoverflow: item.isoverflow,
            supname: item.supname,
            receiptdate: item.receiptdate,
            inventorystatus: item.inventorystatus,
        }));
    },
    { immediate: true, deep: true },
);

const tableRows = computed(() => {
    let source = [];

    // Determine the source of data
    if (form.details && Array.isArray(form.details) && form.details.length > 0) {
        source = form.details;
    } else if (props.movementItems && Array.isArray(props.movementItems) && props.movementItems.length > 0) {
        source = props.movementItems;
    }

    // Map the data to ensure all required fields match the table headers
    return source.map(item => ({
        id: item.id || item.movement_id,
        is_selected: item.is_selected || false,
        picklist_id: item.picklist_id || '',
        issuanceno: item.issuanceno || item.transactionno || item.receiptno || '',
        locationfrom_code: item.locationfrom_code || item.locationfrom || '',
        locationfrom_type: item.locationfrom_type || '',
        referenceno: item.referenceno || '',
        moveqty: item.moveqty || item.qtyreceived || 0,
        qtyreceived: item.moveqty || item.qtyreceived || 0,
        labelno: item.labelno || '',
        total_unitweight: item.total_unitweight || 0,
        moveuom: item.moveuom || '',
        itemcode: item.itemcode || '',
        description: item.description || '',
        lotnum: item.lotnum || '',
        manufacturingdate: item.manufacturingdate || '',
        locationto_code: item.locationto_code || item.locationto || '',
        locationto_type: item.locationto_type || '',
        // Keep original data for reference
        original: item
    }));
});

const toggleAllSelection = (val) => {
    if (!form.details || form.details.length === 0) return;

    // val is the checkbox event value (true/false)
    form.details.forEach((item) => {
        item.is_selected = val;
    });
};

const areAllItemsSelected = computed({
    get() {
        if (!form.details || form.details.length === 0) return false;
        return form.details.every((item) => {
            return item.is_selected;
        });
    },
    set(val) {
        toggleAllSelection(val);
    },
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
        {
            label: "Include",
            type: "slot",
            slotName: "include",
            headerSlotName: "includeHeader",
        },
        { label: "Picklist ID", fieldName: "picklist_id" },
        { label: "Transaction", fieldName: "issuanceno" },
        { label: "Location From", fieldName: "locationfrom_code" },
        { label: "LocFromType", fieldName: "locationfrom_type" },
        { label: "Reference No", fieldName: "referenceno" },
        { label: "Move Qty", fieldName: "qtyreceived" },
        { label: isWarehouseCold.value ? "Palletno" : "Label No", fieldName: "labelno" },
        { label: "Moveuom", fieldName: "moveuom" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Description", fieldName: "description" },
        { label: "Lot No", fieldName: "lotnum" },
        { label: "Mfg Date", fieldName: "manufacturingdate" },
        { label: "LocationTo", fieldName: "locationto_code" },
        { label: "LocToType", fieldName: "locationto_type" },
    ];
    if(isWarehouseCold.value) {
        headers.splice(6, 0, { label: "Total Unit Weight", fieldName: "total_unitweight" });
    }
    return headers;
});

const fetchPicklistDetails = async (id) => {
    if (!id) return;
    try {
        const response = await axios.get(
            route("wms.outbound.issuance-picklist.details"),
            {
                params: { picklist_id: id },
            },
        );

        if (response.data && Array.isArray(response.data)) {
            form.details = response.data.map((item) => ({
                id: item.id,
                is_selected: item.picklist_id && String(item.picklist_id) !== "0",
                picklist_id: item.picklist_id,
                issuanceno: item.issuanceno,
                locationfrom_code: item.locationfrom_code || item.locationfrom,
                locationfrom_type: item.locationfrom_type,
                referenceno: item.referenceno,
                moveqty: item.moveqty,
                qtyreceived: item.moveqty,
                labelno: item.labelno,
                total_unitweight: parseFloat(item.total_unitweight) || 0,
                warehouse_id: item.warehouse_id,
                itemcode: item.itemcode,
                description: item.description,
                lotnum: item.lotnum,
                manufacturingdate: item.manufacturingdate,
                locationto_code: item.locationto_code || item.locationto,
                moveuom: item.moveuom ?? item.qtyuom ?? "",
                expirydate: item.expirydate,
                locationto_type: item.locationto_type,
                locationgroup: item.locationgroup,
                isoverflow: item.isoverflow,
                supname: item.supname,
                receiptdate: item.receiptdate,
                inventorystatus: item.inventorystatus,
            }));

            initialSelectionState.value = new Map(
                form.details.map((item) => [item.id, item.is_selected]),
            );
            initialHeaderState.value = JSON.parse(
                JSON.stringify(picklistForm.value),
            );
        }
    } catch (error) {
        console.error("Error fetching details", error);
        toast.error("Failed to fetch picklist details");
    }
};

// Watch for formdata changes to populate form
watch(
    () => props.formdata,
    (val) => {
        if (val) {
            // Handle Picklist data from List view
            if (val.movementcode && val.picklisttype) {
                picklistForm.value = {
                    id: val.id ?? "",
                    movementcode: val.movementcode ?? "",
                    picklisttype: val.picklisttype ?? "",
                    printcount: val.printcount ?? 0,
                    printnotes: val.printnotes ?? "",
                    primaryassignee: val.primaryassignee ?? "",
                    secondaryassignee: val.secondaryassignee ?? "",
                    status: val.status ?? "",
                };

                initialHeaderState.value = JSON.parse(
                    JSON.stringify(picklistForm.value),
                );

                // Fetch details for the selected picklist
                if (val.id) {
                    fetchPicklistDetails(val.id);
                }
            }

            // Handle both Header/Details structure (from API) and flat structure (from List)
            const header = val.Header || val;
            const details = val.Details || val.details || [];
            form.issuanceno = header.issuanceno ?? "";
            form.warehouse_id =
                header.warehouse_id ??
                (props.currentWarehouse || page.props.auth?.warehouse?.id);
            form.supname = header.supname ?? "";
            form.poheader_id = header.poheader_id ?? null;
            form.issuancedate =
                header.issuancedate?.split("T")[0] ??
                new Date().toISOString().split("T")[0];
            form.issuancetype = header.issuancetype ?? "STD";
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
            form.status = header.status ?? "A";

            // Map details
            if (Array.isArray(details)) {
                form.details = details.map((detail) => ({
                    id: detail.id || `detail-${detail.itemmaster_id}-${Date.now()}`,
                    itemmaster_id: detail.itemmaster_id,
                    itemcode: detail.itemcode ?? detail.itemMaster?.itemcode ?? "",
                    shelflifeunit: detail.shelflifeunit ?? "",
                    shelflife: detail.shelflife ?? null,
                    description: detail.description ?? detail.itemMaster?.description ?? "",
                    qtyreceived: parseFloat(detail.qtyreceived) || 0,
                    qtyuom: detail.qtyuom ?? "",
                    qtyconfirmed: parseFloat(detail.qtyconfirmed) || 0,
                    podetail_id: detail.podetail_id || null,
                    lotno: detail.lotno || "",
                    expiredate: detail.expiredate || "",
                    mfgdate: detail.mfgdate || "",
                    invstatus: detail.invstatus || "GOOD",
                    handlingunit: detail.handlingunit || "",
                    lotfordate: detail.lotfordate || null,
                    batchfindstrategy: detail.batchfindstrategy || "",
                    lotformat: detail.lotformat || "",
                    lotformatdate: detail.lotformatdate || null,
                    unitqtyperbatch: parseFloat(detail.unitqtyperbatch) || 0,
                }));
            }
        } else if (props.action === "Add") {
            // Reset form for new record
            form.reset();
            form.warehouse_id =
                props.currentWarehouse || page.props.auth?.warehouse?.id;
            form.receiptdate = new Date().toISOString().split("T")[0];
            form.receipttype = "I01";
            form.status = "A";
            form.createdby = page.props.auth?.user?.name || "";

            // Reset picklistForm to defaults
            picklistForm.value = {
                id: "",
                movementcode: "SI",
                picklisttype: "PICKER",
                printcount: 0,
                printnotes: "",
                primaryassignee: "",
                secondaryassignee: "",
                status: "O",
            };

            // Populate details from movementItems (pending items)
            if (
                props.movementItems &&
                Array.isArray(props.movementItems) &&
                props.movementItems.length > 0
            ) {
                form.details = props.movementItems.map((item) => ({
                    id: item.id,
                    itemcode: item.itemcode,
                    description: item.description,
                    moveuom: item.moveuom,
                    qtyreceived: item.moveqty,
                    labelno: item.labelno,
                    total_unitweight: parseFloat(item.total_unitweight) || 0,
                    lotnum: item.lotnum,
                    expirydate: item.expirydate,
                    manufacturingdate: item.manufacturingdate,
                    locationto_code: item.locationto_code || item.locationto,
                    locationto_type: item.locationto_type,
                    locationgroup: item.locationgroup,
                    isoverflow: item.isoverflow,
                    receiptno: item.receiptno,
                    supname: item.supname,
                    receiptdate: item.receiptdate,
                    inventorystatus: item.inventorystatus,
                    locationfrom_code: item.locationfrom_code || item.locationfrom,
                    locationfrom_type: item.locationfrom_type,
                    referenceno: item.referenceno,
                    issuanceno: item.issuanceno || item.transactionno,
                }));
            } else {
                form.details = [];
            }
        }
    },
    { immediate: true },
);

// Handle form submission
const handleSubmit = () => {
    // Prepare the data to send
    const submitData = {
        header: picklistForm.value,
        details: form.details.map(item => ({
            id: item.id,
            is_selected: item.is_selected || false
        }))
    };

    // Log what we're sending for debugging
    console.log('Submitting data:', submitData);

    router.post(
        route("wms.outbound.issuance-picklist.store"),
        submitData,
        {
            onSuccess: (page) => {
                toast.success("Picklist saved successfully");

                // If we have a picklist ID and selected items, print
                if (picklistForm.value.id && form.details.some((item) => item.is_selected)) {
                    printPicklist();
                }

                // Refresh the picklist details if we have an ID
                if (picklistForm.value.id) {
                    fetchPicklistDetails(picklistForm.value.id);
                }
            },
            onError: (errors) => {
                console.error('Save errors:', errors);
                toast.error("Failed to save picklist: " + (errors.message || 'Unknown error'));
            },
        },
    );
};

const SavePicklist = () => {
    handleSubmit();
};

const printPicklist = () => {
    const url = route("wms.outbound.issuance-picklist.store.print", {
        id: picklistForm.value.id,
    });

    // Try to get iframe via ref or fallback to ID
    const iframe = printFrame.value || document.getElementById("printFrame");

    if (iframe) {
        iframe.src = url;
    } else {
        console.error("Print iframe not found");
        toast.error("Unable to print: Iframe not found");
    }
};

const refreshFormDetails = async () => {
    try {
        if (!form.receiptno) {
            console.warn("No receipt number to refresh");
            return;
        }

        const response = await axios.get(
            route("wms.storage.batch-tagging.getReceiptDetails", {
                receiptno: form.receiptno,
            }),
        );

        if (response.data.success && response.data.receipt) {
            const details = response.data.receipt.details || [];

            form.details = details.map((detail) => ({
                id: detail.id,
                itemmaster_id: detail.itemmaster_id,
                itemcode: detail.itemcode,
                shelflifeunit: detail.shelflifeunit || "",
                shelflife: detail.shelflife || null,
                description: detail.description || "",
                qtyreceived: parseFloat(detail.qtyreceived) || 0,
                qtyuom: detail.qtyuom || "",
                qtyconfirmed: parseFloat(detail.qtyconfirmed) || 0,
                podetail_id: detail.podetail_id || null,
                lotno: detail.lotno || "",
                expiredate: detail.expiredate || "",
                mfgdate: detail.mfgdate || "",
                invstatus: detail.invstatus || "G",
                handlingunit: detail.handlingunit || "",
                lotfordate: detail.lotfordate || null,
                batchfindstrategy: detail.batchfindstrategy || "",
                lotformat: detail.lotformat || "",
                lotformatdate: detail.lotformatdate || null,
                unitqtyperbatch: parseFloat(detail.unitqtyperbatch) || 0,
                // Calculate remaining quantity
                remaining_qty:
                    parseFloat(detail.qtyreceived) -
                        parseFloat(detail.qtyconfirmed) || 0,
            }));

            // Check if any items were filtered out
            const previousItemIds = form.details.map((item) => item.id);
            const currentItemIds = details.map((detail) => detail.id);

            // Find items that are no longer in the list (fully batch tagged)
            const removedItems = previousItemIds.filter(
                (id) => !currentItemIds.includes(id),
            );

            if (removedItems.length > 0) {
            }

            if (details.length === 0) {
                form.details = [];
            } else {
                toast.info(
                    `Refreshed. ${details.length} item(s) remaining for batch tagging.`,
                );
            }
        } else {
            toast.error("Failed to fetch receipt details");
        }
    } catch (error) {
        toast.error("Failed to refresh receipt details");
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

// Debug watchers to help troubleshoot
watch(tableRows, (newVal) => {
    console.log('=== Table Rows Debug ===');
    console.log('Number of rows:', newVal.length);
    if (newVal.length > 0) {
        console.log('First row data:', newVal[0]);
        console.log('Available fields:', Object.keys(newVal[0]));
    }
}, { immediate: true, deep: true });

watch(() => props.movementItems, (newVal) => {
    console.log('=== Movement Items Prop ===');
    console.log('Movement items:', newVal);
}, { immediate: true, deep: true });

onMounted(() => {
    showFlashMessages();
});
</script>

<style scoped>
.card {
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    background-color: #ffffff;
    transition: all 0.2s ease;
}

.card:hover {
    box-shadow:
        0 4px 6px -1px rgba(0, 0, 0, 0.1),
        0 2px 4px -1px rgba(0, 0, 0, 0.06);
}
</style>
