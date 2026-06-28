<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Goods Issued Report" main />
            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="labelno,ItemCode,description"
                :is-paginated="true"
                :show-download-csv="true"
                :show-total="false"
                show-filter-modal
            />

        </CardBox>
    </WmsLayout>
</template>

<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";

const props = defineProps({ list: Array });

const page = usePage();
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const tableRows = computed(() => {
    const rows = Array.isArray(props.list) ? props.list : props.list?.data ?? [];
    return rows.map((r) => ({ ...r }));
});
const itemTableHeader = computed(() => {

const userHeader = [
    {label: "#", fieldName: "index", type: "index"},
    { label: "Issuance No", fieldName: "issuanceno" },
    { label: "Issuance type", fieldName: "issuancetype"},
    { label: "Costomer Code", fieldName: "cuscode" },
    { label: "Customer Name", fieldName: "cusname" },
    { label: "Reference No", fieldName: "referenceno" },
    { label: "document date", fieldName: "documentno"},
    { label: "Issuance Status", fieldName: "issuancestatus" },
    { label: "Transdate", fieldName: "transdate" },
    { label: "Due Date", fieldName: "duedate" },
    { label: "Item Code", fieldName: "ItemCode" },
    { label: "Description", fieldName: "description" },
     { label: "Qty UOM", fieldName: "qtyuom" },
    { label: "Qty Ordered", fieldName: "qtyordered", type: "number" },
    { label: "Qty Served", fieldName: "qtyserved", type: "number" },
];

   if (isWarehouseCold.value) {
        userHeader.splice(5, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }
return userHeader;
});
</script>
