<template>
    <WmsLayout>
        <CardBox is-form @submit.prevent="handleSubmit">
            <SectionTitleLineWithButton
                :icon="'mdiShippingPallet'"
                :title="
                    props.action === 'Add'
                        ? 'Add Dispatch Plan'
                        : 'Update Dispatch Plan'
                "
                main
            >
                <BaseButton
                    @click="emit('triggerTopRightButton', 'Lists')"
                    :icon="'mdiViewList'"
                    label="Item Lists"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>

            <!-- Tabs Header -->
            <div
                class="mb-6 border-b border-gray-200 dark:border-gray-700 overflow-x-auto"
            >
                <ul class="mb-5 flex flex-wrap mb-px text-sm font-medium text-center whitespace-nowrap">
                    <li class="mr-2">
                        <Tab
                            label="Issuance"
                            name="issuance"
                            :active-tab="activeTab"
                            @click.prevent="activeTab = 'issuance'"
                        />
                    </li>
                    <li class="mr-2">
                        <Tab
                            label="Delivery"
                            name="delivery"
                            :active-tab="activeTab"
                            @click.prevent="activeTab = 'delivery'"
                        />
                    </li>
                    <li class="mr-2">
                        <Tab
                            label="Tracking"
                            name="tracking"
                            :active-tab="activeTab"
                            @click.prevent="activeTab = 'tracking'"
                        />
                    </li>

                </ul>
            </div>

            <!-- Issuance Tab -->
            <div v-show="activeTab === 'issuance'" >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
                       <FormField label="Issuance" required>
                    <FormControl
                        v-model="selectedIssuanceId"
                        @change="onIssuanceChange"
                        :options="issuanceOptions"
                    />

                </FormField>



                <FormField label="Dispatch No" >
                    <FormControl
                        :disabled="true"
                        v-model="form.dispatchno"
                        placeholder="Auto Generated"
                        readonly

                    />
                </FormField>

                <FormField label="Dispatch Date" required icon="fas fa-calendar-alt">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.dispatchdate"
                        type="date"
                    />
                </FormField>

                <FormField label="Delivery Date" icon="fas fa-truck-ramp-box">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.deliverydate"
                        type="date"
                    />
                </FormField>

                <FormField label="Departure Date" icon="fas fa-plane-departure">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.departuredate"
                        type="date"
                    />
                </FormField>

                <FormField label="Driver" icon="fas fa-id-card">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.driver"
                        placeholder="Enter driver name"
                    />
                </FormField>

                <FormField label="Documents No's" icon="fas fa-receipt">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.documentno"
                        placeholder="Document reference"
                    />
                </FormField>

 <FormField label="Status" :error="!!form.errors.status" :error-messages="form.errors.status" >
                <FormControl disabled :options="statusOptions" v-model="form.status" class="w-32" />
