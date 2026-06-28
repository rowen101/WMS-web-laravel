<template>
  <WmsLayout>


    <CardBox is-form @submit.prevent="handleSubmit">
        <SectionTitleLineWithButton
      :icon="'mdiTruckDelivery'"
      :title="(props.action === 'Add' ? 'Add PO' : 'Update PO')"
      main
    >
      <BaseButton
        @click="emit('triggerTopRightButton', 'Lists')"
        :icon="'mdiViewList'"
        label="PO List"
        color="contrast"
        rounded-full
        small
      />
    </SectionTitleLineWithButton>
      <!-- Tabs Header -->

        <ul
                class="mb-5 flex flex-wrap-mb-px text-sm font-medium text-center whitespace-nowrap"
            >
          <li class="mr-2">
            <Tab label="Header Information" name="header" :active-tab="activeTab" @click.prevent="activeTab = 'header'" />
          </li>
          <li class="mr-2">
            <Tab label="Delivery Details" name="delivery" :active-tab="activeTab" @click.prevent="activeTab = 'delivery'" />
          </li>
          <li class="mr-2">
            <Tab label="Item Details" name="items" :active-tab="activeTab" @click.prevent="activeTab = 'items'" />
          </li>
        </ul>


      <!-- Header Information Tab -->
      <div v-show="activeTab === 'header'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField help="Auto Generate" label="PO No." :error="!!form.errors.pono" :error-messages="form.errors.pono">
            <FormControl :disabled="isStatusLocked" v-model="form.pono" />
          </FormField>
        </div>
        <div>
          <FormField label="Supplier" :error="!!form.errors.supplier_id" :error-messages="form.errors.supplier_id" required>
            <FormControl
              :disabled="isStatusLocked"
              v-model="form.supplier_id"
              :options="supplierOptions"
              text-by="supname"
              value-by="id"
              placeholder="Select Supplier"
              @update:model-value="handleSupplierChange"
            />
          </FormField>
        </div>
        <div>
          <FormField label="PO Date" :error="!!form.errors.podate" :error-messages="form.errors.podate" required>
            <FormControl :disabled="isStatusLocked" v-model="form.podate" type="date" />
          </FormField>
        </div>

        <div>
          <FormField label="Reference Number" :error="!!form.errors.referenceno" :error-messages="form.errors.referenceno">
            <FormControl :disabled="isStatusLocked" v-model="form.referenceno" />
          </FormField>
        </div>
        <div>
          <FormField label="Document Number" :error="!!form.errors.documentno" :error-messages="form.errors.documentno">
            <FormControl :disabled="isStatusLocked" v-model="form.documentno" />
          </FormField>
        </div>
        <div>
          <FormField label="Due Date" :error="!!form.errors.expecteddate" :error-messages="form.errors.expecteddate">
            <FormControl :disabled="isStatusLocked" v-model="form.expecteddate" type="date" />
          </FormField>
        </div>
        <div>
          <FormField label="Status" :error="!!form.errors.status" :error-messages="form.errors.status" >
            <FormControl disabled :options="statusOptions" v-model="form.status" class="w-32" />
          </FormField>
        </div>
        <div class="md:col-span-2">
          <FormField label="Remarks" :error="!!form.errors.remarks" :error-messages="form.errors.remarks">
            <FormControl :disabled="isStatusLocked" v-model="form.remarks" type="textarea" rows="3" />
          </FormField>
        </div>
      </div>

      <!-- Delivery Details Tab -->
      <div v-show="activeTab === 'delivery'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField label="Delivery Number" :error="!!form.errors.deliveryno" :error-messages="form.errors.deliveryno">
            <FormControl :disabled="isStatusLocked" v-model="form.deliveryno" />
          </FormField>
        </div>
        <div>
          <FormField label="Trucker" :error="!!form.errors.trucker" :error-messages="form.errors.trucker">
            <FormControl :disabled="isStatusLocked" v-model="form.trucker" />
          </FormField>
        </div>
        <div>
          <FormField label="Plate Number" :error="!!form.errors.plateno" :error-messages="form.errors.plateno">
            <FormControl :disabled="isStatusLocked" v-model="form.plateno" />
          </FormField>
        </div>
        <div>
          <FormField label="CV Number" :error="!!form.errors.cvno" :error-messages="form.errors.cvno">
            <FormControl :disabled="isStatusLocked" v-model="form.cvno" />
          </FormField>
        </div>
        <div>
          <FormField label="Driver" :error="!!form.errors.driver" :error-messages="form.errors.driver">
            <FormControl :disabled="isStatusLocked" v-model="form.driver" />
          </FormField>
        </div>
      </div>

      <!-- Item Details Tab -->
      <div v-show="activeTab === 'items'" class="mb-2">
        <!-- Add Items Button and Paste Notice -->
        <div class="mb-4 flex justify-between items-center">
          <div>
            <BaseButton
              @click="showAddItemModal = true"
              :icon="'mdiPlusBox'"
              label="Add Items"
              color="info"
              small
              :disabled="isStatusLocked"
            />
          </div>
          <div class="text-sm text-gray-500">
            Tip: Click on the table below and paste tab-delimited data
          </div>
        </div>

        <!-- Hidden textarea for paste handling -->
        <textarea
          ref="pasteInputRef"
          class="absolute opacity-0 w-0 h-0"
          @paste="handlePaste"
        />

        <!-- Items Table -->
        <div
          tabindex="0"
          class="paste-target"
          @focus="onTableFocus"
          @click="focusPasteInput"
          @paste="handlePasteDirect"
        >
         <CoreTable
                            v-if="form.details.length > 0"
                            :key="`items-table-${form.details.length}-${Date.now()}`"
                            :table-rows="form.details"
                            :table-header="itemTableHeader"
                            table-name="receipt-items"
                            :is-paginated="false"
                            :show-total-row="false"
                            :show-total="false"
                            :show-download-csv="false"
                            :has-sub-rows="isWarehouseCold"
                            :is-expanded="true"
                        >
                            <!-- Item Code Template -->
                            <template #itemcode="{ slotProp }">
                                <span v-if="!slotProp.isSubRow" class="font-bold">
                                    {{ slotProp.itemcode }}
                                </span>
                            </template>

                            <!-- Description Template -->
                            <template #description="{ slotProp }">
                                <span :class="slotProp.isSubRow ? 'text-gray-600 italic' : 'font-medium'">
                                    {{ slotProp.isSubRow ? `${slotProp.parentItem?.description ?? ''} (split lot)` : slotProp.description }}
                                </span>
                            </template>

                            <!-- UOM Template -->
                            <template #uom="{ slotProp }">
                                <div v-if="slotProp.isSubRow" class="text-gray-600">
                                    {{ slotProp.parentItem?.qtyuom ?? '' }}
                                </div>
                                <div v-else>
                                    <FormControl
                                        v-model="slotProp.qtyuom"
                                        :disabled="isStatusLocked || !!form.poheader_id"
                                        :options="getUomOptions(slotProp)"
                                        input-class="w-24"
                                        @click.stop
                                    />
                                </div>
                            </template>

                            <!-- Quantity Received Template -->
                            <template #qtyreceived="{ slotProp }">
                                <div class="flex items-center gap-1">
                                    <FormControl
            v-model="slotProp.qtyreceived"
            :disabled="isStatusLocked || !!form.poheader_id"
            type="text"
            class="w-20"
            @keypress="enforceNumericInput"
            @click.stop
            @change="(val) => handleQuantityChange(slotProp, val)"
        />

                                </div>
                            </template>

                            <!-- Total Weight Template (Cold Storage Only) -->
                            <template #totalweight="{ slotProp }">
                                <div class="flex items-center gap-1">
                                    <FormControl
                                        v-model="slotProp.totalweight"
                                        :disabled="isStatusLocked || !!form.poheader_id"
                                        type="text"
                                        class="w-24"
                                        @keypress="enforceNumericInput"
                                        @click.stop
                                        @change="(val) => handleWeightChange(slotProp, val)"
                                    />
                                    <span class="text-xs text-gray-500 font-bold">KG</span>
                                </div>
                            </template>

                            <!-- Action Template -->
                            <template #action="{ slotProp }">
                                <div class="flex gap-2 justify-center">
                                    <!-- Delete/Remove Button -->
                                    <button
                                        v-if="!slotProp.isSubRow"
                                        type="button"
                                        @click.stop="removeItem(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="px-3 py-1 rounded-full border border-red-200 text-red-500 text-xs hover:bg-red-50 transition-colors disabled:opacity-50"
                                    >
                                        Delete
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click.stop="removeItem(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="px-3 py-1 rounded-full border border-red-100 text-red-400 text-xs hover:bg-red-50 transition-colors disabled:opacity-50"
                                    >
                                        ✕ Remove
                                    </button>

                                    <!-- Sub-Lot Button -->
                                    <button
                                        v-if="isWarehouseCold && !slotProp.isSubRow"
                                        type="button"
                                        @click.stop="addSubRow(slotProp)"
                                        :disabled="isStatusLocked"
                                        class="flex flex-col items-center justify-center w-10 h-10 rounded-full border border-blue-200 text-blue-500 hover:bg-blue-50 transition-colors disabled:opacity-50"
                                        title="Add Sub-Lot"
                                    >
                                        <span class="text-[10px] leading-tight">+</span>
                                        <span class="text-[8px] leading-tight">Sub-Lot</span>
                                    </button>
                                </div>
                            </template>

                            <!-- Custom Row Class for Sub-rows -->
                            <template #row-class="{ slotProp }">
                                {{ slotProp.isSubRow ? 'bg-[#fefcf5]/50 border-b border-gray-100 dark:bg-slate-900/40 dark:border-slate-700' : 'bg-white border-b border-gray-100 dark:bg-slate-800 dark:border-slate-700' }}
                            </template>

                            <!-- Custom Cell Class -->
                            <template #cell-class="{ slotProp, column }">
                                {{ !slotProp.isSubRow && column.fieldName === 'itemcode' ? 'border-l-4 border-[#1e6f5c]' : '' }}
                            </template>
                        </CoreTable>

           <!-- Summary Section -->
                        <div v-if="form.details.length > 0" class="mt-4 bg-gray-50/50 dark:bg-slate-800/60 rounded-xl p-4 border border-gray-100 dark:border-slate-700 shadow-sm">
                            <div class="flex flex-wrap justify-around gap-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-xl">📦</span>
                                    <span class="text-sm font-medium text-gray-700 dark:text-slate-200">
                                        Total Item: <span class="text-lg font-bold">{{ form.details.length }}</span>
                                    </span>
                                </div>
                                <div v-if="isWarehouseCold" class="flex items-center gap-2">
                                    <span class="text-xl">🧊</span>
                                    <span class="text-sm font-medium text-gray-700 dark:text-slate-200">
                                        Total Sub-Lots: <span class="text-lg font-bold">{{ totalSubLots }}</span>
                                    </span>
                                </div>
                                <div v-if="isWarehouseCold" class="flex items-center gap-2 ml-auto">
                                    <span class="text-xl">⚖️</span>
                                    <span class="text-sm font-medium text-gray-700 dark:text-slate-200">
                                        Combined Stock Weight (KG): <span class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ formatNumber(form.total_receivedweight) }} KG</span>
                                    </span>
                                </div>
                            </div>
                            <div v-if="isWarehouseCold" class="mt-3 text-[11px] text-gray-500 dark:text-slate-400 italic flex items-center gap-1">
                                <span>💡 Tip: Click "Add Sub-Lot" on any parent row to add multiple sublots with different quantity/weight — perfect for split batches, pallets, or varied unit weights.</span>
                            </div>
                        </div>

                        <!-- Aggregated Table -->
                        <div v-if="isWarehouseCold && form.details.length > 0" class="mt-8">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-bold text-[#1e3a5a] dark:text-slate-100 flex items-center gap-2">
                                    <span>🏠</span> Cold Storage Inventory (Aggregated by Item)
                                </h3>
                                <span class="text-[10px] text-gray-400 dark:text-slate-400 bg-gray-50 dark:bg-slate-800/60 px-2 py-1 rounded">total weight = sum of all lots</span>
                            </div>
                            <CoreTable
                                :table-rows="aggregatedRows"
                                :table-header="aggregatedTableHeader"
                                table-name="aggregated-items"
                                :is-paginated="false"
                                :show-total="false"
                                :show-download-csv="false"
                                table-class="min-w-full divide-y divide-gray-200 dark:divide-slate-700"
                            />
                        </div>

                        <div v-else-if="form.details.length === 0" class="text-center py-8 text-gray-500 dark:text-slate-400 border border-dashed dark:border-slate-700 rounded-lg cursor-pointer">
                            No items added. Click "Add Items" to add items or paste data here.
                        </div>
        </div>
      </div>

      <BaseButtons class="mt-6 flex justify-end">
        <BaseButton type="submit" color="info" label="Save" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" />

      </BaseButtons>
    </CardBox>

    <!-- Add Item Modal -->
    <Modal :show="showAddItemModal" maxWidth="2xl" @close="showAddItemModal = false">
      <div class="p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Add Items</h2>
      <AddEditForm
                    :existing-items="form.details"
                    :warehouses="warehouses"
                    :current-warehouse="form.warehouse_id || currentWarehouse"
                    @close="showAddItemModal = false"
                    @save="handleAddItems"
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
import { ref, watch, computed, onMounted, nextTick } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import FormControl from '@/Components/FormControl.vue'
import FormField from '@/Components/FormField.vue'
import BaseButton from '@/Components/BaseButton.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButtons from '@/Components/BaseButtons.vue'
import CardBox from '@/Components/CardBox.vue'
import Tab from '@/Components/Tab.vue'
import CoreTable from '@/Components/CoreTable.vue'
import AddEditForm from './widgets/AddEditForm.vue'
import Modal from '@/Components/Modal.vue'
import { toast } from 'vue3-toastify';
import SwalConfirm from '@/Components/SwalConfirm.vue'

const props = defineProps({
  action: {
    type: String,
    default: 'Manage',
  },
  formdata: {
    type: Object,
    default: null,
  },
  warehouses: {
    type: Array,
    default: () => [],
  },
   currentWarehouse: {
        type: [String, Number],
        default: null,
    },
  suppliers: {
    type: Array,
    default: () => [],
  },
  currentWarehouse: {
    type: [String, Number],
    default: null,
  }
})

const emit = defineEmits(['triggerTopRightButton'])
const page = usePage()
const activeTab = ref('header')
const showAddItemModal = ref(false)
const pasteInputRef = ref(null)
const isConfirmOpen = ref(false)
const itemToDelete = ref(null)
const isLoading = ref(false);


let nextSubId = 1000;
// Main form for PO data
const form = useForm({
  _token: page.props.csrf_token,
  warehouse_id: page.props.auth?.warehouse?.id,
  pono: '',
  supplier_id: null,
  supname: '',
  podate: new Date().toISOString().split('T')[0],
  potype: 'STD',
  referenceno: '',
  documentno: '',
  expecteddate: '',
  deliveryno: '',
  trucker: '',
  plateno: '',
  cvno: '',
  driver: '',
  remarks: '',
  recordsource: 'WEB',
  status: 'O',
  createdby: page.props.auth?.user?.name || '',
  total_receivedweight: 0,
  details: [],
})



const statusOptions = [
  { text: 'Open', value: 'O' },
  { text: 'Pending', value: 'P' },
  { text: 'Closed', value: 'C' },
  { text: 'Cancelled', value: 'X' },
  { text: 'Active', value: 'A' },
]

const isStatusLocked = computed(() => ['C', 'X'].includes(form.status))

  const supplierOptions = computed(() => {
    return props.suppliers.map(s => ({
      id: s.id,
      label: `${s.supcode} - ${s.supname}`
    }))
  })

  const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const asNumber = (value, fallback = 0) => {
    const n = parseFloat(value);
    return Number.isFinite(n) ? n : fallback;
};

const ensureSubRows = (item) => {
    if (!Array.isArray(item.subRows)) item.subRows = [];
    return item.subRows;
};

const getUomOptions = (row) => {
    const base = row?.isSubRow ? row?.parentItem : row;
    const options = [base?.handlingunit, base?.eachuom, base?.qtyuom].filter(
        Boolean,
    );

    return [...new Set(options)];
};

const groupSameItemAsSubLots = (items) => {
    const grouped = [];
    const byItemCode = new Map();

    items.forEach((item) => {
        const code = String(item.itemcode ?? "").trim();
        if (!code) {
            grouped.push(item);
            return;
        }

        const existing = byItemCode.get(code);
        if (!existing) {
            byItemCode.set(code, item);
            grouped.push(item);
            return;
        }

        const subRows = ensureSubRows(existing);

        subRows.push({
            id: item.id ?? `sub-${Date.now()}-${nextSubId++}`,
            qtyreceived: asNumber(item.qtyreceived, 0),
            totalweight: asNumber(item.totalweight, 0),
            parentId: existing.id,
        });

        if (Array.isArray(item.subRows) && item.subRows.length > 0) {
            item.subRows.forEach((s) => {
                subRows.push({
                    id: s.id ?? `sub-${Date.now()}-${nextSubId++}`,
                    qtyreceived: asNumber(s.qtyreceived, 0),
                    totalweight: asNumber(
                        s.totalweight ?? s.total_unitweight,
                        0,
                    ),
                    parentId: existing.id,
                });
            });
        }
    });

    return grouped;
};

const normalizeLoadedDetails = (details) => {
    const parents = [];
    const parentById = new Map();
    const pendingSubLots = [];
    const orphans = [];

    details.forEach((detail, idx) => {
        const itemMaster = detail.itemMaster ?? detail.item_master ?? null;
        const qtyreceived = asNumber(
            detail.qtyreceived ?? detail.qtyordered ?? detail.qtypo,
            0,
        );
        const computedUnitWeight = asNumber(
            detail.unitweight ?? itemMaster?.unitweight,
            0,
        );
        const totalweight = asNumber(
            detail.totalweight ?? detail.total_unitweight,
            qtyreceived * computedUnitWeight,
        );

        const item = {
            id:
                detail.id ||
                `detail-${detail.itemmaster_id}-${Date.now()}-${idx}`,
            itemmaster_id: detail.itemmaster_id,
            itemcode:
                detail.itemcode ??
                itemMaster?.itemcode ??
                itemMaster?.ItemCode ??
                "",
            description:
                detail.description ?? itemMaster?.description ?? "",
            qtyreceived,
            handlingunit:
                detail.handlingunit ?? itemMaster?.handlingunit ?? "",
            eachuom: detail.eachuom ?? itemMaster?.eachuom ?? "",
            qtyuom:
                detail.qtyuom ??
                detail.eachuom ??
                detail.handlingunit ??
                itemMaster?.handlingunit ??
                itemMaster?.eachuom ??
                "EA",
            qtyconfirmed: asNumber(detail.qtyconfirmed, 0),
            unitweight: detail.unitweight ?? computedUnitWeight,
            totalweight,
            podetail_id: detail.podetail_id ?? detail.id ?? null,
            subRows: Array.isArray(detail.subRows)
                ? detail.subRows.map((s, sIdx) => ({
                      id: s.id || `sub-${Date.now()}-${nextSubId++}-${sIdx}`,
                      qtyreceived: asNumber(s.qtyreceived, 0),
                      totalweight: asNumber(
                          s.totalweight ?? s.total_unitweight,
                          0,
                      ),
                      parentId: item.id,
                  }))
                : [],
        };

        const parentDetailId =
            detail.parent_detail_id ??
            detail.parentDetailId ??
            detail.parent_detailid;
        if (parentDetailId) {
            pendingSubLots.push({
                parentDetailId: String(parentDetailId),
                item,
            });
        } else {
            parents.push(item);
            parentById.set(String(item.id), item);
        }
    });

    pendingSubLots.forEach(({ parentDetailId, item }) => {
        const parent = parentById.get(parentDetailId);
        if (!parent) {
            orphans.push(item);
            return;
        }

        ensureSubRows(parent).push({
            id: item.id,
            qtyreceived: item.qtyreceived,
            totalweight: item.totalweight,
            parentId: parent.id,
        });

        if (Array.isArray(item.subRows) && item.subRows.length > 0) {
            item.subRows.forEach((s) =>
                ensureSubRows(parent).push({ ...s, parentId: parent.id }),
            );
        }
    });

    if (isWarehouseCold.value) {
        return groupSameItemAsSubLots([...parents, ...orphans]);
    }

    return [...parents, ...orphans];
};

// Handle quantity change
const handleQuantityChange = (row) => {
    if (!row.isSubRow) {
        const parent = form.details.find((d) => d.id === row.id);
        if (parent) {
            parent.qtyreceived = row.qtyreceived;
        }
    } else {
        // Sub row
        const subRowId = row.subRowId ?? row.id;
        if (row.parentItem) {
            // Update the actual subRow in parent
            const subRow = row.parentItem.subRows?.find(
                (s) => s.id === subRowId,
            );
            if (subRow) {
                subRow.qtyreceived = row.qtyreceived;
            }
        }
    }
    updateHeaderTotalWeight();
};

// Handle weight change
const handleWeightChange = (row) => {
    if (!row.isSubRow) {
        const parent = form.details.find((d) => d.id === row.id);
        if (parent) {
            parent.totalweight = row.totalweight;
        }
        updateHeaderTotalWeight();
    } else {
        // Update the actual subRow in parent
        if (row.parentItem) {
            const subRowId = row.subRowId ?? row.id;
            const subRow = row.parentItem.subRows?.find(
                (s) => s.id === subRowId,
            );
            if (subRow) {
                subRow.totalweight = row.totalweight;
            }
        }
        updateHeaderTotalWeight();
    }
};

// Cold Storage specific methods
const addSubRow = (parentItem) => {
    if (!parentItem.subRows) {
        parentItem.subRows = [];
    }

    const newSubRow = {
        id: `sub-${Date.now()}-${nextSubId++}`,
        qtyreceived: 1,
        totalweight: parentItem.unitweight || 1,
        parentId: parentItem.id,
    };

    parentItem.subRows.push(newSubRow);
    updateHeaderTotalWeight();
};

// Update header total weight based on all items and sub-rows
const updateHeaderTotalWeight = () => {
    if (isWarehouseCold.value && form.details && form.details.length > 0) {
        let totalWeight = 0;
        form.details.forEach((item) => {
            totalWeight += parseFloat(item.totalweight) || 0;
            if (item.subRows && item.subRows.length > 0) {
                item.subRows.forEach((sub) => {
                    totalWeight += parseFloat(sub.totalweight) || 0;
                });
            }
        });
        form.total_receivedweight = totalWeight;
    } else if (isWarehouseCold.value) {
        form.total_receivedweight = 0;
    }
};

  // Create a separate form for the bulk items API call
  const bulkItemsForm = useForm({
    warehouse_id: page.props.auth?.warehouse?.id,
    itemCodes: [],
  })

  // Item table configuration
  // Table header configuration
const itemTableHeader = computed(() => {
    const headers = [
        {
            label: "Item Code",
            fieldName: "itemcode",
            type: "slot",
            slotName: "itemcode",
        },
        {
            label: "Description",
            fieldName: "description",
            type: "slot",
            slotName: "description",
        },
        { label: "UOM", fieldName: "qtyuom", type: "slot", slotName: "uom" },
        {
            label: "Quantity",
            fieldName: "qtyreceived",
            type: "slot",
            slotName: "qtyreceived",
        },
    ];

    if (isWarehouseCold.value) {
        headers.push({
            label: "Total Weight (KG)",
            fieldName: "totalweight",
            type: "slot",
            slotName: "totalweight",
        });
    }

    headers.push({
        label: "Actions",
        fieldName: "action",
        type: "slot",
        slotName: "action",
    });

    return headers;
});

// Aggregated table header
const aggregatedTableHeader = [
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "Total Quantity (Units/Batches)", fieldName: "total_qty" },
    { label: "Total Weight (KG)", fieldName: "total_weight" },
    { label: "Unit of Weight", fieldName: "weight_uom" },
];

