<template>
  <div class="min-h-screen bg-gray-100 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md p-8">
      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">System Settings</h1>
        <p class="mt-2 text-gray-600">Manage your application settings</p>
      </div>

      <!-- Success Message -->
      <div v-if="page.props.flash.success" class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg">
        <p class="text-green-800">{{ page.props.flash.success }}</p>
      </div>

      <!-- Error Message -->
      <div v-if="page.props.flash.error" class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
        <p class="text-red-800">{{ page.props.flash.error }}</p>
      </div>

      <!-- Settings Form -->
      <form @submit.prevent="submitForm" class="space-y-6">
        <!-- Application Name -->
        <div>
          <label for="appname" class="block text-sm font-medium text-gray-700">
            Application Name
          </label>
          <input
            id="appname"
            v-model="form.appname"
            type="text"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="e.g., 3G Logistics and Cold Storage Inc."
          />
          <p v-if="errors.appname" class="mt-1 text-sm text-red-600">{{ errors.appname[0] }}</p>
        </div>

        <!-- Warehouse Name -->
        <div>
          <label for="warehouse" class="block text-sm font-medium text-gray-700">
            Warehouse Name
          </label>
          <input
            id="warehouse"
            v-model="form.warehouse"
            type="text"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="e.g., Main Warehouse"
          />
          <p v-if="errors.warehouse" class="mt-1 text-sm text-red-600">{{ errors.warehouse[0] }}</p>
        </div>

        <!-- Address -->
        <div>
          <label for="address" class="block text-sm font-medium text-gray-700">
            Address
          </label>
          <textarea
            id="address"
            v-model="form.address"
            rows="3"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="e.g., Hernan Cortes Extension, Banilad, Mandaue City"
          ></textarea>
          <p v-if="errors.address" class="mt-1 text-sm text-red-600">{{ errors.address[0] }}</p>
        </div>

        <!-- Phone -->
        <div>
          <label for="phone" class="block text-sm font-medium text-gray-700">
            Phone Number
          </label>
          <input
            id="phone"
            v-model="form.phone"
            type="tel"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="e.g., +63 (32) 345-6789"
          />
          <p v-if="errors.phone" class="mt-1 text-sm text-red-600">{{ errors.phone[0] }}</p>
        </div>

        <!-- Website -->
        <div>
          <label for="website" class="block text-sm font-medium text-gray-700">
            Website
          </label>
          <input
            id="website"
            v-model="form.website"
            type="text"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="e.g., www.3glogistics.com"
          />
          <p v-if="errors.website" class="mt-1 text-sm text-red-600">{{ errors.website[0] }}</p>
        </div>

        <!-- Buttons -->
        <div class="flex gap-4 pt-6">
          <BaseButton
            :loading="loading"
            label="Save Setting"
            :disabled="loading"
            type="submit"
            icon="mdiContentSave"
            color="info"
          />

          <BaseButton
            icon="mdiArrowLeftThin"
            label="Back"
            type="button"
            @click="BackForm"
            color="info"
          />
        </div>
      </form>

     </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import BaseButton from '@/Components/BaseButton.vue';

const props = defineProps({
  settings: {
    type: Object,
    required: true,
  },
});

const page = usePage();
const loading = ref(false);
const errors = ref({});

const form = useForm({
  appname: props.settings.appname || '',
  warehouse: props.settings.warehouse || '',
  address: props.settings.address || '',
  phone: props.settings.phone || '',
  website: props.settings.website || '',
});

const submitForm = () => {
  loading.value = true;
  form.post(route('wms.system-management.store'), {
    onSuccess: () => {
      loading.value = false;
      errors.value = {};
      setTimeout(() => window.location.reload(), 500);
    },
    onError: (newErrors) => {
      loading.value = false;
      errors.value = newErrors;
    },
  });
};

const BackForm = () => {
    window.history.back();
};
</script>

<style scoped>
/* Add any additional styles here */
</style>
