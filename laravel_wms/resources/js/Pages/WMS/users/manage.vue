<template>
    <AdminLayout>
        <CardBox>
            <SectionTitleLineWithButton
                :icon="'mdiAccount'"
                :title="(props.action === 'Add' ? 'Add User' : 'Update User') + (fullUserName ? ': ' + fullUserName : '')"
                main
            >
                <BaseButton @click="emit('triggerTopRightButton', 'Lists')" :icon="'mdiViewList'" label="User Lists" color="contrast" small />
            </SectionTitleLineWithButton>

            <FormWizard
                @on-complete="onConfirm"
                color="#2563eb"
                step-size="xs"
            >
                <TabContent title="User Details" icon="mdiAccount" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
                    <!-- Error Display -->
                    <div v-if="formErrors.length" class="flex md12 mb-4 text-danger">
                        <ul>
                            <li v-for="(err, i) in formErrors" :key="i">{{ err }}</li>
                        </ul>
                    </div>

                    <!-- User Details Fields -->
                    <FormField label="User Name" :error="!!form.errors.name" :error-messages="form.errors.name" required>
                        <FormControl v-model="form.name" type="text" />
                    </FormField>
                    <FormField label="First Name" :error="!!form.errors.first_name" :error-messages="form.errors.first_name" required>
                        <FormControl v-model="form.first_name" type="text" />
                    </FormField>
                    <FormField label="Last Name" :error="!!form.errors.last_name" :error-messages="form.errors.last_name" required>
                        <FormControl v-model="form.last_name" type="text" />
                    </FormField>
                    <FormField label="Email" :error="!!form.errors.email" :error-messages="form.errors.email" required>
                        <FormControl v-model="form.email" type="email" />
                    </FormField>
                    <FormField label="User Type" :error="!!form.errors.user_type" :error-messages="form.errors.user_type" required>
                        <FormControl v-if="props.action === 'Add'" v-model="form.user_type" type="text" />
                        <FormControl v-else :model-value="form.user_type" type="text" disabled />
                    </FormField>
                    <FormField label="Role" :error="!!form.errors.member_role" :error-messages="form.errors.member_role">
                        <FormControl v-model="form.member_role" :options="roleOptions" />
                    </FormField>
                    <FormField label="User Date" :error="!!form.errors.user_date" :error-messages="form.errors.user_date">
                        <FormControl v-model="form.user_date" type="date" />
                    </FormField>
                    <FormField label="Tenure (Days)" :error="!!form.errors.tenure" :error-messages="form.errors.tenure">
                        <FormControl
                            v-model="form.tenure"
                            type="number"
                            min="0"
                            @update:model-value="validateTenure"
                        />
                    </FormField>
                    <FormField label="Expiry Date">
                        <FormControl
                            v-model="form.expiry_date"
                            type="date"
                            @update:model-value="validateExpiryDate"
                        />
                        <!-- Remaining Days Indicator -->
                        <div v-if="form.expiry_date && !isNaN(remainingDays)" class="mt-2">
                            <span
                                class="text-xs px-2 py-1 rounded-full inline-flex items-center gap-1"
                                :class="{
                                    'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200': isExpired,
                                    'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200': isExpiryNear && !isExpired,
                                    'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': !isExpiryNear && !isExpired
                                }"
                            >
                                <BaseIcon
                                    :path="isExpired ? 'mdiAlertCircle' : (isExpiryNear ? 'mdiClockAlert' : 'mdiCheckCircle')"
                                    w="w-3.5"
                                    h="h-3.5"
                                />
                                <template v-if="isExpired">
                                    Account Expired
                                </template>
                                <template v-else-if="isExpiryNear">
                                    {{ remainingDays }} days remaining
                                </template>
                                <template v-else>
                                    {{ remainingDays }} days remaining
                                </template>
                            </span>
                        </div>
                    </FormField>
                    <FormField label="Warehouse" :error="!!form.errors.warehouse_id" :error-messages="form.errors.warehouse_id">
                        <FormControl v-model="form.warehouse_id" :options="warehouseOptions" />
                    </FormField>

                    <div class="flex items-center gap-2">
                        <span class="font-bold text-sm">Status</span>
                        <Checkbox v-model:checked="form.status" />
                    </div>

                    <!-- Password Section -->
                    <div v-if="props.formdata && props.formdata.id" class="col-span-2">
                        <div class="flex justify-between items-center mb-2">
                            <BaseButton
                                type="button"
                                small
                                color="info"
                                :label="showPasswordField ? 'Cancel' : 'Change Password'"
                                @click="togglePasswordField"
                            />
                        </div>
                        <p v-if="!showPasswordField" class="text-gray-500 text-sm italic">Leave blank to keep current password</p>
                    </div>

                    <div v-if="showPasswordField || !props.formdata || !props.formdata.id" class="col-span-2">
                        <!-- Password Requirements -->
                        <div class="mb-4 bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-100 dark:border-blue-800">
                            <div class="flex items-start">
                                <BaseIcon path="mdiInformation" class="text-blue-500 mt-0.5 mr-2" w="w-5" h="h-5" />
                                <div class="text-sm text-gray-600 dark:text-gray-300">
                                    <p class="font-semibold mb-1">Password Requirements</p>
                                    <ul class="list-disc pl-4 space-y-0.5 text-xs">
                                        <li>Must be at least 8 characters long</li>
                                        <li>Must meet at least 3 of the following criteria:</li>
                                        <ul class="list-disc pl-4 mt-0.5">
                                            <li>At least one uppercase letter (A-Z)</li>
                                            <li>At least one lowercase letter (a-z)</li>
                                            <li>At least one number (0-9)</li>
                                            <li>At least one special character (!@#$%^&*)</li>
                                        </ul>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <FormField
                            label="Password"
                            :error="!!form.errors.password"
                            :error-messages="form.errors.password"
                            :required="!props.formdata || !props.formdata.id"
                            class="mb-4"
                        >
                            <FormControl v-model="form.password" type="password" />
                        </FormField>

                        <!-- Strength Meter -->
                        <div v-if="form.password" class="mb-6 -mt-2 px-1">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    Password strength:
                                    <span :class="['font-bold', strengthColor]">{{ strengthLabel }}</span>
                                </span>
                            </div>
                            <div class="h-1.5 w-full bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden mb-2">
                                <div class="h-full transition-all duration-300" :class="strengthBarColor" :style="{ width: strengthWidth }"></div>
                            </div>

                            <div class="grid grid-cols-2 gap-1">
                                <div v-for="(valid, key) in validations" :key="key"
                                    class="flex items-center text-xs"
                                    :class="valid ? 'text-green-600' : 'text-gray-400'">
                                    <BaseIcon :path="valid ? 'mdiCheck' : 'mdiCircleSmall'" w="w-3.5" h="h-3.5" class="mr-1" />
                                    {{ validationLabels[key] }}
                                </div>
                            </div>
                        </div>

                        <FormField
                            label="Confirm Password"
                            :error="!!form.errors.password_confirmation"
                            :error-messages="form.errors.password_confirmation"
                            :required="!props.formdata || !props.formdata.id"
                            class="mb-4"
                        >
                            <div>
                                <FormControl v-model="form.password_confirmation" type="password" />
                                <div v-if="form.password_confirmation" class="flex items-center text-xs mt-1"
                                    :class="passwordMatch ? 'text-green-500' : 'text-red-500'">
                                    <BaseIcon :path="passwordMatch ? 'mdiCheck' : 'mdiClose'" w="w-3.5" h="h-3.5" class="mr-1" />
                                    {{ passwordMatch ? 'Passwords match' : 'Passwords do not match' }}
                                </div>
                            </div>
                        </FormField>
                    </div>
                </TabContent>

                <TabContent title="Menu Rights" icon="mdiSecurity">
                    <!-- Role Selection -->
                    <div class="role-selection-container mb-6">
                        <FormField label="Select Role">
                            <FormControl
                                v-model="selectedRole"
                                label="Load permissions from role"
                                :options="roleOptions"
                                class="role-select"
                                @update:model-value="onRoleChange"
                            />
                        </FormField>
                        <p class="text-xs text-gray-500 mt-1">Select a role to load its menu permissions</p>
                    </div>

                    <!-- Select All Checkbox -->
                    <div v-if="menus.length > 0" class="select-all-container mb-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <div class="flex items-center">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleSelectAll"
                                class="mr-2 w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 focus:ring-2"
                            />
                            <span class="font-medium text-gray-700 dark:text-gray-300">Select All Menus (with Manage Permission)</span>
                        </div>
                    </div>

                    <div v-if="menus.length > 0" class="groups-grid">
                        <div v-for="grp in groupedMenus" :key="grp.group" class="group-card">
                            <div class="group-header">
                                <div class="flex items-center group-left">
                                    <input
                                        type="checkbox"
                                        :checked="isGroupAllSelected(grp)"
                                        @change="toggleGroupSelection(grp)"
                                        class="mr-2 w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 focus:ring-2"
                                    />
                                    <div class="group-title">{{ grp.group }}</div>
                                </div>
                                <div class="group-actions">
                                    <button class="link-btn" @click="clearGroupSelection(grp)">
                                        Clear Group
                                    </button>
                                </div>
                            </div>
                            <div class="group-body">
                                <div v-for="menu in grp.items.filter(m => !hasChildren(m))" :key="menu.id" class="group-row">
                                    <div class="row-left">
                                        <input
                                            type="checkbox"
                                            :checked="menu.selected"
                                            @change="toggleMenuSelection(menu)"
                                            class="menu-item-checkbox"
                                        />
                                        <span class="ml-2 text-sm">{{ menu.name }}</span>
                                    </div>
                                    <div v-if="menu.selected" class="row-right">
                                        <div class="perm-item">
                                            <input
                                                type="radio"
                                                :name="`perm-${menu.id}`"
                                                :checked="menu.manage"
                                                @change="setPermission(menu, 'manage')"
                                                class="menu-perm-radio"
                                            />
                                            <span class="ml-1 text-xs">Manage</span>
                                        </div>
                                        <div class="perm-item">
                                            <input
                                                type="radio"
                                                :name="`perm-${menu.id}`"
                                                :checked="menu.view"
                                                @change="setPermission(menu, 'view')"
                                                class="menu-perm-radio"
                                            />
                                            <span class="ml-1 text-xs">View</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else-if="isLoadingMenus" class="text-center py-8">
                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                        <p class="mt-2 text-gray-500">Loading menus...</p>
                    </div>

                    <div v-else class="text-center py-8 text-gray-500">
                        <p>No menus available</p>
                    </div>
                </TabContent>
            </FormWizard>
        </CardBox>
     <SwalConfirm
                v-model="isConfirmOpen"
                type="question"
                title="Are you sure"
                :text="confirmMessage"
                confirmText="Yes"
                cancelText="Cancel"
                @confirm="submit"
                @cancel="onCancelDelete"
            />
    </AdminLayout>
</template>

<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { useForm, usePage } from "@inertiajs/vue3";
import { ref, watch, onMounted, onUnmounted, computed, nextTick } from "vue";
import BaseButton from '@/Components/BaseButton.vue'
import BaseIcon from '@/Components/BaseIcon.vue'
import CardBox from '@/Components/CardBox.vue'
import FormControl from '@/Components/FormControl.vue'
import FormField from '@/Components/FormField.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import FormWizard from '@/Components/FormWizard.vue'
import TabContent from '@/Components/TabContent.vue'
import Checkbox from '@/Components/Checkbox.vue'
import axios from "axios";
import { toast } from 'vue3-toastify';
import SwalConfirm from "@/Components/SwalConfirm.vue";

const props = defineProps({
    action: String,
    formdata: Object,
    roles: Array,
    warehouses: Array,
});

const emit = defineEmits(["triggerTopRightButton"]);

// Form initialization
const page = usePage()
const form = useForm({
    _token: page.props.csrf_token,
    name: "",
    first_name: "",
    last_name: "",
    email: "",
    user_type: "",
    user_date: "",
    tenure: "",
    expiry_date: "",
    warehouse_id: null,
    password: "",
    password_confirmation: "",
    member_role: null,
    status: false,
    menu_permissions: [],
});

const isConfirmOpen = ref(false);
const confirmMessage = ref('')
const formErrors = ref([])
const showPasswordField = ref(false)

// Flags to prevent circular updates
const isUpdatingFromTenure = ref(false);
const isUpdatingFromExpiry = ref(false);

const onConfirm = () => {
    // Validate form first
    const validationErrors = validateForm();
    if (validationErrors.length > 0) {
        formErrors.value = validationErrors;
        toast.error('Please fix the form errors');
        return;
    }

    // Set confirmation message based on action
    const actionText = props.formdata?.id ? 'update' : 'create';
    confirmMessage.value = `You want to ${actionText} this user?`;
    isConfirmOpen.value = true;
};

const onCancelDelete = () => {
    isConfirmOpen.value = false;
};

// Validation labels
const validationLabels = {
    length: '8+ characters',
    upper: 'Uppercase letter',
    lower: 'Lowercase letter',
    number: 'Number',
    special: 'Special character'
}

// Full user name for display
const fullUserName = computed(() => {
    if (props.formdata?.id) {
        return `${props.formdata.first_name || ''} ${props.formdata.last_name || ''}`.trim();
    }
    if (form.first_name || form.last_name) {
        return `${form.first_name || ''} ${form.last_name || ''}`.trim();
    }
    return '';
});

const togglePasswordField = () => {
    showPasswordField.value = !showPasswordField.value
    if (!showPasswordField.value) {
        form.password = ''
        form.password_confirmation = ''
    }
}

// Role options
const allRoles = ref([]);
const roleOptions = computed(() => {
    return allRoles.value.map(role => ({
        id: role.id,
        label: role.code ? `${role.name} (${role.code})` : role.name,
    }));
});

// Warehouse options
const warehouseOptions = computed(() => {
    if (!props.warehouses || !Array.isArray(props.warehouses)) {
        return [];
    }
    return props.warehouses.map(warehouse => ({
        id: warehouse.id,
        label: `${warehouse.code} - ${warehouse.description}`,
    }));
});

// Menus data
const menus = ref([]);
const isLoadingMenus = ref(false);
const selectedRole = ref(null);
let abortController = null;

// Password Validation
const validations = computed(() => {
    const pwd = form.password || ''
    return {
        length: pwd.length >= 8,
        upper: /[A-Z]/.test(pwd),
        lower: /[a-z]/.test(pwd),
        number: /[0-9]/.test(pwd),
        special: /[!@#$%^&*]/.test(pwd)
    }
})

const strengthScore = computed(() => {
    return Object.values(validations.value).filter(Boolean).length
})

const strengthLabel = computed(() => {
    const score = strengthScore.value
    if (score <= 1) return 'Very Weak'
    if (score === 2) return 'Weak'
    if (score === 3) return 'Medium'
    if (score === 4) return 'Strong'
    return 'Very Strong'
})

const strengthColor = computed(() => {
    const score = strengthScore.value
    if (score <= 1) return 'text-red-500'
    if (score === 2) return 'text-orange-500'
    if (score === 3) return 'text-yellow-500'
    if (score === 4) return 'text-blue-500'
    return 'text-green-600'
})

const strengthBarColor = computed(() => {
    const score = strengthScore.value
    if (score <= 1) return 'bg-red-500'
    if (score === 2) return 'bg-orange-500'
    if (score === 3) return 'bg-yellow-500'
    if (score === 4) return 'bg-blue-500'
    return 'bg-green-600'
})

const strengthWidth = computed(() => {
    return `${(strengthScore.value / 5) * 100}%`
})

const passwordMatch = computed(() => {
    return form.password && form.password_confirmation && form.password === form.password_confirmation
})

// Helper function to get today's date in YYYY-MM-DD format
const getTodayDate = () => {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

// Helper function to calculate expiry date from user_date and tenure
const calculateExpiryFromTenure = () => {
    if (form.user_date && form.tenure && !isNaN(parseInt(form.tenure))) {
        const startDate = new Date(form.user_date);
        const tenureDays = parseInt(form.tenure);

        if (!isNaN(startDate.getTime()) && tenureDays >= 0) {
            const expiryDate = new Date(startDate.getTime() + tenureDays * 24 * 60 * 60 * 1000);

            const year = expiryDate.getFullYear();
            const month = String(expiryDate.getMonth() + 1).padStart(2, '0');
            const day = String(expiryDate.getDate()).padStart(2, '0');
            form.expiry_date = `${year}-${month}-${day}`;
            return true;
        }
    }
    form.expiry_date = '';
    return false;
};

const calculateTenureFromExpiry = () => {
    if (form.user_date && form.expiry_date) {
        const startDate = new Date(form.user_date);
        const endDate = new Date(form.expiry_date);

        if (!isNaN(startDate.getTime()) && !isNaN(endDate.getTime())) {
            const timeDiff = endDate.getTime() - startDate.getTime();
            const daysDiff = Math.round(timeDiff / (1000 * 3600 * 24));

            if (daysDiff >= 0) {
                form.tenure = daysDiff;
                return true;
            } else {
                toast.warning('Expiry date cannot be before user date');
                form.expiry_date = '';
                return false;
            }
        }
    }
    return false;
};

// Validation functions
const validateTenure = () => {
    if (form.tenure && form.tenure < 0) {
        toast.warning('Tenure cannot be negative');
        form.tenure = 0;
        calculateExpiryFromTenure();
    }
};

const validateExpiryDate = () => {
    if (form.user_date && form.expiry_date) {
        const startDate = new Date(form.user_date);
        const endDate = new Date(form.expiry_date);

        if (endDate < startDate) {
            toast.warning('Expiry date cannot be before user date');
            form.expiry_date = '';
            return false;
        }
    }
    return true;
};

// Remaining days calculation
const remainingDays = computed(() => {
    if (!form.expiry_date) return null;
    const today = new Date();
    const expiryDate = new Date(form.expiry_date);
    const diffTime = expiryDate - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
});

const isExpiryNear = computed(() => {
    return remainingDays.value !== null && remainingDays.value <= 30 && remainingDays.value > 0;
});

const isExpired = computed(() => {
    return remainingDays.value !== null && remainingDays.value <= 0;
});

// Watchers for date calculations
watch(
    [() => form.user_date, () => form.tenure],
    ([newUserDate, newTenure]) => {
        if (!isUpdatingFromExpiry.value && newUserDate && newTenure !== undefined && newTenure !== null) {
            isUpdatingFromTenure.value = true;
            if (newUserDate && newTenure) {
                const startDate = new Date(newUserDate);
                const tenureDays = parseInt(newTenure);

                if (!isNaN(startDate.getTime()) && !isNaN(tenureDays) && tenureDays >= 0) {
                    const expiryDate = new Date(startDate.getTime() + tenureDays * 24 * 60 * 60 * 1000);
                    const year = expiryDate.getFullYear();
                    const month = String(expiryDate.getMonth() + 1).padStart(2, '0');
                    const day = String(expiryDate.getDate()).padStart(2, '0');
                    form.expiry_date = `${year}-${month}-${day}`;
                } else if (tenureDays === 0) {
                    form.expiry_date = newUserDate;
                } else {
                    form.expiry_date = '';
                }
            } else {
                form.expiry_date = '';
            }
            isUpdatingFromTenure.value = false;
        }
    },
    { immediate: true }
);

watch(
    [() => form.user_date, () => form.expiry_date],
    ([newUserDate, newExpiryDate]) => {
        if (!isUpdatingFromTenure.value && newUserDate && newExpiryDate) {
            isUpdatingFromExpiry.value = true;
            calculateTenureFromExpiry();
            isUpdatingFromExpiry.value = false;
        }
    },
    { immediate: true }
);

// Menu helper functions
const hasChildren = (menu) => {
    return menus.value.some(m => m.parent_id == menu.id);
};

const getChildren = (menu) => {
    return menus.value.filter(m => m.parent_id == menu.id);
};

// Computed property for "Select All" checkbox
const allSelected = computed({
    get() {
        const rows = menus.value || [];
        return rows.length > 0 && rows.every(m => m.selected);
    },
    set(value) {
        menus.value.forEach(m => {
            m.selected = value;
            if (value) {
                m.manage = true;
                m.view = false;
            } else {
                m.manage = false;
                m.view = false;
            }
        });
    }
});

const groupedMenus = computed(() => {
    const groups = {};
    menus.value.forEach(m => {
        const key = m.group || 'Others';
        if (!groups[key]) groups[key] = [];
        groups[key].push(m);
    });
    return Object.entries(groups).map(([group, items]) => ({ group, items }));
});

const isGroupAllSelected = (grp) => {
    const selectableItems = grp.items.filter(m => !hasChildren(m) || !m.selected);
    return selectableItems.length > 0 && selectableItems.every(m => m.selected);
};

const toggleGroupSelection = (grp) => {
    const allSelected = isGroupAllSelected(grp);
    grp.items.forEach(m => {
        if (allSelected) {
            m.selected = false;
            m.manage = false;
            m.view = false;
        } else {
            m.selected = true;
            m.manage = true;
            m.view = false;
        }
    });
    updateParentSelections();
};

const clearGroupSelection = (grp) => {
    grp.items.forEach(m => {
        m.selected = false;
        m.manage = false;
        m.view = false;
    });
    updateParentSelections();
};

const toggleMenuSelection = (menu) => {
    if (hasChildren(menu)) {
        const children = getChildren(menu);
        const allSelected = children.every(child => child.selected);

        children.forEach(child => {
            child.selected = !allSelected;
            if (child.selected) {
                child.manage = true;
                child.view = false;
            } else {
                child.manage = false;
                child.view = false;
            }
        });

        menu.selected = children.some(child => child.selected);
        if (menu.selected) {
            const hasManageChild = children.some(child => child.manage);
            menu.manage = hasManageChild;
            menu.view = !hasManageChild;
        } else {
            menu.manage = false;
            menu.view = false;
        }
    } else {
        menu.selected = !menu.selected;
        if (menu.selected) {
            menu.manage = true;
            menu.view = false;
            if (menu.parent_id) {
                updateParentSelection(menu.parent_id);
            }
        } else {
            menu.manage = false;
            menu.view = false;
            if (menu.parent_id) {
                updateParentSelection(menu.parent_id);
            }
        }
    }
};

const updateParentSelection = (parentId) => {
    const parentMenu = menus.value.find(m => m.id === parentId);
    if (!parentMenu) return;

    const children = getChildren(parentMenu);
    const selectedChildren = children.filter(child => child.selected);

    if (selectedChildren.length > 0) {
        parentMenu.selected = true;
        const hasManageChild = selectedChildren.some(child => child.manage);
        parentMenu.manage = hasManageChild;
        parentMenu.view = !hasManageChild;

        if (parentMenu.parent_id) {
            updateParentSelection(parentMenu.parent_id);
        }
    } else {
        parentMenu.selected = false;
        parentMenu.manage = false;
        parentMenu.view = false;

        if (parentMenu.parent_id) {
            updateParentSelection(parentMenu.parent_id);
        }
    }
};

const updateParentSelections = () => {
    const parentMenus = menus.value.filter(m => hasChildren(m));

    // Sort by depth descending to process children first
    parentMenus.sort((a, b) => {
        const depthA = getMenuDepth(a);
        const depthB = getMenuDepth(b);
        return depthB - depthA;
    });

    parentMenus.forEach(parentMenu => {
        const children = getChildren(parentMenu);
        const selectedChildren = children.filter(child => child.selected);

        if (selectedChildren.length > 0) {
            parentMenu.selected = true;
            const hasManageChild = selectedChildren.some(child => child.manage);
            parentMenu.manage = hasManageChild;
            parentMenu.view = !hasManageChild;
        } else {
            parentMenu.selected = false;
            parentMenu.manage = false;
            parentMenu.view = false;
        }
    });
};

const getMenuDepth = (menu, depth = 0) => {
    if (!menu.parent_id) return depth;
    const parent = menus.value.find(m => m.id == menu.parent_id);
    return parent ? getMenuDepth(parent, depth + 1) : depth;
};

const setPermission = (menu, permissionType) => {
    if (!menu.selected) return;

    if (permissionType === 'manage') {
        menu.manage = true;
        menu.view = false;
    } else {
        menu.manage = false;
        menu.view = true;
    }

    if (hasChildren(menu)) {
        getChildren(menu).forEach(child => {
            if (child.selected) {
                child.manage = menu.manage;
                child.view = menu.view;
            }
        });
    }

    if (menu.parent_id) {
        updateParentPermission(menu.parent_id);
    }
};

const updateParentPermission = (parentId) => {
    const parentMenu = menus.value.find(m => m.id === parentId);
    if (!parentMenu || !parentMenu.selected) return;

    const children = getChildren(parentMenu);
    const selectedChildren = children.filter(child => child.selected);

    if (selectedChildren.length === 0) return;

    const hasManageChild = selectedChildren.some(child => child.manage);
    parentMenu.manage = hasManageChild;
    parentMenu.view = !hasManageChild;

    if (parentMenu.parent_id) {
        updateParentPermission(parentMenu.parent_id);
    }
};

const toggleSelectAll = () => {
    allSelected.value = !allSelected.value;
};

const loadMenus = async () => {
    if (abortController) {
        abortController.abort();
    }
    abortController = new AbortController();

    try {
        isLoadingMenus.value = true;
        const response = await axios.get(`/admin/menus`, {
            signal: abortController.signal
        });

        menus.value = response.data.map(menu => ({
            ...menu,
            selected: false,
            manage: false,
            view: false,
            hasPermission: false,
            is_parent: false
        }));

        // Identify parent menus
        menus.value.forEach(menu => {
            menu.is_parent = menus.value.some(m => m.parent_id == menu.id);
        });

        // Load user permissions if editing existing user
        if (props.formdata?.id) {
            await loadUserMenuPermissions(props.formdata.id);
        }

        // Load role permissions if role is selected
        if (selectedRole.value) {
            await loadRoleMenuPermissions(selectedRole.value);
        }
    } catch (error) {
        if (!axios.isCancel(error)) {
            console.error('Error loading menus:', error);
            toast.error('Failed to load menus');
            menus.value = [];
        }
    } finally {
        isLoadingMenus.value = false;
        abortController = null;
    }
};

const loadRoleMenuPermissions = async (roleId) => {
    try {
        const response = await axios.get(`/admin/role/${roleId}/menus`);
        const rolePermissions = response.data;

        // Only load role permissions if user doesn't have custom permissions
        // Check if user has any permissions set in core_usermenus
        if (props.formdata?.id) {
            const userPermissionsResponse = await axios.get(`/admin/user/${props.formdata.id}/menus`);
            if (userPermissionsResponse.data.length > 0) {
                // User has custom permissions, don't override with role
                return;
            }
        }

        menus.value.forEach(menu => {
            const permission = rolePermissions.find(p => p.id === menu.id);
            if (permission) {
                menu.selected = true;
                if (permission.permission === 'manage') {
                    menu.manage = true;
                    menu.view = false;
                } else {
                    menu.manage = false;
                    menu.view = true;
                }
            } else {
                menu.selected = false;
                menu.manage = false;
                menu.view = false;
            }
        });

        updateParentSelections();
    } catch (error) {
        console.error('Error loading role permissions:', error);
        toast.error('Failed to load role permissions');
    }
};

const loadUserMenuPermissions = async (userId) => {
    try {
        const response = await axios.get(`/admin/user/${userId}/menus`);
        const userPermissions = response.data;

        if (userPermissions.length > 0) {
            menus.value.forEach(menu => {
                const permission = userPermissions.find(p => p.id === menu.id);
                if (permission) {
                    menu.selected = true;
                    if (permission.permission === 'manage') {
                        menu.manage = true;
                        menu.view = false;
                    } else {
                        menu.manage = false;
                        menu.view = true;
                    }
                } else {
                    menu.selected = false;
                    menu.manage = false;
                    menu.view = false;
                }
            });

            updateParentSelections();
        }
    } catch (error) {
        console.error('Error loading user permissions:', error);
        toast.error('Failed to load user permissions');
    }
};

const onRoleChange = async (roleId) => {
    selectedRole.value = roleId;
    if (roleId) {
        // Clear current selections
        menus.value.forEach(menu => {
            menu.selected = false;
            menu.manage = false;
            menu.view = false;
        });

        await loadRoleMenuPermissions(roleId);
    }
};

const validateForm = () => {
    const errors = [];

    if (!form.name?.trim()) errors.push('User name is required');
    if (!form.first_name?.trim()) errors.push('First name is required');
    if (!form.last_name?.trim()) errors.push('Last name is required');
    if (!form.email?.trim()) errors.push('Email is required');
    if (!form.user_type?.trim()) errors.push('User type is required');

    // Password validation for new users or when password field is shown
    if ((!props.formdata?.id || showPasswordField.value) && form.password) {
        if (form.password.length < 8) {
            errors.push('Password must be at least 8 characters');
        }

        const strengthCount = Object.values(validations.value).filter(Boolean).length;
        if (strengthCount < 3) {
            errors.push('Password must meet at least 3 of the 5 strength requirements');
        }

        if (form.password !== form.password_confirmation) {
            errors.push('Passwords do not match');
        }
    } else if (!props.formdata?.id && !form.password) {
        errors.push('Password is required for new users');
    }

    return errors;
};

// Submit function
const submit = () => {
    // Validate form
    const validationErrors = validateForm();
    if (validationErrors.length > 0) {
        formErrors.value = validationErrors;
        toast.error('Please fix the form errors');
        return;
    }

    updateParentSelections();

    // Prepare menu permissions
    const selectedMenus = menus.value.filter(menu => menu.selected);

    // Add implied parent menus
    const impliedParentIds = new Set();
    selectedMenus.forEach(menu => {
        if (menu.parent_id && menu.parent_id != 0) {
            const parentExists = selectedMenus.some(m => m.id == menu.parent_id);
            if (!parentExists) {
                impliedParentIds.add(menu.parent_id);
            }
        }
    });

    const impliedParents = Array.from(impliedParentIds).map(parentId => {
        const children = selectedMenus.filter(m => m.parent_id == parentId);
        const hasManage = children.some(c => c.manage);
        return {
            menu_id: parentId,
            permission: hasManage ? 'manage' : 'view'
        };
    });

    const explicitMenus = selectedMenus.map(menu => ({
        menu_id: menu.id,
        permission: menu.manage ? 'manage' : (menu.view ? 'view' : 'none')
    }));

    form.menu_permissions = [...explicitMenus, ...impliedParents];

    // Handle status conversion
    const originalStatus = !!form.status;
    form.status = originalStatus ? 'A' : 'I';

    // Submit form
    const submitAction = props.formdata?.id
        ? form.put(route("admin.user.update", props.formdata.id))
        : form.post(route("admin.user.store"));

    isConfirmOpen.value = false;

    submitAction.then(() => {
        toast.success(`User ${props.formdata?.id ? 'updated' : 'created'} successfully`);
        emit('triggerTopRightButton', 'Lists');
    }).catch(() => {
        form.status = originalStatus;
        toast.error(`Failed to ${props.formdata?.id ? 'update' : 'create'} user`);
    });
};

const loadFullUserDetails = async (userId) => {
    try {
        const resp = await axios.get(`/admin/user/${userId}`);
        const u = resp.data || {};
        form.user_type = u.user_type ?? form.user_type;
        form.member_role = u.member_role ?? form.member_role;
        form.first_name = u.first_name ?? form.first_name;
        form.last_name = u.last_name ?? form.last_name;
    } catch (e) {
        console.error('Failed to load user details', e);
        toast.error('Failed to load user details');
    }
};

const resetForm = () => {
    form.reset();
    form.clearErrors();
    formErrors.value = [];
};

// Watch for formdata changes
watch(() => props.formdata, async (newData) => {
    if (newData?.id) {
        // Editing existing user
        form.name = newData.name || "";
        form.first_name = newData.first_name || "";
        form.last_name = newData.last_name || "";
        form.email = newData.email || "";
        form.user_type = newData.user_type || newData.type || "";
        form.member_role = newData.member_role || null;
        form.user_date = newData.user_date || "";
        form.tenure = newData.tenure || "";
        form.warehouse_id = newData.warehouse_id || null;
        form.status = (newData.status === 'A');
        form.password = "";
        form.password_confirmation = "";
        showPasswordField.value = false;

        // Reload menus and user permissions
        if (menus.value.length > 0) {
            await loadUserMenuPermissions(newData.id);
        }

        // Calculate expiry date if needed
        if (form.user_date && form.tenure) {
            await nextTick();
            calculateExpiryFromTenure();
        }
    } else {
        // New user - set default values
        resetForm();
        showPasswordField.value = true;

        // Set user_date to today's date
        form.user_date = getTodayDate();

        // Set tenure to 365 days
        form.tenure = 365;

        // Calculate expiry date (today + 365 days)
        await nextTick();
        calculateExpiryFromTenure();

        // Reset menu selections for new user
        if (menus.value.length > 0) {
            menus.value.forEach(menu => {
                menu.selected = false;
                menu.manage = false;
                menu.view = false;
            });
        }
    }
}, { immediate: true });

// Sync selectedRole when role field changes
watch(() => form.member_role, async (val) => {
    const id = typeof val === 'object' ? val?.id : val;
    selectedRole.value = id || null;
    if (id && menus.value.length > 0) {
        await onRoleChange(id);
    }
}, { immediate: true });

// Cleanup on unmount
onUnmounted(() => {
    if (abortController) abortController.abort();
});

// Initialize
onMounted(async () => {
    if (props.roles && Array.isArray(props.roles)) {
        allRoles.value = props.roles;

        if (form.member_role && typeof form.member_role !== 'object') {
            const match = roleOptions.value.find(r => r.id === form.member_role);
            if (match) form.member_role = match;
        }
    }

    await loadMenus();

    if (props.formdata?.id && !form.user_type) {
        await loadFullUserDetails(props.formdata.id);
    }

    // If it's a new user and user_date is not set yet (fallback), set it now
    if (!props.formdata?.id && !form.user_date) {
        form.user_date = getTodayDate();
        form.tenure = 365;
        await nextTick();
        calculateExpiryFromTenure();
    }
});
</script>

<style scoped>
/* Keep all your existing styles here */
.current-app {
    border: 1px solid #bfdbfe;
}
.dark .current-app {
    border-color: #1e3a8a;
}

.role-selection-container {
    margin-bottom: 1.5rem;
}

.role-select {
    width: 100%;
}

.select-all-container {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-bottom: 1.5rem;
}
.dark .select-all-container {
    border-color: #4b5563;
    background-color: #1f2937;
}

.groups-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1rem;
}

.group-card {
    background-color: #ffffff;
    color: inherit;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}
.dark .group-card {
    background-color: #1f2937;
    border-color: #374151;
}

.group-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    background-color: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}
.dark .group-header {
    background-color: #111827;
    border-bottom-color: #374151;
}

.group-left {
    display: flex;
    align-items: center;
}

.group-title {
    font-weight: 600;
    font-size: 0.95rem;
    color: #111827;
}
.dark .group-title {
    color: #f9fafb;
}

.group-actions {
    display: flex;
    gap: 12px;
}

.link-btn {
    color: #3b82f6;
    font-size: 0.875rem;
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
    text-decoration: underline;
    transition: color 0.2s;
}

.link-btn:hover {
    color: #2563eb;
}

.group-body {
    padding: 12px 16px;
    max-height: 360px;
    overflow-y: auto;
}

.group-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #f3f4f6;
    transition: background-color 0.2s;
}
.dark .group-row {
    border-bottom-color: #374151;
}

