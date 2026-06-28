<script setup>
import { computed, onMounted, ref } from 'vue'
import axios from 'axios'
import FormControl from '@/Components/FormControl.vue'
import BaseButton from '@/Components/BaseButton.vue'

const loading = ref(false)
const year = ref(new Date().getFullYear())
const data = ref(null)

const yearOptions = computed(() => {
  const y = new Date().getFullYear()
  return [y - 1, y, y + 1, y + 2, y + 3]
})

const formatNumber = (value) => {
  const n = Number(value)
  if (!Number.isFinite(n)) return '0'
  return n.toLocaleString('en-US')
}

const monthly = computed(() => data.value?.monthly || [])
const maxValue = computed(() => {
  const values = monthly.value.map(m => Number(m.value) || 0)
  return Math.max(1, ...values)
})

const peakMonth = computed(() => {
  if (!monthly.value.length) return null
  return monthly.value.reduce((prev, current) =>
    (Number(current.value) || 0) > (Number(prev.value) || 0) ? current : prev
  )
})

const barColor = (m) => {
  const thisMonth = data.value?.thisMonth?.month
  const nextMonth = data.value?.nextMonth?.month
  const peak = peakMonth.value

  if (peak && m.month === peak.month) return 'bg-gradient-to-t from-violet-600 to-violet-500 shadow-lg shadow-violet-400/30'
  if (m.month === thisMonth) return 'bg-gradient-to-t from-red-600 to-red-500 shadow-md shadow-red-400/20'
  if (m.month === nextMonth) return 'bg-gradient-to-t from-amber-600 to-amber-500 shadow-md shadow-amber-400/20'
  return 'bg-gradient-to-t from-slate-400 to-slate-300 shadow-sm shadow-slate-300/20'
}

const barHeight = (value) => {
  const v = Number(value) || 0
  // Max height 240px for the chart area
  const h = Math.round((v / maxValue.value) * 240)
  return `${Math.max(4, h)}px`
}

const getActionMessage = (items, month) => {
  if (items === 0 && month === 'this') {
    return '⚠️ Immediate action required'
  }
  if (items === 0 && month === 'next') {
    return '📋 Plan disposition'
  }
  if (items > 0 && month === 'this') {
    return '🔴 Action required'
  }
  if (items > 0 && month === 'next') {
    return '🟡 Monitor closely'
  }
  return ''
}

const fetchData = async () => {
  loading.value = true
  try {
    const res = await axios.get('/wms/dashboard/stock-aging-analysis', {
      params: { year: year.value }
    })
    data.value = res.data
  } catch (error) {
    console.error('Failed to fetch data:', error)
    // Fallback mock data for demo - remove in production
    data.value = {
      monthly: [
        { month: 1, label: 'Jan', value: 0 },
        { month: 2, label: 'Feb', value: 0 },
        { month: 3, label: 'Mar', value: 67 },
        { month: 4, label: 'Apr', value: 58 },
        { month: 5, label: 'May', value: 239 },
        { month: 6, label: 'Jun', value: 488 },
        { month: 7, label: 'Jul', value: 194 },
        { month: 8, label: 'Aug', value: 479 },
        { month: 9, label: 'Sep', value: 284 },
        { month: 10, label: 'Oct', value: 0 },
        { month: 11, label: 'Nov', value: 0 },
        { month: 12, label: 'Dec', value: 699 }
      ],
      thisMonth: { month: 12, value: 699, label: 'Dec' },
      nextMonth: { month: 1, value: 0, label: 'Jan' },
      totalYear: 2508,
      insights: [
        { text: 'December shows highest expiring items (699)' },
        { text: 'June and August have significant expirations (488 & 479)' }
      ]
    }
  } finally {
    loading.value = false
  }
}

onMounted(fetchData)
</script>

