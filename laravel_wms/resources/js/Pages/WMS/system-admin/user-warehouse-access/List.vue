<template>
    <WmsLayout>
        <div class="user-list-container">
            <div class="main-content">
                <h1 class="text-2xl font-bold mb-4"> Warehouse Access</h1>

                <!-- Data loaded -->
                <CardBox class="flex-1 p-6" has-table>
                  <CoreTable
                             :table-rows="tableRows"
                             :table-header="userHeader"
                             table-name="users"
                             searchable-fields="name,email,role,status,created_at,updated_at"
                             :is-paginated="true"
                             @openLink="openLink"
                              :show-page-info="false"
            :show-download-csv="false"
                  />

                </CardBox>
            </div>

            <!-- Right slide panel -->
            <Modal :show="showModal" @close="closeModal" max-width="2xl">
                 <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            Warehouse Access for {{ selectedUser?.name || 'User' }}
                        </h2>
                    </div>

                    <!-- Loading state -->
                    <div v-if="loadingWarehouses" class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
                        <p class="mt-2 text-gray-600">Loading warehouses...</p>
                    </div>

                    <!-- Error state -->
                    <div v-else-if="warehouseError" class="bg-red-50 text-red-700 p-4 rounded mb-4">
                        {{ warehouseError }}
                    </div>

                    <!-- Warehouses list -->
                    <div v-else class="max-h-96 overflow-y-auto">
                        <div v-if="warehouses.length === 0" class="text-gray-500 text-center py-4">
                            No warehouses available
                        </div>

                        <div v-else class="space-y-2">
                            <div v-for="warehouse in warehouses" :key="warehouse.id"
                                 class="flex items-center p-3 hover:bg-gray-50 dark:hover:bg-gray-800 rounded">
                                <input
                                    type="checkbox"
                                    :id="`warehouse-${warehouse.id}`"
                                    :checked="warehouse.hasAccess === 1 || warehouse.hasAccess === true"
                                    @change="toggleWarehouse(warehouse.id, $event.target.checked)"
                                    class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
                                />
                                <label
                                    :for="`warehouse-${warehouse.id}`"
                                    class="ml-3 flex-1 cursor-pointer"
                                >
                                    <div class="font-medium text-gray-900 dark:text-gray-100">
                                        {{ warehouse.code }}
                                        <span v-if="warehouse.description" class="text-gray-600">
                                            - {{ warehouse.description }}
                                        </span>
                                    </div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        Access: {{ warehouse.hasAccess ? 'Granted' : 'Not granted' }}
                                    </div>
                                </label>
                                <span
                                    :class="[
                                        'px-2 py-1 text-xs rounded',
                                        warehouse.isactive
                                            ? 'bg-green-100 text-green-800'
                                            : 'bg-red-100 text-red-800'
                                    ]"
                                >
                                    {{ warehouse.isactive ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <BaseButton label="Cancel" color="contrast" @click="closeModal" />
                        <BaseButton
                            label="Save"
                            color="info"
                            :disabled="isSaving || !hasChanges"
                            @click="saveWarehouseAccess"
                        />
                    </div>
                </div>
            </Modal>
        </div>
    </WmsLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import WmsLayout from '@/Layouts/WmsLayout.vue';
import Modal from '@/Components/Modal.vue';
import CardBox from '@/Components/CardBox.vue'
import CoreTable from '@/Components/CoreTable.vue'
import BaseButton from '@/Components/BaseButton.vue'

// Define props
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => []
    }
});

// Use Inertia form
const form = useForm({
    warehouse_ids: []
});

// States
const showModal = ref(false);
const selectedUser = ref(null);
const loadingWarehouses = ref(false);
const warehouses = ref([]);
const warehouseError = ref('');
const isSaving = ref(false);
const hasChanges = ref(false);
const originalSelections = ref([]);

// Transform data to match what CoreTable expects
const applist = computed(() => {
    if (!props.masterlist) {
        return [];
    }

    let data = [];
    if (Array.isArray(props.masterlist)) {
        data = props.masterlist;
    } else if (props.masterlist && typeof props.masterlist === 'object') {
        data = props.masterlist.data || [];
    }

    if (!Array.isArray(data)) {
        return [];
    }

    return data.map(item => {
        if (!item) return null;

        // Count accessible warehouses
        const accessibleWarehouses = item.warehouses?.filter(w => w.status === 'A') || [];

        return {
            id: item.id || '',
            name: item.name || '',
            email: item.email || '',
            role: item.role?.name || '',
            status: item.status || 'I',
            accessible_warehouses: accessibleWarehouses.length,
            created_at: item.created_at || '',
            updated_at: item.updated_at || ''
        };
    }).filter(item => item !== null);
});

