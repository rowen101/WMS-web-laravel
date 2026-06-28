<template>
    <div class="p-2 dark:text-gray-300">
        <!-- Source Inventory Section -->
        <div class="bg-blue-50 dark:bg-slate-700 p-3 rounded mb-4">
            <h3 class="font-bold text-blue-700 dark:text-blue-300 text-sm mb-2">Source Inventory ID {{ inventory.inventory_id }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-4 gap-y-1 text-xs">
                <!-- Column 1 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Label No</label>
                        <input type="text" :value="inventory.labelno" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Item Code</label>
                        <input type="text" :value="inventory.itemcode" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Description</label>
                        <input type="text" :value="inventory.description" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">UOM</label>
                        <input type="text" :value="inventory.quantityuom" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Quantity</label>
                        <input type="text" :value="inventory.quantity" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Status</label>
                        <input type="text" :value="inventory.status" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                </div>

                <!-- Column 2 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Lot No.</label>
                        <input type="text" :value="inventory.lotnum" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Mfg Date</label>
                        <input type="text" :value="formatDate(inventory.manufacturingdate)" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Expiry Date</label>
                        <input type="text" :value="formatDate(inventory.expirydate)" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div v-if="isWarehouseCold" class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Total Unit Weight</label>
                        <input type="text" :value="formatNumber(inventory.total_unitweight)" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                </div>

                <!-- Column 3 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                        <label class="w-28 font-medium text-gray-700 dark:text-gray-300">Batch Restriction</label>
                        <input type="text" value="202712" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-28 font-medium text-gray-700 dark:text-gray-300">Location Code</label>
                        <input type="text" :value="inventory.loccode || 'STAGING AREA'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-28 font-medium text-gray-700 dark:text-gray-300">Storage Type</label>
                        <input type="text" :value="inventory.locationtype || 'CASEPICK'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>

                </div>
            </div>
        </div>

        <!-- Middle Action Bar -->
        <div class="flex justify-between items-center mb-4">
            <div class="flex items-center gap-2">
                <label class="font-bold text-blue-500 dark:text-blue-400 text-sm">Enter Location:</label>
                <div class="flex items-center gap-2">
                    <FormControl
                        :modelValue="targetLocationCode"
                        @update:modelValue="setTargetLocationCode"
                        @keyup.enter="retrieveLocation"
                        placeholder="Scan or type location..."
                        :has-action="true"
                        :action-icon="(targetLocationCode || '').trim() ? 'mdiCloseBox' : 'mdiClipboardSearchOutline'"
                        :action-button-class="(targetLocationCode || '').trim() ? 'px-4 py-2 bg-red-500 hover:bg-red-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none' : 'px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none'"
                        :action-icon-class="(targetLocationCode || '').trim() ? 'text-white' : 'text-white'"
                        @action-click="onLocationActionClick"
                    />
                </div>
            </div>
            <div class="flex flex-col items-end gap-2">
                <div class="flex items-center gap-2">
                    <FormField label="Transfer Qty:">
                        <FormControl
                            type="number"
                            v-model="transferQty"
                            @keyup.enter="validateQuantity"
                            @blur="validateQuantity"
                            :placeholder="inventory.quantity"
                            :max="inventory.quantity"
                        />
                    </FormField>
                    <span class="font-bold text-gray-700 dark:text-gray-300 text-sm">{{ inventory.quantityuom }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <FormField label="Transfer Total Unit Weight:">
                        <FormControl
                            :modelValue="transferTotalUnitWeight"
                            disabled

                        />
                    </FormField>
                    <span class="font-bold text-gray-700 dark:text-gray-300 text-sm">{{ inventory.quantityuom }}</span>
                </div>
            </div>
        </div>

        <!-- Target Location Details -->
        <div v-if="targetLocation" class="grid grid-cols-1 md:grid-cols-3 gap-x-4 gap-y-1 text-xs mb-4">
            <!-- Column 1 -->
            <div class="space-y-1">
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Code</label>
                    <input type="text" :value="targetLocation.locCode || targetLocation.loccode" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Group</label>
                    <input type="text" :value="targetLocation.locationgroup" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Type</label>
                    <input type="text" :value="targetLocation.locationtype" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">ABC Code</label>
                    <input type="text" :value="targetLocation.abccode" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
            </div>

            <!-- Column 2 -->
            <div class="space-y-1">
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Drive Zone</label>
                    <input type="text" :value="targetLocation.drivezone || targetLocation.drivezon" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Capacity</label>
                    <input type="text" :value="targetLocation.remainingCapacity !== undefined ? targetLocation.remainingCapacity : targetLocation.batchcapacity" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Overflow</label>
                    <input type="text" :value="targetLocation.isoverflow == 1 ? 'Yes' : 'No'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Allow Incoming</label>
                    <input type="text" :value="(targetLocation.allow_incoming == 1 || targetLocation.allowincoming == 1) ? 'Yes' : 'No'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
            </div>

            <!-- Column 3 -->
            <div class="space-y-1">
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Allow Outgoing</label>
                    <input type="text" :value="(targetLocation.allow_outgoing == 1 || targetLocation.allowoutgoing == 1) ? 'Yes' : 'No'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Virtual</label>
                    <input type="text" :value="targetLocation.isvirtual == 1 ? 'Yes' : 'No'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Active</label>
                    <input type="text" :value="targetLocation.isactive == 1 ? 'Yes' : 'No'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                </div>
                <div class="flex items-center">
                    <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Qty On Hand</label>
                    <input type="text" :value="targetLocation.qty_on_hand || 0" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-gray-50 dark:bg-slate-800 text-blue-600 dark:text-blue-400 font-bold shadow-sm">
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
            <BaseButton
                label="Apply Transfer"
                icon="mdiContentSave"
                @click="applyTransfer"
                :disabled="!targetLocation || transferQty <= 0 || transferQty > inventory.quantity"
                :class="{'opacity-50 cursor-not-allowed': !targetLocation || transferQty <= 0 || transferQty > inventory.quantity}"
                color="info"
            />
        </div>

        <Teleport to="body">
            <!-- Location Search Modal -->
            <Modal :show="showLocationModal" maxWidth="2xl" :closeable="false" @close="showLocationModal = false">

                   <div class="p-6  dark:text-gray-300">
                        <h2 class="text-lg font-medium text-gray-900 dark:text-white">
                            Select Target Location
                        </h2>
                    </div>
                    <div class="px-6 pb-6 flex-1 min-h-0 overflow-y-auto dark:text-gray-300">
                        <AddEditForm
                            v-if="showLocationModal"
                            :warehouse-id="warehouseId"
                            :existing-locations="[]"
                            :exclude-location="inventory.loccode"
                            :is-warehouse-cold="isWarehouseCold"
                            @close="showLocationModal = false"
                            @save="handleLocationSelect"
                        />
                    </div>

            </Modal>
        </Teleport>

        <!-- Swal Confirm Modal -->
        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            :title="confirmTitle"
            :text="confirmText"
            confirmText="Yes, Set to Maximum"
            cancelText="No, Reset"
            @confirm="setToMaxQuantity"
            @cancel="resetQuantity"
        />
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { toast } from "vue3-toastify";
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import Modal from "@/Components/Modal.vue";
import AddEditForm from "./AddEditForm.vue";
import BaseButton from "@/Components/BaseButton.vue";
import FormControl from '@/Components/FormControl.vue';
import FormField from '@/Components/FormField.vue';
import SwalConfirm from '@/Components/SwalConfirm.vue';
import { mdiClipboardSearchOutline, mdiCloseBox } from '@mdi/js';
import BaseIcon from '@/Components/BaseIcon.vue';
const page = usePage();
const props = defineProps({
    inventory: {
        type: Object,
        required: true
    },
    warehouseId: {
        type: [Number, String],
        required: true
    }
});

const emit = defineEmits(['close', 'save', 'location-modal-toggle']);

const targetLocationCode = ref('');
const targetLocation = ref(null);
const transferQty = ref(0);
const showLocationModal = ref(false);
const isConfirmOpen = ref(false);

watch(showLocationModal, (isOpen) => {
    emit('location-modal-toggle', isOpen);
});

const setTargetLocationCode = (value) => {
    targetLocationCode.value = value ?? ''
    if (!String(targetLocationCode.value).trim()) {
        targetLocation.value = null
    }
}

const onLocationActionClick = () => {
    if (String(targetLocationCode.value).trim()) {
        targetLocationCode.value = ''
        targetLocation.value = null
        return
    }
    showLocationModal.value = true
}

// Confirmation modal data
const confirmTitle = ref('');
const confirmText = ref('');

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

// Calculate total weight based on transfer quantity and unit weight
const calculatedTotalWeight = computed(() => {
    if (!isWarehouseCold.value || !transferQty.value || !props.inventory.unitweight) {
        return '';
    }
    const total = transferQty.value * parseFloat(props.inventory.unitweight);
    return total.toFixed(2);
});

const transferTotalUnitWeight = computed(() => {
    const qty = Number(transferQty.value);
    if (!Number.isFinite(qty) || qty <= 0) return '';

    const totalUnitWeight = Number(
        props.inventory.total_unitweight ??
        props.inventory.totalUnitWeight ??
        props.inventory.totalunitweight
    );
    const baseQty = Number(props.inventory.quantity);

    if (!Number.isFinite(totalUnitWeight) || !Number.isFinite(baseQty) || baseQty <= 0) return '';

    const total = (totalUnitWeight / baseQty) * qty;
    return Number.isFinite(total) ? total.toFixed(2) : '';
});

// Watch for quantity changes and validate
watch(transferQty, (newValue) => {
    if (newValue > props.inventory.quantity) {
        validateQuantity();
    }
});

const formatNumber = (value) => {
    const num = Number(value);
    if (!Number.isFinite(num)) return '';
    return num.toFixed(2);
};

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}/${month}/${day}`;
};

const validateQuantity = () => {
    const qty = parseFloat(transferQty.value);

    if (qty > props.inventory.quantity) {
        confirmTitle.value = 'Transfer Quantity Exceeds Available Stock';
        confirmText.value = `You entered ${qty} ${props.inventory.quantityuom} but only ${props.inventory.quantity} ${props.inventory.quantityuom} is available. Would you like to set the quantity to the maximum available (${props.inventory.quantity} ${props.inventory.quantityuom})?`;
        isConfirmOpen.value = true;
    } else if (qty < 0) {
        transferQty.value = 0;
        toast.warning("Quantity cannot be negative.");
    }
};

const setToMaxQuantity = () => {
    transferQty.value = props.inventory.quantity;
    isConfirmOpen.value = false;
    toast.success(`Quantity set to maximum: ${props.inventory.quantity} ${props.inventory.quantityuom}`);
};

const resetQuantity = () => {
    transferQty.value = 0;
    isConfirmOpen.value = false;
    toast.info("Quantity has been reset");
};

const retrieveLocation = async () => {
    if (!targetLocationCode.value) {
        toast.warning("Please enter a location code.");
        return;
    }

    try {
        const response = await axios.get(route('wms.wm.locations.is-active', {
            warehouseId: props.warehouseId,
            loccode: targetLocationCode.value
        }));

        if (response.data && response.data.id) {
            targetLocation.value = response.data;
            toast.success("Location found.");
        } else {
            targetLocation.value = null;
            toast.error("Location not found or inactive.");
        }
    } catch (error) {
        targetLocation.value = null;
        toast.error("Error retrieving location.");
    }
};

const handleLocationSelect = async (item) => {
    const locCode =
        item?.locCode ??
        item?.loccode ??
        item?.LocCode ??
        item?.LOCCODE ??
        item?.LOC_CODE;

    if (locCode) {
        targetLocationCode.value = locCode;
        showLocationModal.value = false;
        await retrieveLocation();

        if (targetLocation.value && item.remainingCapacity !== undefined) {
            targetLocation.value.remainingCapacity = item.remainingCapacity;
        }
    }
};

const applyTransfer = () => {
    if (!targetLocation.value) {
        toast.warning("Please select a valid target location.");
        return;
    }

    if (transferQty.value <= 0) {
        toast.warning("Please enter a valid transfer quantity.");
        return;
    }

    if (transferQty.value > props.inventory.quantity) {
        validateQuantity();
        return;
    }

    performTransfer();
};

const performTransfer = () => {
    emit('save', {
        inventory: props.inventory,
        location: targetLocation.value,
        quantity: transferQty.value,
        total_unitweight: transferTotalUnitWeight.value ? Number(transferTotalUnitWeight.value) : 0
    });
};
</script>
