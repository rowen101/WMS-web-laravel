<template>
    <Modal :show="show" maxWidth="5xl" :closeable="false" @close="handleClose">
        <div class="p-6">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                Labeling
            </h2>

            <div v-if="!receipt || !item" class="mt-6 text-gray-500 dark:text-gray-400">
                No item selected.
            </div>

            <div v-else class="mt-5">
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
                    <div class="bg-gray-50 dark:bg-gray-900 px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 mr-3">
                                    {{ item?.itemcode || "N/A" }}
                                </span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">
                                    {{ item?.description || "No description" }}
                                </span>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                {{ item?.qtyuom || "EA" }}
                            </span>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Qty Received</label>
                                    <div class="text-lg font-semibold text-gray-900 dark:text-white">
                                        {{ Number(item?.qtyreceived || 0).toFixed(2) }} {{ item?.qtyuom || "EA" }}
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Batch Strategy</label>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                        {{ item?.batchfindstrategy || "Default" }}
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Lot Format</label>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ item?.lotformat || "Standard" }}
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Lot Date</label>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ item?.lotformatdate || "N/A" }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Quantity (KG) *</label>
                            <input
                                v-model="form.qtyconfirmed"
                                type="number"
                                step="0.01"
                                class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Total Weight (KG) *</label>
                            <input
                                v-model="form.total_unitweight"
                                type="number"
                                step="0.01"
                                class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Inventory Status</label>
                            <select
                                v-model="form.invstatus"
                                class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="G">GOOD</option>
                                <option value="B">BAD</option>
                                <option value="H">HOLD</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Lot Number *</label>
                            <input
                                v-model="form.lotno"
                                type="text"
                                class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :placeholder="item?.lotformat || 'e.g., LOT-001'"
                                @blur="fetchItemDates"
                                @keyup.enter="fetchItemDates"
                            />
                            <div v-if="lotError" class="mt-1 text-sm text-red-600">
                                {{ lotError }}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">MFG Date</label>
                                <input
                                    v-model="form.mfgdate"
                                    type="date"
                                    class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Expiry Date</label>
                                <input
                                    v-model="form.expiredate"
                                    type="date"
                                    class="w-full rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>

                        <!-- <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Pallet No</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="form.pallet"
                                    type="text"
                                    class="flex-1 rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Pallet No"
                                />
                                <button
                                    type="button"
                                    class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700"
                                    @click="openPalletModal"
                                >
                                    Search
                                </button>
                            </div>
                        </div> -->
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3">
                    <BaseButton
                        type="button"
                        color="secondary"
                        outline
                        label="Cancel"
                        @click="handleClose"
                    />
                    <BaseButton
                        type="button"
                        color="info"
                        label="Save"
                        :disabled="saving"
                        :class="{ 'opacity-25': saving }"
                        @click="save"
                    />
                </div>
            </div>
        </div>

        <PalletList
            :show="showPalletModal"
            :warehouse-id="warehouseId"
            :used-pallets="usedPallets"
            @close="closePalletModal"
            @select="onPalletSelected"
        />
    </Modal>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import axios from "axios";
import { toast } from "vue3-toastify";
import Modal from "@/Components/Modal.vue";
import BaseButton from "@/Components/BaseButton.vue";
import PalletList from "./PalletList.vue";

const props = defineProps({
    show: { type: Boolean, default: false },
    receipt: { type: Object, default: null },
    item: { type: Object, default: null },
});

const emit = defineEmits(["close", "saved"]);

const page = usePage();
const warehouseId = computed(() => page.props.auth?.warehouse?.id);

const saving = ref(false);
const lotError = ref("");

const showPalletModal = ref(false);
const usedPallets = ref([]);

const form = ref({
    lotno: "",
    qtyconfirmed: "",
    total_unitweight: "",
    mfgdate: "",
    expiredate: "",
    invstatus: "G",
    pallet: "",
    pallet_id: 0,
    pallet_data: null,
});

