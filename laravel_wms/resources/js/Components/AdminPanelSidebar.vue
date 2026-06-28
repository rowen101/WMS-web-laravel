<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import AppMenu from '@/Components/AppMenu.vue';

const props = defineProps({
  sidebarOpen: {
    type: Boolean,
    required: true
  },
  sidebarCollapsed: {
    type: Boolean,
    required: true
  },
  title: {
    type: String,
    default: 'SafExpress'
  },
  subtitle: {
    type: String,
    default: 'Admin Panel'
  },
  homeRoute: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['toggle-sidebar', 'close-sidebar']);

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userMenus = computed(() => page.props.userMenus || []);

const toggleSidebar = () => {
  emit('toggle-sidebar');
};

const closeSidebar = () => {
  emit('close-sidebar');
};
</script>

<template>
  <div v-bind="$attrs" style="display: contents">
    <!-- Mobile sidebar overlay -->
    <div v-show="sidebarOpen" class="fixed inset-0 z-40 lg:hidden">
      <div
        class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
        @click="closeSidebar"
      ></div>
    </div>

    <!-- Desktop Sidebar -->
    <div
      :class="[
        'fixed inset-y-0 left-0 z-50 transition-all duration-300 ease-in-out overflow-hidden flex flex-col',
        sidebarCollapsed ? 'w-20' : 'w-72',
        'sidebar-fixed-bg text-white shadow-xl border-r sidebar-fixed-border sidebar-rounded',
        'hidden lg:flex'
      ]"
    >
      <!-- Sidebar Header -->
      <div
        class="flex items-center h-16 px-6 border-b sidebar-fixed-border sidebar-fixed-bg shrink-0"
      >
        <Link
          :href="props.homeRoute || route('dashboard')"
          class="flex items-center gap-3 w-full"
        >
          <div class="flex-shrink-0">
            <div
              class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-gray-600/20"
            >
              <span class="text-white font-bold text-xl">
                {{ (props.title || 'S').charAt(0) }}
              </span>
            </div>
          </div>
          <div
            v-show="!sidebarCollapsed"
            class="flex flex-col transition-opacity duration-200 overflow-hidden"
          >
            <span class="text-lg font-bold text-white leading-none">{{ props.title || 'SafExpress' }}</span>
            <span class="text-xs text-slate-400 mt-1 truncate dark:text-slate-400">
              {{ props.subtitle || 'Admin Panel' }}
            </span>
          </div>
        </Link>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-1 custom-scrollbar">
        <AppMenu :menus="userMenus" :collapsed="sidebarCollapsed" />
      </nav>

      <!-- Sidebar Footer -->
      <div class="p-4 border-t sidebar-fixed-border sidebar-fixed-bg shrink-0">
        <div
          class="flex items-center gap-3 p-3 rounded-xl sidebar-card-bg border sidebar-fixed-border"
          :class="{ 'justify-center p-2': sidebarCollapsed }"
        >
          <div class="flex-shrink-0 relative">
            <div
              class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-inner"
            >
              {{ user?.name?.charAt(0).toUpperCase() || "A" }}
            </div>
            <div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-slate-900 rounded-full"></div>
          </div>
          <div v-show="!sidebarCollapsed" class="flex-1 min-w-0 overflow-hidden">
            <p class="text-sm font-semibold text-white truncate">
              {{ user?.name || "Admin User" }}
            </p>
            <p class="text-xs text-slate-400 truncate">
              {{ user?.email || "admin@example.com" }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile sidebar -->
    <div
      :class="[
        'fixed inset-y-0 left-0 z-50 w-72 sidebar-fixed-bg shadow-2xl transform transition-transform duration-300 ease-in-out lg:hidden flex flex-col sidebar-rounded',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <!-- Mobile Header -->
      <div
        class="flex items-center justify-between h-16 px-6 border-b sidebar-fixed-border sidebar-fixed-bg shrink-0"
      >
        <Link
          :href="props.homeRoute || route('dashboard')"
          class="flex items-center gap-3"
        >
          <div
            class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center shadow-lg"
          >
            <span class="text-white font-bold text-lg">
              {{ (props.title || 'S').charAt(0) }}
            </span>
          </div>
          <span class="text-lg font-bold text-white">{{ props.title || 'SafExpress' }}</span>
        </Link>
        <button
          @click="closeSidebar"
          class="p-2 rounded-lg text-gray-400 hover:bg-gray-800 hover:text-white transition-colors"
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
              d="M6 18L18 6M6 6l12 12"
            ></path>
          </svg>
        </button>
      </div>

      <!-- Mobile Navigation -->
      <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-1 custom-scrollbar">
        <AppMenu :menus="userMenus" @menu-click="closeSidebar" />
      </nav>

      <!-- Mobile Footer -->
      <div class="p-4 border-t sidebar-fixed-border sidebar-fixed-bg shrink-0">
        <div class="flex items-center gap-3 p-3 rounded-xl sidebar-card-bg border sidebar-fixed-border">
          <div class="flex-shrink-0 relative">
            <div
              class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold text-sm shadow-inner"
            >
              {{ user?.name?.charAt(0).toUpperCase() || "A" }}
            </div>
            <div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-slate-900 rounded-full"></div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-white truncate">
              {{ user?.name || "Admin User" }}
            </p>
            <p class="text-xs text-slate-400 truncate">
              {{ user?.email || "admin@example.com" }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #728198 #1f2937;
}

.custom-scrollbar::-webkit-scrollbar {
  width: 10px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #1f2937;
  border-radius: 12px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #7b8a9f, #5c6676);
  border-radius: 12px;
  border: 2px solid #0f172a;
  min-height: 36px;
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.06);
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #8a97aa, #6a7483);
}

.custom-scrollbar::-webkit-scrollbar-corner {
  background: transparent;
}

.sidebar-fixed-bg {
  background-color: #212631 !important;
}

.sidebar-fixed-border {
  border-color: #212121 !important;
}

.sidebar-card-bg {
  background-color: #111111 !important;
}

.sidebar-rounded {
  border-radius: 0 24px 24px 0;
}
</style>
