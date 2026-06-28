<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiWarehouse'"
                title="Warehouses"
                main
            >
                <BaseButton
                    @click="onAddNew"
                    :icon="'mdiWarehouse'"
                    label="Add Warehouse"
                    color="info"
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable
                :table-rows="tableRows"
                :table-header="warehouseHeader"
                table-name="warehouses"
                searchable-fields="code,description,isactive,createdby,created_at,updated_at"
                :is-paginated="true"
                @openLink="openLink"
                :show-page-info="false"
                :show-download-csv="false"
            >
                <template #row-action="scope">
                    <span
                        v-if="scope.slotProp.action === 'Active'"
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Active"
                    >
                        Active
                    </span>
                    <span
                        v-else-if="scope.slotProp.action === 'Inactive'"
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Inactive"
                    >
                        Inactive
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        :title="scope.slotProp.action || 'Unknown'"
                    >
                        {{ scope.slotProp.action || "Unknown" }}
                    </span>
                </template>
            </CoreTable>
        </CardBox>

        <Modal :show="showModal" @close="closeModal" max-width="2xl">
            <div class="p-6">
                <h2
                    class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6"
                >
                    {{ isEditing ? "Edit Warehouse" : "Add New Warehouse" }}
                </h2>

                <!-- Loading state -->
                <div v-if="loading && isEditing" class="text-center py-8">
                    <div
                        class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"
                    ></div>
                    <p class="mt-2 text-gray-600">Loading warehouse data...</p>
                </div>

                <!-- Error state -->
                <div
                    v-else-if="formErrors.general"
                    class="bg-red-50 text-red-700 p-4 rounded mb-4"
                >
                    {{ formErrors.general }}
                </div>

                <!-- Tabs -->
                <div v-else>
                    <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
                        <nav class="-mb-px flex space-x-8">
                            <button
                                @click="activeTab = 'basic'"
                                :class="[
                                    'py-2 px-1 border-b-2 font-medium text-sm',
                                    activeTab === 'basic'
                                        ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'
                                ]"
                            >
                                Basic Information
                            </button>
                            <button
                                @click="activeTab = 'settings'; loadWarehouseSettings()"
                                :class="[
                                    'py-2 px-1 border-b-2 font-medium text-sm',
                                    activeTab === 'settings'
                                        ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'
                                ]"
                            >
                                Warehouse Settings
                            </button>
                        </nav>
                    </div>

                    <!-- Basic Information Tab -->
                    <div v-show="activeTab === 'basic'" class="space-y-4">
                        <FormField :error="formErrors.code">
                            <template #label>
                                Warehouse Code <span class="text-red-500">*</span>
                            </template>
                            <FormControl
                                type="text"
                                v-model="form.code"
                                placeholder="Enter warehouse code (e.g., WH001)"
                                :error="!!formErrors.code"
                                :disabled="isEditing && loading"
                            />
                        </FormField>

                        <FormField :error="formErrors.description">
                            <template #label>
                                Warehouse Name <span class="text-red-500">*</span>
                            </template>
                            <FormControl
                                type="text"
                                v-model="form.description"
                                placeholder="Enter warehouse description"
                                :error="!!formErrors.description"
                                :disabled="isEditing && loading"
                            />
                        </FormField>

                        <FormField :error="formErrors.isactive">
                            <template #label> Status </template>
                            <div class="flex items-center space-x-6 mt-2">
                                <label class="flex items-center cursor-pointer">
                                    <input
                                        type="radio"
                                        v-model="form.isactive"
                                        :value="1"
                                        :disabled="isEditing && loading"
                                        class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                                    />
                                    <span
                                        class="ml-3 text-gray-700 dark:text-gray-300 font-medium"
                                        >Active</span
                                    >
                                </label>
                                <label class="flex items-center cursor-pointer">
                                    <input
                                        type="radio"
                                        v-model="form.isactive"
                                        :value="0"
                                        :disabled="isEditing && loading"
                                        class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                                    />
                                    <span
                                        class="ml-3 text-gray-700 dark:text-gray-300 font-medium"
                                        >Inactive</span
                                    >
                                </label>
                            </div>
                        </FormField>
                    </div>

                    <!-- Warehouse Settings Tab -->
                    <div v-show="activeTab === 'settings'" class="space-y-4">
                        <div v-if="settingsLoading" class="text-center py-8">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
                            <p class="mt-2 text-gray-600">Loading settings...</p>
                        </div>

                        <div v-else>
                            <!-- Section Title -->
                            <div class="mb-6">
                                <h3 class="text-md font-semibold text-gray-900 dark:text-gray-100">Document Prefixes & Sequences</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">auto-numbering</p>
                            </div>

                            <!-- DISPATCH -->
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4 mb-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">DISPATCH</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">(Dispatch Order)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Prefix</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.dispatch.prefix"
                                                    placeholder="DP"
                                                    class="!text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Number</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.dispatch.number"
                                                    placeholder="0000000"
                                                    class="!text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ISSUANCE -->
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4 mb-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">ISSUANCE</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">(Stock Issue)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Prefix</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.issuance.prefix"
                                                    placeholder="IS"
                                                    class="!text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Number</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.issuance.number"
                                                    placeholder="0000000"
                                                    class="!text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- LABEL -->
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4 mb-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">LABEL</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">(Barcode Label)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Prefix</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.label.prefix"
                                                    placeholder="BL"
                                                    class="!text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Number</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.label.number"
                                                    placeholder="0000000"
                                                    class="!text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- PURCHASE ORDER -->
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4 mb-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">PURCHASE ORDER</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">(PO)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Prefix</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.purchaseOrder.prefix"
                                                    placeholder="PO"
                                                    class="!text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Number</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.purchaseOrder.number"
                                                    placeholder="0000000"
                                                    class="!text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- RECEIPT -->
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4 mb-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">RECEIPT</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">(Goods Receipt)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Prefix</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.receipt.prefix"
                                                    placeholder="RR"
                                                    class="!text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Number</label>
                                                <FormControl
                                                    type="text"
                                                    v-model="documentSettings.receipt.number"
                                                    placeholder="0000000"
                                                    class="!text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Document Schema Info -->
                            <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                                <p class="text-xs text-blue-700 dark:text-blue-300">
                                    <span class="font-semibold">Document schema:</span> Each document type uses an 7-digit sequential pattern (0000000).
                                    Prefixes can be customized.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3"
                >
                    <div class="flex-1">
                        <BaseButton
                            v-if="isEditing"
                            label="Delete"
                            color="danger"
                            :icon="`mdiDelete`"
                            @click="isConfirmOpen = true"
                            :disabled="isSaving"
                        />
                    </div>

                    <div class="flex gap-3">
                        <BaseButton
                            label="Cancel"
                            color="contrast"
                            @click="closeModal"
                            :disabled="isSaving"
                        />
                        <BaseButton
                            :label="isEditing ? 'Update' : 'Create'"
                            color="info"
                            :disabled="
                                isSaving ||
                                !form.code.trim() ||
                                !form.description.trim() ||
                                (isEditing && loading)
                            "
                            @click="saveWarehouse"
                            :loading="isSaving"
                        />
                    </div>
                </div>
            </div>
        </Modal>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Once Deleted, you cannot undo this action!"
            confirmText="Submit"
            cancelText="Cancel"
            @confirm="onConfirmSubmit"
            @cancel="onCancelSubmit"
        />

        <SwalConfirm
            v-model="isUnsavedConfirmOpen"
            type="warning"
            title="Unsaved Changes"
            text="You have unsaved changes. Are you sure you want to close?"
            confirmText="Yes, Close"
            cancelText="No, Keep Editing"
            @confirm="onConfirmClose"
            @cancel="onCancelClose"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import Modal from "@/Components/Modal.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import BaseButton from "@/Components/BaseButton.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
