<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <!-- Header Section with Gradient -->
            <div class="mb-6">
                <SectionTitleLineWithButton :icon="'mdiDatabase'" title="Reset Database Transaction" main/>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Manage and audit database reset operations across warehouse systems</p>
            </div>

            <!-- Enhanced Warning Card -->
            <div class="mb-8 p-4 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-600 rounded-lg shadow-sm">
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-0.5">
                        <div class="h-8 w-8 bg-red-100 rounded-full flex items-center justify-center">
                            <svg class="h-5 w-5 text-red-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                    <div class="ml-3 flex-1">
                        <p class="text-sm text-red-800 font-semibold mb-1">⚠️ CRITICAL WARNING</p>
                        <p class="text-sm text-red-700">This will permanently delete warehouse data. All operations are logged for audit purposes. <strong class="font-bold">Ensure you have a database backup before proceeding.</strong></p>
                    </div>
                </div>
            </div>

            <!-- Reset Options - Dropdown Section -->
            <div class="mb-8 bg-gray-50 p-6 rounded-lg border border-gray-200">
                <div class="flex flex-col sm:flex-row gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Select Reset Type <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="selectedResetType"
                            class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        >
                            <option value="">— Choose a reset type —</option>
                            <option value="3">Warehouse Transactions Only (Type 3)</option>
                            <option value="4">Warehouse All Data (Type 4)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Select the reset type you want to perform</p>
                    </div>
                    <BaseButton
                        label="Reset"
                        color="danger"
                        :icon="`mdiAlert`"
                        @click="handleResetClick"
                        :disabled="!selectedResetType"
                    />
                </div>
            </div>

            <!-- Audit Logs Section - Enhanced -->
            <div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 flex items-center">
                            <svg class="h-5 w-5 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Reset History
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Last 50 reset operations</p>
                    </div>
                    <BaseButton
                        label="Refresh Logs"
                        color="info"
                        :icon="`mdiRefresh`"
                        @click="fetchAuditLogs"
                        :loading="loadingLogs"
                        :disabled="loadingLogs"
                        class="shadow-sm"
                    />
                </div>

                <!-- Loading State -->
                <div v-if="loadingLogs" class="text-center py-12 bg-gray-50 rounded-lg">
                    <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-500 mx-auto"></div>
                    <p class="mt-3 text-gray-500">Loading audit logs...</p>
                </div>

                <!-- Empty State -->
                <div v-else-if="auditLogs.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border border-gray-100">
                    <svg class="h-12 w-12 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <p class="mt-2 text-gray-500">No reset operations found.</p>
                    <p class="text-xs text-gray-400">Reset operations will appear here after execution.</p>
                </div>

                <!-- Table View -->
                <div v-else class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Warehouse ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="log in auditLogs" :key="log.id" class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-mono">{{ formatDate(log.LogDateTime) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ log.LogTransaction }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="flex items-center">
                                        <div class="h-6 w-6 rounded-full bg-gray-200 flex items-center justify-center mr-2">
                                            <svg class="h-3 w-3 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                        </div>
                                        {{ log.LogUser }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span v-if="log.RecID" class="px-2 py-1 bg-gray-100 rounded-md text-gray-600 font-mono text-xs">{{ log.RecID }}</span>
                                    <span v-else class="text-gray-400 text-xs">—</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span v-if="log.LogTransaction.includes('SUCCESS')" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <svg class="mr-1 h-2 w-2 text-green-400" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3" /></svg>
                                        Success
                                    </span>
                                    <span v-else-if="log.LogTransaction.includes('FAILED')" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        <svg class="mr-1 h-2 w-2 text-red-400" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3" /></svg>
                                        Failed
                                    </span>
                                    <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <svg class="mr-1 h-2 w-2 text-blue-400" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3" /></svg>
                                        Pending
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </CardBox>

        <!-- Reset Confirmation Modal - Swal Confirm -->
        <SwalConfirm
            v-model="isResetConfirmOpen"
            :type="selectedResetType === 4 ? 'error' : 'warning'"
            :title="`Confirm Reset - Type ${selectedResetType}`"
            :text="getConfirmationText()"
            confirmText="Yes, Proceed"
            cancelText="Cancel"
            @confirm="onResetConfirm"
            @cancel="onResetCancel"
        />

        <!-- Reset With Options Modal - Enhanced -->
        <Modal :show="showResetModal" @close="closeResetModal" max-width="2xl">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 flex items-center">
                        <svg class="h-6 w-6 mr-2 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Reset Database
                    </h2>
                    <button @click="closeResetModal" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-5">
                    <!-- Reset Type Description -->
                    <div :class="[
                        'p-4 rounded-lg border-l-4',
                        selectedResetType === 3 ? 'bg-amber-50 border-amber-500' :
                        selectedResetType === 4 ? 'bg-red-50 border-red-600' : 'bg-gray-50 border-gray-500'
                    ]">
                        <p class="text-sm font-medium" :class="selectedResetType === 3 ? 'text-amber-800' : selectedResetType === 4 ? 'text-red-800' : 'text-gray-800'">
                            {{ getResetTypeDescription(selectedResetType) }}
                        </p>
                    </div>

                    <!-- Warehouse Selection for Type 3 & 4 -->
                    <div v-if="[3, 4].includes(selectedResetType)" class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700">
                            Select Warehouse <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="selectedWarehouseId"
                            class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            :disabled="resetting"
                        >
                            <option value="">— Select a warehouse —</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                {{ warehouse.name }} (ID: {{ warehouse.id }})
                            </option>
                        </select>
                        <p class="text-xs text-gray-500">Only warehouses with existing data will appear</p>
                    </div>

                    <!-- Confirmation Checkbox - Enhanced -->
                    <div class="flex items-start space-x-3 p-4 bg-red-50 rounded-lg border border-red-200">
                        <input
                            id="confirmReset"
                            v-model="confirmReset"
                            type="checkbox"
                            class="h-5 w-5 text-red-600 border-gray-300 rounded focus:ring-red-500 mt-0.5"
                            :disabled="resetting"
                        />
                        <label for="confirmReset" class="text-sm text-red-800 leading-relaxed">
                            I understand this action is <strong class="font-bold">permanent and irreversible</strong>. I have verified I'm targeting the correct database and have a valid backup.
                        </label>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="mt-8 pt-6 border-t border-gray-200 flex justify-end gap-3">
                    <BaseButton
                        label="Cancel"
                        color="contrast"
                        @click="closeResetModal"
                        :disabled="resetting"
                    />
                    <BaseButton
                        :label="resetting ? 'Executing...' : 'Execute Reset'"
                        color="danger"
                        :disabled="!canExecuteReset() || resetting"
                        @click="executeReset"
                        :loading="resetting"
                    />
                </div>
            </div>
        </Modal>
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Head, router, usePage, useForm } from '@inertiajs/vue3';
import WmsLayout from '@/Layouts/WmsLayout.vue';
import CardBox from '@/Components/CardBox.vue';
import BaseButton from '@/Components/BaseButton.vue';
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue';
import SwalConfirm from '@/Components/SwalConfirm.vue';
import Modal from '@/Components/Modal.vue';
import { toast } from 'vue3-toastify';