.group-row:hover {
    background-color: #f9fafb;
}
.dark .group-row:hover {
    background-color: #1f2937;
}

.group-row:last-child {
    border-bottom: none;
}

.row-left {
    display: flex;
    align-items: center;
    flex: 1;
    min-width: 0;
    cursor: pointer;
}

.row-right {
    display: flex;
    align-items: center;
    gap: 16px;
    white-space: nowrap;
}

.perm-item {
    display: flex;
    align-items: center;
}

.perm-item span {
    font-size: 0.75rem;
    color: #6b7280;
    text-transform: uppercase;
    font-weight: 500;
}
.dark .perm-item span {
    color: #9ca3af;
}

.menu-item-checkbox {
    width: 18px;
    height: 18px;
    border-radius: 4px;
    border: 2px solid #d1d5db;
    background-color: white;
    cursor: pointer;
    transition: all 0.2s;
}
.dark .menu-item-checkbox {
    background-color: #374151;
    border-color: #6b7280;
}

.menu-item-checkbox:checked {
    background-color: #2563eb;
    border-color: #2563eb;
}
.dark .menu-item-checkbox:checked {
    background-color: #3b82f6;
    border-color: #3b82f6;
}

.menu-item-checkbox:focus {
    outline: 2px solid #93c5fd;
    outline-offset: 2px;
}

