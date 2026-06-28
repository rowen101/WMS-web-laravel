<script setup>
import { ref, onMounted, computed } from "vue";
import { usePage, useForm, router } from "@inertiajs/vue3";
import { read, utils, writeFile } from "xlsx";
import axios from "axios";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import Modal from "@/Components/Modal.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";

const props = defineProps({
  config: {
    type: Object,
    default: () => ({}),
  },
});

const page = usePage();
const warehouseId = page.props.auth?.warehouse?.id;

const fileInput = ref(null);
const isDragging = ref(false);
const previewData = ref([]);
const columns = ref([]);
const isLoading = ref(false);
const showConfigModal = ref(false);
const columnConfig = ref([]);
const isConfirmOpen = ref(false);

const form = useForm({
  supcode: "",
  documentno: "",
  referenceno: "",
  remarks: "",
});

const requiredFields = [
  "itemcode",
  "lotnum",
  "quantity",
  "loccode",
  "quantityuom",
];

const showSupplierModal = ref(false);
const suppliers = ref([]);
const supplierSearch = ref("");
const isSuppliersLoading = ref(false);

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const fetchSuppliers = async () => {
  if (suppliers.value.length > 0) return;

  isSuppliersLoading.value = true;
  try {
    const response = await axios.get(route('wms.wm.suppliers.active'));
    suppliers.value = response.data;
  } catch (error) {
    console.error("Failed to fetch suppliers", error);
    service().error("Failed to load suppliers");
  } finally {
    isSuppliersLoading.value = false;
  }
};

const openSupplierModal = () => {
  showSupplierModal.value = true;
  fetchSuppliers();
};

const selectSupplier = (supplier) => {
  form.supcode = supplier.supcode;
  showSupplierModal.value = false;
};

const filteredSuppliers = computed(() => {
  if (!supplierSearch.value) return suppliers.value;
  const lowerSearch = supplierSearch.value.toLowerCase();
  return suppliers.value.filter(s =>
    s.supcode.toLowerCase().includes(lowerSearch) ||
    s.supname.toLowerCase().includes(lowerSearch)
  );
});

const columnHints = {
  // Add specific hints if needed
};

// Default column configuration
const getDefaultColumnConfig = () =>{
 const baseconfig = [
  { columnName: "itemcode", excelColumn: "" },
  { columnName: "lotnum", excelColumn: "" },
  { columnName: "quantity", excelColumn: "" },
  { columnName: "quantityuom", excelColumn: "" },
  { columnName: "loccode", excelColumn: "" },
];
    if(isWarehouseCold.value) {
        baseconfig.push({ columnName: "totalunitweight", excelColumn: "" });
    }
return baseconfig;
}


// Generate column options A-AZ
const generateColumnOptions = () => {
  const options = [""];
  for (let i = 0; i < 26; i++) options.push(String.fromCharCode(65 + i));
  for (let i = 0; i < 26; i++) options.push("A" + String.fromCharCode(65 + i));
  return options;
};
const columnOptions = ref(generateColumnOptions());

onMounted(() => {
  initializeConfig();
});

const initializeConfig = () => {
  const defaultConfig = getDefaultColumnConfig();
  if (props.config) {
    const apiConfigMap = new Map();
    Object.entries(props.config)
      .filter(([key]) => key !== "warehouse_id" && key !== "id" && key !== "created_at" && key !== "updated_at")
      .forEach(([columnName, excelColumn]) => {
        apiConfigMap.set(columnName, excelColumn || "");
      });

    columnConfig.value = defaultConfig.map((defaultItem) => {
      const apiValue = apiConfigMap.get(defaultItem.columnName);
      return {
        columnName: defaultItem.columnName,
        excelColumn: apiValue !== undefined ? apiValue : defaultItem.excelColumn,
      };
    });
  } else {
    columnConfig.value = defaultConfig;
  }
};

const handleDragOver = (event) => {
  event.preventDefault();
  isDragging.value = true;
};

const handleDragLeave = () => {
  isDragging.value = false;
};

const handleDrop = (event) => {
  event.preventDefault();
  isDragging.value = false;
  const files = event.dataTransfer?.files;
  if (files && files.length > 0) {
    processFile(files[0]);
  }
};

const handleFileChange = (event) => {
  const target = event.target;
  if (target.files && target.files.length > 0) {
    processFile(target.files[0]);
  }
};

