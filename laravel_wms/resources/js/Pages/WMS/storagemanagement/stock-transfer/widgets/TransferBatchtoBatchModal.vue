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
                        <input type="text" :value="inventory.total_unitweight" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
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
                <label class="font-bold text-blue-500 dark:text-blue-400 text-sm">Enter Target {{ isWarehouseCold ? 'Pallet' : 'Label' }}:</label>
               <div class="flex items-center gap-2">
                    <FormControl
                        :modelValue="targetLabelNo"
                        @update:modelValue="setTargetLabelNo"
                        @keyup.enter="retrieveLabel"
                        :placeholder="isWarehouseCold ? 'Scan or type Pallet...' : 'Scan or type batch number...'"
                        :has-action="true"
                        :action-icon="(targetLabelNo || '').trim() ? mdiCloseBox : mdiClipboardSearchOutline"
                        :action-button-class="(targetLabelNo || '').trim() ? 'px-4 py-2 bg-red-500 hover:bg-red-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none' : 'px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none'"
                        :action-icon-class="(targetLabelNo || '').trim() ? 'text-white' : 'text-white'"
                        @action-click="onTargetLabelActionClick"
                    />
                </div>
            </div>
            <div class="flex items-center gap-2">
             <FormField  label="Transfer Qty:">
              <FormControl type="number" v-model="transferQty" :placeholder="inventory.quantity" />
              </FormField>

                <span class="font-bold text-gray-700 dark:text-gray-300 text-sm">{{ inventory.quantityuom }}</span>
            </div>
        </div>

        <!-- Target Label Details -->
        <div v-if="targetLabel" class="bg-gray-50 dark:bg-slate-700 p-3 rounded mb-4">
            <h3 class="font-bold text-green-700 dark:text-green-300 text-sm mb-2">Target Inventory ID {{ targetLabel.inventory_id }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-4 gap-y-1 text-xs">
                <!-- Column 1 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Label No</label>
                        <input type="text" :value="targetLabel.labelno" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Item Code</label>
                        <input type="text" :value="targetLabel.itemcode" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                     <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Description</label>
                        <input type="text" :value="targetLabel.description" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                </div>

                <!-- Column 2 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                         <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Status</label>
                        <input type="text" :value="targetLabel.status" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">Qty</label>
                        <input type="text" :value="targetLabel.quantity" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                     <div class="flex items-center">
                        <label class="w-24 font-medium text-gray-700 dark:text-gray-300">UOM</label>
                        <input type="text" :value="targetLabel.quantityuom" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                </div>

                <!-- Column 3 -->
                <div class="space-y-1">
                    <div class="flex items-center">
                        <label class="w-28 font-medium text-gray-700 dark:text-gray-300">Location Code</label>
                        <input type="text" :value="targetLabel.loccode || 'STAGING AREA'" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                    <div class="flex items-center">
                        <label class="w-28 font-medium text-gray-700 dark:text-gray-300">Expiry Date</label>
                        <input type="text" :value="formatDate(targetLabel.expirydate)" readonly class="flex-1 px-2 py-1 border border-gray-300 dark:border-slate-600 rounded bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 shadow-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
       <div class="flex gap-2 flex-col-reverse items-stretch justify-end w-full sm:flex-row sm:items-center mt-4">
            <BaseButton
        @click="$emit('close')"
        color="danger"
        label="Cancel"
      />
            <BaseButton
            label="Apply Transfer"
                @click="applyTransfer"
                :disabled="!targetLabel || transferQty <= 0"
                :class="{'opacity-50 cursor-not-allowed': !targetLabel || transferQty <= 0}"
                color="info"
            />

        </div>

        <Modal :show="showBatchSearchModal" maxWidth="2xl" :closeable="false" @close="showBatchSearchModal = false">
            <div class="p-6  dark:text-gray-300">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Search Target Batch</h2>

                <AddEditBatchForm
                    :warehouse-id="warehouseId"
                    :item-code="inventory.itemcode"
                    :quantity-uom="inventory.quantityuom"
                    :exclude-label="inventory.labelno"
                    @close="showBatchSearchModal = false"
                    @save="handleBatchSelect"
                />
            </div>
        </Modal>
    </div>

</template>

<script setup>
import { ref,computed } from 'vue';
import { toast } from "vue3-toastify";
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import Modal from "@/Components/Modal.vue";
import AddEditBatchForm from "./AddEditBatchForm.vue";
import BaseButton from "@/Components/BaseButton.vue";
import FormControl from '@/Components/FormControl.vue';
import FormField from '@/Components/FormField.vue';
import { mdiClipboardSearchOutline, mdiCloseBox } from '@mdi/js';
const page = usePage();
const props = defineProps({
    inventory: {
        type: Object,
        required: true,
    },
    warehouseId: {
        type: [Number, String],
        required: true,
    },
});

const emit = defineEmits(['close', 'save']);

const targetLabelNo = ref('');
const targetLabel = ref(null);
const transferQty = ref(props.inventory.quantity);
const showBatchSearchModal = ref(false);

const setTargetLabelNo = (value) => {
    targetLabelNo.value = value ?? ''
    if (!String(targetLabelNo.value).trim()) {
        targetLabel.value = null
    }
}

const onTargetLabelActionClick = () => {
    if (String(targetLabelNo.value).trim()) {
        targetLabelNo.value = ''
        targetLabel.value = null
        return
    }
    openBatchSearchModal()
}

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});
const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString();
};

const openBatchSearchModal = () => {
    showBatchSearchModal.value = true;
};

const handleBatchSelect = (batch) => {
    targetLabel.value = batch;
    targetLabelNo.value = batch.labelno;
    showBatchSearchModal.value = false;
    toast.success("Target batch selected");
};

const retrieveLabel = async () => {
    if (!targetLabelNo.value) {
        toast.warning("Please enter a label number");
        return;
    }

    try {
        const response = await axios.get(route('wms.storage.stock-transfer.index'), {
            params: { search: targetLabelNo.value },
             headers: {
                'X-Inertia': true,
            }
        });

        // The controller returns 'inventory' prop in the Inertia response
        const data = response.data?.props?.inventory?.data || response.data?.props?.inventory || [];

        // Find exact match
        const match = Array.isArray(data) ? data.find(i => i.labelno === targetLabelNo.value) : null;

        if (match) {
            targetLabel.value = match;
            toast.success("Label found");
        } else {
            targetLabel.value = null;
            toast.warning("Label not found");
        }

    } catch (error) {
        console.error(error);
        toast.error("Failed to retrieve label");
    }
};

const applyTransfer = () => {
    if (!targetLabel.value) return;

    if (parseFloat(transferQty.value) >= parseFloat(props.inventory.quantity)) {
        toast.error("Quantity cannot be full transfer");
        return;
    }

    emit('save', {
        inventory: props.inventory,
        targetLabel: targetLabel.value,
        quantity: transferQty.value
    });
};
</script>