</FormField>
                <FormField label="Remarks" :span="2" icon="fas fa-comment-dots">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.remarks"
                        type="textarea"
                        rows="2"
                        placeholder="Internal remarks, billing notes, or customs reference ..."
                    />
                </FormField>
                </div>
                  <CoreTable
                            v-if="form.Details && form.Details.length > 0"
                            :key="`items-table-${form.Details.length}-${Date.now()}`"
                            :table-rows="form.Details"
                            :table-header="itemTableHeader"
                            table-name="dispatch-items"
                            :is-paginated="false"
                            :show-total-row="true"
                            :total-columns="totalColumns"
                            :show-total="false"
                            :show-download-csv="false"
                            class="rounded-xl overflow-hidden"
                        >

                        </CoreTable>

            </div>

            <!-- Delivery Tab -->
            <div v-show="activeTab === 'delivery'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
                <FormField label="Waybill No" icon="fas fa-hashtag">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.waybillno"
                        placeholder="Enter waybill number"
                    />
                </FormField>
                <FormField label="Waybill Date" icon="fas fa-calendar-alt">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.waybilldate"
                        type="date"
                    />
                </FormField>
                <FormField label="Loading Start">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.loadingstart"
                        type="datetime-local"
                        left-icon="mdiTimerSandFull"
                    />
                </FormField>

                <FormField label="Loading Finish" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.loadingfinish"
                        type="datetime-local"
                         left-icon="mdiTimerSandFull"
                    />
                </FormField>



                <FormField label="Amount" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.amount"
                        type="number"
                        step="0.01"
                        min="0"
                    />
                </FormField>
            </div>

            <!-- Tracking Tab -->
            <div v-show="activeTab === 'tracking'" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<FormField label="Trucker">
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.truckercode"
                        placeholder="Trucking company"
                        left-icon="mdiTruck"
                    />
                </FormField>

                <FormField label="Truck Type" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.trucktype"
                        placeholder="Van, Reefer, Flatbed"

                    />
                </FormField>

                <FormField label="Plate No" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.plateno"
                        placeholder="License plate"
                    />
                </FormField>

                <FormField label="Load Plan Volume" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.volume"
                        type="number"
                        step="0.01"
                        min="0"
                        @update:model-value="calculateFillRate"
                        suffix-text="m³"
                    />
                </FormField>

                <FormField label="Load Plan Weight" >
                    <FormControl
                        :disabled="isStatusLocked"
                        v-model="form.weight"
                        type="number"
                        step="0.01"
                        min="0"
                        @update:model-value="calculateFillRate"
                        suffix-text="kg"
                    />
                </FormField>
                    <FormField label="Volume Capacity (m³)" >
                        <FormControl
                            v-model="truckCapacity.volume"
                            type="number"
                            step="0.01"
                            min="0"
                            @update:model-value="calculateFillRate"
                            suffix-text="m³"
                        />
                    </FormField>

                    <FormField label="Weight Capacity (kg)" >
                        <FormControl
                            v-model="truckCapacity.weight"
                            type="number"
                            step="0.01"
                            min="0"
                            @update:model-value="calculateFillRate"
                            suffix-text="kg"
                        />
                    </FormField>
                </div>

                <!-- Truck Fill Rate Section -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-xl p-5 border border-slate-200">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                <i class="fas fa-cube text-indigo-400 mr-2"></i>Volume Fill Rate
                            </span>
                            <span class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">
                                {{ fillRate.volume }}%
                            </span>
                        </div>
                        <div class="w-full bg-indigo-100 rounded-full h-3 dark:bg-gray-700">
                            <div
                                class="bg-indigo-600 h-3 rounded-full transition-all duration-500"
                                :style="{ width: `${Math.min(fillRate.volume, 100)}%` }"
                            ></div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-800 rounded-xl p-5 border border-slate-200">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                <i class="fas fa-weight-hanging text-green-400 mr-2"></i>Weight Fill Rate
                            </span>
                            <span class="text-2xl font-bold text-green-600 dark:text-green-400">
                                {{ fillRate.weight }}%
                            </span>
                        </div>
                        <div class="w-full bg-green-100 rounded-full h-3 dark:bg-gray-700">
                            <div
                                class="bg-green-600 h-3 rounded-full transition-all duration-500"
                                :style="{ width: `${Math.min(fillRate.weight, 100)}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>




            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row justify-end gap-4 pt-6 border-t border-slate-200 mt-6">

                <BaseButton
                    type="button"
                    color="info"
                    icon="mdiContentSave"
                    label="Save"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    @click="isConfirmOpen = true"
                />
            </div>
        </CardBox>



        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Are you sure you want to save this dispatch plan?"
            confirmText="Yes, Save"
            cancelText="Cancel"
            @confirm="handleSubmit"
            @cancel="onCancelSave"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, watch, computed, onMounted } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import axios from 'axios';
import WmsLayout from "@/Layouts/WmsLayout.vue";
import FormControl from "@/Components/FormControl.vue";
import FormField from "@/Components/FormField.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import Tab from "@/Components/Tab.vue";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import { toast } from "vue3-toastify";

