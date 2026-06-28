<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiListBox'" title="Inventory Report" main />
            <CoreTable

                :table-rows="tableRows"
                :table-header="userHeader"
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
    import WmsLayout from "@/Layouts/WmsLayout.vue";
    import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
    import CardBox from "@/Components/CardBox.vue";
    import CoreTable from "@/Components/CoreTable.vue";

    const props = defineProps({ list: Array });

    const tableRows = computed(() => {
        const rows = Array.isArray(props.list) ? props.list : props.list?.data ?? [];
        return rows.map((r) => ({ ...r }));
    });

    const userHeader = [
        { label: "#", fieldName: "index", type: "index" },
        { label: "Batch No", fieldName: "labelno" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Description", fieldName: "description" },
        { label: "Type", fieldName: "type" },
        { label: "Location", fieldName: "loccode" },
        { label: "Qty", fieldName: "quantity", type: "number" },
    ];
    </script>
