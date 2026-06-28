<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Batch Inventory" main />
            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="labelno,ItemCode,description,loccode"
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
    { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
    { label: "Location Code", fieldName: "loccode" },
    { label: "Location Type", fieldName: "locationtype" },
    { label: "Item Code", fieldName: "ItemCode" },
    { label: "Description", fieldName: "description" },
    { label: "Qty", fieldName: "quantity", type: "number" },
    { label: "Mfg Date", fieldName: "manufacturingdate", type: "date" },
    { label: "Expiry Date", fieldName: "expirydate", type: "date" },
    { label: "Status", fieldName: "status" },
];
return userHeader;
});
</script>
