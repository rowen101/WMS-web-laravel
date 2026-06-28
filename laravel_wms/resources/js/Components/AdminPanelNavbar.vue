<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { useGlobalStore } from '@/store/global-store'
import axios from 'axios';
import { mdiWarehouse } from '@mdi/js';
import Modal from '@/Components/Modal.vue'
import FormField from '@/Components/FormField.vue'
import FormControl from '@/Components/FormControl.vue'
import BaseButton from '@/Components/BaseButton.vue'
import Breadcrumb from '@/Components/Admin/Breadcrumb.vue'
import BaseIcon from '@/Components/BaseIcon.vue'
import QrcodeVue from 'qrcode.vue';

const props = defineProps();
const emit = defineEmits();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const warehouseName = computed(() => {
  const w = page.props?.auth?.warehouse
  return w ? `${w.code}` : ''
});
const userMenus = computed(() => page.props.userMenus || []);

// QR Code modal state
const showQRModal = ref(false)
const qrUrl = computed(() => {
    return import.meta.env.VITE_APP_URL || window.location.origin;
});

const openQRModal = () => {
  showQRModal.value = true
}

const closeQRModal = () => {
  showQRModal.value = false
}

const downloadAPK = () => {
  // You can update this URL to point to your actual APK download endpoint
  window.location.href = '/download/app.apk'
}

// Theme toggle
const globalStore = useGlobalStore()
const isDark = computed(() => globalStore.currentTheme === 'dark')
const toggleTheme = () => {
  globalStore.toggleDarkMode()
}

const toggleMobileSidebar = () => {
  emit('toggle-mobile-sidebar');
};

const toggleCollapse = () => {
  emit('toggle-collapse')
}

// Change Warehouse modal state
const showWarehouseModal = ref(false)
const warehouseOptions = ref([])
const selectedWarehouseId = ref(null)
const savingWarehouse = ref(false)
const openWarehouseModal = async () => {
  try {
    const [optionsResp, currentResp] = await Promise.all([
      axios.get('/wms/api/warehouse/user-warehouses'),
      axios.get('/wms/api/warehouse/current'),
    ])

    warehouseOptions.value = (optionsResp.data?.warehouses || []).map((w) => ({
      id: w.id,
      label: `${w.code} - ${w.description}`,
    }))

    if (currentResp.data?.warehouse?.id) {
      selectedWarehouseId.value = currentResp.data.warehouse.id
    } else if (warehouseOptions.value.length > 0) {
      selectedWarehouseId.value = warehouseOptions.value[0].id
    } else {
      selectedWarehouseId.value = null
    }
  } catch (e) {
    console.error('Failed to load warehouses', e)
  } finally {
    showWarehouseModal.value = true
  }
}

const saveWarehouse = async () => {
  if (!selectedWarehouseId.value) return
  savingWarehouse.value = true
  try {
    await axios.post('/wms/api/warehouse/select', {
      warehouse_id: selectedWarehouseId.value,
    })
    showWarehouseModal.value = false

    // Check if we are on the dashboard page
    if (route().current('wms.dashboard')) {
       router.get(route('wms.dashboard'), {}, {
        preserveState: true,
        preserveScroll: true
      })
    } else {
        window.location.reload();
    }

  } catch (e) {
    console.error('Failed to save warehouse', e)
  } finally {
    savingWarehouse.value = false
  }
}

// Search modal state
const showSearchModal = ref(false);
const searchQuery = ref('');

const getProperLink = (route) => {
  if (!route) return '#';
  if (route.startsWith('http')) return route;
  const cleanRoute = route.startsWith('/') ? route.substring(1) : route;
  return '/' + cleanRoute;
};

const flatMenus = computed(() => {
  const list = [];
  (userMenus.value || []).forEach((m) => {
    if (m?.submenus && Array.isArray(m.submenus) && m.submenus.length > 0) {
      m.submenus.forEach((s) => {
        list.push({
          id: s.id,
          name: s.name,
          route: s.route,
          icon: s.icon || m.icon,
          group: m.name
        });
      });
    } else {
      list.push({
        id: m.id,
        name: m.name,
        route: m.route,
        icon: m.icon
      });
    }
  });
  return list;
});