.menu-perm-radio {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 2px solid #d1d5db;
    background-color: white;
    cursor: pointer;
    transition: all 0.2s;
}
.dark .menu-perm-radio {
    background-color: #374151;
    border-color: #6b7280;
}

.menu-perm-radio:checked {
    background-color: #2563eb;
    border-color: #2563eb;
}
.dark .menu-perm-radio:checked {
    background-color: #3b82f6;
    border-color: #3b82f6;
}

.menu-perm-radio:focus {
    outline: 2px solid #93c5fd;
    outline-offset: 2px;
}

.group-header input[type="checkbox"] {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    border: 2px solid #d1d5db;
    background-color: white;
    cursor: pointer;
    transition: all 0.2s;
}
.dark .group-header input[type="checkbox"] {
    background-color: #374151;
    border-color: #6b7280;
}

.group-header input[type="checkbox"]:checked {
    background-color: #2563eb;
    border-color: #2563eb;
}
.dark .group-header input[type="checkbox"]:checked {
    background-color: #3b82f6;
    border-color: #3b82f6;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

@media (max-width: 768px) {
    .groups-grid {
        grid-template-columns: 1fr;
    }

    .group-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .row-right {
        width: 100%;
        justify-content: flex-start;
        padding-left: 28px;
    }
}

@media (max-width: 480px) {
    .group-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    .group-actions {
        align-self: flex-end;
    }
}
</style>
