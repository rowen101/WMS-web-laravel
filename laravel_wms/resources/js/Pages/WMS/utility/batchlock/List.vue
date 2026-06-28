<template>
    <WmsLayout>


        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>

             <SectionTitleLineWithButton :icon="'mdiListBox'" title="Batch Lock" main>
            <BaseButton
                @click="openAddBatchLock"
                :icon="'mdiFileDocumentPlus'"
                label="Add Batch Lock"
                color="info"
                small
            />
        </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="userHeader"
                searchable-fields="client_code,client_name,is_active,created_at"
                :is-paginated="true"
                @openLink="openLink"
            >
                <template #row-action="scope">
                    <BaseIcon
                        v-if="
                            scope.slotProp.islock === 1 ||
                            scope.slotProp.islock === true
                        "
                        :path="'mdiLock'"
                        class="text-red-500 cursor-pointer"
                        size="20"
                        title="Locked"
                        @click="toggleLock(scope.slotProp)"
                    />
                    <BaseIcon
                        v-else
                        :path="'mdiLockOpenVariant'"
                        class="text-green-500 cursor-pointer"
                        size="20"
                        title="Unlocked"
                        @click="toggleLock(scope.slotProp)"
                    />
                </template>
            </CoreTable>
          
        </CardBox>


         <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Once Deleted, you cannot undo this action!"
            confirmText="Submit"
            cancelText="Cancel"
            @confirm="onConfirmSubmit"
            @cancel="onCancelSubmit"
            />
    </WmsLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";

// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const isConfirmOpen = ref(false)
const showDetails = ref(false);
const loading = ref(false);
const page = usePage();
const form = useForm({
    _token: page.props.csrf_token,
    id: null,
    supcode: "",
    supname: "",
    isactive: true,
});

const toggleLock = (row) => {
    router.post(route('wms.maintenance.batchlock.toggle', row.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            service().success("Lock status updated successfully");
        },
        onError: () => {
            service().error("Failed to update lock status");
        }
    });
};



const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === 1 || s === "ACTIVE") return "A";
    if (s === false || s === 0 || s === 0 || s === "INACTIVE") return "I";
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
    form.id = row?.id ?? null;
    form.supcode = row?.supcode ?? "";
    form.supname = row?.supname ?? "";
    const v = row?.isactive;
    form.isactive = v === true || v === 1 || v === "ACTIVE" || v === "A";
    showDetails.value = true;
};
const userHeader = [
    { label: "Label No", fieldName: "labelno" },
    { label: "Item Code", fieldName: "itemcode" },
    { label: "Description", fieldName: "description" },
    { label: "Location", fieldName: "loccode" },
    { label: "Qty", fieldName: "quantity" },
    { label: "Locked", fieldName: "islock", type: "slot" },
    { label: "Created At", fieldName: "created_at", type: "datetime" },
];



const onConfirmSubmit = () => {
  isConfirmOpen.value = false
  if (!form.id) {
    service().error("No Supplier selected for deletion");
    return;
  }
  router.delete(route('wms.wm.suppliers.destroy', form.id), {
    preserveScroll: true,
    onSuccess: () => {
      service().success("Supplier successfully deleted!");
      showDetails.value = false;
      router.visit(route('wms.wm.suppliers.index'));
      toast.success('Supplier successfully deleted!')
    },
    onError: (errors) => {
      const errs = Object.values(errors || {});
      if (errs.length) service().error(errs[0]);
      else service().error("Failed to delete Supplier");
    },
    onFinish: () => {
      form.reset();
    },
  });
}

const onCancelSubmit = () => {
  isConfirmOpen.value = false
}

// Removed unused columns definition
</script>
