<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiMapMarkerPath'"
                title="Locations"
                main
            >
                <BaseButton
                    @click="onAddNew"
                    :icon="'mdiFileDocumentPlus'"
                    label="Add Location"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="tableHeader"
                table-name="locations"
                searchable-fields="loccode,locationgroup,locationtype,abccode,description,status"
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
            <div class="space-y-6">
                <div>
                    <div class="grid gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                >Location Code</label
                            >
                            <p
                                class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                            >
                                {{ form.loccode }}
                            </p>
                        </div>
                         <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                >Description</label
                            >
                            <p
                                class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                            >
                                {{ form.description }}
                            </p>
                        </div>
                           <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                >Palet Capacity</label
                            >
                            <p
                                class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                            >
                                {{ form.batchcapacity }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                    >Location Type</label
                                >
                                <p
                                    class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                                >
                                    {{ form.locationtype }}
                                </p>
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                    >ABC Code</label
                                >
                                <p
                                    class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                                >

                                     <span
                        v-if="
                            form.abccode == 'F'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                        title="Fast"
                    >
                        Fast
                    </span>
                    <span
                        v-else-if="
                            form.abccode == 'M'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200"
                        title="Medium"
                    >
                        Medium
                    </span>
                    <span
                        v-else-if="
                            form.abccode == 'S'
                        "
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        title="Slow"
                    >
                        Slow
                    </span>
                    <span
                        v-else
                        class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
                        :title="form.abccode || 'Unknown'"
                    >   {{ form.abccode || "Unknown" }}
                    </span>
                                </p>
                            </div>
                        </div>
 <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide"
                                >Location Group</label
                            >
                            <p
                                class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100"
                            >
                                {{ form.locationgroup }}
                            </p>
                        </div>

                    </div>
                </div>

                <div>
                    <h3
                        class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4 border-b pb-2"
                    >
                        Status
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                            >
                                Status</label
                            >
                            <VaBadge
                                :color="form.isactive ? 'success' : 'danger'"
                                :text="form.isactive ? 'Active' : 'Inactive'"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                                >Lock In</label
                            >
                            <VaBadge
                                :color="form.islockin ? 'success' : 'secondary'"
                                :text="form.islockin ? 'Locked' : 'Unlocked'"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                                >Lock Out</label
                            >
                            <VaBadge
                                :color="
                                    form.islockout ? 'success' : 'secondary'
                                "
                                :text="form.islockout ? 'Locked' : 'Unlocked'"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                                >Overflow</label
                            >
                            <VaBadge
                                :color="
                                    form.isoverflow ? 'success' : 'secondary'
                                "
                                :text="form.isoverflow ? 'Locked' : 'Unlocked'"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                                >Virtual</label
                            >
                            <VaBadge
                                :color="
                                    form.isvirtual ? 'success' : 'secondary'
                                "
                                :text="form.isvirtual ? 'Locked' : 'Unlocked'"
                            />
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex flex-col gap-3">
                    <BaseButton
                        @click="manageRecord"
                        color="info"
                        label="Manage Location"
                        class="w-full"
                    />
                    <BaseButton
                        @click="closeDetails"
                        color="secondary"
                        label="Close"
                        class="w-full"
                        outline
                    />
                </div>
            </div>
        </AsideDrawer>
    </WmsLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted  } from "vue";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import BaseButton from "@/Components/BaseButton.vue";
import CardBox from "@/Components/CardBox.vue";
import CoreTable from "@/Components/CoreTable.vue";
import AsideDrawer from "@/Components/AsideDrawer.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import { useForm, usePage } from "@inertiajs/vue3";

const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const page = usePage();
const showDetails = ref(false);
const selectedDetails = ref(null);

const form = useForm({
    _token: page.props.csrf_token,
    id: 0,
    warehouse_id: page.props.auth?.warehouse?.id,
    room_id: 0,
    loccode: "",
    locationgroup: "",
    locationtype: "",
    abccode: "",
    description: "",
    batchcapacity: 1,
    drivezone: "",
    putawayorder: 0,
    isactive: 1,
    islockin: 0,
    islockout: 0,
    isoverflow: 0,
    isvirtual: 0,
    createdby: "",
    created_at: "",
});

const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";

});

const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === 1 || s === "ACTIVE") return "A";
    if (s === false || s === 0 || s === 0 || s === "INACTIVE") return "I";
    return s;
};
const drawerTitle = computed(() => "Location Details");

const tableRows = computed(() => {
    const list = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data || [];
    return list.map((l, index) => ({
        index: index + 1,
        id: l.id,
        room_id: l.room_id || 0,
        room: l.room?.code || "-",
        loccode: l.loccode,
        locationgroup: l.locationgroup,
        locationtype: l.locationtype,
        abccode: l.abccode,
        description: l.description,
        batchcapacity: l.batchcapacity,
        drivezone: l.drivezone,
        putawayorder: l.putawayorder,
        isactive: normalizeStatus(l.isactive),
        islockin: l.islockin,
        islockout: l.islockout,
        isoverflow: l.isoverflow,
        isvirtual: l.isvirtual,
        createdby: l.createdby,
        created_at: l.created_at,
    }));
});

const tableHeader = computed(() => {
    const headers = [
        { label: "#", fieldName: "index", type: "text" },
        { label: "Code", fieldName: "loccode", type: "link" },
        { label: "Description", fieldName: "description" },
        { label: "Palet Capacity", fieldName: "batchcapacity" },
        { label: "Location Type", fieldName: "locationtype" },
        { label: "ABC", fieldName: "abccode", type: "slot", slotName: "abccode" },
        { label: "Putaway Order", fieldName: "putawayorder" },
        { label: "Status", fieldName: "isactive", type: "slot" },
        { label: "Group", fieldName: "locationgroup" },
    ];

    if (isWarehouseCold.value) {
        headers.push({ label: "Room", fieldName: "room" });
    }

    headers.push(
        { label: "Created By", fieldName: "createdby" },
        { label: "Created Date", fieldName: "created_at", type: "date" }
    );

    return headers;
});

watch(
    () => selectedDetails.value,
    (val) => {
        if (val) {
            form.id = val.id;
            form.loccode = val.loccode;
            form.locationgroup = val.locationgroup;
            form.locationtype = val.locationtype;
            form.abccode = val.abccode;
            form.description = val.description;
            form.batchcapacity = val.batchcapacity;
            form.drivezone = val.drivezone;
            form.putawayorder = val.putawayorder;
            form.isactive = val.isactive;
            form.islockin = val.islockin;
            form.islockout = val.islockout;
            form.isoverflow = val.isoverflow;
            form.isvirtual = val.isvirtual;
            form.createdby = val.createdby;
            form.created_at = val.created_at;
        } else {
            form.reset();
            form.warehouse_id = page.props.auth?.warehouse?.id;
        }
    },
);

const onAddNew = () => {
    emit("triggerTopRightButton", "Add");
};

const openLink = (row) => {
    selectedDetails.value = row;
    showDetails.value = true;
};

const closeDetails = () => {
    showDetails.value = false;
    selectedDetails.value = null;
};

const manageRecord = () => {
    emit("triggerTopRightButton", "Manage", form);
};


</script>

<style scoped>
.menu-list-container {
    position: relative;
    display: flex;
    height: 100vh;
}

.main-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    padding-right: 1rem;
    overflow-y: auto;
}
</style>