import { toast } from "vue3-toastify";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import SwalConfirm from "@/Components/SwalConfirm.vue";

const page = usePage();

// Define props
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
    flash: {
        type: Object,
        default: () => ({}),
    },
});

// States
const isConfirmOpen = ref(false);
const isUnsavedConfirmOpen = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const loading = ref(false);
const isSaving = ref(false);
const formErrors = ref({});
const activeTab = ref('basic');
const settingsLoading = ref(false);

// Document Settings
const documentSettings = ref({
    dispatch: { number: '0000000', prefix: 'DP' },
    issuance: { number: '0000000', prefix: 'IS' },
    label: { number: '0000000', prefix: 'BL' },
    purchaseOrder: { number: '0000000', prefix: 'PO' },
    receipt: { number: '0000000', prefix: 'RR' }
});

// Use Inertia form for warehouse
const form = useForm({
    id: 0,
    code: "",
    description: "",
    isactive: 1,
    createdby: "",
    updatedby: "",
    created_at: "",
    updated_at: "",
});

// Transform data to match what CoreTable expects
const applist = computed(() => {
    if (!props.masterlist) {
        return [];
    }

    let data = [];
    if (Array.isArray(props.masterlist)) {
        data = props.masterlist;
    } else if (props.masterlist && typeof props.masterlist === "object") {
        data = props.masterlist.data || [];
    }

    if (!Array.isArray(data)) {
        return [];
    }

    return data
        .map((item) => {
            if (!item) return null;

            return {
                id: item.id || "",
                code: item.code || "",
                description: item.description || "",
                action: item.isactive ? "Active" : "Inactive",
                createdby: item.createdby || "",
                created_at: item.created_at || "",
                updated_at: item.updated_at || "",
                rawData: item,
            };
        })
        .filter((item) => item !== null);
});