const page = usePage();

// Define props
const props = defineProps({
    warehouses: {
        type: Array,
        default: () => []
    },
    flash: {
        type: Object,
        default: () => ({})
    }
});

const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
});

// Reset States
const isResetConfirmOpen = ref(false);
const showResetModal = ref(false);
const selectedResetType = ref('');
const selectedWarehouseId = ref('');
const confirmReset = ref(false);
const resetting = ref(false);

// Audit Logs
const auditLogs = ref([]);
const loadingLogs = ref(false);

// Reset Type Descriptions
const resetTypeDescriptions = {
    1: 'Reset all warehouse transactions across all warehouses. Master data (items, locations) will be preserved.',
    2: 'Complete reset of all data across all warehouses including master data. This is the most destructive operation.',
    3: 'Reset transactions for a selected warehouse only. Master data will be preserved.',
    4: 'Reset all data for a selected warehouse including locations. Item masters will be preserved.'
};

// Warehouse mapping (from props or default)
const warehouses = computed(() => props.warehouses || []);

// Get confirmation text based on reset type
const getConfirmationText = () => {
    const type = parseInt(selectedResetType.value);
    const texts = {
        3: 'You are about to reset transactions for the selected warehouse. All transaction data for this warehouse will be deleted. Master data will remain intact. This action cannot be undone!',
        4: 'WARNING: You are about to reset all data for the selected warehouse including locations. Master item data will remain intact. This is PERMANENT and IRREVERSIBLE. Are you absolutely certain?'
    };
    return texts[type] || 'Confirm reset operation?';
};

