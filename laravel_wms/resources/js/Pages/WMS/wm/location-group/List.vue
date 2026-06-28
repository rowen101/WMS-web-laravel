<template>
    <WmsLayout>

        <!-- Data loaded -->
        <CardBox class="flex-1 p-6" has-table>
              <SectionTitleLineWithButton :icon="'mdiListBox'" title="Location Groups" main>
            <BaseButton
                @click="openAddLocationGroup"
                :icon="'mdiFileDocumentPlus'"
                label="Add Location Group"
                color="contrast"
                rounded-full
                small
            />
        </SectionTitleLineWithButton>

            <CoreTable

                :table-rows="tableRows"
                :table-header="userHeader"
                searchable-fields="shortname,longname,isactive,created_at"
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
            <FormField label="Code">
                <FormControl v-model="form.code" />
            </FormField>

            <FormField label="Description">
                <FormControl v-model="form.description" />
            </FormField>

            <FormField label="Sort Order">
                <FormControl v-model="form.sortorder" type="number" />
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
    code: "",
    description: "",
    sortorder: 0,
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
    form.code = row?.code ?? "";
    form.description = row?.description ?? "";
    form.sortorder = row?.sortorder ?? 0;
    const v = row?.isactive;
    form.isactive = v === true || v === 1 || v === "ACTIVE" || v === "A";
    showDetails.value = true;
};
const userHeader = [
    { label: "Code", fieldName: "code", type: "link" },
    { label: "Description", fieldName: "description" },
    { label: "Sort Order", fieldName: "sortorder" },
    { label: "Status", fieldName: "isactive", type: "slot" },
    { label: "Created At", fieldName: "created_at", type: "datetime" },
];

// Status methods
const drawerTitle = computed(() => {
    const isEditing = !!(form.id && form.id !== 0);
    return isEditing ? "Edit Location Group" : "Add Location Group";
});

// Event handlers
const openAddLocationGroup = () => {
    form.id = null;
    form.code = "";
    form.description = "";
    form.sortorder = 0;
    form.isactive = true;
    showDetails.value = true;
};

const submit = () => {
    if (!form.description) {
        service().error("Location Group description is required");
        return;
    }
    if (!form.code) {
        service().error("Location Group code is required");
        return;
    }
    if (!form.sortorder && form.sortorder !== 0) {
        service().error("Location Group sort order is required");
        return;
    }

    const url = form.id ? `/WMS/wm/location-groups/${form.id}` : "/wm/location-groups";
    const toast = service();

    if (form.id) {
        form.put(route('wms.wm.location-groups.update', form.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Location Group successfully updated!");
                showDetails.value = false;
                router.visit(route('wms.wm.location-groups.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to update location group");
            },
            onFinish: () => {
                form.reset();
            },
        });
    } else {
        form.post(route('wms.wm.location-groups.store'), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Location Group successfully created!");
                showDetails.value = false;
                router.visit(route('wms.wm.location-groups.index'));
            },
            onError: (errors) => {
                const errs = Object.values(errors || {});
                if (errs.length) toast.error(errs[0]);
                else toast.error("Failed to create uom");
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
    service().error("No UOM selected for deletion");
    return;
  }
  router.delete(route('wms.wm.uom.destroy', form.id), {
    preserveScroll: true,
    onSuccess: () => {
      service().success("UOM successfully deleted!");
      showDetails.value = false;
      router.visit(route('wms.wm.uom.index'));
      toast.success('UOM successfully deleted!')
    },
    onError: (errors) => {
      const errs = Object.values(errors || {});
      if (errs.length) service().error(errs[0]);
      else service().error("Failed to delete UOM");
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
