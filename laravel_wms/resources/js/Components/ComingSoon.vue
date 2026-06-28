<script>
export default {
  name: 'ComingSoon',
}
</script>

<script setup>
import { computed } from 'vue'
import CardBox from './CardBox.vue'
import BaseIcon from './BaseIcon.vue'

const props = defineProps({
  title: {
    type: String,
    default: 'Coming Soon',
  },
  subtitle: {
    type: String,
    default: 'This feature is under development and will be available soon.',
  },
  icon: {
    type: String,
    default: 'mdiRocketLaunch',
  },
})
</script>

<template>
  <CardBox class="flex-1 p-12">
    <div class="flex flex-col items-center justify-center min-h-96 gap-6">
      <BaseIcon
        :path="icon"
        class="opacity-40"
        w="w-24"
        h="h-24"
        :size="96"
      />
      <div class="text-center">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-2">
          {{ title }}
        </h2>
        <p class="text-gray-500 dark:text-gray-400 text-base">
          {{ subtitle }}
        </p>
      </div>
    </div>
  </CardBox>
</template>