watch(
    () => [props.show, props.item],
    () => {
        if (!props.show || !props.item) return;
        lotError.value = "";
        form.value = {
            lotno: props.item?.lotno || "",
            qtyconfirmed: Number(props.item?.remaining_qty ?? props.item?.qtyreceived ?? 0) || 0,
            total_unitweight: Number(props.item?.total_unitweight ?? 0) || 0,
            mfgdate: props.item?.mfgdate || "",
            expiredate: props.item?.expiredate || "",
            invstatus: props.item?.invstatus || "G",
            pallet: props.item?.pallet || "",
            pallet_id: props.item?.pallet_id || 0,
            pallet_data: props.item?.pallet_data || null,
        };
        usedPallets.value = [];
    },
    { immediate: true },
);

const handleClose = () => {
    emit("close");
};

const openPalletModal = () => {
    showPalletModal.value = true;
};

const closePalletModal = () => {
    showPalletModal.value = false;
};

const onPalletSelected = (pallet) => {
    form.value.pallet = pallet?.pallet_series_code || pallet?.pallet_number || "";
    form.value.pallet_id = pallet?.id || 0;
    form.value.pallet_data = pallet || null;
    showPalletModal.value = false;
};

const fetchItemDates = async () => {
    if (!form.value.lotno || !props.item?.itemcode) return;
    try {
        lotError.value = "";
        const response = await axios.get(route("wms.inbound.labeling.get-item-dates"), {
            params: {
                lotno: form.value.lotno.trim(),
                itemcode: props.item.itemcode,
            },
        });

        const data = response.data;
        let dateFound = false;
        if (data.ExpiryDate || data.ManufacturingDate) {
            if (data.ExpiryDate) {
                const expiryDate = new Date(data.ExpiryDate);
                if (!isNaN(expiryDate.getTime())) {
                    form.value.expiredate = expiryDate.toISOString().split("T")[0];
                    dateFound = true;
                }
            }
            if (data.ManufacturingDate) {
                const mfgDate = new Date(data.ManufacturingDate);
                if (!isNaN(mfgDate.getTime())) {
                    form.value.mfgdate = mfgDate.toISOString().split("T")[0];
                    dateFound = true;
                }
            }
            if (dateFound) toast.success("Lotnumber fetch successfully");
        } else if (data.message) {
            lotError.value = data.message;
        } else {
            lotError.value = "No date information found for this Lot No";
        }
    } catch (error) {
        lotError.value = error?.response?.data?.message || "Failed to fetch dates for this lot number.";
    }
};

const save = async () => {
    if (!props.receipt || !props.item) return;
    saving.value = true;

    try {
        const createdby = page.props?.auth?.user?.username || page.props?.auth?.user?.name || "system";

        const payload = {
            receipt_detail_id: props.item?.id,
            receiptno: props.receipt?.receiptno,
            receiptdate: props.receipt?.receiptdate,
            warehouse_id: warehouseId.value,
            items: [
                {
                    itemmaster_id: props.item?.itemmaster_id,
                    itemcode: props.item?.itemcode,
                    qtyreceived: Number(props.item?.qtyreceived || 0),
                    qtyconfirmed: Number(form.value.qtyconfirmed || 0),
                    qtyuom: props.item?.qtyuom || "EA",
                    lotno: (form.value.lotno || "").trim() || null,
                    expiredate: form.value.expiredate || null,
                    mfgdate: form.value.mfgdate || null,
                    invstatus: form.value.invstatus || "G",
                    handlingunit: props.item?.handlingunit || null,
                    unitqtyperbatch: Number(props.item?.unitqtyperbatch || form.value.qtyconfirmed || 0),
                    total_unitweight: Number(form.value.total_unitweight || 0),
                    pallet: form.value.pallet || null,
                    pallet_id: Number(form.value.pallet_id || 0),
                    shelflife: props.item?.shelflife || null,
                    shelflifeunit: props.item?.shelflifeunit || null,
                    batchfindstrategy: props.item?.batchfindstrategy || null,
                    lotformat: props.item?.lotformat || null,
                    lotformatdate: props.item?.lotformatdate || null,
                },
            ],
            createdby,
        };

        const response = await axios.post(route("wms.inbound.labeling.save-batch"), payload);
        if (response.data.success) {
            toast.success(response.data.message || "Batch item saved successfully");
            emit("saved");
            emit("close");
        } else {
            toast.error(response.data.message || "Failed to save batch items");
        }
    } catch (error) {
        toast.error(error?.response?.data?.message || "Error saving batch items");
    } finally {
        saving.value = false;
    }
};
</script>
