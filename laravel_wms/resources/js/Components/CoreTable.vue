<script setup>
import { computed, nextTick, provide, ref, watch } from "vue";
import { core } from "@/core";
import SortLink from "@/Components/SortLink.vue";
import TableCheckboxCell from "@/Components/TableCheckboxCell.vue";
import BaseLevel from "@/Components/BaseLevel.vue";
import BaseButtons from "@/Components/BaseButtons.vue";
import BaseButton from "@/Components/BaseButton.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import FormControl from "@/Components/FormControl.vue";
import { mdiFilterMultipleOutline } from "@mdi/js";
import FormFieldHorizontal from "@/Components/FormFieldHorizontal.vue";
import Modal from "@/Components/Modal.vue";
import CorePaginate from "./CorePaginate.vue";

const props = defineProps({
  tableName: {
    type: String,
    default: ""
  },
  tableHeader: {
    type: Array,
    default: () => []
  },
  tableRows: {
    type: Array,
    default: () => []
  },
  isDownloadable: {
    type: Boolean,
    default: false
  },
  sortDefaultDir: {
    type: String,
    default: "asc"
  },
  rowsPerPage: {
    type: Number,
    default: 10
  },
  sortDefaultColumn: {
    type: String,
    default: ""
  },
  isPaginated: {
    type: Boolean,
    default: false
  },
  isShowRowCheckbox: {
    type: Boolean,
    default: false
  },
  isRowFocusSelect: {
    type: Boolean,
    default: false
  },
  searchableFields: {
    type: String,
    default: ""
  },
  tableClass: {
    type: String,
    default: ""
  },
  rowsToDisplayOnOpen: {
    type: Number,
    default: null
  },
  rowFocusSelectIdentifier: {
    type: String,
    default: ""
  },
  filterFieldStatusLabel: {
    type: String,
    default: ""
  },
  filterFieldStatusField: {
    type: String,
    default: ""
  },
  showWhenVisible: {
    type: Boolean,
    default: false
  },
  showTotal: {
    type: Boolean,
    default: true
  },
  showPageInfo: {
    type: Boolean,
    default: true
  },
  showDownloadCsv: {
    type: Boolean,
    default: true
  },
  loading: {
    type: Boolean,
    default: false
  },
  showTotalRow: {
    type: Boolean,
    default: false
  },
  totalColumns: {
    type: Array,
    default: () => []
  },
  totalRowLabel: {
    type: String,
    default: "Total"
  },
  contextMenuItems: {
    type: Array,
    default: () => []
  },
  showFilterModal: {
    type: Boolean,
    default: false
  },
  filterColumns: {
    type: Array,
    default: null
  },
  filterModalMaxWidth: {
    type: String,
    default: "lg"
  },
  hasSubRows: {
    type: Boolean,
    default: false
  },
  subRowField: {
    type: String,
    default: "subRows"
  },
  isExpanded: {
    type: Boolean,
    default: false
  }
});

const tableHeader = ref(Array.isArray(props.tableHeader) ? [...props.tableHeader] : []);
watch(
  () => props.tableHeader,
  (newHeader) => {
    tableHeader.value = Array.isArray(newHeader) ? [...newHeader] : [];
  },
  { deep: true }
);

const headerDragFromIndex = ref(null);
const headerDragOverIndex = ref(null);
const isHeaderDragging = ref(false);

function onHeaderDragStart(event, colindex) {
  headerDragFromIndex.value = colindex;
  headerDragOverIndex.value = colindex;
  isHeaderDragging.value = true;
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", String(colindex));
  }
}

function onHeaderDragOver(event, colindex) {
  if (!isHeaderDragging.value) return;
  event.preventDefault();
  headerDragOverIndex.value = colindex;
  if (event?.dataTransfer) {
    event.dataTransfer.dropEffect = "move";
  }
}

function onHeaderDrop(event, colindex) {
  if (!isHeaderDragging.value) return;
  event.preventDefault();
  const from = headerDragFromIndex.value;
  const to = colindex;
  if (from === null || to === null || from === to) {
    onHeaderDragEnd();
    return;
  }

  const updated = [...tableHeader.value];
  const [moved] = updated.splice(from, 1);
  updated.splice(to, 0, moved);
  tableHeader.value = updated;
  onHeaderDragEnd();
}

function onHeaderDragEnd() {
  headerDragFromIndex.value = null;
  headerDragOverIndex.value = null;
  isHeaderDragging.value = false;
}

function getHeaderDragClass(colindex) {
  return {
    "core-table-header-draggable": true,
    "core-table-header-dragging": isHeaderDragging.value && headerDragFromIndex.value === colindex,
    "core-table-header-drop-target":
      isHeaderDragging.value &&
      headerDragFromIndex.value !== null &&
      headerDragFromIndex.value !== colindex &&
      headerDragOverIndex.value === colindex
  };
}

const searchedText = ref("");
const currentPage = ref(0);
const perPage = ref(props.rowsPerPage || 10);
const tableRowsToDisplay = ref(props.tableRows);
let currentDir = ref(props.sortDefaultDir || "asc");
let currentSort = ref(props.sortDefaultColumn);
let isPaginated = ref(props.isPaginated || false);
let pageSize = ref(props.rowsPerPage || 10);
const expandedRows = ref(new Set());