// Table columns
const tableRows = applist;
const warehouseHeader = [
    { label: "Code", fieldName: "code", type: "link" },
    { label: "Warehouse Name", fieldName: "description" },
    { label: "Status", fieldName: "action", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "date" },
    { label: "Update Date", fieldName: "updated_at", type: "date" },
];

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

// Function to clear flash messages
const clearFlashMessages = () => {
    router.get(
        route("wms.warehouses.index"),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: [],
        },
    );
};

// Load warehouse settings
const loadWarehouseSettings = async () => {
    if (!form.id || form.id === 0) {
        toast.warning("Please save the warehouse first before configuring settings");
        activeTab.value = 'basic';
        return;
    }

    settingsLoading.value = true;
    try {
        const response = await axios.get(`/wms/warehouses/${form.id}/settings`);
        if (response.data) {
            documentSettings.value = response.data;
        }
    } catch (error) {
        console.error('Error loading settings:', error);
    } finally {
        settingsLoading.value = false;
    }
};

// Save document settings to backend
const saveDocumentSettings = async (warehouseId) => {
    try {
        await axios.post(`/wms/warehouses/${warehouseId}/settings`, documentSettings.value);
        return true;
    } catch (error) {
        console.error('Error saving document settings:', error);
        return false;
    }
};

// Watch for flash messages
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

// Open modal for edit
const openLink = (row) => {
    if (row.rawData) {
        loadWarehouseFromRow(row.rawData);
    } else {
        const warehouse = findWarehouseById(row.id);
        if (warehouse) {
            loadWarehouseFromRow(warehouse);
        } else {
            toast.error("Warehouse data not found");
            return;
        }
    }
    activeTab.value = 'basic';
    showModal.value = true;
};

// Find warehouse by ID in masterlist
const findWarehouseById = (warehouseId) => {
    if (!props.masterlist) return null;

    let data = [];
    if (Array.isArray(props.masterlist)) {
        data = props.masterlist;
    } else if (props.masterlist && typeof props.masterlist === "object") {
        data = props.masterlist.data || [];
    }

    return data.find((item) => item.id == warehouseId);
};

// Load warehouse data from row
const loadWarehouseFromRow = (warehouse) => {
    loading.value = true;
    isEditing.value = true;
    formErrors.value = {};

    form.id = warehouse.id || 0;
    form.code = warehouse.code || "";
    form.description = warehouse.description || "";
    form.isactive = warehouse.isactive ? 1 : 0;
    form.createdby = warehouse.createdby || "";
    form.updatedby = warehouse.updatedby || "";

    // Reset document settings to defaults
    documentSettings.value = {
        dispatch: { number: '0000000', prefix: 'DP' },
        issuance: { number: '0000000', prefix: 'IS' },
        label: { number: '0000000', prefix: 'BL' },
        purchaseOrder: { number: '0000000', prefix: 'PO' },
        receipt: { number: '0000000', prefix: 'RR' }
    };

    setTimeout(() => {
        loading.value = false;
    }, 300);
};

// Add new warehouse
const onAddNew = () => {
    isEditing.value = false;
    loading.value = false;
    formErrors.value = {};
    activeTab.value = 'basic';

    // Reset document settings to defaults
    documentSettings.value = {
        dispatch: { number: '0000000', prefix: 'DP' },
        issuance: { number: '0000000', prefix: 'IS' },
        label: { number: '0000000', prefix: 'BL' },
        purchaseOrder: { number: '0000000', prefix: 'PO' },
        receipt: { number: '0000000', prefix: 'RR' }
    };

    form.reset();
    form.isactive = 1;

    showModal.value = true;
};

