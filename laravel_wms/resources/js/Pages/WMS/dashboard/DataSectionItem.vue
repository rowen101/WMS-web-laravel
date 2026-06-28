<template>
  <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-5 transition-all duration-300 hover:shadow-md border border-gray-100 dark:border-gray-700">
      <section>
        <header class="flex items-center justify-between mb-4">
          <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ value }}</div>
          <div
            class="p-3 rounded-lg flex items-center justify-center shadow-sm"
            :style="{
              backgroundColor: iconBackground,
              color: iconColor,
            }"
          >
            <slot name="icon"></slot>
          </div>
        </header>
        <div>
          <p class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ title }}</p>
        </div>
      </section>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'

const props = defineProps<{
  title: string
  value: string | number
  iconBackground: string
  iconColor: string
}>()
</script>
