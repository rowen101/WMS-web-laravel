<template>
  <div class="favorites-section p-4">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2 text-blue-800">
      <VaIcon name="star" color="warning" size="large" />
      Favorites
    </h2>
    <ul class="space-y-3">
      <li
        v-for="item in favorites"
        :key="item"
        class="flex items-center gap-2 text-gray-800 hover:text-blue-600 cursor-pointer font-medium"
      >
        <span class="w-1.5 h-1.5 rounded-full bg-gray-800"></span>
        {{ item }}
      </li>
    </ul>
  </div>
</template>

<script lang="ts" setup>
import { VaIcon } from 'vuestic-ui'

const favorites = [
  'Received Shipment',
  'Batch Tagging',
  'Put-Away',
  'Put-Away Confirmation',
  'Issuance Request',
  'Order Allocation',
  'Picklist Printing',
  'Pick-Confirmation',
  'Ship-Confirmation',
]
</script>
