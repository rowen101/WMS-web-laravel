<template>
    <WmsLayout>


        <CardBox class="flex-1 p-6" has-table>
             <SectionTitleLineWithButton :icon="'mdiPrinter'" title="printer" main>
            <BaseButton @click="onAddNew" :icon="'mdiPrinter'" label="Add Printer" color="info" rounded-full small />
        </SectionTitleLineWithButton>
            <CoreTable
               
                :table-rows="tableRows"
                :table-header="printerHeader"
                table-name="printer"
                searchable-fields="printer_name,status,created_at,updated_at"
                :is-paginated="true"
                @openLink="openLink"
                 :show-page-info="false"
            :show-download-csv="false"
            >
                <template #row-action="scope">
                    <BaseIcon
                        v-if="scope.slotProp.isactive === 'A' || scope.slotProp.isactive === true || scope.slotProp.isactive === 1"
                        :path="'mdiCheckCircle'"
                        class="text-green-500"
                        size="20"
                        title="Active"
                    />
                    <BaseIcon
                        v-else
                        :path="'mdiCloseCircle'"
                        class="text-red-500"
                        size="20"
                        title="Inactive"
                    />
                </template>
            </CoreTable>
        </CardBox>

        <Modal :show="showModal" @close="closeModal" max-width="2xl">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                    {{ isEditing ? 'Edit Printer' : 'Add New Printer' }}
                </h2>

                <!-- Loading state -->
                <div v-if="loading && isEditing" class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
                    <p class="mt-2 text-gray-600">Loading printer data...</p>
                </div>

                <!-- Error state -->
                <div v-else-if="formErrors.general" class="bg-red-50 text-red-700 p-4 rounded mb-4">
                    {{ formErrors.general }}
                </div>

                <!-- Printer form -->
                <div v-else class="space-y-6">
                    <FormField :error="formErrors.printer_name">
                        <template #label>
                            Printer Name <span class="text-red-500">*</span>
                        </template>
                        <div class="flex gap-2 items-center">
                            <div class="flex-1">
                                <FormControl
                                    type="text"
                                    v-model="form.printer_name"
                                    placeholder="Enter printer name"
                                    :error="!!formErrors.printer_name"
                                    :disabled="isEditing && loading"
                                />
                            </div>
                            <BaseButton
                                :icon="`mdiMagnify`"
                                color="info"
                                @click="openPrinterListModal"
                                title="Search System Printers"
                                type="button"
                            />
                        </div>
                    </FormField>

                    <FormField :error="formErrors.isactive">
                        <template #label>
                            Status
                        </template>
                        <div class="flex items-center space-x-6 mt-2">
                            <label class="flex items-center cursor-pointer">
                                <input
                                    type="radio"
                                    v-model="form.isactive"
                                    :value="1"
                                    :disabled="isEditing && loading"
                                    class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                                />
                                <span class="ml-3 text-gray-700 dark:text-gray-300 font-medium">Active</span>
                            </label>
                            <label class="flex items-center cursor-pointer">
                                <input
                                    type="radio"
                                    v-model="form.isactive"
                                    :value="0"
                                    :disabled="isEditing && loading"
                                    class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                                />
                                <span class="ml-3 text-gray-700 dark:text-gray-300 font-medium">Inactive</span>
                            </label>
                        </div>
                    </FormField>
                </div>

                <div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3">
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
                            :disabled="isSaving || !form.printer_name.trim() || (isEditing && loading)"
                            @click="savePrinter"
                            :loading="isSaving"
                        />
                    </div>
                </div>
            </div>
        </Modal>

        <!-- System Printer List Modal -->
        <Modal :show="showPrinterListModal" @close="closePrinterListModal" max-width="md">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                    Select System Printer
                </h2>

                <div v-if="loadingPrinters" class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
                    <p class="mt-2 text-gray-600">Fetching system printers...</p>
                </div>

                <div v-else class="max-h-96 overflow-y-auto space-y-2">
                    <div v-if="systemPrinters.length === 0" class="text-center py-4 text-gray-500">
                        No printers found.
                    </div>
                    <div v-for="(printer, index) in systemPrinters" :key="index" class="flex items-center p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded">
                        <label class="flex items-center cursor-pointer w-full">
                            <input
                                type="radio"
                                name="system_printer"
                                :value="printer"
                                v-model="selectedSystemPrinter"
                                class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                            />
                            <span class="ml-3 text-gray-700 dark:text-gray-300">{{ printer }}</span>
                        </label>
                    </div>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                    <BaseButton
                        label="Cancel"
                        color="contrast"
                        @click="closePrinterListModal"
                    />
                    <BaseButton
                        label="Import"
                        color="info"
                        :disabled="!selectedSystemPrinter"
                        @click="importPrinter"
                    />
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
import { ref, computed, watch, onMounted } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import WmsLayout from '@/Layouts/WmsLayout.vue';
import Modal from '@/Components/Modal.vue';
import CardBox from '@/Components/CardBox.vue';
import CoreTable from '@/Components/CoreTable.vue';
import BaseButton from '@/Components/BaseButton.vue';
import FormField from '@/Components/FormField.vue';
import FormControl from '@/Components/FormControl.vue';
import { toast } from 'vue3-toastify';
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue';
import SwalConfirm from '@/Components/SwalConfirm.vue';
const page = usePage();

