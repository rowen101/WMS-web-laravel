<template>
  <WmsLayout>
    <SectionTitleLineWithButton
      :icon="'mdiPalette'"
      :title="(props.action === 'Add' ? 'Add Pallet Series' : 'Edit Pallet Series')"
      main
    >
      <BaseButton
        @click="emit('triggerTopRightButton', 'Lists')"
        :icon="'mdiViewList'"
        label="Back to List"
        color="contrast"
        rounded-full
        small
      />
    </SectionTitleLineWithButton>

    <CardBox is-form @submit.prevent="handleSubmit">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField
            label="Pallet Series Code"
            :error="!!form.errors.pallet_series_code"
            :error-messages="form.errors.pallet_series_code"
            required
          >
            <FormControl v-model="form.pallet_series_code" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Description"
            :error="!!form.errors.description"
            :error-messages="form.errors.description"
            required
          >
            <FormControl v-model="form.description" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Capacity"
            :error="!!form.errors.capacity"
            :error-messages="form.errors.capacity"
            required
          >
            <FormControl v-model="form.capacity" type="number" />
          </FormField>
        </div>

       

        <div>
          <FormField
            label="Length (cm)"
            :error="!!form.errors.dimension_length"
            :error-messages="form.errors.dimension_length"
          >
            <FormControl v-model="form.dimension_length" type="number" step="0.01" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Width (cm)"
            :error="!!form.errors.dimension_width"
            :error-messages="form.errors.dimension_width"
          >
            <FormControl v-model="form.dimension_width" type="number" step="0.01" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Height (cm)"
            :error="!!form.errors.dimension_height"
            :error-messages="form.errors.dimension_height"
          >
            <FormControl v-model="form.dimension_height" type="number" step="0.01" />
          </FormField>
        </div>

        <div class="md:col-span-2">
          <FormField label="Active">
            <Checkbox v-model:checked="statusValue" />
          </FormField>
        </div>
      </div>

      <BaseButtons>
        <BaseButton
          type="submit"
          color="info"
          label="Save"
          :class="{ 'opacity-25': form.processing }"
          :disabled="form.processing"
        />
        <BaseButton
          v-if="action === 'Add'"
          id="reset"
          type="reset"
          color="info"
          outline
          label="Clear"
        />
        <BaseButton
          v-if="action === 'Manage'"
          @click="handleDelete"
          color="danger"
          label="Delete"
          :class="{ 'opacity-25': form.processing }"
          :disabled="form.processing"
        />
        <BaseButton
          @click="emit('triggerTopRightButton', 'Lists')"
          color="warning"
          outline
          label="Cancel"
        />
      </BaseButtons>
    </CardBox>
  </WmsLayout>
</template>

<script setup>
import { ref, watch } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import { useForm, usePage } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import FormControl from "@/Components/FormControl.vue";
import FormField from "@/Components/FormField.vue";
import BaseButton from "@/Components/BaseButton.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButtons from "@/Components/BaseButtons.vue";
import CardBox from "@/Components/CardBox.vue";
import Checkbox from "@/Components/Checkbox.vue";

const props = defineProps({
  action: {
    type: String,
    default: "Manage",
  },
  formdata: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(["triggerTopRightButton"]);

const page = usePage();

const form = useForm({
  _token: page.props.csrf_token,
  pallet_series_code: "",
  description: "",
  capacity: null,
  location_type: "",
  dimension_length: null,
  dimension_width: null,
  dimension_height: null,
  isactive: true,
});

const statusValue = ref(form.isactive);

watch(statusValue, (val) => {
  form.isactive = val;
});

watch(
  () => props.formdata,
  (val) => {
    if (val) {
      form.pallet_series_code = val.pallet_series_code ?? "";
      form.description = val.description ?? "";
      form.capacity = val.capacity ?? null;
      form.location_type = val.location_type ?? "";
      form.dimension_length = val.dimension_length ?? null;
      form.dimension_width = val.dimension_width ?? null;
      form.dimension_height = val.dimension_height ?? null;
      const isactive = val.isactive === "1" || val.isactive === 1 || val.isactive === true;
      form.isactive = isactive;
      statusValue.value = isactive;
    } else {
      form.reset();
      form.isactive = true;
      statusValue.value = true;
    }
  },
  { immediate: true }
);

const handleSubmit = () => {
  const isEdit = !!props.formdata?.id;
  if (isEdit) {
    form.put(route("wms.wm.pallet-series.update", props.formdata.id), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Pallet Series updated successfully");
        emit("triggerTopRightButton", "Lists");
      },
      onError: (errors) => {
        toast.error("Error updating pallet series");
      },
    });
  } else {
    form.post(route("wms.wm.pallet-series.store"), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Pallet Series created successfully");
        emit("triggerTopRightButton", "Lists");
      },
      onError: (errors) => {
        toast.error("Error creating pallet series");
      },
    });
  }
};

const handleDelete = () => {
  if (!confirm("Are you sure you want to delete this pallet series?")) {
    return;
  }

  form.delete(route("wms.wm.pallet-series.destroy", props.formdata.id), {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pallet Series deleted successfully");
      emit("triggerTopRightButton", "Lists");
    },
    onError: (errors) => {
      toast.error("Error deleting pallet series");
    },
  });
};
</script>

<style scoped></style>