const processFile = (file) => {
  const reader = new FileReader();
  reader.onload = (e) => {
    try {
      let workbook;
      let jsonData = [];
      if (file.name.endsWith(".csv")) {
        workbook = read(e.target?.result, { type: "string", raw: true, cellDates: true, dateNF: "yyyy-mm-dd" });
      } else {
        workbook = read(e.target?.result, { type: "array", cellDates: true, dateNF: "yyyy-mm-dd" });
      }

      const firstSheetName = workbook.SheetNames[0];
      const worksheet = workbook.Sheets[firstSheetName];
      const range = utils.decode_range(worksheet["!ref"] || "A1:Z1");

      columns.value = [];
      for (let C = range.s.c; C <= range.e.c; ++C) {
        columns.value.push(utils.encode_col(C));
      }

      jsonData = utils.sheet_to_json(worksheet, { header: columns.value, defval: "", raw: false });

      if (jsonData.length === 0) {
        service().error("The file is empty or could not be parsed");
        return;
      }
      previewData.value = jsonData;
      service().success(`Loaded ${jsonData.length} rows from ${file.name}`);
    } catch (error) {
      service().error(`Error processing file: ${error.message}`);
    }
  };
  if (file.name.endsWith(".csv")) reader.readAsText(file, "UTF-8");
  else reader.readAsArrayBuffer(file);
};

const triggerFileInput = () => {
  fileInput.value?.click();
};

const clearPreview = () => {
  previewData.value = [];
  columns.value = [];
  if (fileInput.value) fileInput.value.value = "";
};

const autoMapAlphabetically = () => {
  const startChar = columnConfig.value[0].excelColumn;
  if (!startChar) {
    service().error("Please select a column for the first field to start auto-mapping.");
    return;
  }

  const startIndex = columnOptions.value.indexOf(startChar);
  if (startIndex === -1) return;

  columnConfig.value.forEach((config, index) => {
    const newIndex = startIndex + index;
    if (newIndex < columnOptions.value.length) {
      config.excelColumn = columnOptions.value[newIndex];
    }
  });
  service().success("Auto-mapped columns alphabetically.");
};

const downloadTemplate = () => {
  try {
    let maxColIndex = 0;
    columnConfig.value.forEach((cfg) => {
      if (cfg.excelColumn) {
        const colIdx = utils.decode_col(cfg.excelColumn);
        if (colIdx > maxColIndex) maxColIndex = colIdx;
      }
    });

    const headerRow = new Array(maxColIndex + 1).fill("");

    columnConfig.value.forEach((cfg) => {
      if (cfg.excelColumn) {
        const colIdx = utils.decode_col(cfg.excelColumn);
        headerRow[colIdx] = cfg.columnName;
      }
    });

    const ws = utils.aoa_to_sheet([headerRow]);
    const wb = utils.book_new();
    utils.book_append_sheet(wb, ws, "Template");

    writeFile(wb, "importinventory.xlsx");
    service().success("Template downloaded successfully");
  } catch (error) {
    service().error("Error creating template: " + error.message);
  }
};

const saveColumnConfig = () => {
  const configData = columnConfig.value.reduce((acc, curr) => {
    acc[curr.columnName] = curr.excelColumn;
    return acc;
  }, {});

  const form = useForm({ ...configData, warehouseId });
  form.post(route('wms.upload.inventory.config'), {
    preserveScroll: true,
    onSuccess: () => {
      service().success("Column configuration saved successfully");
      showConfigModal.value = false;
    },
    onError: (err) => {
        service().error("Error saving configuration");
    }
  });
};

const resetColumnConfig = () => {
  isConfirmOpen.value = true;
};

const onConfirmReset = () => {
  columnConfig.value = getDefaultColumnConfig();
  isConfirmOpen.value = false;
  service().success("Configuration reset to defaults");
};