// Define props
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => []
    },
    flash: {
        type: Object,
        default: () => ({})
    }
});

// States
const isConfirmOpen = ref(false);
const isUnsavedConfirmOpen = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const loading = ref(false);
const isSaving = ref(false);
const formErrors = ref({});

// System Printers States
const showPrinterListModal = ref(false);
const loadingPrinters = ref(false);
const systemPrinters = ref([]);
const selectedSystemPrinter = ref('');

// Use Inertia form for printer
const form = useForm({
    id: 0,
    printer_name: '',
    isactive: 1,
});

// Transform data to match what CoreTable expects
const applist = computed(() => {
    if (!props.masterlist) {
        return [];
    }

    let data = [];
    if (Array.isArray(props.masterlist)) {
        data = props.masterlist;
    } else if (props.masterlist && typeof props.masterlist === 'object') {
        data = props.masterlist.data || props.masterlist || [];
    }

    if (!Array.isArray(data)) {
        return [];
    }

    return data.map(item => {
        if (!item) return null;

        return {
            id: item.id || '',
            printer_name: item.printer_name || '',
            status: item.isactive ? 'Active' : 'Inactive',
            created_at: item.created_at || '',
            updated_at: item.updated_at || '',
            rawData: item // Store raw data for editing
        };
    }).filter(item => item !== null);
});

// Table columns for printer
const tableRows = applist;
const printerHeader = [
  { label: 'Printer Name', fieldName: 'printer_name', type: 'link' },
  { label: 'Status', fieldName: 'status', type: 'scope' },
  { label: 'Created Date', fieldName: 'created_at', type: 'datetime' },
  { label: 'Update Date', fieldName: 'updated_at', type: 'datetime' }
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
    router.get(route('wms.printer.index'), {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: [],
    });
};

// Watch for flash messages
watch(() => props.flash, (newFlash) => {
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
}, { deep: true, immediate: true });

// Also check on component mount
onMounted(() => {
    showFlashMessages();
});

// Open modal for edit
const openLink = (row) => {
    if (row.rawData) {
        loadPrinterFromRow(row.rawData);
    } else {
        const printer = findPrinterById(row.id);
        if (printer) {
            loadPrinterFromRow(printer);
        } else {
            toast.error('Printer data not found');
            return;
        }
    }

    showModal.value = true;
};

