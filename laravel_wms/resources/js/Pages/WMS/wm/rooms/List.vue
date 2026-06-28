<template>
    <WmsLayout>
        <CardBox class="flex-1 p-6" has-table>
            <SectionTitleLineWithButton
                :icon="'mdiDoorOpen'"
                title="Rooms"
                main
            >
                <BaseButton
                    @click="onAddNew"
                    :icon="'mdiFileDocumentPlus'"
                    label="Add Room"
                    color="contrast"
                    rounded-full
                    small
                />
            </SectionTitleLineWithButton>
            <CoreTable

                :table-rows="tableRows"
                :table-header="tableHeader"
                table-name="rooms"
                searchable-fields="code,description,status"
                :is-paginated="true"
                show-filter-modal
                @openLink="openLink"
                :show-page-info="false"
                :show-download-csv="false"
            >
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
                <template #viewlocations="{ slotProp }">
                    <BaseButton
                        @click="viewLocations(slotProp)"
                        :icon="'mdiMapMarkerPath'"
                        label="Locations"
                        color="info"
                        small
                        outline
                    />
                </template>
            </CoreTable>
       
        </CardBox>

        <!-- Edit/Add Room Drawer -->
        <AsideDrawer
            :title="drawerTitle"
            :is-open="showDetails"
            @closeDrawer="showDetails = false"
            class="shadow-lg shadow-blue-500/50"
        >
            <div class="space-y-6">
                <div>
                    <div class="grid gap-4">
                        <!-- Room Code -->
                          <FormField label="Room Code">
                <FormControl v-model="form.code" />
            </FormField>


                        <!-- Description -->
                          <FormField label="Description">
                <FormControl v-model="form.description" />
            </FormField>

                    </div>
                </div>

                <div>
                    <h3
                        class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4 border-b pb-2"
                    >
                        Status
                    </h3>
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"
                            >
                                Status
                            </label>
                            <VaBadge
                                :color="
                                    form.status === 'A' ? 'success' : 'danger'
                                "
                                :text="
                                    form.status === 'A' ? 'Active' : 'Inactive'
                                "
                            />
                            <div class="mt-2 flex gap-2">
                                <button
                                    @click="form.status = 'A'"
                                    :class="[
                                        'px-3 py-1 text-xs rounded-lg transition-colors',
                                        form.status === 'A'
                                            ? 'bg-green-500 text-white'
                                            : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                    ]"
                                >
                                    Active
                                </button>
                                <button
                                    @click="form.status = 'I'"
                                    :class="[
                                        'px-3 py-1 text-xs rounded-lg transition-colors',
                                        form.status === 'I'
                                            ? 'bg-red-500 text-white'
                                            : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                    ]"
                                >
                                    Inactive
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex flex-col gap-3">
                    <BaseButton
                        @click="saveRoom"
                        color="info"
                        :label="form.id ? 'Update Room' : 'Create Room'"
                        class="w-full"
                        :disabled="form.processing"
                    />
                    <BaseButton
                        v-if="form.id"
                        @click="deleteRoom"
                        color="danger"
                        label="Delete"
                        class="w-full"
                        outline
                        :disabled="form.processing"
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


<!-- View Locations Modal -->
<Modal
    :show="showLocationsModal"
    maxWidth="5xl"
    :closeable="false"
    @close="closeLocationsModal"