const skeletonRowCount = computed(() => {
  const n = Number(perPage.value || props.rowsPerPage || 5);
  if (!Number.isFinite(n) || n <= 0) return 5;
  return Math.floor(n);
});

watch(
  () => [props.tableRows, props.isExpanded],
  ([newRows, isExpanded]) => {
    if (isExpanded && Array.isArray(newRows)) {
      newRows.forEach(row => {
        if (row.id) expandedRows.value.add(row.id);
      });
    }
  },
  { immediate: true }
);

const isFilterModalOpen = ref(false);
const filterMode = ref("criteria");
const filterColumn = ref("");
const filterFrom = ref("");
const filterTo = ref("");

const filterableColumns = computed(() => {
  const explicit = Array.isArray(props.filterColumns) ? props.filterColumns : null;
  const allowed = explicit ? new Set(explicit) : null;

  return (tableHeader.value ?? [])
    .filter((h) => {
      if (!h?.fieldName) return false;
      if (h.type === "index" || h.type === "slot") return false;
      if (h.label === "#") return false;
      if (allowed && !allowed.has(h.fieldName)) return false;
      return true;
    })
    .map((h) => ({
      id: h.fieldName,
      label: h.label ?? h.fieldName
    }));
});

watch(
  () => filterableColumns.value,
  (cols) => {
    if (!filterColumn.value && cols && cols.length > 0) {
      filterColumn.value = cols[0].id;
    }
  },
  { immediate: true }
);

const showTotal = computed(() => props.showTotal ?? true);
const showPageInfo = computed(() => props.showPageInfo ?? true);
const showDownloadCsv = computed(() => props.showDownloadCsv ?? true);

const isExportCsvModalOpen = ref(false);
const exportableCsvColumns = computed(() => {
  return (tableHeader.value ?? []).filter((h) => {
    if (!h?.fieldName) return false;
    if (h.type === "index" || h.type === "slot") return false;
    if (h.label === "#") return false;
    return true;
  });
});

const selectedCsvColumnFieldNames = ref([]);
const isAllCsvColumnsSelected = computed(() => {
  return (
    exportableCsvColumns.value.length > 0 &&
    selectedCsvColumnFieldNames.value.length === exportableCsvColumns.value.length
  );
});

const isExportProgressModalOpen = ref(false);
const isExportingCsv = ref(false);
const exportProgressPercent = ref(0);
const exportProgressCurrent = ref(0);
const exportProgressTotal = ref(0);

watch(
  () => exportableCsvColumns.value,
  (cols) => {
    const available = (cols ?? []).map((c) => c.fieldName);
    if (selectedCsvColumnFieldNames.value.length === 0) {
      selectedCsvColumnFieldNames.value = [...available];
      return;
    }

    selectedCsvColumnFieldNames.value = selectedCsvColumnFieldNames.value.filter((f) =>
      available.includes(f)
    );

    if (selectedCsvColumnFieldNames.value.length === 0) {
      selectedCsvColumnFieldNames.value = [...available];
    }
  },
  { immediate: true, deep: true }
);

const currentPageText = computed(() => currentPage.value + 1);
const rowsOnOpen = ref(
  props.rowsToDisplayOnOpen ?? (props.isPaginated ? perPage.value : tableRowsToDisplay.value.length)
);
const numberOfPages = computed(() => Math.ceil(tableRowsToDisplay.value.length / perPage.value));

const flattenedRows = computed(() => {
  if (!props.hasSubRows) {
    return rowsInPage.value;
  }

  const flattened = [];
  for (const row of rowsInPage.value) {
    flattened.push({ ...row, isSubRow: false, level: 0 });

    if (expandedRows.value.has(row.id) && row[props.subRowField] && row[props.subRowField].length) {
      row[props.subRowField].forEach(subRow => {
        flattened.push({
          ...subRow,
          isSubRow: true,
          level: 1,
          parentId: row.id,
          parentItem: row
        });
      });
    }
  }
  return flattened;
});

const rowsInPage = computed(() => {
  if(props.showWhenVisible){
    return props.tableRows;
  } else {
    if (isPaginated.value && !props.rowsToDisplayOnOpen) return paginate(tableRowsToDisplay.value);
    return displayRowsByLimit();
  }
});

function displayRowsByLimit() {
  if (props.sortDefaultColumn && props.sortDefaultDir) {
    tableRowsToDisplay.value.sort((a, b) => {
      let modifier = 1;
      if (props.sortDefaultDir.toLowerCase() === "desc") {
        modifier = -1;
      }
      if (a[props.sortDefaultColumn] < b[props.sortDefaultColumn]) {
        return -1 * modifier;
      }
      if (a[props.sortDefaultColumn] > b[props.sortDefaultColumn]) {
        return modifier;
      }
      return 0;
    });
  }
  return tableRowsToDisplay.value.slice(0, rowsOnOpen.value);
}

function paginate(data) {
  return data
    ? data.slice(perPage.value * currentPage.value, perPage.value * (currentPage.value + 1))
    : [];
}

const paginateClick = (p) => {
  currentPage.value = p;
};

provide("getCurrentSort", getCurrentSort);
provide("getSortIcon", getSortIcon);
provide("sortBy", sortBy);

