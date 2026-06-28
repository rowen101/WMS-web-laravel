<!-- WMS/inbound/received-shipment/List.vue -->
<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiTruckDelivery'"
                title="Received Shipments"
                main
            >
                <BaseButton
                    @click="onAddNew"
                    :icon="'mdiPlusBox'"
                    label="New Receipt"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable
                :table-rows="tableRows"
                :table-header="tableHeader"
                table-name="receipts"
                searchable-fields="receiptno,supname,referenceno,documentno"
                :is-paginated="true"
                show-filter-modal
                @openLink="openLink"
                :show-page-info="false"
                :show-download-csv="false"
            >
                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.status === 'O' ||
                            scope.slotProp.status === 'open'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Open"
                    >
                        Open
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'C' ||
                            scope.slotProp.status === 'Closed'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Closed"
                    >
                        Close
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

        <AsideDrawer
            :title="drawerTitle"
            :is-open="showDetails"
            @closeDrawer="showDetails = false"
            class="shadow-lg shadow-blue-500/50"
        >
            <div class="p-4">
                <BaseButton
                    @click="manageRecord"
                    color="info"
                    label="Edit Receipt"
                    class="w-full mb-3"
                />
                <BaseButton
                    @click="closeDetails"
                    color="secondary"
                    label="Close"
                    class="w-full"
                    outline
                />
            </div>
        </AsideDrawer>
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import AsideDrawer from "@/Components/AsideDrawer.vue";
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
    receipts: {
        type: [Array, Object],
        default: () => [],
    },
    warehouses: {
        type: Array,
        default: () => [],
    },
    suppliers: {
        type: Array,
        default: () => [],
    },
    currentWarehouse: {
        type: [String, Number],
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const showDetails = ref(false);
const selectedDetails = ref(null);

const localDetailsData = ref({
    id: 0,
    receiptno: "",
    supname: "",
    receiptdate: "",
    status: "",
    warehouse_id: 0,
    supplier_id: 0,
    // Add other fields as needed
});

const drawerTitle = computed(() => "Receipt Details");

const tableRows = computed(() => {
    const list = Array.isArray(props.receipts)
        ? props.receipts
        : props.receipts?.data || [];
    return list.map((receipt) => ({
        id: receipt.id,
        receiptno: receipt.receiptno,
        supname: receipt.supname,
        receiptdate: receipt.receiptdate,
        referenceno: receipt.referenceno,
        documentno: receipt.documentno,
        status: receipt.status,
        createdby: receipt.createdby,
        warehouse_id: receipt.warehouse_id,
        supplier_id: receipt.supplier_id,
        ...receipt, // Spread all other properties
    }));
});

const tableHeader = [
    { label: "#", fieldName: "index", type: "index" },
    { label: "RR Number", fieldName: "receiptno", type: "link" },
    { label: "Supplier", fieldName: "supname" },
    { label: "Receipt Date", fieldName: "receiptdate", type: "date" },
    { label: "Reference No", fieldName: "referenceno" },
    { label: "Status", fieldName: "status", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "datetime" },
];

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

const closeDetails = () => {
    showDetails.value = false;
    selectedDetails.value = null;
};
</script>
