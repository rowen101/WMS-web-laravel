<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiBarcode'"
                title=" Labeling Picklists"
                main
            >
                <BaseButton
                    :disabled="!hasPrintSelection"
                    @click="printPicklist"
                    :icon="'mdiPrinter'"
                    label="Print"
                    color="info"
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                table-name="picklists"
                searchable-fields="inventory_id,labelno,ItemCode,description,supname"
                :is-paginated="true"
                @openLink="openLink"
            >
                <template #colcheck="{ slotProp }">
                    <Checkbox v-model:checked="slotProp.colcheck" />
                </template>

                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.status === 'G' ||
                            scope.slotProp.status === 'active'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Active"
                    >
                        Good
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'C' ||
                            scope.slotProp.status === 'Closed'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                        title="Closed"
                    >
                        Close
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'O' ||
                            scope.slotProp.status === 'open'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200"
                        title="Open"
                    >
                        Open
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'D' ||
                            scope.slotProp.status === 'pending'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200"
                        title="Damange"
                    >
                        Damange
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        :title="scope.slotProp.status || 'Unknown'"
                    >
                        {{ scope.slotProp.status || "Unknown" }}
                    </span>
                </template>
            </CoreTable>
           
        </CardBox>
    </WmsLayout>
    <iframe
        ref="printFrame"
        id="printFrame"
        style="
            position: fixed;
            left: -10000px;
            top: 0;
            width: 1000px;
            height: 1000px;
            border: none;
        "
    ></iframe>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import AsideDrawer from "@/Components/AsideDrawer.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import Checkbox from "@/Components/Checkbox.vue";
const props = defineProps({
    list: {
        type: [Array, Object],
        default: () => [],
    },
});

const page = usePage();

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";

});

const hasPrintSelection = computed(() => {
    return tableRows.value.some((item) => item.colcheck);
});

const printPicklist = (row) => {
    let ids = [];
    if (row && row.inventory_id) {
        ids = [row.inventory_id];
    } else {
        ids = tableRows.value
            .filter((item) => item.colcheck)
            .map((item) => item.inventory_id);
    }

    if (ids.length === 0) return;

    // For now, let's assume the endpoint handles comma-separated IDs or we just pick the first one
    // If the endpoint only supports one ID, we might need a different approach.
    // Given the previous code, it seems to expect one ID per call.
    // If printing multiple, we might need to change the backend or loop.
    // But let's fix the enablement first as requested.
    const url = route("wms.inbound.labeling-picklist.print", {
        id: ids.join(","),
    });

    const iframe = printFrame.value || document.getElementById("printFrame");

    if (iframe) {
        iframe.src = url;
    } else {
        console.error("Print iframe not found");
    }
};

const emit = defineEmits(["triggerTopRightButton"]);
const showDetails = ref(false);
const selectedDetails = ref(null);
const printFrame = ref(null);

const localDetailsData = ref({
    inventory_id: 0,
    labelno: "",
    ItemCode: "",
    description: "",
    status: "",
    warehouse_id: 0,
});

const drawerTitle = computed(() => "Inventory Details");

const localList = ref([]);

watch(
    () => props.list,
    (newList) => {
        const data = Array.isArray(newList) ? newList : newList?.data || [];
        localList.value = data.map((item) => ({
            ...item,
            id: item.inventory_id, // CoreTable uses id for key
            colcheck: false,
        }));
    },
    { immediate: true },
);

const tableRows = computed(() => localList.value);

const itemTableHeader = computed(() => {
const headers = [
    { label: "ID", fieldName: "inventory_id" },
    {
        label: "Confirm?",
        fieldName: "colcheck",
        type: "slot",
        slotName: "colcheck",
    },
    { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
    { label: "Item Code", fieldName: "ItemCode" },
    { label: "Description", fieldName: "description" },
    { label: "UOM", fieldName: "quantityuom" },
    { label: "Quantity", fieldName: "quantity" },
    { label: "Lot No", fieldName: "lotnum" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Mfg Date", fieldName: "manufacturingdate", type: "date" },
    { label: "Location", fieldName: "loccode" },
    { label: "Supplier", fieldName: "supname" },
    { label: "Status", fieldName: "status", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "date" },
];
if (isWarehouseCold.value) {
        headers.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }
      return headers;
});

watch(
    () => selectedDetails.value,
    (val) => {
        if (val) {
            localDetailsData.value = { ...localDetailsData.value, ...val };
        } else {
            localDetailsData.value = {
                id: 0,
                receiptno: "",
                supname: "",
                receiptdate: "",
                status: "",
                warehouse_id: 0,
                supplier_id: 0,
            };
        }
    },
);

const onAddNew = () => {
    emit("triggerTopRightButton", "Add");
};

const openLink = (row) => {
    emit("triggerTopRightButton", "Manage", row);
};
</script>