const submitImport = () => {
  if (previewData.value.length === 0) return;

  if (!form.supcode) {
    service().error("Supplier is required.");
    return;
  }

  isLoading.value = true;

  const columnMapping = {};
  columnConfig.value.forEach((config) => {
    if (config.excelColumn && columnOptions.value.includes(config.excelColumn)) {
      columnMapping[config.columnName] = config.excelColumn;
    }
  });

  const missingRequired = requiredFields.filter((field) => !columnMapping[field]);
  if (missingRequired.length > 0) {
    service().error(`Missing required mappings: ${missingRequired.join(", ")}`);
    isLoading.value = false;
    return;
  }

  // Skip the first row (header)
  const rowsToProcess = previewData.value.slice(1);
  const mappedData = [];

  for (const excelRow of rowsToProcess) {
      const apiData = { warehouse_id: warehouseId };
      for (const [fieldName, excelCol] of Object.entries(columnMapping)) {
         if (excelCol in excelRow) {
             const value = excelRow[excelCol];
             if (fieldName === 'quantity') {
                 apiData[fieldName] = Number(value) || 0;
             } else {
                 apiData[fieldName] = value;
             }
         }
      }

       // Check required in apiData
      const missingValues = requiredFields.filter(f => !apiData[f] && apiData[f] !== 0);
      if (missingValues.length > 0) {
          console.warn(`Missing values for ${missingValues.join(', ')} in row ${apiData.itemcode || 'Unknown'}`);
          continue; // Skip invalid rows locally
      }

      // Inject Global Values
      apiData.supcode = form.supcode;
      apiData.documentno = form.documentno;
      apiData.referenceno = form.referenceno;
      apiData.remarks = form.remarks;

      apiData.createdby = page.props.auth.user.userName || 'system';
      mappedData.push(apiData);
  }

  router.post(route('wms.upload.inventory.store'), {
      data: mappedData
  }, {
      onSuccess: () => {
          isLoading.value = false;
          // Check for flash error
          if (page.props.flash?.error) {
              service().error(page.props.flash.error);
          } else {
              clearPreview();
          }
      },
      onError: (errors) => {
          isLoading.value = false;
          service().error("Import failed with errors.");
          console.error(errors);
      },
      onFinish: () => isLoading.value = false
  });
};
</script>