const filteredResults = computed(() => {
  const q = (searchQuery.value || '').trim().toLowerCase();
  if (!q) return flatMenus.value.slice(0, 5);
  return flatMenus.value
    .filter(item =>
      (item.name || '').toLowerCase().includes(q) ||
      (item.group || '').toLowerCase().includes(q)
    )
    .slice(0, 5);
});

const openSearchModal = () => {
  searchQuery.value = '';
  showSearchModal.value = true;
};

const closeSearch = () => {
  showSearchModal.value = false;
};

const goToRoute = (routePath) => {
  const link = getProperLink(routePath || '');
  if (link && link !== '#') {
    router.visit(link);
    closeSearch();
  }
};

const handleGlobalShortcut = (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    openSearchModal();
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleGlobalShortcut);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleGlobalShortcut);
});
</script>

<template>
  <header class="bg-backgroundSecondary shadow-sm border-b border-backgroundBorder sticky top-0 z-30">
    <div
      :class="[
        'flex items-center justify-between h-16 px-4 sm:px-6 lg:px-8 transition-all duration-300',
      ]"
    >
      <!-- Left side -->
      <div class="flex items-center">
        <!-- Mobile hamburger menu -->
        <button
          @click="toggleMobileSidebar"
          class="lg:hidden p-2 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 transition-colors duration-200"
        >
          <svg
            class="w-6 h-6"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"
            ></path>
          </svg>
        </button>

        <!-- Sidebar toggle for desktop -->
          <button
            @click="toggleCollapse"
            class="hidden lg:flex p-2   rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800"
          >
            <svg
              class="w-5 h-5"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M4 6h16M4 12h8m-8 6h16"
              />
            </svg>
          </button>
           <!-- Search trigger -->
        <button
          @click="openSearchModal"
          class="hidden md:flex items-center gap-3 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
          title="Search (Ctrl/Cmd + K)"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
          <span class="text-sm">Search...</span>
          <span class="ml-2 px-2 py-0.5 text-xs rounded border border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400">Ctrl K</span>
        </button>

      </div>

      <!-- Right side -->
      <div class="flex items-center space-x-4">

           <!-- Welcome message (desktop only) -->
        <div class="hidden lg:block ml-4">
          <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-400">
             {{ warehouseName }}
          </h1>
        </div>

        <!-- Mobile title -->
        <div class="lg:hidden ml-4">
          <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-400">
             {{ warehouseName }}
          </h1>
          <p class="text-sm text-gray-600 mt-1">

          </p>
        </div>
        <!-- Theme toggle -->
        <button
          @click="toggleTheme"
          :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
          class="p-2 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:text-white dark:hover:bg-gray-800 transition-colors duration-200"
        >
          <svg v-if="!isDark" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
          </svg>
          <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
          </svg>
        </button>

        <!-- User Menu -->
        <Dropdown align="right" width="64">
          <template #trigger>
            <button
              class="flex items-center space-x-3 p-2 rounded-lg transition-colors duration-200"
            >
              <div
                class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center text-white font-semibold text-sm"
              >
                {{ user?.name?.charAt(0).toUpperCase() || "A" }}
              </div>
              <div class="text-left hidden sm:block">
                <p class="text-sm font-medium text-gray-900 dark:text-white">
                  {{ user?.name || "Admin User" }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-300">
                  Administrator
                </p>
              </div>
              <svg
                class="w-4 h-4 text-gray-400 hidden sm:block"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                ></path>
              </svg>
            </button>
          </template>
          <template #content>
            <div class="py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200">


              <DropdownLink :href="route('profile.edit')">
                <div class="flex items-center text-gray-700 dark:text-gray-200">
                  <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  Your Profile
                </div>
              </DropdownLink>

              <DropdownLink @click.prevent="openQRModal">
  <div class="flex items-center text-gray-700 dark:text-gray-200">
    <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H4a1 1 0 01-1-1V4z" />
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H4a1 1 0 01-1-1v-4z" />
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 4a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V4z" />
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 16a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9h2v2H9zM13 9h2v2h-2zM9 13h2v2H9zM13 13h2v2h-2z" />
    </svg>
    Scan QR Code
  </div>
</DropdownLink>



              <DropdownLink @click.prevent="openWarehouseModal">
                <div class="flex items-center text-gray-700 dark:text-gray-200">
                  <svg class="w-4 h-4 mr-3 text-gray-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path :d="mdiWarehouse" />
                  </svg>
                  Change Warehouse
                </div>
              </DropdownLink>

              <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>

              <DropdownLink
                :href="route('logout')"
                method="post"
                as="button"
              >
                <div class="flex items-center text-red-600 hover:text-red-700 dark:hover:text-red-400">
                  <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                  Sign out
                </div>
              </DropdownLink>
            </div>
          </template>
        </Dropdown>
      </div>
    </div>
   <div class="border-t border-backgroundBorder py-2  flex items-center">
    <div class="pl-4">
        <Breadcrumb />
    </div>
</div>
  </header>

  <!-- Search Modal -->
  <Modal :show="showSearchModal" maxWidth="xl" @close="closeSearch">
    <div class="p-6">
      <div class="flex items-center gap-3 mb-4">
        <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search pages, actions, and more..."
          class="flex-1 px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
        <button @click="closeSearch" class="p-2 rounded text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
      <div class="space-y-2">
        <div
          v-for="item in filteredResults"
          :key="item.id"
          @click="goToRoute(item.route)"
          class="flex items-center justify-between p-3 rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
        >
          <div class="flex items-center gap-3">
            <BaseIcon v-if="item.icon" :path="item.icon" :size="18" class="text-gray-500 dark:text-gray-300" />
            <div>
              <div class="text-gray-900 dark:text-gray-100 font-medium">{{ item.name }}</div>
              <div v-if="item.group" class="text-xs text-gray-500 dark:text-gray-400">{{ item.group }}</div>
            </div>
          </div>
          <div class="text-xs text-gray-400">{{ item.route }}</div>
        </div>
        <div v-if="filteredResults.length === 0" class="text-sm text-gray-500 dark:text-gray-400 p-3">
          No results
        </div>
      </div>
      <div class="mt-4 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
        <div class="flex items-center gap-2">
          <span class="px-2 py-0.5 rounded border border-gray-300 dark:border-gray-600">↑↓</span>
          Navigate
          <span class="ml-3 px-2 py-0.5 rounded border border-gray-300 dark:border-gray-600">Enter</span>
          Select
        </div>
        <div class="flex items-center gap-2">
          <span class="px-2 py-0.5 rounded border border-gray-300 dark:border-gray-600">ESC</span>
          Close
        </div>
      </div>
    </div>
  </Modal>

  <!-- Change Warehouse Modal -->
  <Modal :show="showWarehouseModal" maxWidth="md" @close="showWarehouseModal=false">
    <div class="p-6">
      <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Change Warehouse</h2>
      </div>
      <FormField label="Select Warehouse">
        <FormControl v-model="selectedWarehouseId" :options="warehouseOptions" />
      </FormField>
      <div class="mt-6 flex justify-end gap-3">
        <BaseButton label="Cancel" color="whiteDark" @click="showWarehouseModal=false" />
        <BaseButton label="OK" color="info" :disabled="savingWarehouse || !selectedWarehouseId" @click="saveWarehouse" />
      </div>
    </div>
  </Modal>

  <!-- QR Code Modal -->
  <Modal :show="showQRModal" maxWidth="md" @close="closeQRModal">
    <div class="p-6">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Scan QR Code</h2>
        <button @click="closeQRModal" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>

      <div class="flex flex-col items-center justify-center mb-6">
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">Scan this with the WMS mobile app.</p>
        <div class="bg-white rounded-xl border border-gray-200 dark:border-gray-700 p-4 inline-flex items-center justify-center shadow-sm">
          <QrcodeVue :value="qrUrl" :size="220" level="H" />
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 break-all mt-4">{{ qrUrl }}</p>
      </div>

      <div class="mt-6 flex justify-center gap-3">
        <BaseButton
          label="Download APK"
          color="info"
          @click="downloadAPK"
          class="flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
          </svg>
        </BaseButton>
        <BaseButton label="Close" color="whiteDark" @click="closeQRModal" />
      </div>
    </div>
  </Modal>
</template>

<style scoped>
/* Custom animations */
@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: .5;
  }
}

.animate-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* Modal animations */
@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-10px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.modal-overlay {
  animation: fadeIn 0.3s ease-out;
}

.modal-panel {
  animation: slideIn 0.3s ease-out;
}

/* Responsive modal adjustments */
@media (max-width: 640px) {
  .modal-panel {
    margin: 1rem;
    width: calc(100% - 2rem);
  }
}



/* Smooth transitions for modal elements */
.modal-content {
  transition: all 0.2s ease-in-out;
}


</style>
