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

const requiredFields = [
  "itemcode",
  "description",
  "shortdesc",
  "type",
  "handlingunit",
  "abccode",
  "unitcost",
  "shelflife",
  "stockrestriction",
  "safestocklevel",
  "shelflifeunit",
  "salvagedays",
  "stockrestricktion",
  "lotformat",
  "lotformatdate",
  "batchfindstrategy",
  "unitqtyperbatch",
  "eachuom",
  "eachqtyperhandlingunit",
  "unitcontentqty",
  "unitvolume",
  "unitweight",
  "minreplenishmetlvl",
  "maxreplenishmentqty",
  "eachreplenishmentlvl",
  "eachhureplenishmentqty",
  "isbatchmanaged",
  "status"
];

const columnHints = {
  status: "(A = Active, I = Inactive)",
  isbatchmanaged: "(0 = No, 1 = Yes)",
  lotformatdate: "(M = Mfgdate, E = ExpDate)",
  eachuom: "(UOM for each item)",
  handlingunit: "(UOM for Handling Unit)",
  batchfindstrategy: "(FIFO/FEFO)",
  shelflifeunit: "(D = Days, M = Months)",
};

// Default column configuration
const getDefaultColumnConfig = () => [
  { columnName: "itemcode", excelColumn: "" },
  { columnName: "description", excelColumn: "" },
  { columnName: "shortdesc", excelColumn: "" },
  { columnName: "eachlocation", excelColumn: "" },
  { columnName: "type", excelColumn: "" },
  { columnName: "handlingunit", excelColumn: "" },
  { columnName: "abccode", excelColumn: "" },
  { columnName: "eachuom", excelColumn: "" },
  { columnName: "status", excelColumn: "" },
  { columnName: "lotformatdate", excelColumn: "" },
  { columnName: "eachqtyperhandlingunit", excelColumn: "" },
  { columnName: "unitcost", excelColumn: "" },
  { columnName: "batchfindstrategy", excelColumn: "" },
  { columnName: "unitqtyperbatch", excelColumn: "" },
  { columnName: "caselocation", excelColumn: "" },
  { columnName: "shelflifeunit", excelColumn: "" },
  { columnName: "shelflife", excelColumn: "" },
  { columnName: "salvagedays", excelColumn: "" },
  { columnName: "isbatchmanaged", excelColumn: "" },
  { columnName: "stockrestriction", excelColumn: "" },
  { columnName: "handlingunitbarcode", excelColumn: "" },
  { columnName: "eachreplenishmentlvl", excelColumn: "" },
  { columnName: "unitvolume", excelColumn: "" },
  { columnName: "unitcontentqty", excelColumn: "" },
  { columnName: "unitcontentuom", excelColumn: "" },
  { columnName: "unitweight", excelColumn: "" },
  { columnName: "minreplenishmentlvl", excelColumn: "" },
  { columnName: "maxreplenishmentqty", excelColumn: "" },
  { columnName: "safestocklevel", excelColumn: "" },
  { columnName: "referencecode", excelColumn: "" },
  { columnName: "eachbarcode", excelColumn: "" },
  { columnName: "eachhureplenishmentqty", excelColumn: "" },
  { columnName: "lotformat", excelColumn: "" },
];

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

const saveColumnConfig = () => {
  const configData = columnConfig.value.reduce((acc, curr) => {
    acc[curr.columnName] = curr.excelColumn;
    return acc;
  }, {});

  // Using axios/api via inertia form or direct axios?
  // Since we want to stay on page, let's use axios or router.post with preserveState
  // But wait, we can use useForm.
  const form = useForm({ ...configData, warehouseId });
  form.post(route('wms.upload.item-master.config'), {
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

    writeFile(wb, "importitemmaster.xlsx");
    service().success("Template downloaded successfully");
  } catch (error) {
    service().error("Error creating template: " + error.message);
  }
};

const submitImport = () => {
  if (previewData.value.length === 0) return;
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
             // Basic transformation logic from original
             if (['unitcost','safestocklevel','shelflife','salvagedays','unitqtyperbatch','eachqtyperhandlingunit','unitcontentqty','unitvolume','unitweight','minreplenishmentlvl','maxreplenishmentqty','eachreplenishmentlvl','eachhureplenishmentqty'].includes(fieldName)) {
                 apiData[fieldName] = Number(value) || 0;
             } else if (fieldName === 'isbatchmanaged') {
                 apiData[fieldName] = Number(value);
             } else if (fieldName === 'stockrestriction') {
                 apiData[fieldName] = value || 'N';
             } else if (fieldName === 'status') {
                 apiData[fieldName] = value || 'A';
             } else {
                 apiData[fieldName] = value;
             }
         }
      }

      // Defaults
      if (!apiData.status) apiData.status = 'A';
      if (!apiData.stockrestriction) apiData.stockrestriction = 'N';

      // Check required in apiData
      const missingValues = requiredFields.filter(f => !apiData[f] && apiData[f] !== 0);
      if (missingValues.length > 0) {
          console.warn(`Missing values for ${missingValues.join(', ')} in row ${apiData.itemcode || 'Unknown'}`);
          continue; // Skip invalid rows locally
      }

      apiData.createdby = page.props.auth.user.userName || 'system';
      mappedData.push(apiData);
  }

  router.post(route('wms.upload.item-master.store'), {
      data: mappedData
  }, {
      onSuccess: () => {
          isLoading.value = false;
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
      <SectionTitleLineWithButton :icon="'mdiDatabaseImport'" title="Import Item Master" main>
        <BaseButton
          @click="showConfigModal = true"
          :icon="'mdiCog'"
          label="Configure Columns"
          color="info"
          small
        />
      </SectionTitleLineWithButton>

      <div class="p-4">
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
                :label="isLoading ? 'Importing...' : 'Import Items'"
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
