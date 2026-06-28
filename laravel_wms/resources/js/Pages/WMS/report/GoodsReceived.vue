<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Goods Received Report" main>
            </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="itemTableHeader"
                searchable-fields="labelno,referenceno,ItemCode,description,locationtype"
                :is-paginated="true"
                :show-download-csv="true"
                :show-total="false"
                show-filter-modal
            />

        </CardBox>
    </WmsLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { usePage } from "@inertiajs/vue3";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";

// Define props
const props = defineProps({ list: Array });

const page = usePage();

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});
const tableRows = computed(() => {
    const rows = Array.isArray(props.list)
        ? props.list
        : props.list?.data ?? [];

    console.log("GoodsReceived List:", rows);

    return rows.map((r) => ({
        ...r,
    }));
});
const itemTableHeader = computed(() => {

const userHeader = [
    {label: "#", fieldName: "index", type: "index"},
     { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
    { label: "Reference", fieldName: "referenceno" },
    { label: "Item Code", fieldName: "ItemCode" },
    { label: "Description", fieldName: "description" },
    { label: "Quantity", fieldName: "quantity", type: "number" },
    { label: "UOM", fieldName: "quantityuom" },
    { label: "Location", fieldName: "loccode" },
    { label: "Loc Type", fieldName: "locationtype" },
    { label: "Lot No", fieldName: "lotnum" },
    { label: "Mfg Date", fieldName: "manufacturingdate", type: "date" },
    { label: "Exp Date", fieldName: "expirydate", type: "date" },
    { label: "Status", fieldName: "status" },
    { label: "Receipt Date", fieldName: "receiptdate", type: "date" },
    { label: "Supplier", fieldName: "supname" },
];
    if (isWarehouseCold.value) {
        userHeader.splice(8, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }

    return userHeader;
});


</script>