function getCurrentSort() {
  return currentSort.value;
}

function getSortIcon() {
  if (currentDir.value === "asc") {
    return "<small class='text-gray-400'> ▲</small>";
  } else {
    return "<small class='text-gray-400'> ▼</small>";
  }
}

function sortBy(s) {
  if (s === currentSort.value) {
    currentDir.value = currentDir.value === "asc" ? "desc" : "asc";
  }
  currentSort.value = s;

  tableRowsToDisplay.value.sort((a, b) => {
    let modifier = 1;
    if (currentDir.value === "desc") {
      modifier = -1;
    }
    if (a[s] < b[s]) {
      return -1 * modifier;
    }
    if (a[s] > b[s]) {
      return modifier;
    }
    return 0;
  });
}

function openCsvExportModal() {
  if (exportableCsvColumns.value.length === 0) {
    downloadCSVData();
    return;
  }
  isExportCsvModalOpen.value = true;
}

function closeCsvExportModal() {
  isExportCsvModalOpen.value = false;
}

function toggleAllCsvColumns() {
  if (isAllCsvColumnsSelected.value) {
    selectedCsvColumnFieldNames.value = [];
    return;
  }
  selectedCsvColumnFieldNames.value = exportableCsvColumns.value.map((c) => c.fieldName);
}

function openExportProgressModal() {
  exportProgressPercent.value = 0;
  exportProgressCurrent.value = 0;
  exportProgressTotal.value = tableRowsToDisplay.value?.length ?? 0;
  isExportProgressModalOpen.value = true;
}

function closeExportProgressModal() {
  if (isExportingCsv.value) return;
  isExportProgressModalOpen.value = false;
}

