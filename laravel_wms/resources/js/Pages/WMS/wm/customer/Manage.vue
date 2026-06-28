<template>
    <WmsLayout>
        <SectionTitleLineWithButton
            :icon="'mdiFileDocumentPlus'"
            :title="props.action === 'Add' ? 'Add Customer' : 'Update Customer'"
            main
        >
            <BaseButton
                @click="emit('triggerTopRightButton', 'Lists')"
                :icon="'mdiViewList'"
                label="Customer Lists"
                color="contrast"
                rounded-full
                small
            />
        </SectionTitleLineWithButton>

        <CardBox is-form @submit.prevent="handleSubmit">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
                <div>
                    <FormField
                        label="Customer Code"
                        :error="!!form.errors.cuscode"
                        :error-messages="form.errors.cuscode"
                        required
                    >
                        <FormControl v-model="form.cuscode" />
                    </FormField>
                </div>

                <div>
                    <FormField
                        label="Customer Name"
                        :error="!!form.errors.cusname"
                        :error-messages="form.errors.cusname"
                        required
                    >
                        <FormControl v-model="form.cusname" />
                    </FormField>
                </div>

                <div>
                    <FormField
                        v-model.number="form.leadtime"
                        label="Lead Time"
                        :error="!!form.errors.leadtime"
                        :error-messages="form.errors.leadtime"
                        required
                    >
                        <FormControl v-model="form.leadtime" type="number" />
                    </FormField>
                </div>

                <div>
                    <FormField
                        label="Stock Freshness"
                        :error="!!form.errors.stockfreshness"
                        :error-messages="form.errors.stockfreshness"
                    >
                        <FormControl
                            v-model="form.stockfreshness"
                            type="number"
                        />
                    </FormField>
                </div>

                <div class="md:col-span-2">
                    <Checkbox v-model:checked="statusValue" />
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
            </BaseButtons>
        </CardBox>
    </WmsLayout>
</template>

<script setup>
import { ref, watch, computed } from "vue";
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
    warehouses: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);

const page = usePage();

const warehouseOptions = computed(() =>
    (props.warehouses ?? []).map((w) => ({
        id: w.id,
        label: `${w.code} - ${w.description}`,
    })),
);

const defaultWarehouseId = () => {
    const warehouses = props.warehouses ?? [];
    if (!warehouses.length) return null;

    const pageWarehouseId = page.props?.warehouse_id ?? page.props?.branch_id;
    const pageWarehouseIdNumber =
        typeof pageWarehouseId === "string"
            ? Number(pageWarehouseId)
            : pageWarehouseId;

    if (
        pageWarehouseIdNumber &&
        warehouses.some((w) => w.id === pageWarehouseIdNumber)
    ) {
        return pageWarehouseIdNumber;
    }

    return warehouses[0].id;
};

const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: defaultWarehouseId(),
    cuscode: "",
    cusname: "",
    leadtime: 0,
    stockfreshness: 0,
    status: "A",
});

const statusValue = ref(form.status === "A");
watch(statusValue, (val) => {
    form.status = val ? "A" : "I";
});

watch(
    () => props.warehouses,
    () => {
        const warehouses = props.warehouses ?? [];
        if (!warehouses.length) return;

        const currentId =
            typeof form.warehouse_id === "string"
                ? Number(form.warehouse_id)
                : form.warehouse_id;
        if (!currentId || !warehouses.some((w) => w.id === currentId)) {
            form.warehouse_id = defaultWarehouseId();
        }
    },
    { immediate: true },
);

watch(
    () => props.formdata,
    (val) => {
        if (val) {
            form.warehouse_id = val.warehouse_id ?? form.warehouse_id;
            form.cuscode = val.cuscode ?? "";
            form.cusname = val.cusname ?? "";
            form.leadtime = val.leadtime ?? 0;
            form.stockfreshness = val.stockfreshness ?? 0;
            form.status = val.status ?? "A";
            statusValue.value = form.status === "A";
        } else {
            form.reset();
            form.warehouse_id = defaultWarehouseId();
            form.status = "A";
            statusValue.value = true;
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    const isEdit = !!props.formdata?.id;
    if (isEdit) {
        form.put(`/wms/wm/customers/${props.formdata.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Customer updated successfully");
                emit("triggerTopRightButton", "Lists");
            },
            onError: (errors) => {
                toast.error("Error updating customer");
            },
        });
    } else {
        form.post("/wms/wm/customers", {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Customer created successfully");
                emit("triggerTopRightButton", "Lists");
            },
            onError: (errors) => {
                toast.error("Error creating customer");
            },
        });
    }
};

const onCancel = () => emit("triggerTopRightButton", "Lists");
</script>

<style scoped></style>