>
    <div class="p-6">
        <!-- Modal Header -->
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
            Locations in Room {{ selectedRoomCode }}
        </h2>

        <!-- Vertical scroll container with max height -->
        <div v-if="roomLocations.length > 0" class="mt-10">
            <div class="max-h-96 overflow-y-auto">
                <!-- 3-column grid -->
                <div class="grid grid-cols-3 gap-3">
                    <div
                        v-for="location in roomLocations"
                        :key="location.id"
                        class="flex items-center gap-3 p-3 rounded-lg border"
                        :class="[
                            getLocationColorClass(location.status),
                            'dark:border-gray-600'
                        ]"
                    >
                        <div
                            :class="[
                                'w-4 h-4 rounded-full flex-shrink-0',
                                getLocationColorDot(location.status),
                            ]"
                        />
                        <div class="flex-1 min-w-0">
                            <p class="text-gray-900 dark:text-gray-100 truncate">
                                {{ location.description }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400 truncate">
                                {{ location.loccode }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-500">
                                Type: {{ location.locationtype }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Optional: Scroll indicator -->
            <div v-if="roomLocations.length > 3" class="text-center text-xs text-gray-400 dark:text-gray-500 mt-2">
                                ↓ Scroll vertically to see more locations ↓
            </div>
        </div>

        <div v-else class="text-center py-8 text-gray-500 dark:text-gray-400">
            No locations assigned to this room
        </div>

        <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100">
            <p class="text-xs text-gray-600 dark:text-gray-400 mb-3">
                Legend:
            </p>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-orange-500" />
                    <span class="text-gray-700 dark:text-gray-300">Receiving (RR)</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-green-500" />
                    <span class="text-gray-700 dark:text-gray-300">Inventory</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-violet-500" />
                    <span class="text-gray-700 dark:text-gray-300">Issuance (IS)</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-gray-400" />
                    <span class="text-gray-700 dark:text-gray-300">Unused</span>
                </div>
            </div>
        </div>
    </div>
</Modal>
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
import { useForm, usePage } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import Modal from "@/Components/Modal.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
const props = defineProps({
    masterlist: {
        type: [Array, Object],
        default: () => [],
    },
});

const page = usePage();
const showDetails = ref(false);
const showLocationsModal = ref(false);
const selectedDetails = ref(null);
const selectedRoomCode = ref("");
const roomLocations = ref([]);
const loadingLocations = ref(false);

const form = useForm({
    _token: page.props.csrf_token,
    id: 0,
    warehouse_id: page.props.auth?.warehouse?.id,
    code: "",
    description: "",
    status: "A",
    createdby: "",
    created_at: "",
});

const closeLocationsModal = () => {
    showLocationsModal.value = false;
    selectedRoomCode.value = "";
    roomLocations.value = [];
};
const normalizeStatus = (s) => {
    if (s === true || s === 1 || s === "ACTIVE") return "A";
    if (s === false || s === 0 || s === "INACTIVE") return "I";
    return s;
};

const drawerTitle = computed(() => (form.id ? "Update Room" : "Add New Room"));

const tableRows = computed(() => {
    const list = Array.isArray(props.masterlist)
        ? props.masterlist
        : props.masterlist?.data || [];
    return list.map((l) => ({
        id: l.id,
        code: l.code,
        description: l.description,
        status: normalizeStatus(l.status),
        createdby: l.createdby,
        created_at: l.created_at,
    }));
});

const tableHeader = [
    { label: "Code", fieldName: "code", type: "link" },
    { label: "Description", fieldName: "description" },
    { label: "Status", fieldName: "status", type: "slot" },
    { label: "Created By", fieldName: "createdby" },
    { label: "Created Date", fieldName: "created_at", type: "date" },
    {
        label: "Locations",
        fieldName: "viewlocations",
        type: "slot",
        slotName: "viewlocations",
    },
];

watch(
    () => selectedDetails.value,
    (newVal) => {
        if (newVal) {
            form.id = newVal.id;
            form.warehouse_id = newVal.warehouse_id;
            form.code = newVal.code;
            form.description = newVal.description;
            form.status = newVal.status;
            form.createdby = newVal.createdby;
            form.created_at = newVal.created_at;
        } else {
            form.reset();
            form.id = 0;
            form.warehouse_id = page.props.auth?.warehouse?.id;
            form.status = "A";
        }
    },
);

const openLink = (linkData) => {
    selectedDetails.value = linkData.row;
    showDetails.value = true;
};

const closeDetails = () => {
    showDetails.value = false;
    selectedDetails.value = null;
    form.reset();
    form.id = 0;
};

const onAddNew = () => {
    selectedDetails.value = null;
    form.reset();
    form.id = 0;
    form.warehouse_id = page.props.auth?.warehouse?.id;
    form.status = "A";
    showDetails.value = true;
};

const saveRoom = () => {
    if (form.id) {
        form.put(`/wms/wm/rooms/${form.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Room updated successfully");
                closeDetails();
            },
            onError: () => {
                toast.error("Error updating room");
            },
        });
    } else {
        form.post("/wms/wm/rooms", {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Room created successfully");
                closeDetails();
            },
            onError: () => {
                toast.error("Error creating room");
            },
        });
    }
};

const deleteRoom = () => {
    if (confirm("Are you sure you want to delete this room?")) {
        form.delete(`/wms/wm/rooms/${form.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Room deleted successfully");
                closeDetails();
            },
            onError: () => {
                toast.error("Error deleting room");
            },
        });
    }
};

const viewLocations = async (roomData) => {
    selectedRoomCode.value = roomData.code;
    loadingLocations.value = true;
    showLocationsModal.value = true;

    try {
        // Use axios (already available through Inertia) instead of fetch
        const response = await axios.get(
            `/wms/wm/rooms/${roomData.id}/locations`,
        );
        roomLocations.value = response.data;
        console.log("Fetched locations for room:", roomLocations.value);
    } catch (error) {
        console.error("Error fetching locations:", error);
        const errorMessage =
            error.response?.data?.error || "Failed to fetch locations";
        toast.error(errorMessage);
    } finally {
        loadingLocations.value = false;
    }
};

const getLocationColorClass = (status) => {
    switch (status) {
        case "receiving":
            return "border-orange-300 bg-orange-50 dark:bg-orange-900/20";
        case "inventory":
            return "border-green-300 bg-green-50 dark:bg-green-900/20";
        case "issuance":
            return "border-violet-300 bg-violet-50 dark:bg-violet-900/20";
        default:
            return "border-gray-300 bg-gray-50 dark:bg-gray-800";
    }
};

const getLocationColorDot = (status) => {
    switch (status) {
        case "receiving":
            return "bg-orange-500";
        case "inventory":
            return "bg-green-500";
        case "issuance":
            return "bg-violet-500";
        default:
            return "bg-gray-400";
    }
};
</script>