function csvEscape(value) {
  if (value === null || value === undefined) return "";
  const s = String(value);
  const mustQuote = /[",\r\n]/.test(s) || /^\s|\s$/.test(s);
  const escaped = s.replace(/"/g, '""');
  return mustQuote ? `"${escaped}"` : escaped;
}

async function exportCsvWithProgress(columnsToExport) {
  isExportingCsv.value = true;
  openExportProgressModal();
  await nextTick();

  try {
    const rows = tableRowsToDisplay.value ?? [];
    exportProgressTotal.value = rows.length;

    const parts = [];
    parts.push(columnsToExport.map((c) => csvEscape(c.label ?? "")).join(",") + "\n");

    const chunkSize = 1000;
    let chunkLines = [];

    for (let i = 0; i < rows.length; i++) {
      const row = rows[i];
      const line = columnsToExport
        .map((c) => csvEscape(getRowFieldValue(row, c.fieldName)))
        .join(",");
      chunkLines.push(line);

      const processed = i + 1;
      exportProgressCurrent.value = processed;
      exportProgressPercent.value = rows.length > 0 ? Math.round((processed / rows.length) * 100) : 100;

      const isChunkEnd = processed % chunkSize === 0;
      const isLast = processed === rows.length;

      if (isChunkEnd || isLast) {
        parts.push(chunkLines.join("\n") + "\n");
        chunkLines = [];
        await nextTick();
        await new Promise((r) => setTimeout(r, 0));
      }
    }

    const blob = new Blob(parts, { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.target = "_blank";
    anchor.download = (props.tableName ? props.tableName : document.title) + ".csv";
    anchor.click();
    URL.revokeObjectURL(url);
  } finally {
    isExportingCsv.value = false;
    isExportProgressModalOpen.value = false;
  }
}

async function confirmCsvExport() {
  const selectedColumns = exportableCsvColumns.value.filter((c) =>
    selectedCsvColumnFieldNames.value.includes(c.fieldName)
  );
  if (selectedColumns.length === 0) return;
  closeCsvExportModal();
  await exportCsvWithProgress(selectedColumns);
}

function downloadCSVData(selectedColumns = null) {
  let csv = "";
  let rowIndex = 0;
  let row = [];
  let headIndex = 0;
  let fieldData = "";

  const columnsToExport =
    Array.isArray(selectedColumns) && selectedColumns.length > 0 ? selectedColumns : tableHeader.value;

  columnsToExport.forEach(function () {
    row.push(columnsToExport[headIndex].label);
    headIndex++;
  });

  csv += row.join(",");
  csv += "\n";

  for (let i = 0; i < tableRowsToDisplay.value.length; i++) {
    row = [];
    headIndex = 0;
    for (let j = 0; j < columnsToExport.length; j++) {
      fieldData = getRowFieldValue(
        tableRowsToDisplay.value[i],
        columnsToExport[j].fieldName
      ).toString();
      fieldData = fieldData.replace(/,/g, " ");
      row.push(fieldData);
      headIndex++;
    }
    csv += row.join(",");
    csv += "\n";
  }

  const anchor = document.createElement("a");
  anchor.href = "data:text/csv;charset=utf-8," + encodeURIComponent(csv);
  anchor.target = "_blank";
  anchor.download = (props.tableName ? props.tableName : document.title) + ".csv";
  anchor.click();
}

function getRowFieldValue(row, fieldName, extraText = "") {
  let value = "";
  if (fieldName) {
    const childFieldArray = fieldName.split(".");
    if (childFieldArray.length > 1) {
      if (row[childFieldArray[0]])
        value = row[childFieldArray[0]][childFieldArray[1]];
    } else {
      value = row[fieldName];
    }
    return value || parseInt(value) === 0 ? value + extraText : "";
  }
  return extraText;
}

function getColumnRowStyle(field) {
  if (field.hasOwnProperty("columnRowStyle")) {
    return field.columnRowStyle;
  }
}

function getColumnRowClass(field) {
  if (field.hasOwnProperty("columnRowClass")) {
    return field.columnRowClass;
  }
}

function getColumnRowValueClass(field) {
  if (field.hasOwnProperty("columnRowValueClass")) {
    return field.columnRowValueClass;
  }
}

function getColumnHeadStyle(field) {
  if (field.hasOwnProperty("columnHeadStyle")) {
    return field.columnHeadStyle;
  }
}

function getColumnHeadClass(field) {
  if (field.hasOwnProperty("columnHeadClass")) {
    return field.columnHeadClass;
  }
}

function doSearch() {
  const searchableFields = props.searchableFields?.split(",") ?? [];

  const checkIfSearchableFieldsInRow = (row) => {
    if (!(searchedText.value && searchedText.value.trim().length !== 0 && searchableFields.length > 0)) return true;

    let found = false;
    for (let i = 0; i < searchableFields.length; i++) {
      let splitfields = searchableFields[i].split(".");

      if (!row.hasOwnProperty(splitfields[0])) continue;
      if (splitfields.length > 1 && !row[splitfields[0]].hasOwnProperty(splitfields[1])) continue;

      found = ((splitfields.length > 1 ? row[splitfields[0]][splitfields[1]] : row[searchableFields[i]]) ?? "")
        .toString()
        .toLowerCase()
        .includes(searchedText.value.toLowerCase());
      if (found) return found;
    }
    return found;
  };

  const applyAdvancedFilter = (row) => {
    if (!props.showFilterModal) return true;
    if (filterMode.value !== "criteria") return true;
    const col = String(filterColumn.value || "").trim();
    if (!col) return true;

    const from = String(filterFrom.value || "").trim();
    const to = String(filterTo.value || "").trim();
    if (!from && !to) return true;

    const rawValue = getRowFieldValue(row, col);
    if (rawValue === null || rawValue === undefined) return false;

    if (from && !to) {
      return String(rawValue).toLowerCase().includes(from.toLowerCase());
    }

    const colDef = tableHeader.value.find((h) => h.fieldName === col);
    const isDateType = colDef?.type === "date" || colDef?.type === "datetime";

    if (isDateType) {
      let dateStr = rawValue;
      if (typeof dateStr === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
         dateStr = dateStr.replace(/-/g, '/');
      }

      const dValue = new Date(dateStr);
      const dFrom = new Date(from);
      const dTo = new Date(to);

      if (!isNaN(dValue.getTime()) && !isNaN(dFrom.getTime()) && !isNaN(dTo.getTime())) {
        dValue.setHours(0, 0, 0, 0);
        dFrom.setHours(0, 0, 0, 0);
        dTo.setHours(0, 0, 0, 0);
        return dValue.getTime() >= dFrom.getTime() && dValue.getTime() <= dTo.getTime();
      }
    }

    const numValue = Number(rawValue);
    const numFrom = Number(from);
    const numTo = Number(to);
    if (!isNaN(numValue) && !isNaN(numFrom) && !isNaN(numTo)) {
      return numValue >= numFrom && numValue <= numTo;
    }

    if (!isDateType) {
      const dateValue = Date.parse(rawValue);
      const dateFrom = Date.parse(from);
      const dateTo = Date.parse(to);
      if (!isNaN(dateValue) && !isNaN(dateFrom) && !isNaN(dateTo)) {
        return dateValue >= dateFrom && dateValue <= dateTo;
      }
    }

    const sValue = String(rawValue).toLowerCase();
    const sFrom = from.toLowerCase();
    const sTo = to.toLowerCase();
    if (sFrom && sTo) {
      return sValue >= sFrom && sValue <= sTo;
    }
    return true;
  };

  tableRowsToDisplay.value = props.tableRows.filter((row) => checkIfSearchableFieldsInRow(row) && applyAdvancedFilter(row));
  currentPage.value = 0;
}

function openFilterModal() {
  if (!props.showFilterModal) return;
  isFilterModalOpen.value = true;
}

function closeFilterModal() {
  isFilterModalOpen.value = false;
}

function applyFilterModal() {
  if (filterMode.value === "all") {
    filterFrom.value = "";
    filterTo.value = "";
  }
  doSearch();
  closeFilterModal();
}

function showAllRecords() {
  rowsOnOpen.value = tableRowsToDisplay.value.length;
  isPaginated.value = false;
}

function toggleExpand(row) {
  if (expandedRows.value.has(row.id)) {
    expandedRows.value.delete(row.id);
  } else {
    expandedRows.value.add(row.id);
  }
}

const emit = defineEmits(["openLink", "htmlClick", "rowClick", "checkRows", "row-contextmenu"]);

function openLink(link) {
  emit("openLink", link);
}

const htmlClick = (event) => {
  emit("htmlClick", (event.target));
};

const rowClick = (rowFocusSelectIdentifier) => {
  emit("rowClick", rowFocusSelectIdentifier);
}

const handleRightClick = (event, row) => {
    emit("row-contextmenu", event, row);
};

const checkedRows = ref([]);

const checkIfSelected = (row) => {
  let selected = false;
  for (var i = 0; i < checkedRows.value.length; i++) {
    if (checkedRows.value[i] === row) {
      selected = true;
      break;
    }
  }
  return selected;
};

const removeChecked = (arr, cb) => {
  const newArr = [];

  arr.forEach((row) => {
    if (!cb(row)) {
      newArr.push(row);
    }
  });
  return newArr;
};

const checked = (isChecked, checkedRow) => {
  if (checkedRow === "all") {
    checkedRows.value = toggleSelectAll(isChecked);
  } else {
    if (isChecked) {
      checkedRows.value.push(checkedRow);
    } else {
      checkedRows.value = removeChecked(checkedRows.value, (row) => row === checkedRow);
    }
  }
  emit("checkRows", checkedRows.value);
};

function toggleSelectAll(check) {
  const newArr = [];
  if (check) {
    tableRowsToDisplay.value.forEach(function (row) {
      newArr.push(row);
    });
  }
  const checkboxes = document.querySelectorAll('input[type^="checkbox"]');
  for (const checkbox of Array.from(checkboxes)) {
    checkbox.checked = check;
  }
  return newArr;
}

const calculateTotals = () => {
  if (!props.showTotalRow || props.totalColumns.length === 0) return {};

  const totals = {};

  props.totalColumns.forEach(fieldName => {
    totals[fieldName] = tableRowsToDisplay.value.reduce((sum, row) => {
      const value = getRowFieldValue(row, fieldName);
      const numValue = parseFloat(value);
      return sum + (isNaN(numValue) ? 0 : numValue);
    }, 0);
  });

  return totals;
};

const totals = computed(() => calculateTotals());

const shouldShowTotal = (fieldName) => {
  return props.showTotalRow && props.totalColumns.includes(fieldName);
};

const formatNumber = (num) => {
  if (isNaN(num)) return num;
  return num.toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

watch(() => props.tableRows, () => {
  doSearch()
}, { deep: true });

const getRowClass = (row) => {
  if (row.isSubRow) {
    return 'sub-row';
  }
  if (props.hasSubRows && row[props.subRowField] && row[props.subRowField].length) {
    return 'has-subrows';
  }
  return '';
};

const getCellClass = (row, field) => {
  if (row.isSubRow && field.fieldName === 'itemcode') {
    return 'pl-8';
  }
  return '';
};
</script>

<template>
  <div class="flex items-center justify-between">
    <FormFieldHorizontal class="print:hidden ml-2" v-if="searchableFields">
      <FormControl class="w-64" v-model="searchedText" :icon="mdiFilterMultipleOutline" @change="doSearch"
        placeholder="Search keyword.. " />
    </FormFieldHorizontal>
    <div class="mt-6 flex justify-end">
      <BaseButton
        v-if="showFilterModal && filterableColumns.length > 0"
        :icon="mdiFilterMultipleOutline"
        color="lightDark"
        small
        @click="openFilterModal"
      />
      <slot name="table-action" />
    </div>
  </div>

  <Modal :show="isFilterModalOpen" :max-width="filterModalMaxWidth" @close="closeFilterModal">
    <div class="p-5">
      <div class="text-lg font-semibold text-gray-900 dark:text-slate-100">
        Find Record
      </div>

      <div class="mt-4 grid grid-cols-1 gap-4">
        <div class="flex items-center justify-between gap-4 border rounded p-3 dark:border-slate-700">
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
              <input
                type="radio"
                name="filterMode"
                value="criteria"
                v-model="filterMode"
              />
              <span class="text-sm text-gray-700 dark:text-slate-200">Criteria</span>
            </div>
            <div class="flex items-center gap-2">
              <input
                type="radio"
                name="filterMode"
                value="all"
                v-model="filterMode"
              />
              <span class="text-sm text-gray-700 dark:text-slate-200">All</span>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <span class="text-sm text-gray-700 dark:text-slate-200">Filter Column</span>
            <div class="w-56">
              <FormControl
                v-model="filterColumn"
                type="select"
                :options="filterableColumns"
                :disabled="filterMode !== 'criteria'"
              />
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-3">
          <div class="grid grid-cols-12 items-center gap-3">
            <div class="col-span-2 text-sm text-gray-700 dark:text-slate-200">From:</div>
            <div class="col-span-10">
              <FormControl v-model="filterFrom" :disabled="filterMode !== 'criteria'" />
            </div>
          </div>
          <div class="grid grid-cols-12 items-center gap-3">
            <div class="col-span-2 text-sm text-gray-700 dark:text-slate-200">To:</div>
            <div class="col-span-10">
              <FormControl v-model="filterTo" :disabled="filterMode !== 'criteria'" />
            </div>
          </div>
        </div>

        <div class="mt-2 flex justify-end gap-2">
          <BaseButton label="OK" color="info" small @click="applyFilterModal" />
          <BaseButton label="Cancel" color="contrast" small @click="closeFilterModal" />
        </div>
      </div>
    </div>
  </Modal>

  <Modal :show="isExportCsvModalOpen" :max-width="filterModalMaxWidth" @close="closeCsvExportModal">
    <div class="p-5">
      <div class="text-lg font-semibold text-gray-900 dark:text-slate-100">
        Download CSV Selected Columns
      </div>

      <div class="mt-4">
        <div class="flex items-center gap-3 border rounded p-3 dark:border-slate-700">
          <input type="checkbox" :checked="isAllCsvColumnsSelected" @change="toggleAllCsvColumns" />
          <span class="text-sm text-gray-700 dark:text-slate-200">Select or Unselect All Columns</span>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <label
            v-for="col in exportableCsvColumns"
            :key="col.fieldName"
            class="flex items-center gap-2"
          >
            <input type="checkbox" v-model="selectedCsvColumnFieldNames" :value="col.fieldName" />
            <span class="text-sm text-gray-700 dark:text-slate-200">{{ col.label }}</span>
          </label>
        </div>

        <div class="mt-6 flex justify-end gap-2">
          <BaseButton label="Cancel" color="contrast" small @click="closeCsvExportModal" />
          <BaseButton
            label="Finish"
            color="info"
            small
            :disabled="selectedCsvColumnFieldNames.length === 0"
            @click="confirmCsvExport"
          />
        </div>
      </div>
    </div>
  </Modal>

  <Modal :show="isExportProgressModalOpen" :max-width="filterModalMaxWidth" @close="closeExportProgressModal">
    <div class="p-6">
      <div class="text-lg font-semibold text-gray-900 dark:text-slate-100">
        Export in progress
      </div>

      <div class="mt-4 flex items-center gap-3">
        <div class="text-sm text-gray-700 dark:text-slate-200">
          {{ exportProgressPercent }}% completed
        </div>
      </div>

      <div class="mt-3 w-full h-3 bg-gray-200 dark:bg-slate-700 rounded">
        <div
          class="h-3 bg-green-600 rounded"
          :style="{ width: `${exportProgressPercent}%` }"
        ></div>
      </div>

      <div class="mt-4 text-sm text-gray-700 dark:text-slate-200">
        Extracting Record # {{ exportProgressCurrent.toLocaleString() }} of {{ exportProgressTotal.toLocaleString() }}
      </div>
      <div class="mt-2 text-sm text-gray-500 dark:text-slate-400">
        Generating CSV, please wait...
      </div>
    </div>
  </Modal>

  <div class="scrollable-table-container" :class="{ 'core-table-dragging': isHeaderDragging }">
    <table :id="tableName" :class="tableClass">
      <thead class="sticky top-0 bg-white dark:bg-slate-900 z-10 border-b border-gray-200 dark:border-slate-700">
        <tr>
          <TableCheckboxCell v-if="isShowRowCheckbox" :is-checked="tableRowsToDisplay.length > 0 && tableRowsToDisplay.every((row) => checkedRows.includes(row))"
            @checked="checked($event, 'all')" />
          <th
            v-for="(field, colindex) in tableHeader"
            :key="colindex"
            :style="getColumnHeadStyle(field)"
            class="whitespace-nowrap"
            :class="getHeaderDragClass(colindex)"
            draggable="true"
            @dragstart="onHeaderDragStart($event, colindex)"
            @dragover="onHeaderDragOver($event, colindex)"
            @drop="onHeaderDrop($event, colindex)"
            @dragend="onHeaderDragEnd"
          >
            <SortLink :name="field.fieldName" :class="getColumnHeadClass(field)">{{ field.label }}</SortLink>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="loading" v-for="i in skeletonRowCount" :key="`skeleton-${i}`" class="animate-pulse">
          <td v-if="isShowRowCheckbox">
            <div class="h-4 w-4 rounded"></div>
          </td>
          <td v-for="(field, index) in tableHeader" :key="index" class="py-4 px-6">
            <div class="h-4 rounded w-3/4"></div>
          </td>
        </tr>
        <tr v-else-if="flattenedRows.length === 0">
          <td :colspan="tableHeader.length + (isShowRowCheckbox ? 1 : 0)" class="text-center py-8">
            <slot name="empty">
              <div class="text-gray-500">
                <div class="flex flex-col items-center gap-3">
                  <BaseIcon :path="'mdiDatabase'" class="opacity-60" w="w-12" h="h-12" :size="48" />
                  <span class="text-base">No records found.</span>
                </div>
              </div>
            </slot>
          </td>
        </tr>
        <tr v-else v-for="(row, rowIndex) in flattenedRows"
            :key="row.id"
            :class="[
              isRowFocusSelect ? 'cursor-pointer' : '',
              getRowClass(row),
              row.isSubRow ? 'sub-row' : '',
              !row.isSubRow && row[subRowField] && row[subRowField].length ? 'has-subrows' : '',
              $slots['row-class'] ? $slots['row-class']({ slotProp: row }) : ''
            ]"
            @click="isRowFocusSelect ? rowClick(row[rowFocusSelectIdentifier]) : ''"
            @contextmenu.prevent="handleRightClick($event, row)">
          <TableCheckboxCell v-if="isShowRowCheckbox && !row.isSubRow" :is-checked="checkIfSelected(row)"
            @checked="checked($event, row)" />
          <td v-if="isShowRowCheckbox && row.isSubRow"></td>

          <td v-for="(field, colindex) in tableHeader" :key="colindex"
              class="altoff"
              :data-label="field.label"
              :style="getColumnRowStyle(field)"
              :class="[
                getColumnRowClass(field),
                getCellClass(row, field),
                $slots['cell-class'] ? $slots['cell-class']({ slotProp: row, column: field }) : ''
              ]">
            <!-- Expand/collapse icon for parent rows with sub-rows -->
            <span v-if="hasSubRows && !row.isSubRow && (field.type === 'index' || (colindex === 0 && !tableHeader.some(h => h.type === 'index'))) && row[subRowField] && row[subRowField].length"
                  class="cursor-pointer mr-2 inline-block text-gray-500 hover:text-gray-700"
                  @click.stop="toggleExpand(row)">
              {{ expandedRows.has(row.id) ? '▼' : '▶' }}
            </span>

            <!-- Sub-row indicator "↳ Sub" -->
            <span v-if="row.isSubRow && (field.type === 'index' || (colindex === 0 && !tableHeader.some(h => h.type === 'index')))"
                  class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 mr-2 border border-gray-200">
              ↳ Sub
            </span>

            <!-- display index -->
            <span v-if="field.hasOwnProperty('type') && field.type === 'index'">
              <span v-if="hasSubRows && !row.isSubRow && row[subRowField] && row[subRowField].length" class="inline-block w-4"></span>
              {{ (currentPage * perPage) + rowIndex + 1 }}
            </span>

            <!-- display value as using vue html -->
            <span v-else-if="field.hasOwnProperty('type') && field.type === 'html'"
              v-html="getRowFieldValue(row, field.fieldName, field.appendText)" @click.prevent="htmlClick" />

            <!-- display value as date -->
            <span v-else-if="field.hasOwnProperty('type') && field.type === 'date'">
              {{ core.formatDateForDisplay(getRowFieldValue(row, field.fieldName)) }}
            </span>

            <span v-else-if="field.hasOwnProperty('type') && field.type === 'datetime'">
              {{ core.formatDateToMonthDayYear(getRowFieldValue(row, field.fieldName)) }}
            </span>

            <span v-else-if="field.hasOwnProperty('type') && field.type === 'activeinactive'">
              {{ core.getActiveInactiveText(getRowFieldValue(row, field.fieldName)) }}
            </span>

            <span v-else-if="field.hasOwnProperty('type') && field.type === 'option'">
              {{ field.options ? field.options[getRowFieldValue(row, field.fieldName)] : '' }}
            </span>

            <span v-else-if="field.hasOwnProperty('type') && field.type === 'status'">
              {{ field.hasOwnProperty("enumerable")
                ? core.getStatusText(getRowFieldValue(row, field.fieldName), field.enumerable)
                : getRowFieldValue(row, field.fieldName)
              }}
            </span>

            <!-- display value as hyperlink -->
            <span v-else-if="field.hasOwnProperty('type') && field.type === 'link'" title="Click to view"
              class="get-started text-blue-500 cursor-pointer hover:text-green-500" @click="openLink(row)"
              v-html="getRowFieldValue(row, field.fieldName) ? getRowFieldValue(row, field.fieldName, field.appendText) : '_ _'" />

            <div v-else-if="field.hasOwnProperty('type') && field.type === 'slot'">
              <slot :name="field.slotName || 'row-action'" :slotProp="row" :index="rowIndex" />
            </div>

            <!-- just display the value -->
            <span v-else :class="getRowFieldValue(row, field.fieldName) ? getColumnRowValueClass(field) : ''">
              {{ shouldShowTotal(field.fieldName) && !isNaN(parseFloat(getRowFieldValue(row, field.fieldName)))
                ? formatNumber(parseFloat(getRowFieldValue(row, field.fieldName)))
                : getRowFieldValue(row, field.fieldName, field.appendText)
              }}
            </span>
          </td>
        </tr>

        <!-- Total Row -->
        <tr v-if="showTotalRow && tableRowsToDisplay.length > 0" class="bg-gray-50 dark:bg-slate-700 font-semibold">
          <td v-if="isShowRowCheckbox"></td>
          <td v-for="(field, colindex) in tableHeader" :key="colindex" class="py-2 px-3 border-t dark:border-slate-600">
            <span v-if="colindex === 0">
              {{ totalRowLabel }}
            </span>
            <span v-else-if="shouldShowTotal(field.fieldName)" class="text-blue-600 dark:text-blue-400">
              {{ formatNumber(totals[field.fieldName] || 0) }}
            </span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div id="table-footer" class="p-3 lg:px-6 border-t border-gray-100 dark:border-slate-800">
    <BaseLevel>
      <BaseButtons v-if="rowsOnOpen < tableRowsToDisplay.length">
        <small v-if="showTotal">Total : {{ tableRowsToDisplay.length }}</small>
        <div v-if="!showWhenVisible">
          <BaseButton v-if="tableRowsToDisplay.length > perPage" label="Show All" color="lightDark" small
            @click="showAllRecords" />
        </div>

        <CorePaginate v-if="isPaginated === true && !rowsToDisplayOnOpen" :click-handler="paginateClick"
          :total-records="tableRowsToDisplay.length" :page-size="perPage > 0 ? perPage : 15"
          :container-class="'className'" :pageRange="5" />
        <small>Page Size</small>
        <FormControl v-model="pageSize" type="number" :min="1" :input-class="'rows-per-page'"
          @change="perPage = pageSize" />
      </BaseButtons>
      <small v-else v-if="showTotal">Total : {{ tableRowsToDisplay.length }}</small>
      <div>
        <small v-if="isPaginated === true && !rowsToDisplayOnOpen && showPageInfo" class="mr-2">
          Page {{ currentPageText }} of {{ numberOfPages > 0 ? numberOfPages : 1 }}
        </small>
        <BaseButton v-if="tableRowsToDisplay.length > 0 && showDownloadCsv" label="Download CSV" small color="lightDark"
          @click.prevent="openCsvExportModal" />
      </div>
    </BaseLevel>
  </div>
</template>

<style scoped>
.rows-per-page {
  height: 25px !important;
  width: 60px;
  padding: 5px;
  font-size: 80%;
}

.altoff {
  vertical-align: middle;
  white-space: nowrap;
}

table {
  border-collapse: collapse;
  table-layout: auto;
  min-width: 100%;
}

th {
  text-align: left;
  padding: 0.75rem 1rem;
  font-weight: 600;
  white-space: nowrap;
  vertical-align: middle;
}

.core-table-header-draggable {
  cursor: grab;
}

.core-table-header-dragging {
  cursor: grabbing;
  opacity: 0.7;
}

.core-table-header-drop-target {
  outline: 2px dashed #3b82f6;
  outline-offset: -2px;
}

.core-table-dragging th {
  cursor: grabbing;
}

td {
  padding: 0.75rem 1rem;
  vertical-align: middle;

}
td:first-child,
td:has(input[type="checkbox"]),
td:has(.font-mono) {
  white-space: nowrap;
}


td:has(.flex.items-center.gap-2) {
  min-width: 200px;
  max-width: 300px;
}

.flex.items-center.gap-2 {
  min-width: 180px;
  flex-wrap: wrap;
}


.form-control {
  min-width: 120px;
  width: 100%;
}

thead th {
  position: sticky;
  top: 0;
  z-index: 10;
}

/* Sub-row styling with dark mode support */
.sub-row {
  background-color: #fefcf5;
}

.dark .sub-row {
  background-color: #1a1c23;
}

.sub-row td:first-child {
  padding-left: 32px;
}

.has-subrows {
  border-left: 4px solid #1e6f5c;
}

.dark .has-subrows {
  border-left: 4px solid #2d8f76;
}

.pl-8 {
  padding-left: 2rem;
}

/* Dark mode text colors */
.dark .sub-row td {
  color: #cbd5e1;
}

.dark .sub-row .text-gray-500 {
  color: #94a3b8 !important;
}

/* Hover states for dark mode */
.dark .sub-row:hover {
  background-color: #2d3748;
}

.dark .has-subrows:hover {
  background-color: #1a2a2a;
}

/* Expand/collapse icon dark mode */
.dark .cursor-pointer {
  color: #94a3b8;
}

.dark .cursor-pointer:hover {
  color: #e2e8f0;
}


/* --- TABLE BACKGROUND + STRIPED ROWS (LIGHT/DARK) --- */
tbody tr {
  background-color: #ffffff;
  color: #212631;
}

tbody tr:nth-child(even):not(.sub-row):not(.has-subrows) {
  background-color: #f8fafc;
}

.dark tbody tr {
  background-color: #212631;
  color: #e2e8f0;
}

.dark tbody tr:nth-child(even):not(.sub-row):not(.has-subrows) {
  background-color: #272c36;
}

/* --- SCROLLABLE TABLE CONTAINER (BOTH SCROLLBARS) --- */
/* Provides vertical scroll when content overflows, and horizontal scroll when table width exceeds container width */
.scrollable-table-container {
  --border-color: #e5e7eb;
  --card-bg: #ffffff;
  --scrollbar-track: #e2e8f0;
  --scrollbar-thumb: #94a3b8;
  --scrollbar-thumb-hover: #64748b;

  border: 1px solid var(--border-color);
  background: var(--card-bg);
  border-radius: 0.5rem;
  overflow: auto;
  max-height: 460px;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
}

.dark .scrollable-table-container {
  --border-color: #334155;
  --card-bg: #0f172a;
  --scrollbar-track: #1f2937;
  --scrollbar-thumb: #475569;
  --scrollbar-thumb-hover: #64748b;
}

/* Webkit scrollbar styling */
.scrollable-table-container::-webkit-scrollbar {
  width: 12px;
  height: 12px;
}

.scrollable-table-container::-webkit-scrollbar-track {
  background: var(--scrollbar-track);
  border-radius: 999px;
}

.scrollable-table-container::-webkit-scrollbar-thumb {
  background: var(--scrollbar-thumb);
  border-radius: 999px;
  border: 3px solid transparent;
  background-clip: padding-box;
}

.scrollable-table-container::-webkit-scrollbar-thumb:hover {
  background: var(--scrollbar-thumb-hover);
  background-clip: padding-box;
}

.scrollable-table-container::-webkit-scrollbar-corner {
  background: var(--scrollbar-track);
}
</style>