// Find printer by ID in masterlist
const findPrinterById = (printerId) => {
    if (!props.masterlist) return null;

    let data = [];
    if (Array.isArray(props.masterlist)) {
        data = props.masterlist;
    } else if (props.masterlist && typeof props.masterlist === 'object') {
        data = props.masterlist.data || props.masterlist || [];
    }

    return data.find(item => item.id == printerId);
};

// Load printer data from row
const loadPrinterFromRow = (printer) => {
    loading.value = true;
    isEditing.value = true;
    formErrors.value = {};

    form.id = printer.id || 0;
    form.printer_name = printer.printer_name || '';
    form.isactive = printer.isactive ? 1 : 0;

    setTimeout(() => {
        loading.value = false;
    }, 300);
};

// Add new printer
const onAddNew = () => {
    isEditing.value = false;
    loading.value = false;
    formErrors.value = {};

    form.reset();
    form.isactive = 1;

    showModal.value = true;
};

// Save printer - FIXED FOR 403 ERROR
const savePrinter = () => {
    if (isSaving.value) return;

    isSaving.value = true;
    formErrors.value = {};

    const formData = {
        ...form,
        isactive: form.isactive === 1
    };

    if (isEditing.value && form.id && form.id !== 0) {
        // Use PUT for update (Inertia handles method spoofing automatically)
        router.put(route('wms.printer.update', form.id), formData, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                showModal.value = false;
                isEditing.value = false;
                form.reset();
            },
            onError: (errors) => {
                formErrors.value = errors;

                if (errors.message) {
                    toast.error('Error: ' + errors.message);
                } else {
                    toast.error('Failed to update printer. Please check the form.');
                }
            },
            onFinish: () => {
                isSaving.value = false;
            }
        });
    } else {
        // Use POST for create
        router.post(route('wms.printer.store'), formData, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                showModal.value = false;
                isEditing.value = false;
                form.reset();

            },
            onError: (errors) => {
                formErrors.value = errors;

                if (errors.message) {
                    toast.error('Error: ' + errors.message);
                } else {
                    toast.error('Failed to create printer. Please check the form.');
                }
            },
            onFinish: () => {
                isSaving.value = false;
            }
        });
    }
};

// Delete printer
const onConfirmSubmit = () => {
    if (!form.id) {
        toast.error("No Printer selected for deletion");
        isConfirmOpen.value = false;
        return;
    }

    router.delete(route('wms.printer.destroy', form.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            showModal.value = false;
            isEditing.value = false;
            form.reset();
        },
        onError: (errors) => {
            const errs = Object.values(errors || {});
            if (errs.length) {
                toast.error(errs[0]);
            } else {
                toast.error("Failed to delete printer");
            }
        },
        onFinish: () => {
            isConfirmOpen.value = false;
        }
    });
};

const onCancelSubmit = () => {
    isConfirmOpen.value = false;
};

// Close modal with unsaved changes confirmation
const closeModal = () => {
    const hasUnsavedChanges = form.printer_name !== '';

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
    form.reset();
    formErrors.value = {};
    loading.value = false;
};

// Watch for form changes
watch(() => form.id, (newId) => {
    isEditing.value = newId && newId !== 0;
});

// System Printer Functions
const openPrinterListModal = () => {
    showPrinterListModal.value = true;
    selectedSystemPrinter.value = '';
    fetchSystemPrinters();
};

const closePrinterListModal = () => {
    showPrinterListModal.value = false;
};

const fetchSystemPrinters = async () => {
    loadingPrinters.value = true;
    systemPrinters.value = [];

    try {
        const response = await axios.get(route('wms.printer.system-printers'));
        systemPrinters.value = response.data.printers || [];
    } catch (error) {
        toast.error('Failed to fetch system printers');
        console.error(error);
    } finally {
        loadingPrinters.value = false;
    }
};

const importPrinter = () => {
    if (selectedSystemPrinter.value) {
        form.printer_name = selectedSystemPrinter.value;
        closePrinterListModal();
    }
};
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
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>
