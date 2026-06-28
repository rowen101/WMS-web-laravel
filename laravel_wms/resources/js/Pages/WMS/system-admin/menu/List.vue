    <template>
        <WmsLayout>

            <!-- Data loaded -->
            <CardBox class="flex-1 p-6" has-table>
                  <SectionTitleLineWithButton :icon="'mdiListBox'" title="Menus" main>
                <BaseButton @click="onAddNewMenu" :icon="'mdiFileDocumentPlus'" label="Add Menu" color="contrast" rounded-full small />
            </SectionTitleLineWithButton>

                <CoreTable
                        :table-rows="tableRows"
                        :table-header="userHeader"
                        table-name="menus"
                        searchable-fields="name,route,parent_name,sort_order,is_active"
                        :is-paginated="true"
                        @openLink="openLink"
                        :show-page-info="false"
                         :show-download-csv="false"
                >
                    <template #row-action="scope">
                        <BaseIcon
                            v-if="
                                scope.slotProp.isactive === 'A' ||
                                scope.slotProp.isactive === true ||
                                scope.slotProp.isactive === 1
                            "
                            :path="'mdiCheckCircle'"
                            class="text-green-500"
                            size="20"
                            title="Active"
                        />
                        <BaseIcon
                            v-else
                            :path="'mdiCloseCircle'"
                            class="text-red-500"
                            size="20"
                            title="Inactive"
                        />
                    </template>
            </CoreTable>

            </CardBox>

            <AsideDrawer
                :title="drawerTitle"
                :is-open="showDetails"
                @closeDrawer="closeDrawer"
                class="shadow-lg shadow-blue-500/50"
            >
                <FormField label="Menu Name" required>
                    <FormControl v-model="form.name" :error="form.errors.name" placeholder="Enter menu name" />
                </FormField>


                <FormField label="Route" required>
                    <FormControl v-model="form.route" :error="form.errors.route" placeholder="Enter route path" />
                </FormField>

                <FormField label="Icon">
                    <div class="flex gap-2 items-start">
                        <div class="flex-1">
                            <FormControl v-model="form.icon" :error="form.errors.icon" placeholder="mdi-icon-name" />
                        </div>
                        <BaseButton
                            :icon="'mdiMagnify'"
                            color="info"
                            rounded-full
                            small
                            @click="showIconPicker = true"
                            title="Pick Icon"
                        />
                        <div v-if="form.icon" class="flex items-center justify-center p-2 border rounded border-gray-200 dark:border-slate-700">
                             <BaseIcon :path="form.icon" size="24" />
                        </div>
                    </div>
                </FormField>

                <FormField label="Sort Order">
                    <FormControl v-model="form.sort_order" type="number" :error="form.errors.sort_order" min="0" />
                </FormField>

                <FormField label="Parent Menu">
                    <FormControl
                        v-model="form.parent_id"
                        :error="form.errors.parent_id"
                        :options="parentMenuOptions"
                        type="select"
                    />
                </FormField>

                <FormField label="Active">
                    <Checkbox v-model:checked="form.is_active" :error="form.errors.is_active" />
                </FormField>

                <BaseButtons>
                    <BaseButton
                        :icon="'mdiContentSave'"
                        color="info"
                        rounded-full
                        small
                        label="Save"
                        @click="submit"
                        :loading="form.processing"
                        :disabled="form.processing"
                    />
                    <BaseButton
                        v-if="form.id"
                        :icon="'mdiDelete'"
                        color="danger"
                        rounded-full
                        small
                        label="Delete"
                        @click="onDelete"
                        :disabled="form.processing"
                    />

                </BaseButtons>
            </AsideDrawer>

            <IconPicker
                :show="showIconPicker"
                @close="showIconPicker = false"
                @select="onIconSelected"
            />

            <SwalConfirm
                v-model="isConfirmOpen"
                type="warning"
                title="Are you sure?"
                :text="deleteMessage"
                confirmText="Delete"
                cancelText="Cancel"
                @confirm="onConfirmDelete"
                @cancel="onCancelDelete"
            />

            <SwalConfirm
                v-model="isSuccessOpen"
                type="success"
                :title="successTitle"
                :text="successMessage"
                confirmText="OK"
                :hideCancel="true"
                @confirm="closeSuccessDialog"
            />
        </WmsLayout>
    </template>

    <script setup>
    import { ref, computed, onMounted } from 'vue';
    import { router, useForm } from "@inertiajs/vue3";
    import axios from "axios";

    // Components
    import WmsLayout from '@/Layouts/WmsLayout.vue';
    import SwalConfirm from '@/Components/SwalConfirm.vue';
    import AsideDrawer from '@/Components/AsideDrawer.vue';
    import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue';
    import BaseButton from '@/Components/BaseButton.vue';
    import BaseButtons from '@/Components/BaseButtons.vue';
    import CardBox from '@/Components/CardBox.vue';
    import CoreTable from '@/Components/CoreTable.vue';
    import FormField from '@/Components/FormField.vue';
    import FormControl from '@/Components/FormControl.vue';
    import Checkbox from '@/Components/Checkbox.vue';
    import BaseIcon from '@/Components/BaseIcon.vue';
    import IconPicker from '@/Components/IconPicker.vue';

    // Props
    const props = defineProps({
        masterlist: {
            type: Array,
            default: () => []
        },
        parentMenus: {
            type: Array,
            default: () => []
        }
    });

    // Reactive state
    const showDetails = ref(false);
    const showIconPicker = ref(false);
    const isConfirmOpen = ref(false);
    const deleteMessage = ref('');
    const isSuccessOpen = ref(false);
    const successMessage = ref('');
    const successTitle = ref('');

    // Form
    const form = useForm({
        id: null,
        app_id: 1,
        name: '',
        group: '',
        route: '',
        parent_id: 0,
        sort_order: 0,
        is_active: true,
        icon: '',
    });

    const normalizeStatus = (s) => {
        if (s === true || s === 1 || s === "ACTIVE" || s === "A") return "A";
        if (s === false || s === 0 || s === "INACTIVE" || s === "I") return "I";
        return s;
    };
    // Computed properties
    const tableRows = computed(() => {
        const rows = Array.isArray(props.masterlist)
            ? props.masterlist
            : props.masterlist?.data ?? [];
        return rows.map((r) => ({
            ...r,
            isactive: normalizeStatus(r?.isactive ?? r?.is_active ?? r?.status),
        }));
    });

    const parentMenuOptions = computed(() => {
        // Format parent menus for FormControl options
        const options = [
            { value: 0, label: 'Root Menu' }
        ];

        props.parentMenus.forEach(menu => {
            options.push({
                value: menu.id,
                label: menu.name
            });
        });

        return options;
    });

    const appOptions = ref([{ value: 1, label: 'WMS' }]);

    const loadApps = async () => {
        try {
            const res = await axios.get('/admin/core-apps');
            if (Array.isArray(res.data) && res.data.length) {
                appOptions.value = res.data.map(a => ({ value: a.id, label: a.name || a.code || `App ${a.id}` }));
                if (!form.app_id) {
                    form.app_id = appOptions.value[0]?.value ?? 1;
                }
            }
        } catch (e) {
            // keep default option
            form.app_id = form.app_id || 1;
        }
    };
    onMounted(() => {
        loadApps();
    });

    const userHeader = [
        { label: 'Name', fieldName: 'name', type: 'link' },
        { label: 'Route', fieldName: 'route' },
        { label: 'Icon', fieldName: 'icon' },
        { label: 'Parent', fieldName: 'parent_name' },
        { label: 'Order', fieldName: 'sort_order', type: 'number' },
        { label: 'Status', fieldName: 'isactive', type: 'slot' }
    ];

    const drawerTitle = computed(() => {
        return form.id ? "Edit Menu" : "Add Menu";
    });

    // Methods
    const onAddNewMenu = () => {
        form.reset();
        form.app_id = appOptions.value[0]?.value ?? 1;
        form.is_active = true;
        form.sort_order = 0;
        form.parent_id = 0;
        form.group = '';
        showDetails.value = true;
    };

    const onIconSelected = (iconName) => {
        form.icon = iconName;
    };

    const openLink = (row) => {
        form.id = row.id;
        form.name = row.name;
        form.route = row.route;
        form.icon = row.icon || '';
        form.sort_order = row.sort_order || 0;

        const v = row.isactive ?? row.is_active ?? row.status;
        form.is_active = v === true || v === 1 || v === "ACTIVE" || v === "A";

        form.parent_id = row.parent_id || 0;

        showDetails.value = true;
    };

    const closeDrawer = () => {
        showDetails.value = false;
        form.reset();
        form.parent_id = 0;
        form.app_id = appOptions.value[0]?.value ?? 1;
        form.group = '';
    };

    const submit = () => {
        if (!form.name.trim()) {
            alert("Menu name is required");
            return;
        }

        if (!form.route.trim()) {
            alert("Route is required");
            return;
        }

        // ensure app_id present
        if (!form.app_id) {
            form.app_id = appOptions.value[0]?.value ?? 1;
        }
        // ensure group present (backend requires on update)
        if (!form.group || !form.group.trim()) {
            const parent = parentMenuOptions.value.find(p => p.value === form.parent_id);
            form.group = parent?.label || 'General';
        }

        const normalizePayload = (data) => {
            const parentIdNum = Number(data.parent_id ?? 0);
            return {
                ...data,
                parent_id: parentIdNum > 0 ? parentIdNum : null,
                sort_order: Number(data.sort_order ?? 0),
                is_active: data.is_active ? 1 : 0,
                app_id: Number(data.app_id ?? (appOptions.value[0]?.value ?? 1)),
                group: (data.group ?? '').toString().trim(),
            };
        };

        if (form.id) {
            // Update existing menu
            form.transform((data) => ({
                ...normalizePayload(data),
                _method: 'PUT'
            })).put(route('wms.menu.update', form.id), {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    successTitle.value = "Success";
                    successMessage.value = "Menu updated successfully!";
                    isSuccessOpen.value = true;
                },
                onFinish: () => {
                    if (form.wasSuccessful) {
                        setTimeout(() => {
                            closeDrawer();
                            router.reload({ only: ['masterlist', 'parentMenus'] });
                        }, 1000);
                    }
                },
                onError: (errors) => {
                    if (errors.message) {
                        alert(errors.message);
                    } else {
                        alert("Failed to update menu. Please check the form.");
                    }
                }
            });
        } else {
            // Create new menu
            form.transform((data) => ({
                ...normalizePayload(data)
            })).post(route('wms.menu.store'), {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    successTitle.value = "Success";
                    successMessage.value = "Menu created successfully!";
                    isSuccessOpen.value = true;
                },
                onFinish: () => {
                    if (form.wasSuccessful) {
                        setTimeout(() => {
                            closeDrawer();
                            router.reload({ only: ['masterlist', 'parentMenus'] });
                        }, 1000);
                    }
                },
                onError: (errors) => {
                    console.error("Create error:", errors);
                    if (errors.message) {
                        alert(errors.message);
                    } else {
                        alert("Failed to create menu. Please check the form.");
                    }
                }
            });
        }
    };

    const onDelete = () => {
        if (!form.id) {
            alert("No menu selected for deletion");
            return;
        }

        // Check if menu has children
        const hasChildren = props.masterlist.some(menu => menu.parent_id === form.id);
        if (hasChildren) {
            deleteMessage.value = "This menu has submenus. Delete all submenus first before deleting this menu.";
        } else {
            deleteMessage.value = "Once deleted, you cannot undo this action!";
        }

        isConfirmOpen.value = true;
    };

    const onConfirmDelete = () => {
        isConfirmOpen.value = false;

        router.delete(route('wms.admin.menu.destroy', form.id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                alert("Menu deleted successfully!");
                closeDrawer();
                router.reload({ only: ['masterlist', 'parentMenus'] });
            },
            onError: (errors) => {
                console.error("Delete error:", errors);
                if (errors.message) {
                    alert(errors.message);
                } else {
                    alert("Failed to delete menu");
                }
            }
        });
    };

    const onCancelDelete = () => {
        isConfirmOpen.value = false;
    };

    const closeSuccessDialog = () => {
        isSuccessOpen.value = false;
    };
    </script>