// Table columns
const tableRows = applist;
const userHeader = [
  { label: 'Name', fieldName: 'name', type: 'link' },
  { label: 'Email', fieldName: 'email' },
  { label: 'Status', fieldName: 'status', type: 'activeinactive' },
  { label: 'Created At', fieldName: 'created_at', type: 'datetime' },
  { label: 'Updated At', fieldName: 'updated_at', type: 'datetime' }
];

// Open modal and load warehouses
const openLink = async (row) => {
  selectedUser.value = row;
  showModal.value = true;
  await loadUserWarehouses(row.id);
};

// Load warehouses for a user
const loadUserWarehouses = async (userId) => {
    loadingWarehouses.value = true;
    warehouseError.value = '';
    hasChanges.value = false;
    form.warehouse_ids = [];

    try {
        const response = await fetch(`/wms/user-warehouse-access/${userId}/warehouses`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        console.log('Warehouses API response:', result);

        // Handle the actual response structure from your screenshot
        if (result.warehouses && Array.isArray(result.warehouses)) {
            warehouses.value = result.warehouses;
        } else {
            warehouses.value = [];
            console.warn('Unexpected response structure:', result);
        }

        // Extract original selections - hasAccess is 1 for true, 0 for false
        originalSelections.value = warehouses.value
            .filter(w => w.hasAccess === 1 || w.hasAccess === true)
            .map(w => w.id);

        // Update form with current selections
        form.warehouse_ids = [...originalSelections.value];

        console.log('Loaded warehouses:', warehouses.value);
        console.log('Original selections:', originalSelections.value);

    } catch (error) {
        warehouseError.value = error.message || 'Failed to load warehouses';
        console.error('Error loading warehouses:', error);
        warehouses.value = [];
    } finally {
        loadingWarehouses.value = false;
    }
};

// Toggle warehouse selection
const toggleWarehouse = (warehouseId, checked) => {
    const index = warehouses.value.findIndex(w => w.id === warehouseId);
    if (index !== -1) {
        // Update warehouse object - hasAccess can be 1/0 or true/false
        warehouses.value[index].hasAccess = checked ? 1 : 0;

        // Update form data
        if (checked) {
            if (!form.warehouse_ids.includes(warehouseId)) {
                form.warehouse_ids.push(warehouseId);
            }
        } else {
            form.warehouse_ids = form.warehouse_ids.filter(id => id !== warehouseId);
        }

        checkForChanges();
    }
};

// Check if selections have changed
const checkForChanges = () => {
    const currentSelections = form.warehouse_ids;

    // Compare arrays
    hasChanges.value =
        currentSelections.length !== originalSelections.value.length ||
        !currentSelections.every(id => originalSelections.value.includes(id)) ||
        !originalSelections.value.every(id => currentSelections.includes(id));
};

// Save warehouse access
const saveWarehouseAccess = () => {
    if (!selectedUser.value || !hasChanges.value || isSaving.value) return;

    isSaving.value = true;

    // Use direct URL path
    router.post(`/wms/user-warehouse-access/${selectedUser.value.id}/warehouse-access`, {
        warehouse_ids: form.warehouse_ids
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            // Update original selections
            originalSelections.value = [...form.warehouse_ids];
            hasChanges.value = false;

            // Reload warehouses to get updated data
            loadUserWarehouses(selectedUser.value.id);

            // Show success message
            alert('Warehouse access updated successfully!');

            // Optional: Refresh the user list to update counts
            // router.reload({ only: ['masterlist'], preserveScroll: true });
        },
        onError: (errors) => {
            console.error('Save errors:', errors);
            alert('Error saving warehouse access. Please try again.');
        },
        onFinish: () => {
            isSaving.value = false;
        }
    });
};

// Close modal (with confirmation if unsaved changes)
const closeModal = () => {
    if (hasChanges.value && !confirm('You have unsaved changes. Are you sure you want to close?')) {
        return;
    }

    showModal.value = false;
    selectedUser.value = null;
    warehouses.value = [];
    warehouseError.value = '';
    hasChanges.value = false;
    originalSelections.value = [];
    form.reset();
};
</script>

<style scoped>
/* Custom scrollbar for warehouses list */
.max-h-96::-webkit-scrollbar {
    width: 6px;
}

.max-h-96::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.max-h-96::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

.max-h-96::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Dark mode scrollbar */
.dark .max-h-96::-webkit-scrollbar-track {
    background: #374151;
}

.dark .max-h-96::-webkit-scrollbar-thumb {
    background: #6b7280;
}

.dark .max-h-96::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
}
</style>