// Get reset type description
const getResetTypeDescription = (type) => {
    return resetTypeDescriptions[type] || 'Unknown reset type';
};

// Open reset confirmation
const openResetConfirm = (type) => {
    selectedResetType.value = type;
    isResetConfirmOpen.value = true;
};

// Handle reset button click from dropdown
const handleResetClick = () => {
    if (!selectedResetType.value) return;
    isResetConfirmOpen.value = true;
};

// Handle reset confirmation
const onResetConfirm = () => {
    if ([3, 4].includes(parseInt(selectedResetType.value))) {
        // For types 3 and 4, show modal to select warehouse
        showResetModal.value = true;
        selectedWarehouseId.value = '';
        confirmReset.value = false;
    } else {
        // For types 1 and 2, show modal directly
        showResetModal.value = true;
        confirmReset.value = false;
    }
};

// Handle reset cancellation
const onResetCancel = () => {
    isResetConfirmOpen.value = false;
};

// Check if reset can be executed
const canExecuteReset = () => {
    if (confirmReset.value === false) return false;
    if ([3, 4].includes(selectedResetType.value) && !selectedWarehouseId.value) return false;
    return true;
};

// Execute the reset
const executeReset = () => {
    if (!canExecuteReset() || resetting.value) return;

    resetting.value = true;

    const payload = {
        warehouse_id: form.warehouse_id,
        reset_type: selectedResetType.value,
        confirm: true
    };

    // Use fetch to POST to the API endpoint
    fetch('/wms/reset', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toast.success(data.message || 'Database reset completed successfully!');
                closeResetModal();
                fetchAuditLogs(); // Refresh logs
            } else {
                toast.error(data.message || 'Reset operation failed');
            }
        })
        .catch(error => {
            console.error('Reset error:', error);
            toast.error('Error during reset: ' + (error.message || 'Unknown error'));
        })
        .finally(() => {
            resetting.value = false;
        });
};

// Fetch audit logs
const fetchAuditLogs = () => {
    loadingLogs.value = true;

    fetch('/wms/reset-logs?limit=50', {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
        }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                auditLogs.value = data.data || [];
            }
        })
        .catch(error => {
            console.error('Error fetching logs:', error);
            toast.error('Failed to load reset history');
        })
        .finally(() => {
            loadingLogs.value = false;
        });
};

// Format date for display
const formatDate = (datetime) => {
    if (!datetime) return '-';
    try {
        return new Date(datetime).toLocaleString();
    } catch {
        return datetime;
    }
};

// Close reset modal
const closeResetModal = () => {
    showResetModal.value = false;
    selectedResetType.value = null;
    selectedWarehouseId.value = '';
    confirmReset.value = false;
    isResetConfirmOpen.value = false;
};

// Watch for flash messages
watch(() => props.flash, (newFlash) => {
    if (newFlash) {
        setTimeout(() => {
            if (newFlash.error) {
                toast.error(newFlash.error);
            }
            if (newFlash.success) {
                toast.success(newFlash.success);
            }
            if (newFlash.message) {
                toast.info(newFlash.message);
            }
        }, 100);
    }
}, { deep: true, immediate: true });

// Load on component mount
onMounted(() => {
    fetchAuditLogs();
});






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
