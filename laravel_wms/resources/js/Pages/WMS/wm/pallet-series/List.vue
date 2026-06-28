<template>
    <WmsLayout>
        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
             <SectionTitleLineWithButton :icon="'mdiPalette'" title="Pallet Series" main>
            <div class="flex gap-2">
                <BaseButton
                    @click="openImportPage"
                    :icon="'mdiDatabaseImport'"
                    label="Import Pallets"
                    color="warning"
                    rounded-full
                    small
                />
                <BaseButton
                    @click="openAddPallet"
                    :icon="'mdiFileDocumentPlus'"
                    label="Add Pallet Series"
                    color="contrast"
                    rounded-full
                    small
                />
            </div>
        </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="palletHeader"
                searchable-fields="pallet_series_code,description,created_at"
                :is-paginated="true"
                show-filter-modal
                @openLink="openLink"
                :show-page-info="false"
                :show-download-csv="false"
            >
                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.isactive === '1' ||
                            scope.slotProp.isactive === 'Active'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Active"
                    >
                        Active
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Inactive"
                    >
                        Inactive
                    </span>
                </template>
            </CoreTable>
          
        </CardBox>
    </WmsLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { router } from "@inertiajs/vue3";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";

// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);

const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === '1' || s === "Active") return "1";
    if (s === false || s === 0 || s === '0' || s === "Inactive") return "0";
    return s;
};

const tableRows = computed(() => {
    const rows = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data ?? [];
    return rows.map((r) => ({
        ...r,
        isactive: normalizeStatus(r?.isactive ?? r?.status),
    }));
});

const openLink = (row) => {
    emit("triggerTopRightButton", "Manage", row);
};

const palletHeader = [
    { label: "Code", fieldName: "pallet_series_code", type: "link" },
    { label: "Description", fieldName: "description" },
    { label: "Capacity", fieldName: "capacity" },
    { label: "Status", fieldName: "isactive", type: "slot" },
    { label: "Created At", fieldName: "created_at", type: "date" },
];

// Event handlers
const openAddPallet = () => {
    emit("triggerTopRightButton", "Add", null);
};

const openImportPage = () => {
    router.visit(route('wms.upload.pallet-series'));
};


const OnDelete = () => {
   isConfirmOpen.value = true
};

const onConfirmSubmit = () => {
  isConfirmOpen.value = false
  if (!form.id) {
    service().error("No Pallet Series selected for deletion");
    return;
  }
  router.delete(route('wms.wm.pallet-series.destroy', form.id), {
    preserveScroll: true,
    onSuccess: () => {
      service().success("Pallet Series successfully deleted!");
      showDetails.value = false;
      router.visit(route('wms.wm.pallet-series.index'));
    },
    onError: (errors) => {
      const errs = Object.values(errors || {});
      if (errs.length) service().error(errs[0]);
      else service().error("Failed to delete Pallet Series");
    },
    onFinish: () => {
      form.reset();
    },
  });
}

const onCancelSubmit = () => {
  isConfirmOpen.value = false
}

</script>
