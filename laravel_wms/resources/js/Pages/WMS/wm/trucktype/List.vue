<template>
  <WmsLayout>


    <CardBox class="flex-1 p-6" has-table>
         <SectionTitleLineWithButton :icon="'mdiListBox'" title="Truck Types" main>
      <BaseButton
        @click="openAdd"
        :icon="'mdiFileDocumentPlus'"
        label="Add Truck Type"
        color="contrast"
        rounded-full
        small
      />
    </SectionTitleLineWithButton>
      <CoreTable

        :table-rows="tableRows"
        :table-header="tableHeader"
        searchable-fields="typecode,description,isactive,created_at"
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

    <AsideDrawer :title="drawerTitle" :is-open="showDetails" @closeDrawer="showDetails = false" class="shadow-lg shadow-blue-500/50">
      <FormField label="Type Code">
        <FormControl v-model="form.typecode" />
      </FormField>

      <FormField label="Description">
        <FormControl v-model="form.description" />
      </FormField>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <FormField label="Handling Weight">
          <FormControl v-model="form.handlingweight" type="number" />
        </FormField>
        <FormField label="Handling Volume">
          <FormControl v-model="form.handlingvolume" type="number" />
        </FormField>
        <FormField label="Sort Order">
          <FormControl v-model="form.sortorder" type="number" />
        </FormField>
      </div>

      <FormField label="Active">
        <Checkbox v-model:checked="form.isactive" />
      </FormField>
      <BaseButtons>
        <BaseButton :icon="'mdiContentSave'" color="info" rounded-full small label="Save" @click="submit" />
        <BaseButton :icon="'mdiClose'" color="danger" rounded-full small label="Cancel" @click="closeDetails" />
      </BaseButtons>
    </AsideDrawer>
  </WmsLayout>
  </template>

<script setup>
import { ref, computed } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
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

const props = defineProps({
  masterlist: {
    type: [Array, Object],
    default: () => [],
  },
});

const showDetails = ref(false);
const page = usePage();
const form = useForm({
  _token: page.props.csrf_token,
  id: null,
  typecode: "",
  description: "",
  handlingweight: null,
  handlingvolume: null,
  sortorder: 0,
  isactive: true,
});

const normalizeStatus = (s) => {
  if (s === true || s === 1 || s === "ACTIVE") return "A";
  if (s === false || s === 0 || s === "INACTIVE") return "I";
  return s;
};

const tableRows = computed(() => {
  const rows = Array.isArray(props.masterlist) ? props.masterlist : props.masterlist?.data ?? [];
  return rows.map((r) => ({
    ...r,
    isactive: normalizeStatus(r?.isactive ?? r?.status),
  }));
});

const openLink = (row) => {
  form.id = row?.id ?? null;
  form.typecode = row?.typecode ?? "";
  form.description = row?.description ?? "";
  form.handlingweight = row?.handlingweight ?? null;
  form.handlingvolume = row?.handlingvolume ?? null;
  form.sortorder = row?.sortorder ?? 0;
  const v = row?.isactive;
  form.isactive = v === true || v === 1 || v === "ACTIVE" || v === "A";
  showDetails.value = true;
};

const tableHeader = [
  { label: "Code", fieldName: "typecode", type: "link" },
  { label: "Description", fieldName: "description" },
  { label: "Weight", fieldName: "handlingweight" },
  { label: "Volume", fieldName: "handlingvolume" },
  { label: "Sort", fieldName: "sortorder" },
  { label: "Status", fieldName: "isactive", type: "slot" },
  { label: "Created At", fieldName: "created_at", type: "datetime" },
];

const drawerTitle = computed(() => {
  const isEditing = !!(form.id && form.id !== 0);
  return isEditing ? "Edit Truck Type" : "Add Truck Type";
});

const openAdd = () => {
  form.id = null;
  form.typecode = "";
  form.description = "";
  form.handlingweight = null;
  form.handlingvolume = null;
  form.sortorder = 0;
  form.isactive = true;
  showDetails.value = true;
};

const submit = () => {
  if (!form.typecode) {
    service().error("Type code is required");
    return;
  }
  if (!form.description) {
    service().error("Description is required");
    return;
  }

  const toast = service();

  if (form.id) {
    form.put(route("wms.wm.truck-types.update", form.id), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Truck type successfully updated!");
        showDetails.value = false;
        router.visit(route("wms.wm.truck-types.index"));
      },
      onError: (errors) => {
        const errs = Object.values(errors || {});
        if (errs.length) toast.error(errs[0]);
        else toast.error("Failed to update truck type");
      },
      onFinish: () => {
        form.reset();
      },
    });
  } else {
    form.post(route("wms.wm.truck-types.store"), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Truck type successfully created!");
        showDetails.value = false;
        router.visit(route("wms.wm.truck-types.index"));
      },
      onError: (errors) => {
        const errs = Object.values(errors || {});
        if (errs.length) toast.error(errs[0]);
        else toast.error("Failed to create truck type");
      },
      onFinish: () => {
        form.reset();
      },
    });
  }
};

const closeDetails = () => {
  showDetails.value = false;
  form.reset();
};
</script>

