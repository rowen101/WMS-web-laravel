<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import BaseButton from "@/Components/BaseButton.vue";

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  maxWidth: {
    type: String,
    default: '2xl'
  },
  closeable: {
    type: Boolean,
    default: true
  }
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);

watch(
  () => props.show,
  () => {
    if (props.show) {
      document.body.style.overflow = 'hidden';
      showSlot.value = true;

      dialog.value?.show();
    } else {
      document.body.style.overflow = '';

      setTimeout(() => {
        dialog.value?.close();
        showSlot.value = false;
      }, 200);
    }
  }
);

const close = () => {
  if (props.closeable) {
    emit('close');
  }
};

const closeOnEscape = (e) => {
  if (e.key === 'Escape') {
    e.preventDefault();

    if (props.show) {
      close();
    }
  }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
  document.removeEventListener('keydown', closeOnEscape);
  document.body.style.overflow = '';
});

const maxWidthClass = computed(() => {
  const map = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
    '3xl': 'sm:max-w-3xl',
    '4xl': 'sm:max-w-4xl',
    '5xl': 'sm:max-w-5xl',
    '6xl': 'sm:max-w-6xl',
    '7xl': 'sm:max-w-7xl',
    full: 'sm:max-w-full',
  };

  const key = String(props.maxWidth || '').trim();
  return map[key] ?? key ?? 'sm:max-w-2xl';
});
</script>

<template>
  <dialog
    class="fixed inset-0 z-50 m-0 overflow-auto bg-transparent backdrop:bg-transparent"
    ref="dialog"
  >
    <!-- Full screen backdrop container -->
    <div v-show="show" class="fixed inset-0 z-40">
      <div class="absolute inset-0 bg-black opacity-70" @click="close"></div>
    </div>

    <!-- Modal content container -->
    <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6 sm:px-0 overflow-y-auto">
      <Transition
        enter-active-class="ease-out duration-300"
        enter-from-class="opacity-0 scale-95"
        enter-to-class="opacity-100 scale-100"
        leave-active-class="ease-in duration-200"
        leave-from-class="opacity-100 scale-100"
        leave-to-class="opacity-0 scale-95"
      >
        <div
          v-show="show"
          class="relative transform overflow-hidden rounded-lg bg-white dark:bg-slate-900 shadow-xl transition-all w-full"
          :class="maxWidthClass"
        >
          <BaseButton
            class="absolute right-0 top-0 m-3 rounded-md bg-white dark:bg-slate-900 text-gray-400 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            @click.stop="emit('close')"
          >
            <span class="sr-only">Close</span>
            <svg
              class="h-6 w-6"
              fill="none"
              viewBox="0 0 24 24"
              stroke-width="1.5"
              stroke="currentColor"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </BaseButton>
          <slot v-if="showSlot" />
        </div>
      </Transition>
    </div>
  </dialog>
</template>