<template>
  <div class="bg-white rounded-2xl shadow-xl p-8 dark:bg-slate-800">
    <!-- Header with Premium Design -->
    <div class="flex items-start justify-between gap-4 mb-8">
      <div class="flex items-center gap-4">
        <div class="p-3 rounded-2xl bg-gradient-to-br from-blue-100 to-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
          <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M3 3h2v18H3V3Zm16 6h2v12h-2V9ZM7 13h2v8H7v-8Zm8-6h2v14h-2V7Zm-4 4h2v10h-2V11Z" />
          </svg>
        </div>
        <div>
          <div class="text-lg font-bold text-gray-900 dark:text-slate-100">Stock Aging Analysis</div>
          <div class="text-sm text-gray-500 dark:text-slate-400">Expiration tracking & inventory disposition planning</div>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <FormControl
          v-model="year"
          @change="fetchData"
          :options="yearOptions"
        />
        <BaseButton
          type="button"
          color="info"
          @click="fetchData"
          :disabled="loading"
          icon="mdiReload"
        />
      </div>
    </div>

    <!-- Action Alert Cards -->
    <div v-if="data" class="mb-8 grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- This Month Alert -->
      <div :class="[
        'rounded-xl border-2 p-5 transition-all duration-300',
        data.thisMonth.value === 0
          ? 'border-orange-300 bg-orange-50 dark:bg-orange-950/40 dark:border-orange-800'
          : 'border-red-300 bg-red-50 dark:bg-red-950/40 dark:border-red-800'
      ]">
        <div class="flex items-center justify-between mb-2">
          <span :class="[
            'text-xs font-bold uppercase tracking-wide',
            data.thisMonth.value === 0 ? 'text-orange-700 dark:text-orange-400' : 'text-red-700 dark:text-red-400'
          ]">
            This Month ({{ data.thisMonth.label }} {{ year }})
          </span>
          <span :class="[
            'text-2xl',
            data.thisMonth.value === 0 ? 'text-xl' : 'text-2xl'
          ]">
            {{ data.thisMonth.value === 0 ? '⚠️' : '🔴' }}
          </span>
        </div>
        <div :class="[
          'text-3xl font-black mb-2',
          data.thisMonth.value === 0 ? 'text-orange-600 dark:text-orange-400' : 'text-red-600 dark:text-red-400'
        ]">
          {{ formatNumber(data.thisMonth.value) }}
        </div>
        <div :class="[
          'text-sm font-semibold',
          data.thisMonth.value === 0
            ? 'text-orange-700 dark:text-orange-300'
            : 'text-red-700 dark:text-red-300'
        ]">
          {{ data.thisMonth.value === 0
            ? 'items are expiring this month'
            : `items are expiring this month`
          }}
        </div>
        <div :class="[
          'text-xs font-medium mt-2 px-2 py-1 rounded inline-block',
          data.thisMonth.value === 0
            ? 'bg-orange-200/60 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300'
            : 'bg-red-200/60 text-red-800 dark:bg-red-900/40 dark:text-red-300'
        ]">
          {{ data.thisMonth.value === 0 ? '✓ No immediate action required' : '❌ Immediate action required' }}
        </div>
      </div>

      <!-- Next Month Alert -->
      <div :class="[
        'rounded-xl border-2 p-5 transition-all duration-300',
        data.nextMonth.value === 0
          ? 'border-blue-300 bg-blue-50 dark:bg-blue-950/40 dark:border-blue-800'
          : 'border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-800'
      ]">
        <div class="flex items-center justify-between mb-2">
          <span :class="[
            'text-xs font-bold uppercase tracking-wide',
            data.nextMonth.value === 0 ? 'text-blue-700 dark:text-blue-400' : 'text-amber-700 dark:text-amber-400'
          ]">
            Next Month ({{ data.nextMonth.label }} {{ year + (data.nextMonth.month === 1 ? 1 : 0) }})
          </span>
          <span class="text-2xl">{{ data.nextMonth.value === 0 ? '✓' : '🟡' }}</span>
        </div>
        <div :class="[
          'text-3xl font-black mb-2',
          data.nextMonth.value === 0 ? 'text-blue-600 dark:text-blue-400' : 'text-amber-600 dark:text-amber-400'
        ]">
          {{ formatNumber(data.nextMonth.value) }}
        </div>
        <div :class="[
          'text-sm font-semibold',
          data.nextMonth.value === 0
            ? 'text-blue-700 dark:text-blue-300'
            : 'text-amber-700 dark:text-amber-300'
        ]">
          items will expire next month
        </div>
        <div :class="[
          'text-xs font-medium mt-2 px-2 py-1 rounded inline-block',
          data.nextMonth.value === 0
            ? 'bg-blue-200/60 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'
            : 'bg-amber-200/60 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
        ]">
          {{ data.nextMonth.value === 0 ? '✓ Plan ahead' : '📋 Plan disposition' }}
        </div>
      </div>
    </div>

    <!-- Chart Section with Professional Design -->
    <div class="mt-8 bg-gradient-to-br from-slate-50 to-slate-100 rounded-2xl p-8 dark:from-slate-900 dark:to-slate-800 border border-slate-200 dark:border-slate-700">
      <!-- Y-axis labels -->
      <div class="relative">
        <div class="absolute -left-12 top-0 h-full flex flex-col justify-between text-[11px] font-semibold text-gray-500 dark:text-slate-400">
          <span>{{ formatNumber(Math.round(maxValue.value)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.9)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.8)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.7)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.6)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.5)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.4)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.3)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.2)) }}</span>
          <span>{{ formatNumber(Math.round(maxValue.value * 0.1)) }}</span>
          <span>0</span>
        </div>

        <!-- Grid lines -->
        <div class="absolute left-0 right-0 top-0 h-full flex flex-col justify-between pointer-events-none">
          <div class="border-t border-gray-300/50 dark:border-gray-600/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-200/50 dark:border-gray-700/30"></div>
          <div class="border-t border-gray-300/50 dark:border-gray-600/30"></div>
        </div>

        <!-- Bars with better spacing -->
        <div class="grid grid-cols-12 gap-3 items-end h-[280px] relative z-10 px-2">
          <div v-for="m in monthly" :key="m.month" class="col-span-1 flex flex-col items-center justify-end group">
            <div class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-2 min-h-4">
              {{ formatNumber(m.value) }}
            </div>
            <div
              class="w-full rounded-t-lg transition-all duration-300 hover:opacity-100 hover:scale-y-110 hover:z-20 cursor-pointer transform-gpu"
              :class="barColor(m)"
              :style="{ height: barHeight(m.value), transformOrigin: 'bottom' }"
              :title="`${m.label}: ${formatNumber(m.value)} items expiring`"
            />
            <div class="text-xs font-bold text-gray-600 dark:text-slate-400 mt-3">{{ m.label }}</div>
            <!-- Highlight badge for peak -->
            <div v-if="peakMonth && m.month === peakMonth.month" class="mt-1 text-center">
              <span class="inline-block text-[10px] font-black bg-gradient-to-r from-violet-500 to-violet-600 text-white px-2 py-0.5 rounded-full">PEAK</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Peak Expiration Highlight -->
    <div v-if="peakMonth" class="mt-8 bg-gradient-to-r from-violet-50 to-purple-50 border-2 border-violet-200 rounded-xl p-6 dark:from-violet-950/30 dark:to-purple-950/30 dark:border-violet-800">
      <div class="flex items-center gap-3 mb-2">
        <span class="text-2xl">📊</span>
        <span class="text-sm font-bold uppercase tracking-wide text-violet-700 dark:text-violet-300">Peak Expiration Alert</span>
      </div>
      <div class="text-lg font-bold text-gray-900 dark:text-slate-100">
        {{ peakMonth.label }} shows the highest expiring items with
        <span class="text-violet-600 dark:text-violet-400">{{ formatNumber(peakMonth.value) }} items</span>
      </div>
      <div class="text-sm text-gray-600 dark:text-slate-400 mt-2">
        This represents {{ Math.round((peakMonth.value / data.totalYear) * 100) }}% of the total yearly expirations
      </div>
    </div>

    <!-- Monthly Breakdown Table -->
    <div class="mt-8">
      <div class="text-lg font-bold text-gray-900 dark:text-slate-100 mb-4 flex items-center gap-2">
        <span>📅</span> Monthly Expiration Count
      </div>
      <div class="bg-white dark:bg-slate-700/50 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-600">
        <div class="grid grid-cols-4 gap-0">
          <div
            v-for="m in monthly"
            :key="`breakdown-${m.month}`"
            :class="[
              'p-4 text-center border-r border-slate-200 dark:border-slate-600 transition-colors',
              peakMonth && m.month === peakMonth.month
                ? 'bg-violet-100 dark:bg-violet-900/30 border-violet-300'
                : 'hover:bg-slate-50 dark:hover:bg-slate-600/50'
            ]"
          >
            <div class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-slate-400 mb-2">
              {{ m.label }}
            </div>
            <div :class="[
              'text-2xl font-black',
              peakMonth && m.month === peakMonth.month
                ? 'text-violet-600 dark:text-violet-400'
                : 'text-gray-900 dark:text-slate-100'
            ]">
              {{ formatNumber(m.value) }}
            </div>
            <div class="text-[11px] text-gray-500 dark:text-slate-400 mt-2">
              {{ m.value === 0 ? '✓ Clear' : m.value > 100 ? '⚠️ High' : '→ Monitor' }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Summary Statistics -->
    <div v-if="data" class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="rounded-xl border-2 border-blue-200 bg-blue-50/50 p-5 dark:bg-blue-950/20 dark:border-blue-800">
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold uppercase text-blue-700 dark:text-blue-400">Total Year</span>
          <span class="text-xl">📦</span>
        </div>
        <div class="text-2xl font-black text-blue-700 dark:text-blue-400">{{ formatNumber(data.totalYear) }}</div>
        <div class="text-xs text-blue-600/80 dark:text-blue-400/70 mt-2">items expiring in {{ year }}</div>
      </div>

      <div class="rounded-xl border-2 border-emerald-200 bg-emerald-50/50 p-5 dark:bg-emerald-950/20 dark:border-emerald-800">
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold uppercase text-emerald-700 dark:text-emerald-400">Months Active</span>
          <span class="text-xl">📈</span>
        </div>
        <div class="text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ monthly.filter(m => m.value > 0).length }}</div>
        <div class="text-xs text-emerald-600/80 dark:text-emerald-400/70 mt-2">months with expirations</div>
      </div>

      <div class="rounded-xl border-2 border-amber-200 bg-amber-50/50 p-5 dark:bg-amber-950/20 dark:border-amber-800">
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold uppercase text-amber-700 dark:text-amber-400">Monthly Avg</span>
          <span class="text-xl">📊</span>
        </div>
        <div class="text-2xl font-black text-amber-700 dark:text-amber-400">
          {{ formatNumber(Math.round(data.totalYear / 12)) }}
        </div>
        <div class="text-xs text-amber-600/80 dark:text-amber-400/70 mt-2">average per month</div>
      </div>
    </div>

    <!-- Legend -->
    <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-700">
      <div class="text-sm font-bold text-gray-700 dark:text-slate-300 mb-3">Chart Legend</div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
        <div class="flex items-center gap-3">
          <div class="w-4 h-8 rounded-t bg-gradient-to-t from-violet-600 to-violet-500"></div>
          <span class="text-gray-600 dark:text-slate-400">Peak expiration month</span>
        </div>
        <div class="flex items-center gap-3">
          <div class="w-4 h-8 rounded-t bg-gradient-to-t from-red-600 to-red-500"></div>
          <span class="text-gray-600 dark:text-slate-400">Current month</span>
        </div>
        <div class="flex items-center gap-3">
          <div class="w-4 h-8 rounded-t bg-gradient-to-t from-amber-600 to-amber-500"></div>
          <span class="text-gray-600 dark:text-slate-400">Next month</span>
        </div>
      </div>
    </div>
  </div>
</template>
