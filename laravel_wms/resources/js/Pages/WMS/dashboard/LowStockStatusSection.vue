<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'

const page = usePage()
const dashboardData = computed(() => page.props.dashboardData || {})
const selectedWarehouse = computed(() => page.props.selectedWarehouse)
const headerStat = computed(() => dashboardData.value.inventory_pivot || {})

const loading = ref(false)
const lowStockCount = ref(null)

const safeSum = (...values) => values.reduce((sum, val) => sum + (Number(val) || 0), 0)

const totalInventory = computed(() => {
  const s = headerStat.value
  if (!s || Object.keys(s).length === 0) return 0
  return safeSum(
    s.BULKSTORAGE,
    s.BULKPICK,
    s.CASEPICK,
    s.PIECEPICK,
    s.RESTRICTED,
    s.RECEIVING,
    s.SHIPPING,
    s.DAMAGED
  )
})

const goodItems = computed(() => {
  const s = headerStat.value
  if (!s || Object.keys(s).length === 0) return 0
  return safeSum(s.BULKSTORAGE, s.BULKPICK, s.CASEPICK, s.PIECEPICK)
})

const damagedItems = computed(() => {
  const value = Number(headerStat.value?.DAMAGED) || 0
  return value
})

const restritcedItems = computed(() => {
  const value = Number(headerStat.value?.RESTRICTED) || 0
  return value
})

const goodPercent = computed(() => {
  if (!totalInventory.value || totalInventory.value === 0) return 0
  return Math.round((goodItems.value / totalInventory.value) * 100)
})

const damagedPercent = computed(() => {
  if (!totalInventory.value || totalInventory.value === 0) return 0
  return Math.round((damagedItems.value / totalInventory.value) * 100)
})

const restrictedPercent = computed(() => {
  if (!totalInventory.value || totalInventory.value === 0) return 0
  return Math.round((restritcedItems.value / totalInventory.value) * 100)
})

const fetchLowStock = async () => {
  loading.value = true
  try {
    const params = {}
    if (selectedWarehouse.value) {
      params.warehouse_id = selectedWarehouse.value
    }
    const res = await axios.get('/wms/dashboard/low-stock-items', { params })
    lowStockCount.value = Array.isArray(res.data) ? res.data.length : 0
  } finally {
    loading.value = false
  }
}

onMounted(fetchLowStock)
</script>

<template>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg shadow dark:bg-slate-800">
      <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Low Stock Items</h3>
      </div>
      <div class="p-6">
        <div class="text-center">
          <p class="text-3xl font-bold text-red-600 dark:text-red-300">
            <span v-if="lowStockCount !== null">{{ lowStockCount }}</span>
            <span v-else>—</span>
          </p>
          <p class="text-sm text-gray-500 dark:text-slate-300 mt-2">Items below safety stock level</p>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-lg shadow dark:bg-slate-800">
      <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Inventory by Status</h3>
      </div>
      <div class="p-6">
        <div class="space-y-4">
          <div>
            <div class="flex justify-between mb-1">
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Good Items</span>
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ goodPercent }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-slate-700">
              <div class="bg-green-600 h-2.5 rounded-full transition-all" :style="{ width: `${goodPercent}%` }" />
            </div>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ goodItems.toLocaleString() }} units</p>
          </div>

          <div>
            <div class="flex justify-between mb-1">
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Damaged Items</span>
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ damagedPercent }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-slate-700">
              <div class="bg-red-600 h-2.5 rounded-full transition-all" :style="{ width: `${damagedPercent}%` }" />
            </div>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ damagedItems.toLocaleString() }} units</p>
          </div>

          <div>
            <div class="flex justify-between mb-1">
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Restricted Items</span>
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ restrictedPercent }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-slate-700">
              <div class="bg-orange-600 h-2.5 rounded-full transition-all" :style="{ width: `${restrictedPercent}%` }" />
            </div>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ restritcedItems.toLocaleString() }} units</p>
          </div>

          <div class="pt-2 border-t border-gray-200 dark:border-slate-600">
            <div class="flex justify-between">
              <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Total Inventory</span>
              <span class="text-sm font-bold text-gray-900 dark:text-white">{{ totalInventory.toLocaleString() }} units</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

