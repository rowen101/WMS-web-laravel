<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiShippingPallet'"
                title="Item Master"
                main
            >
                <BaseButton
                    @click="onAddNew"
                    :icon="'mdiFileDocumentPlus'"
                    label="Add Item"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="tableHeader"
                table-name="customers"
                searchable-fields="cuscode,cusname,leadtime,stockfreshness,status"
                :is-paginated="true"
                show-filter-modal
                @openLink="openLink"
                :show-page-info="false"
                :show-download-csv="false"
            >
                <template #abccode="{ slotProp }">
                    <span
                        v-if="
                            slotProp.abccode === 'F' ||
                            slotProp.abccode === 'fast'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Fast"
                    >
                        Fast
                    </span>
                    <span
                        v-else-if="
                            slotProp.abccode === 'M' ||
                            slotProp.abccode === 'medium'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200"
                        title="Medium"
                    >
                        Medium
                    </span>

                    <span
                        v-else-if="
                            slotProp.abccode === 'S' ||
                            slotProp.abccode === 'slow'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Slow"
                    >
                        Slow
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        :title="slotProp.abccode || 'Unknown'"
                    >
                        {{ slotProp.abccode || "Unknown" }}
                    </span>
                </template>
                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.status === 'A' ||
                            scope.slotProp.status === 'active'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Active"
                    >
                        Active
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'I' ||
                            scope.slotProp.status === 'inactive'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Inactive"
                    >
                        Inactive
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
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const showDetails = ref(false);
const selectedDetails = ref(null);

const localDetailsData = ref({
    id: 0,
    itemcode: "",
    description: "",
    abccode: "",
    type: "",
    isactive: 1,
    createdby: "",
    createdate: "",
});

const drawerTitle = computed(() => "Item Details");

const tableRows = computed(() => {
    const list = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data || [];
    return list.map((l) => ({
        id: l.id,
        itemcode: l.itemcode,
        description: l.description,
        abccode: l.abccode,
        type: l.type,
        isactive: l.isactive,
        createdby: l.createdby,
        createdate: l.createdate,
        ...l, // Spread all other properties so they are available in localDetailsData
    }));
});

const tableHeader = [
    { label: "Item Code", fieldName: "itemcode", type: "link" },
    { label: "Description", fieldName: "description" },
    { label: "ABC", fieldName: "abccode", type: "slot", slotName: "abccode" },
    { label: "Status", fieldName: "status", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "date" },
];

watch(
    () => selectedDetails.value,
    (val) => {
        if (val) {
            localDetailsData.value = { ...localDetailsData.value, ...val };
        } else {
            localDetailsData.value = {
                id: 0,
                itemcode: "",
                description: "",
                abccode: "",
                type: "",
                isactive: 1,
                createdby: "",
                createdate: "",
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

<style scoped>
.menu-list-container {
    display: flex;
    height: 100%;
}

.main-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
</style>