// Computed for total sub-lots
const totalSubLots = computed(() => {
    return form.details.reduce(
        (sum, item) => sum + (item.subRows ? item.subRows.length : 0),
        0,
    );
});

// Computed for aggregated rows
const aggregatedRows = computed(() => {
    const agg = {};
    form.details.forEach((item) => {
        if (!agg[item.itemcode]) {
            agg[item.itemcode] = {
                itemcode: item.itemcode,
                description: item.description,
                total_qty: 0,
                total_weight: 0,
                weight_uom: "KILOGRAMS",
            };
        }

        // Add parent
        agg[item.itemcode].total_qty += parseFloat(item.qtyreceived) || 0;
        agg[item.itemcode].total_weight += parseFloat(item.totalweight) || 0;

        // Add sub-rows
        if (item.subRows) {
            item.subRows.forEach((sub) => {
                agg[item.itemcode].total_qty +=
                    parseFloat(sub.qtyreceived) || 0;
                agg[item.itemcode].total_weight +=
                    parseFloat(sub.totalweight) || 0;
            });
        }
    });

    return Object.values(agg).map((row) => ({
        ...row,
        total_qty: row.total_qty.toFixed(2),
        total_weight: `${row.total_weight.toFixed(2)} kg`,
    }));
});

// Helper function to format numbers
const formatNumber = (value) => {
    if (value === undefined || value === null) return "0.00";
    return parseFloat(value).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const getFirstErrorMessage = (errors) => {
    if (!errors) return "";
    if (typeof errors === "string") return errors;
    if (Array.isArray(errors))
        return (errors.find((e) => typeof e === "string") || "") ?? "";
    if (typeof errors.message === "string" && errors.message)
        return errors.message;

    const keys = Object.keys(errors);
    for (const key of keys) {
        const val = errors[key];
        if (typeof val === "string" && val) return val;
        if (Array.isArray(val) && typeof val[0] === "string") return val[0];
    }

    return "";
};

// Handle supplier change
const handleSupplierChange = (supplierId) => {
  const selectedSupplier = props.suppliers.find(s => s.id === supplierId)
  if (selectedSupplier) {
    console.log('Selected supplier:', selectedSupplier)
    form.supname = selectedSupplier.supname
  }
}

// calculateTotal removed

// Handle adding items from modal
const handleAddItems = (items) => {
    if (!items || items.length === 0) {
        toast.warning("No items selected to add.");
        showAddItemModal.value = false;
        return;
    }

    const newParents = [];

    items.forEach((item, index) => {
        const unitweight = isWarehouseCold.value
            ? parseFloat(item.unitweight) || 0
            : 0;
        const qtyreceived = isWarehouseCold.value ? 1 : 0;
        const totalweight = qtyreceived * unitweight;
        const itemcode = item.itemcode;

        if (isWarehouseCold.value) {
            const existing = form.details.find((d) => d.itemcode === itemcode);
            if (existing) {
                ensureSubRows(existing).push({
                    id: `sub-${Date.now()}-${nextSubId++}-${index}`,
                    qtyreceived: 1,
                    totalweight: (parseFloat(existing.unitweight) || 0) * 1,
                    parentId: existing.id,
                });
                return;
            }
        }

        newParents.push({
            id: `temp-${Date.now()}-${index}-${Math.random()}`,
            itemmaster_id: item.itemmaster_id || item.id,
            itemcode: itemcode,
            description: item.description,
            qtyreceived: qtyreceived,
            eachuom: item.eachuom || "EA",
            handlingunit: item.handlingunit || "",
            qtyuom:
                item.handlingunit &&
                item.eachuom &&
                item.handlingunit !== item.eachuom
                    ? item.handlingunit
                    : item.eachuom || item.handlingunit || "EA",
            qtyconfirmed: 0,
            unitweight: unitweight,
            totalweight: totalweight,
            podetail_id: null,
            subRows: [],
        });
    });

    form.details = [...form.details, ...newParents];
    updateHeaderTotalWeight();
    toast.success(`Added ${items.length} item(s) to the receipt.`);
    showAddItemModal.value = false;
};

// Remove item from details
const removeItem = (item) => {
    itemToDelete.value = item;
    isConfirmOpen.value = true;
};

const onConfirmDelete = () => {
    if (itemToDelete.value) {
        if (itemToDelete.value.isSubRow) {
            const parent = itemToDelete.value.parentItem;
            const subRowId =
                itemToDelete.value.subRowId ?? itemToDelete.value.id;
            if (parent && Array.isArray(parent.subRows)) {
                const idx = parent.subRows.findIndex((s) => s.id === subRowId);
                if (idx > -1) {
                    parent.subRows.splice(idx, 1);
                    updateHeaderTotalWeight();
                } else {
                    toast.error("Sub-lot not found");
                }
            } else {
                const foundParent = form.details.find(
                    (d) =>
                        Array.isArray(d.subRows) &&
                        d.subRows.some((s) => s.id === subRowId),
                );
                if (foundParent) {
                    const idx = foundParent.subRows.findIndex(
                        (s) => s.id === subRowId,
                    );
                    if (idx > -1) {
                        foundParent.subRows.splice(idx, 1);
                        updateHeaderTotalWeight();
                        toast.success("Sub-lot removed");
                    } else {
                        toast.error("Sub-lot not found");
                    }
                } else {
                    toast.error("Sub-lot not found");
                }
            }
        } else {
            const index = form.details.findIndex(
                (detail) => detail.id === itemToDelete.value.id,
            );
            if (index > -1) {
                form.details.splice(index, 1);
                updateHeaderTotalWeight();
                toast.success("Item removed from receipt.");
            } else {
                toast.error("Item not found in receipt.");
            }
        }
        itemToDelete.value = null;
    }
    isConfirmOpen.value = false;
};

const onCancelDelete = () => {
    itemToDelete.value = null;
    isConfirmOpen.value = false;
};

// Watch for formdata changes to populate form
watch(
  () => props.formdata,
  (val) => {
    if (val) {
      const header = val.Header || val
      const details =
        val.Details ||
        val.poDetails ||
        val.po_details ||
        val.details ||
        []
      form.pono = header.pono ?? ''
      form.warehouse_id = header.warehouse_id ?? (props.currentWarehouse || page.props.auth?.warehouse?.id)
      form.supplier_id = header.supplier_id ?? null
      form.podate = header.podate?.split('T')[0] ?? new Date().toISOString().split('T')[0]
      form.potype = header.potype ?? 'STD'
      form.referenceno = header.referenceno ?? ''
      form.documentno = header.documentno ?? ''
      form.expecteddate = header.expecteddate?.split('T')[0] ?? ''
      form.deliveryno = header.deliveryno ?? ''
      form.trucker = header.trucker ?? ''
      form.plateno = header.plateno ?? ''
      form.cvno = header.cvno ?? ''
      form.driver = header.driver ?? ''
      form.remarks = header.remarks ?? ''
      form.status = header.status ?? 'O'
      form.total_receivedweight = header.total_receivedweight ?? 0

      if (Array.isArray(details)) {
        form.details = normalizeLoadedDetails(details)
        updateHeaderTotalWeight()
      }
    } else if (props.action === 'Add') {
      // Reset form for new record
      form.reset()
      form.warehouse_id = props.currentWarehouse || page.props.auth?.warehouse?.id
      form.podate = new Date().toISOString().split('T')[0]
      form.potype = 'STD'
      form.status = 'O'
      form.createdby = page.props.auth?.user?.name || ''
      form.total_receivedweight = 0
      form.details = []
    }
  },
  { immediate: true }
)

// Handle form submission
const handleSubmit = () => {
  if (isStatusLocked.value) {
    toast.warning('Cannot save This PO is Close!.')
    return
  }

  const isEdit = !!props.formdata?.id || (props.formdata?.Header && props.formdata.Header.id)
  const poId = isEdit ? (props.formdata.Header?.id || props.formdata.id) : null

  const isPersistedId = (value) => {
    if (value === null || value === undefined) return false
    return /^\d+$/.test(String(value))
  }

  const flattenedDetails = []
  form.details.forEach((detail) => {
    const parentPayload = {
      itemmaster_id: parseInt(detail.itemmaster_id) || 0,
      description: detail.description || "",
      qtypo: parseFloat(detail.qtyreceived) || 0,
      qtyuom: detail.qtyuom || detail.eachuom || detail.handlingunit || "EA",
      total_unitweight: parseFloat(detail.totalweight ?? detail.total_unitweight) || 0,
    }

    if (isPersistedId(detail.id)) parentPayload.id = detail.id
    flattenedDetails.push(parentPayload)

    if (Array.isArray(detail.subRows) && detail.subRows.length > 0) {
      detail.subRows.forEach((sub) => {
        const subPayload = {
          itemmaster_id: parseInt(detail.itemmaster_id) || 0,
          description: `${detail.description || ""} (split lot)`,
          qtypo: parseFloat(sub.qtyreceived) || 0,
          qtyuom: detail.qtyuom || detail.eachuom || detail.handlingunit || "EA",
          total_unitweight: parseFloat(sub.totalweight ?? sub.total_unitweight) || 0,
        }
        if (isPersistedId(sub.id)) subPayload.id = sub.id
        flattenedDetails.push(subPayload)
      })
    }
  })

  // Prepare data for submission
  const submitData = {
    warehouse_id: form.warehouse_id,
    supplier_id: form.supplier_id,
    supname: form.supname,
    pono: form.pono,
    podate: form.podate,
    potype: form.potype,
    referenceno: form.referenceno,
    documentno: form.documentno,
    expecteddate: form.expecteddate,
    deliveryno: form.deliveryno,
    trucker: form.trucker,
    plateno: form.plateno,
    cvno: form.cvno,
    driver: form.driver,
    remarks: form.remarks,
    status: form.status,
    createdby: form.createdby,
    total_receivedweight: isWarehouseCold.value ? (parseFloat(form.total_receivedweight) || 0) : 0,
    Details: flattenedDetails
  }

  if (isEdit) {
    submitData.modifiedby = page.props.auth?.user?.name || ''

    form.transform(() => submitData).put(route('wms.purchase-orders.update', poId), {
      onSuccess: () => {
        toast.success('PO updated successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: (errors) => {
        console.error('Submission errors:', errors)
        toast.error('Failed to save PO. Please check the form.')
      }
    })
  } else {
    form.transform(() => submitData).post(route('wms.purchase-orders.store'), {
      onSuccess: () => {
        toast.success('PO created successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: (errors) => {
        console.error('Submission errors:', errors)
        toast.error('Failed to save PO. Please check the form.')
      }
    })
  }
}

const onTableFocus = () => {
  // logic for table focus
}

const focusPasteInput = () => {
  if (isStatusLocked.value) {
    toast.warning('Action not allowed in current status.')
    return
  }
  if (pasteInputRef.value) {
    pasteInputRef.value.focus()
  }
}

const handlePasteDirect = (event) => {
  event.preventDefault()
  if (pasteInputRef.value) {
    pasteInputRef.value.focus()
  }
}

const handlePaste = async (event) => {
  try {
    let pastedText = event.clipboardData?.getData('text') || ''
    event.preventDefault()

    if (!pastedText.trim()) {
      toast.warning('No text pasted.')
      return
    }

    // Check if warehouse is selected
    if (!form.warehouse_id) {
      toast.warning('Please select a warehouse first.')
      return
    }

    // Parse the pasted data
    const rows = pastedText.split(/\r\n|\n|\r/).filter(row => row.trim())
    if (!rows.length) {
      toast.warning('No valid rows found in pasted text.')
      return
    }

    // Parse each row
    const parsedItems = rows.map((row) => {
      // Use tab as delimiter (most common for spreadsheet data)
      const cols = row.split(/\t/).map(col => col.trim())
      if (cols.length === 0) return null

      let itemcode = ''
      let description = ''
      let qtyordered = 1
      let qtyuom = 'EA'
      let unitcost = 0

      if (cols.length === 1) {
        // Only item code
        itemcode = cols[0]
      } else if (cols.length === 2) {
        // Item code + quantity or description
        itemcode = cols[0]
        const secondCol = cols[1]
        const parsedQty = parseFloat(secondCol)
        if (!isNaN(parsedQty)) {
          qtyordered = parsedQty
        } else {
          description = secondCol
        }
      } else if (cols.length >= 3) {
        // Item code + description + quantity + (optional) UOM + (optional) Cost
        itemcode = cols[0]
        description = cols[1]
        qtyordered = parseFloat(cols[2]) || 1
        if (cols.length >= 4) {
          qtyuom = cols[3]
        }
        if (cols.length >= 5) {
          unitcost = parseFloat(cols[4]) || 0
        }
      }

      if (!itemcode) return null

      return {
        itemcode,
        description,
        qtyordered,
        qtyuom,
        unitcost
      }
    }).filter(item => item !== null)

    if (parsedItems.length === 0) {
      toast.warning('No valid item data found in paste.')
      return
    }

    // Filter out items that already exist in form.details
    const existingItemCodes = form.details.map(detail => detail.itemcode)
    const uniqueParsedItems = parsedItems.filter(parsed =>
      !existingItemCodes.includes(parsed.itemcode)
    )

    if (uniqueParsedItems.length === 0) {
      toast.warning('All pasted items already exist in the PO.')
      return
    }

    // Get unique item codes for lookup
    const itemCodes = [...new Set(uniqueParsedItems.map(p => p.itemcode))]

    // Prepare bulk items form with current warehouse_id
    bulkItemsForm.warehouse_id = form.warehouse_id
    bulkItemsForm.itemCodes = itemCodes

    // Make the API call using Inertia's post method
    // Reuse the receipt endpoint for item lookup as it provides the necessary Item Master data
    bulkItemsForm.post('/wms/inbound/receipts/bulk-items', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (response) => {
        console.log('Bulk items response:', response.props)

        let itemsData = []
        let notFoundCodes = []

        // Try to get data from different possible response structures
        if (response.props.flash && response.props.flash.data) {
          itemsData = response.props.flash.data.items || []
          notFoundCodes = response.props.flash.data.notFoundCodes || []
        } else if (response.props.success && response.props.data) {
          itemsData = response.props.data.items || []
          notFoundCodes = response.props.data.notFoundCodes || []
        } else if (response.props.items) {
          itemsData = response.props.items
        } else if (Array.isArray(response.props)) {
          itemsData = response.props
        }

        // Create a map for quick lookup
        const itemMap = new Map()
        itemsData.forEach(item => {
          itemMap.set(item.itemcode || item.itemCode, item)
        })

        // Add new items to the form
        const currentLength = form.details.length
        const newItems = uniqueParsedItems.map((parsed, index) => {
          const itemData = itemMap.get(parsed.itemcode)

          // Skip if item not found
          if (!itemData && notFoundCodes.includes(parsed.itemcode)) {
            return null
          }

          // If not found in DB but not explicitly in notFoundCodes (e.g. strict mode), decide strategy.
          // For now, we allow adding if not explicitly rejected, or we can force it.
          // But without itemmaster_id, save will fail. So we strictly require itemData OR use 0 if allowed?
          // The controller requires exists:wm_itemmaster,id. So we need itemData.

          if (!itemData) return null

          return {
            id: `temp-${Date.now()}-${index}`,
            itemmaster_id: itemData.id,
            itemcode: parsed.itemcode,
            description: parsed.description || itemData.description || itemData.itemdesc || `Item ${parsed.itemcode}`,
            qtyordered: parsed.qtyordered,
            qtyuom: itemData.eachuom || parsed.qtyuom || 'EA',
            unitcost: parsed.unitcost || 0,
            totalcost: (parsed.qtyordered * (parsed.unitcost || 0)).toFixed(2),
          }
        }).filter(item => item !== null)

        if (newItems.length === 0) {
          if (notFoundCodes.length > 0) {
            toast.warning(`No items added. Could not find: ${notFoundCodes.join(', ')}`)
          } else {
            toast.warning('No valid items found to add.')
          }
          bulkItemsForm.reset()
          return
        }

        // Add new items to existing items
        form.details = [...form.details, ...newItems]

        // Show success message
        const skippedItems = parsedItems.length - uniqueParsedItems.length
        let message = `Successfully added ${newItems.length} item(s).`

        if (skippedItems > 0) {
          message += ` ${skippedItems} duplicate item(s) skipped.`
        }

        if (notFoundCodes.length > 0) {
          toast.warning(`${message} Could not find: ${notFoundCodes.join(', ')}`)
        } else {
          toast.success(message)
        }

        // Reset bulk items form
        bulkItemsForm.reset()
      },
      onError: (errors) => {
        console.error('Bulk items error:', errors)

        let errorMessage = 'Failed to validate items'
        if (errors.message) {
          errorMessage = errors.message
        } else if (errors.warehouse_id) {
          errorMessage = `Warehouse error: ${errors.warehouse_id.join(', ')}`
        } else if (errors.itemCodes) {
          errorMessage = `Item codes error: ${errors.itemCodes.join(', ')}`
        }

        toast.error(errorMessage)

        // Option: Add items without validation (will fail on save if ID invalid, but allows manual fix)
        const addWithoutValidation = confirm(`${errorMessage}. Add items without validation (Save may fail)?`)
        if (addWithoutValidation) {
          addItemsWithoutValidation(uniqueParsedItems)
        }
      }
    })

  } catch (error) {
    console.error('Paste processing error:', error)
    toast.error('Error processing pasted data: ' + error.message)
  }
}

// Helper function to add items without API validation
const addItemsWithoutValidation = (parsedItems) => {
  const newItems = parsedItems.map((parsed, index) => ({
    id: `temp-${Date.now()}-${index}`,
    itemmaster_id: 0, // Will likely fail validation on server
    itemcode: parsed.itemcode,
    description: parsed.description || `Item ${parsed.itemcode}`,
    qtyordered: parsed.qtyordered,
    qtyuom: parsed.qtyuom || 'EA',
    unitcost: parsed.unitcost || 0,
    totalcost: (parsed.qtyordered * (parsed.unitcost || 0)).toFixed(2),
  }))

  form.details = [...form.details, ...newItems]
  toast.success(`Added ${newItems.length} item(s) without validation.`)
}

</script>
