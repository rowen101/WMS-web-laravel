<template>
  <SkeletonLoader v-if="loading" type="card" :columns="4" :item-count="4" />
  <div v-else class="flex flex-col gap-6">

    <StockAgingAnalysisSection />

    <LowStockStatusSection />


    <div>
      <div class="flex items-center justify-between mb-4 border-b-2 border-blue-200 dark:border-blue-700 pb-2">
        <h2 class="text-2xl font-semibold text-blue-800 dark:text-blue-300">Inventory Overview</h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <DataSectionItem
          v-for="metric in inventoryMetrics"
          :key="metric.id"
          :title="metric.title"
          :value="metric.value"
          :icon-background="metric.iconBackground"
          :icon-color="metric.iconColor"
        >
          <template #icon>
            <span class="inline-block">
              <svg :width="26" :height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path :d="metric.svgPath" />
              </svg>
            </span>
          </template>
        </DataSectionItem>
      </div>
    </div>

    <div>
       <div class="flex items-center justify-between mb-4 border-b-2 border-blue-200 dark:border-blue-700 pb-2">
        <h2 class="text-2xl font-semibold text-blue-800 dark:text-blue-300">Pending Transactions</h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <DataSectionItem
          v-for="metric in pendingMetrics"
          :key="metric.id"
          :title="metric.title"
          :value="metric.value"
          :icon-background="metric.iconBackground"
          :icon-color="metric.iconColor"
        >
          <template #icon>
            <span class="inline-block">
              <svg :width="26" :height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path :d="metric.svgPath" />
              </svg>
            </span>
          </template>
        </DataSectionItem>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, getCurrentInstance } from 'vue'
import { usePage } from "@inertiajs/vue3";
import { useColors } from 'vuestic-ui'
import DataSectionItem from './DataSectionItem.vue'
import StockAgingAnalysisSection from './StockAgingAnalysisSection.vue'
import LowStockStatusSection from './LowStockStatusSection.vue'

const { getColor } = useColors()
const page = usePage();
const dashboardData = computed(() => page.props.dashboardData || {});

const headerStat = computed(() => dashboardData.value.inventory_pivot || {});
const expiryStats = computed(() => dashboardData.value.expiry_stats || {});
const loading = ref(false)

const instance = getCurrentInstance();
const mdi = instance?.appContext.config.globalProperties?.$mdi || {};

const safeSum = (...values) => {
  return values.reduce((sum, val) => sum + (val || 0), 0)
}

const inventoryMetrics = computed(() => {
  if (loading.value) return []

  const {
    BULKSTORAGE = 0,
    BULKPICK = 0,
    CASEPICK = 0,
    PIECEPICK = 0,
    RESTRICTED = 0,
    RECEIVING = 0,
    SHIPPING = 0,
    DAMAGED = 0,
  } = headerStat.value

  const totalInventory = safeSum(BULKSTORAGE, BULKPICK, CASEPICK, PIECEPICK, RESTRICTED, RECEIVING, SHIPPING, DAMAGED)
  const goodStock = safeSum(BULKSTORAGE, BULKPICK, CASEPICK, PIECEPICK)

  return [
    {
      id: 'inventoryTotal',
      title: 'TOTAL INVENTORY',
      value: totalInventory.toLocaleString('en-US'),
      icon: 'mdi-cube',
      svgPath: mdi?.mdiCubeOutline || '',
      iconBackground: getColor('primary'),
      iconColor: getColor('on-primary'),
    },
    {
      id: 'goodStock',
      title: 'GOOD STOCK',
      value: goodStock.toLocaleString('en-US'),
      icon: 'mdi-check-circle',
      svgPath: mdi?.mdiCheckCircle || '',
      iconBackground: getColor('success'),
      iconColor: getColor('on-success'),
    },
    {
      id: 'nearExpiry',
      title: 'NEAR EXPIRY',
      value: (expiryStats.value?.nearExpiry || 0).toLocaleString('en-US'),
      icon: 'mdi-clock-alert-outline',
      svgPath: mdi?.mdiClockAlertOutline || '',
      iconBackground: getColor('warning'),
      iconColor: getColor('on-warning'),
    },
    {
      id: 'expired',
      title: 'EXPIRED',
      value: (expiryStats.value?.expired || 0).toLocaleString('en-US'),
      icon: 'mdi-alert-circle-outline',
      svgPath: mdi?.mdiAlertCircleOutline || '',
      iconBackground: getColor('danger'),
      iconColor: getColor('on-danger'),
    },
    {
      id: 'restricted',
      title: 'RESTRICTED',
      value: (RESTRICTED || 0).toLocaleString('en-US'),
      icon: 'mdi-alert-circle-outline',
      svgPath: mdi?.mdiAlertCircleOutline || '',
      iconBackground: getColor('danger'),
      iconColor: getColor('on-danger'),
    },
    {
      id: 'damaged',
      title: 'DAMAGED STOCK',
      value: (DAMAGED || 0).toLocaleString('en-US'),
      icon: 'mdi-alert-octagon',
      svgPath: mdi?.mdiAlertOctagon || '',
      iconBackground: getColor('danger'),
      iconColor: getColor('on-danger'),
    },
    {
      id: 'bulkStorage',
      title: 'BULK STORAGE',
      value: (BULKSTORAGE || 0).toLocaleString('en-US'),
      icon: 'mdi-package-variant',
      svgPath: mdi?.mdiPackageVariant || '',
      iconBackground: getColor('secondary'),
      iconColor: getColor('on-secondary'),
    },
    {
      id: 'casePick',
      title: 'CASE PICK',
      value: (CASEPICK || 0).toLocaleString('en-US'),
      icon: 'mdi-package-variant-closed',
      svgPath: mdi?.mdiPackageVariantClosed || '',
      iconBackground: getColor('warning'),
      iconColor: getColor('on-warning'),
    },
  ]
})

const pendingTransactions = computed(() => dashboardData.value.pending_transactions || {});

const pendingMetrics = computed(() => {
  if (loading.value) return []
  const RR = pendingTransactions.value.open_receipts || 0
  const SI = pendingTransactions.value.open_issuance || 0
  const PA = pendingTransactions.value.for_put_away || 0
  const itemsNeedLabels = pendingTransactions.value.for_batch_labeling || 0

  return [
    {
      id: 'openReceipts',
      title: 'OPEN RECEIPTS',
      value: RR.toLocaleString('en-US'),
      icon: 'mdi-truck',
      svgPath: mdi?.mdiTruck || '',
      iconBackground: getColor('primary'),
      iconColor: getColor('on-primary'),
    },
    {
      id: 'batchLabeling',
      title: 'BATCH LABELING',
      value: itemsNeedLabels.toLocaleString('en-US'),
      icon: 'mdi-label',
      svgPath: mdi?.mdiLabel || '',
      iconBackground: getColor('info'),
      iconColor: getColor('on-info'),
    },
    {
      id: 'putAway',
      title: 'PUT-AWAY',
      value: PA.toLocaleString('en-US'),
      icon: 'mdi-download',
      svgPath: mdi?.mdiDownload || '',
      iconBackground: getColor('warning'),
      iconColor: getColor('on-warning'),
    },
    {
      id: 'openIssuance',
      title: 'OPEN ISSUANCE',
      value: SI.toLocaleString('en-US'),
      icon: 'mdi-truck-delivery',
      svgPath: mdi?.mdiTruckDelivery || '',
      iconBackground: getColor('secondary'),
      iconColor: getColor('on-secondary'),
    },
  ]
})

const refreshAll = () => {
  loading.value = true
  fetchlists()
}


const fetchlists = () => {

  loading.value = false
}
</script>
