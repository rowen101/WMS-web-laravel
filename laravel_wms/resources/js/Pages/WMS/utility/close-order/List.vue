<template>
    <WmsLayout>

        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton :icon="'mdiPackageVariantClosedRemove'" title="Close Issuance Request" main>
            </SectionTitleLineWithButton>

            <CoreTable
                :table-rows="tableRows"
                :table-header="userHeader"
                searchable-fields="issuanceno,referenceno,documentno,created_at"
                :is-paginated="true"
                @openLink="openLink"
                :show-download-csv="false"
                :show-total="false"
            >
                <template #row-action="scope">
                    <span
                        v-if="
                            scope.slotProp.status === 'O' ||
                            scope.slotProp.status === 'open'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Open"
                    >
                        Open
                    </span>
                    <span
                        v-else-if="
                            scope.slotProp.status === 'C' ||
                            scope.slotProp.status === 'Closed'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Closed"
                    >
                        Close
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

        <AsideDrawer
            title="Receipt Information"
            :is-open="showDetails"
            @closeDrawer="showDetails = false"
            class="shadow-lg shadow-blue-500/50 "
        >

            <!-- Receipt Details Content -->
            <div class="space-y-4 ">
<div class="border-b border-gray-200 dark:border-gray-700 pb-3"></div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Issuance Number
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ form.issuanceno || '-' }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Supplier
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ form.supname || '-' }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Receipt Date
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ form.receiptdate || '-' }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Reference No
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ form.referenceno || '-' }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Status
                        </label>
                        <span
                            :class="form.status === 'O' || form.status === 'open'
                                ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'"
                            class="inline-flex px-2 py-1 text-xs font-medium rounded-full"
                        >
                            {{ form.status === 'O' || form.status === 'open' ? 'Open' : 'Closed' }}
                        </span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Created By
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ form.createdby || '-' }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Created Date
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ moment(form.created_at).format('YYYY-MM-DD') || '-' }}
                        </p>
                    </div>
                    <BaseButton
                        @click="isConfirmOpen = true"
                        color="danger"
                        label="Cancel Receipt"
                        icon="mdiCancel"
                        class="w-full mb-3 rounded-md"/>
                </div>
            </div>


        </AsideDrawer>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Once closed, you cannot reopen this receipt!"
            confirmText="Yes, Close Receipt"
            cancelText="Cancel"
            @confirm="onConfirmSubmit"
            @cancel="onCancelSubmit"
        />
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
import BaseButtons from "@/Components/BaseButtons.vue";
import service from "@/Components/Toast/service";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import moment from "moment";
// Define props and emits
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const isConfirmOpen = ref(false);
const showDetails = ref(false);
const page = usePage();

const form = useForm({
    _token: page.props.csrf_token,
    id: null,
    receiptno: "",
    supcode: "",
    supname: "",
    receiptdate: "",
    referenceno: "",
    status: "",
    createdby: "",
    created_at: "",
});

const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "ACTIVE") return "O";
    if (s === false || s === 0 || s === "INACTIVE") return "C";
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
    // Populate form with receipt details
    form.id = row?.id ?? null;
    form.issuanceno = row?.issuanceno ?? "";
    form.supcode = row?.supcode ?? "";
    form.supname = row?.supname ?? "";
    form.issuancedate = row?.issuancedate ?? "";
    form.referenceno = row?.referenceno ?? "";
    form.status = row?.status ?? "";
    form.createdby = row?.createdby ?? "";
    form.created_at = row?.created_at ?? "";
    showDetails.value = true;
};

const userHeader = [
    { label: "#", fieldName: "index", type: "index" },
    { label: "Issuance Number", fieldName: "issuanceno", type: "link" },
    { label: "Supplier", fieldName: "supname" },
    { label: "Issuance Date", fieldName: "issuancedate", type: "date" },
    { label: "Reference No", fieldName: "referenceno" },
    { label: "Status", fieldName: "status", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "datetime" },
];

const onConfirmSubmit = () => {
    isConfirmOpen.value = false;
    showDetails.value = false;

    if (!form.id) {
        service().error("No issuance request selected for closing");
        return;
    }

    // Call your close issuance request API endpoint
    // Replace with your actual route
    router.put(route('wms.wm.issuance.requests.close', form.id), {
        preserveScroll: true,
        onSuccess: () => {
            service().success("Issuance request successfully closed!");
            showDetails.value = false;
            // Refresh the page or update the table
            router.reload({ preserveScroll: true });
        },
        onError: (errors) => {
            const errs = Object.values(errors || {});
            if (errs.length) service().error(errs[0]);
            else service().error("Failed to close issuance request");
        },
        onFinish: () => {
            form.reset();
        },
    });
};

const onCancelSubmit = () => {
    isConfirmOpen.value = false;
};
</script>
