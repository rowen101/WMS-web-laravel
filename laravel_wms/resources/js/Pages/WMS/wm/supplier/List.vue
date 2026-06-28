<template>
    <WmsLayout>


        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
             <SectionTitleLineWithButton :icon="'mdiListBox'" title="Suppliers" main>
            <BaseButton
                @click="openAddSupplier"
                :icon="'mdiFileDocumentPlus'"
                label="Add Supplier"
                color="contrast"
                rounded-full
                small
            />
        </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="userHeader"
                searchable-fields="client_code,client_name,is_active,created_at"
                :is-paginated="true"
                show-filter-modal
                @openLink="openLink"
                 :show-page-info="false"
            :show-download-csv="false"
            >
                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.isactive === 'A' ||
                            scope.slotProp.isactive === 'active'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Active"
                    >
                        Active
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.isactive === 'I' ||
                            scope.slotProp.isactive === 'inactive'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Inactive"
                    >
                        Inactive
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        :title="scope.slotProp.isactive || 'Unknown'"
                    >
                        {{ scope.slotProp.isactive || "Unknown" }}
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
            <FormField label="Supplier Name">
                <FormControl v-model="form.supname" />
            </FormField>

            <FormField label="Supplier Code">
                <FormControl v-model="form.supcode" />
            </FormField>

            <FormField label="Active">
                <Checkbox v-model:checked="form.isactive" />
            </FormField>
            <BaseButtons>
                <BaseButton
                    :icon="'mdiContentSave'"
                    color="info"
                    rounded-full
                    small
                    label="Save"
                    @click="submit"
                />
                <BaseButton
                    :icon="'mdiDelete'"
                    color="danger"
                    rounded-full
                    small
                    label="Remove"
                    @click="OnDelete"
                />
            </BaseButtons>
        </AsideDrawer>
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
import AsideDrawer from "@/Components/AsideDrawer.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
import BaseButtons from "@/Components/BaseButtons.vue";
import Checkbox from "@/Components/Checkbox.vue";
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
    { label: "Code", fieldName: "supcode", type: "link" },
    { label: "Name", fieldName: "supname" },
    { label: "Status", fieldName: "isactive", type: "slot" },
    { label: "Created At", fieldName: "created_at", type: "date" },
];

// Status methods
const drawerTitle = computed(() => {
    const isEditing = !!(form.id && form.id !== 0);
    return isEditing ? "Edit Supplier" : "Add Supplier";
});

// Event handlers
const openAddSupplier = () => {
    form.id = null;
    form.supcode = "";
    form.supname = "";
    form.isactive = true;
    showDetails.value = true;
};

const submit = () => {
    if (!form.supname) {
        service().error("Supplier name is required");
        return;
    }
    if (!form.supcode) {
        service().error("Supplier code is required");
        return;
    }

    const url = form.id ? `/wm/suppliers/${form.id}` : "/wm/suppliers";
    const toast = service();

    if (form.id) {
        form.put(route('wms.wm.suppliers.update', form.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully updated!");
                showDetails.value = false;
                router.visit(route('wms.wm.suppliers.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to update supplier");
            },
            onFinish: () => {
                form.reset();
            },
        });
    } else {
        form.post(route('wms.wm.suppliers.store'), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Supplier successfully created!");
                showDetails.value = false;
                router.visit(route('wms.wm.suppliers.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to create supplier");
            },
            onFinish: () => {
                form.reset();
            },
        });
    }
};

// Removed unused handlers for cleaner component

const OnDelete = () => {
   isConfirmOpen.value = true
};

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