<template>
  <WmsLayout>
    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiDatabaseImport'" title="Import Inventory" main>
        <BaseButton
          @click="showConfigModal = true"
          :icon="'mdiCog'"
          label="Configure Columns"
          color="info"
          small
        />
      </SectionTitleLineWithButton>

      <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Left Side Form -->
        <div class="lg:col-span-1 space-y-4">
           <CardBox class="p-4 bg-gray-50 dark:bg-gray-800">
              <h4 class="text-md font-bold mb-4 dark:text-gray-200">Import Details</h4>

              <FormField label="Supplier Code" required>
                <div class="flex gap-2 items-center">
                  <div class="flex-grow">
                     <FormControl v-model="form.supcode" placeholder="Enter Supplier Code" />
                  </div>
                  <BaseButton
                    @click="openSupplierModal"
                    :icon="'mdiMagnify'"
                    color="info"
                    outline
                    title="Search Supplier"
                  />
                </div>
              </FormField>

              <FormField label="Document No">
                <FormControl v-model="form.documentno" placeholder="Enter Document No" />
              </FormField>

              <FormField label="Reference No">
                <FormControl v-model="form.referenceno" placeholder="Enter Reference No" />
              </FormField>

              <FormField label="Remarks">
                <FormControl v-model="form.remarks" type="textarea" placeholder="Enter Remarks" />
              </FormField>
           </CardBox>
        </div>

        <!-- Right Side Drop Zone & Preview -->
        <div class="lg:col-span-3">
          <div class="p-4 border rounded-lg bg-white dark:bg-gray-900 shadow-sm">
            <!-- Drop Zone -->
            <div
              v-if="!previewData.length"
              class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-8 text-center cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
              :class="{ 'border-blue-500 bg-blue-50 dark:bg-blue-900/20': isDragging }"
              @dragover="handleDragOver"
              @dragleave="handleDragLeave"
              @drop="handleDrop"
              @click="triggerFileInput"
            >
              <BaseIcon :path="'mdiCloudUpload'" size="48" class="text-gray-400 dark:text-gray-500 mb-2" />
              <p class="text-gray-600 dark:text-gray-300">Drag & drop your Excel/CSV file here</p>
              <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">or click to browse</p>
              <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="handleFileChange" />
            </div>

            <!-- Preview Area -->
            <div v-else>
              <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold dark:text-gray-200">Preview ({{ previewData.length }} rows)</h3>
                <div class="flex gap-2">
                  <BaseButton
                    @click="clearPreview"
                    label="Clear"
                    color="danger"
                    small
                    outline
                  />
                  <BaseButton
                    @click="submitImport"
                    :label="isLoading ? 'Importing...' : 'Import Inventory'"
                    :disabled="isLoading"
                    :loading="isLoading"
                    color="success"
                    small
                  />
                </div>
              </div>

              <div class="overflow-x-auto max-h-[600px]">
                <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                  <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-300 sticky top-0">
                    <tr>
                      <th v-for="col in columns" :key="col" class="px-4 py-3 border-b dark:border-gray-600">{{ col }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(row, idx) in previewData.slice(0, 50)" :key="idx" class="bg-white border-b hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700">
                      <td v-for="col in columns" :key="col" class="px-4 py-3 border-b dark:border-gray-700">{{ row[col] }}</td>
                    </tr>
                    <tr v-if="previewData.length > 50">
                      <td :colspan="columns.length" class="text-center py-4 text-gray-500 dark:text-gray-400">
                        ... and {{ previewData.length - 50 }} more rows
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </CardBox>

    <!-- Config Modal -->
    <Modal :show="showConfigModal" @close="showConfigModal = false">
      <div class="p-6">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-bold dark:text-white">Column Configuration</h3>

        </div>

        <div class="max-h-[60vh] overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
          <div v-for="(cfg, idx) in columnConfig" :key="idx" class="flex items-center gap-2">
            <div class="w-1/2 text-sm font-medium dark:text-gray-300">
              {{ cfg.columnName }}
              <span v-if="requiredFields.includes(cfg.columnName)" class="text-red-500">*</span>
              <span v-if="columnHints[cfg.columnName]" class="block text-xs text-gray-500 dark:text-gray-400 font-normal mt-0.5">{{ columnHints[cfg.columnName] }}</span>
            </div>
            <div class="w-1/2">
               <select v-model="cfg.excelColumn" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                   <option v-for="opt in columnOptions" :key="opt" :value="opt">{{ opt }}</option>
               </select>
            </div>
          </div>
        </div>

        <div class="flex justify-between items-center gap-2">
          <BaseButton label="Template" icon="mdiDownload" color="danger" @click="downloadTemplate" />
          <div class="flex gap-2">
            <BaseButton label="Auto Map (A-Z)" color="success" outline @click="autoMapAlphabetically" />
            <BaseButton label="Reset to Default" color="warning" outline @click="resetColumnConfig" />
            <BaseButton label="Save" color="info" @click="saveColumnConfig" />
          </div>
        </div>
      </div>
    </Modal>

    <!-- Supplier Search Modal -->
    <Modal :show="showSupplierModal" @close="showSupplierModal = false">
      <CardBox class="flex flex-col max-h-[80vh]" has-component-layout>
        <div class="flex justify-between items-center p-4 border-b dark:border-gray-700">
          <h3 class="text-lg font-bold">Select Supplier</h3>
          <BaseButton :icon="'mdiClose'" small color="danger" outline @click="showSupplierModal = false" />
        </div>

        <div class="p-4">
           <FormControl v-model="supplierSearch" :icon="'mdiMagnify'" placeholder="Search by Code or Name..." />
        </div>

        <div class="overflow-y-auto flex-1 p-4 pt-0">
          <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-300 sticky top-0">
              <tr>
                <th class="px-4 py-2 bg-gray-50 dark:bg-gray-700">Code</th>
                <th class="px-4 py-2 bg-gray-50 dark:bg-gray-700">Name</th>
                <th class="px-4 py-2 bg-gray-50 dark:bg-gray-700 text-right">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="isSuppliersLoading">
                <td colspan="3" class="text-center py-4">Loading...</td>
              </tr>
              <tr v-else-if="filteredSuppliers.length === 0">
                <td colspan="3" class="text-center py-4">No suppliers found</td>
              </tr>
              <tr v-else v-for="supplier in filteredSuppliers" :key="supplier.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">{{ supplier.supcode }}</td>
                <td class="px-4 py-2">{{ supplier.supname }}</td>
                <td class="px-4 py-2 text-right">
                  <BaseButton
                    small
                    color="success"
                    label="Select"
                    @click="selectSupplier(supplier)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </CardBox>
    </Modal>

    <SwalConfirm
      v-model="isConfirmOpen"
      title="Reset Configuration?"
      text="Are you sure you want to reset to default column mapping?"
      confirmText="Reset"
      cancelText="Cancel"
      @confirm="onConfirmReset"
      @cancel="isConfirmOpen = false"
    />

  </WmsLayout>
</template>