// Save warehouse (Create or Update)
const saveWarehouse = async () => {
    if (isSaving.value) return;

    isSaving.value = true;
    formErrors.value = {};

    const isEditMode = isEditing.value && form.id && form.id !== 0;
    const url = isEditMode ? `/wms/warehouses/${form.id}` : "/wms/warehouses";
    const method = isEditMode ? "put" : "post";

    const formData = {
        ...form,
        isactive: form.isactive === 1,
    };

    router[method](url, formData, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: async () => {
            // After successful warehouse save/update, save the document settings
            let warehouseId = form.id;

            // If it's a new warehouse, we need to get the ID from the response
            if (!isEditMode) {
                try {
                    const response = await axios.get('/wms/warehouses/latest');
                    warehouseId = response.data.id;
                    form.id = warehouseId;
                } catch (error) {
                    console.error('Error fetching new warehouse ID:', error);
                }
            }

            // Save document settings
            if (warehouseId && warehouseId !== 0) {
                const settingsSaved = await saveDocumentSettings(warehouseId);
                if (settingsSaved) {
                    toast.success("Warehouse and settings saved successfully");
                } else {
                    toast.warning("Warehouse saved but document settings failed to save");
                }
            } else {
                toast.success("Warehouse saved successfully");
            }

            showModal.value = false;
            isEditing.value = false;
            form.reset();

            // Reset document settings to defaults
            documentSettings.value = {
                dispatch: { number: '0000000', prefix: 'DP' },
                issuance: { number: '0000000', prefix: 'IS' },
                label: { number: '0000000', prefix: 'BL' },
                purchaseOrder: { number: '0000000', prefix: 'PO' },
                receipt: { number: '0000000', prefix: 'RR' }
            };
        },
        onError: (errors) => {
            formErrors.value = errors;
            if (errors.message) {
                toast.error("Error: " + errors.message);
            } else {
                toast.error("Failed to save warehouse. Please check the form.");
            }
        },
        onFinish: () => {
            isSaving.value = false;
        },
    });
};

// Delete warehouse
const onConfirmSubmit = () => {
    if (!form.id) {
        toast.error("No Warehouse selected for deletion");
        isConfirmOpen.value = false;
        return;
    }

    router.delete(route("wms.warehouses.destroy", form.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            showModal.value = false;
            isEditing.value = false;
            form.reset();
            documentSettings.value = {
                dispatch: { number: '0000000', prefix: 'DP' },
                issuance: { number: '0000000', prefix: 'IS' },
                label: { number: '0000000', prefix: 'BL' },
                purchaseOrder: { number: '0000000', prefix: 'PO' },
                receipt: { number: '0000000', prefix: 'RR' }
            };
            toast.success("Warehouse deleted successfully");
        },
        onError: (errors) => {
            const errs = Object.values(errors || {});
            if (errs.length) {
                toast.error(errs[0]);
            } else {
                toast.error("Failed to delete warehouse");
            }
        },
        onFinish: () => {
            isConfirmOpen.value = false;
        },
    });
};

const onCancelSubmit = () => {
    isConfirmOpen.value = false;
};

// Close modal with unsaved changes confirmation
const closeModal = () => {
    const hasUnsavedChanges = form.code !== "" || form.description !== "";

    if (hasUnsavedChanges) {
        isUnsavedConfirmOpen.value = true;
    } else {
        resetAndCloseModal();
    }
};

const onConfirmClose = () => {
    resetAndCloseModal();
    isUnsavedConfirmOpen.value = false;
};

const onCancelClose = () => {
    isUnsavedConfirmOpen.value = false;
};

const resetAndCloseModal = () => {
    showModal.value = false;
    isEditing.value = false;
    activeTab.value = 'basic';
    form.reset();
    formErrors.value = {};
    loading.value = false;
    documentSettings.value = {
        dispatch: { number: '0000000', prefix: 'DP' },
        issuance: { number: '0000000', prefix: 'IS' },
        label: { number: '0000000', prefix: 'BL' },
        purchaseOrder: { number: '0000000', prefix: 'PO' },
        receipt: { number: '0000000', prefix: 'RR' }
    };
};

// Watch for form changes
watch(
    () => form.id,
    (newId) => {
        isEditing.value = newId && newId !== 0;
    },
);
</script>

<style scoped>
.user-list-container {
    @apply min-h-screen bg-gray-50 dark:bg-gray-900;
}

.main-content {
    @apply max-w-7xl mx-auto py-6 sm:px-6 lg:px-8;
}

input[type="radio"] {
    @apply focus:ring-2 focus:ring-blue-500 focus:ring-offset-2;
}

h2 {
    @apply text-xl font-semibold;
}

.space-y-6 > * {
    @apply last:mb-0;
}

.flex.justify-end.gap-3 {
    @apply sm:gap-4;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