const props = defineProps({
    action: {
        type: String,
        default: "Manage",
    },
    formdata: {
        type: Object,
        default: null,
    },
    issuances: {
        type: Array,
        default: () => [],
    },
    warehouses: {
        type: Array,
        default: () => [],
    },
    issuanceDetails: {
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
const activeTab = ref("issuance");
const isLoading = ref(false);
const isLoadingIssuances = ref(false);
const selectedIssuanceId = ref("");
const selectedIssuanceData = ref(null);
const isConfirmOpen = ref(false);

// Truck capacity
const truckCapacity = ref({
    volume: 0,
    weight: 0,
});

// Fill rate calculations
const fillRate = ref({
    volume: 0,
    weight: 0,
});

// Fix: Combine props.issuances with the selected issuance if in edit mode
const issuanceOptions = computed(() => {
    const options = [];

    // Add all available issuances from props
    if (props.issuances && props.issuances.length > 0) {
        props.issuances.forEach((s) => {
            options.push({
                id: s.id,
                label: `${s.issuanceno} - ${s.cusname || s.customer_name || ''}`,
                issuanceno: s.issuanceno,
                cusname: s.cusname || s.customer_name,
                transdate: s.transdate,
                status: s.status
            });
        });
    }

    // If in edit mode and selected issuance ID exists, make sure it's in the options
    if (props.action === 'Update' && form.issuanceheader_id) {
        const exists = options.some(opt => opt.id === form.issuanceheader_id);
        if (!exists && selectedIssuanceData.value) {
            options.unshift({
                id: selectedIssuanceData.value.id,
                label: `${selectedIssuanceData.value.issuanceno} - ${selectedIssuanceData.value.cusname || selectedIssuanceData.value.customer_name || ''} (Current)`,
                issuanceno: selectedIssuanceData.value.issuanceno,
                cusname: selectedIssuanceData.value.cusname || selectedIssuanceData.value.customer_name,
                transdate: selectedIssuanceData.value.transdate,
                status: selectedIssuanceData.value.status
            });
        }
    }

    return options;
});

const availableIssuances = ref([]);

// Main form for dispatch plan
const form = useForm({
    _token: page.props.csrf_token,
    id: null,
    warehouse_id: page.props.auth?.warehouse?.id,
    dispatchno: "",
    dispatchdate: new Date().toISOString().split("T")[0],
    waybillno: "",
    waybilldate: "",
    truckercode: "",
    trucktype: "",
    driver: "",
    plateno: "",
    shipmode: "",
    deliverydate: "",
    departuredate: "",
    route: "",
    volume: 0,
    weight: 0,
    documentno: "",
    amount: 0,
    loadingstart: "",
    loadingfinish: "",
    remarks: "",
    status: "O",
    plannedqty: 0,
    actualqty: 0,
    issuanceheader_id: null,
    issuanceDetails: [],
});

const statusOptions = [
    { text: "Open", value: "O" },
    { text: "Closed", value: "C" },
    { text: "Cancelled", value: "CANCELLED" },
];

const isStatusLocked = computed(() =>
    ["C", "CANCELLED"].includes(form.status),
);

// Table header for displaying issuance items (read-only view)
const itemTableHeader = [
    { label: "#", fieldName: "index", type: "index" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "UOM", fieldName: "qtyuom" },
    { label: "Ordered Qty", fieldName: "qtyordered" },
    { label: "Unit Weight", fieldName: "unitweight" },
    { label: "Total Weight", fieldName: "total_weight" },
];

const totalColumns = ["qtyordered"];

// Calculate fill rates
const calculateFillRate = () => {
    if (truckCapacity.value.volume > 0) {
        fillRate.value.volume = ((form.volume || 0) / truckCapacity.value.volume) * 100;
        fillRate.value.volume = Math.round(fillRate.value.volume * 10) / 10;
    } else {
        fillRate.value.volume = 0;
    }

    if (truckCapacity.value.weight > 0) {
        fillRate.value.weight = ((form.weight || 0) / truckCapacity.value.weight) * 100;
        fillRate.value.weight = Math.round(fillRate.value.weight * 10) / 10;
    } else {
        fillRate.value.weight = 0;
    }
};

// Fetch available issuances
const fetchAvailableIssuances = async () => {
    isLoadingIssuances.value = true;
    try {
        const response = await fetch('/wms/outbound/issuances/available?status=O,P');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();

        const issuances = (data.data || []).map((SI) => ({
            id: SI.id,
            label: `${SI.issuanceno} - ${SI.cusname} (${SI.transdate?.split("T")[0] || ''})`,
            issuanceno: SI.issuanceno,
            cusname: SI.cusname,
            customer_name: SI.customer_name,
            transdate: SI.transdate,
            status: SI.status,
            total_orderweight: SI.total_orderweight
        }));

        availableIssuances.value = issuances;

        if (issuances.length === 0 && props.action === "Add") {
            toast.info("No open or pending issuances available to dispatch");
        }
    } catch (error) {
        console.error('Failed to fetch issuances:', error);
        availableIssuances.value = [];
        if (props.action === "Add") {
            toast.error("Failed to load issuances. Please refresh the page.");
        }
    } finally {
        isLoadingIssuances.value = false;
    }
};

// Fetch a specific issuance by ID (for edit mode)
const fetchIssuanceById = async (issuanceId) => {
    if (!issuanceId) return null;

    try {
        const response = await fetch(`/wms/outbound/issuances/${issuanceId}`);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();

        // Store the issuance data for options display
        if (data.data) {
            selectedIssuanceData.value = {
                id: data.data.id,
                issuanceno: data.data.issuanceno,
                cusname: data.data.cusname || data.data.customer_name,
                customer_name: data.data.customer_name,
                transdate: data.data.transdate,
                status: data.data.status
            };
        }

        return data.data;
    } catch (error) {
        console.error('Failed to fetch issuance:', error);
        return null;
    }
};

// Fetch issuance details when selected
const fetchIssuanceDetails = async (issuanceId) => {
    if (!issuanceId) {
        form.issuanceDetails = [];
        form.weight = 0;
        form.plannedqty = 0;
        calculateFillRate();
        return;
    }

    isLoading.value = true;
    try {
        const response = await fetch(`/wms/outbound/issuances/${issuanceId}/details`);
        const data = await response.json();

        if (data.data && data.data.length > 0) {
            // Store issuance details for display
            form.issuanceDetails = data.data.map((item, index) => ({
                id: item.id,
                issuancedetail_id: item.issuancedetail_id || item.id,
                itemmaster_id: item.itemmaster_id,
                itemcode: item.itemcode,
                description: item.description,
                qtyordered: item.qtyordered || item.qtyserved || 0,
                qtyuom: item.qtyuom || "EA",
                lotnumrequired: item.lotnumrequired || "",
                expirydate: item.expirydate || "",
                unitweight: item.unitweight || 0,
                total_weight: (item.unitweight || 0) * (item.qtyordered || 0),
            }));

            // Calculate total weight from issuance
            const totalWeight = form.issuanceDetails.reduce((sum, item) => {
                return sum + (parseFloat(item.total_weight) || 0);
            }, 0);
            form.weight = totalWeight;
            form.plannedqty = form.issuanceDetails.reduce((sum, item) => {
                return sum + (parseFloat(item.qtyordered) || 0);
            }, 0);

            calculateFillRate();
            if (props.action !== "Update") {
                toast.success(`Loaded ${form.issuanceDetails.length} items from issuance`);
            }
        } else {
            form.issuanceDetails = [];
            if (props.action !== "Update") {
                toast.info("No items found for this issuance");
            }
        }
    } catch (error) {
        console.error('Failed to fetch issuance details:', error);
        if (props.action !== "Update") {
            toast.error("Failed to load issuance details");
        }
    } finally {
        isLoading.value = false;
    }
};

// Handle issuance selection change
const onIssuanceChange = async () => {
    if (selectedIssuanceId.value) {
        form.issuanceheader_id = selectedIssuanceId.value;
        await fetchIssuanceDetails(selectedIssuanceId.value);
    } else {
        form.issuanceheader_id = null;
        form.issuanceDetails = [];
        form.weight = 0;
        form.plannedqty = 0;
        calculateFillRate();
    }
};

// Watch for formdata changes to populate form
watch(
    () => props.formdata,
    async (val) => {
        if (val) {
            const header = val.Header || val;
            const dispatchPlan = val.DispatchPlan || val;

            form.id = header.id ?? null;
            form.dispatchno = header.dispatchno ?? "";
            form.warehouse_id = header.warehouse_id ?? (props.currentWarehouse || page.props.auth?.warehouse?.id);
            form.dispatchdate = header.dispatchdate?.split("T")[0] ?? new Date().toISOString().split("T")[0];
            form.waybillno = header.waybillno ?? "";
            form.waybilldate = header.waybilldate?.split("T")[0] ?? "";
            form.truckercode = header.truckercode ?? "";
            form.trucktype = header.trucktype ?? "";
            form.driver = header.driver ?? "";
            form.plateno = header.plateno ?? "";
            form.shipmode = header.shipmode ?? "";
            form.deliverydate = header.deliverydate?.split("T")[0] ?? "";
            form.departuredate = header.departuredate?.split("T")[0] ?? "";
            form.route = header.route ?? "";
            form.volume = header.volume ?? 0;
            form.weight = header.weight ?? 0;
            form.documentno = header.documentno ?? "";
            form.amount = header.amount ?? 0;
            form.loadingstart = header.loadingstart ?? "";
            form.loadingfinish = header.loadingfinish ?? "";
            form.remarks = header.remarks ?? "";
            form.status = header.status ?? "O";

            // Load dispatch plan data
            form.issuanceheader_id = dispatchPlan.issuanceheader_id ?? null;
            form.plannedqty = dispatchPlan.plannedqty ?? 0;
            form.actualqty = dispatchPlan.actualqty ?? 0;

            // Set selected issuance if exists
            if (form.issuanceheader_id) {
                selectedIssuanceId.value = form.issuanceheader_id;
                // Fetch the issuance data for display in dropdown
                await fetchIssuanceById(form.issuanceheader_id);
                // Fetch details for display
                await fetchIssuanceDetails(form.issuanceheader_id);
            }

            if (header.truck_capacity_volume) truckCapacity.value.volume = header.truck_capacity_volume;
            if (header.truck_capacity_weight) truckCapacity.value.weight = header.truck_capacity_weight;

            calculateFillRate();
        } else if (props.action === "Add") {
            form.reset();
            form.id = null;
            form.warehouse_id = props.currentWarehouse || page.props.auth?.warehouse?.id;
            form.dispatchdate = new Date().toISOString().split("T")[0];
            form.status = "O";
            form.issuanceDetails = [];
            form.issuanceheader_id = null;
            form.plannedqty = 0;
            form.actualqty = 0;
            selectedIssuanceId.value = "";
            selectedIssuanceData.value = null;
            truckCapacity.value = { volume: 0, weight: 0 };
            calculateFillRate();
        }
    },
    { immediate: true, deep: true },
);

// Handle submit
const handleSubmit = () => {
    if (isStatusLocked.value) {
        toast.warning("Cannot save changes in current status.");
        return;
    }

    if (!form.warehouse_id) {
        toast.warning("Please select a warehouse.");
        return;
    }

    if (!form.dispatchdate) {
        toast.warning("Please select a dispatch date.");
        return;
    }

    if (!form.issuanceheader_id) {
        toast.warning("Please select an issuance to dispatch.");
        return;
    }

    if (form.plannedqty <= 0) {
        toast.warning("Please enter a valid planned quantity.");
        return;
    }

    const isEdit = !!props.formdata?.id || (props.formdata?.Header && props.formdata.Header.id);
    const dispatchId = isEdit
        ? (props.formdata.Header?.id || props.formdata.id)
        : null;

    const submitData = {
        warehouse_id: form.warehouse_id,
        dispatchdate: form.dispatchdate,
        waybillno: form.waybillno,
        waybilldate: form.waybilldate,
        truckercode: form.truckercode,
        trucktype: form.trucktype,
        driver: form.driver,
        plateno: form.plateno,
        shipmode: form.shipmode,
        deliverydate: form.deliverydate,
        departuredate: form.departuredate,
        route: form.route,
        volume: form.volume || 0,
        weight: form.weight || 0,
        documentno: form.documentno,
        amount: form.amount || 0,
        loadingstart: form.loadingstart,
        loadingfinish: form.loadingfinish,
        remarks: form.remarks,
        status: form.status,
        issuanceheader_id: form.issuanceheader_id,
        plannedqty: form.plannedqty,
        actualqty: form.actualqty || 0,
    };

    if (isEdit) {
        submitData.updatedby = page.props.auth?.user?.name || "";
        form.transform(() => submitData).put(
            `/wms/outbound/dispatch-plan/${dispatchId}`,
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (pageObj) => {
                    const flash = pageObj?.props?.flash || {};
                    if (flash.error) {
                        toast.error(flash.error);
                        return;
                    }
                    const msg = flash.success || "Dispatch plan updated successfully.";
                    toast.success(msg);
                    emit("triggerTopRightButton", "Lists");
                },
                onError: (errors) => {
                    console.error("Error updating dispatch:", errors);
                    const messages = [];
                    if (errors && typeof errors === "object") {
                        if (errors.message && typeof errors.message === "string") {
                            messages.push(errors.message);
                        }
                        Object.keys(errors).forEach((key) => {
                            if (key === "message") return;
                            const value = errors[key];
                            if (Array.isArray(value)) {
                                value.forEach((msg) => {
                                    if (typeof msg === "string") messages.push(msg);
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
                        toast.error("Failed to update dispatch plan. Please check the form.");
                    }
                },
            },
        );
    } else {
        form.transform(() => submitData).post("/wms/outbound/dispatch-plan", {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (pageObj) => {
                const flash = pageObj?.props?.flash || {};
                if (flash.error) {
                    toast.error(flash.error);
                    return;
                }
                toast.success(flash.success || "Dispatch plan created successfully.");
                emit("triggerTopRightButton", "Lists");
            },
            onError: (errors) => {
                console.error("Error creating dispatch:", errors);
                Object.values(errors).forEach(err => {
                    toast.error(Array.isArray(err) ? err[0] : err);
                });
            },
        });
    }
};

const onCancelSave = () => {
    isConfirmOpen.value = false;
};

onMounted(() => {
    fetchAvailableIssuances();
    calculateFillRate();
});
</script>
