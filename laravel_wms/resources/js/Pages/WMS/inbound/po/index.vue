<!-- WMS/inbound/received-shipment/index.vue -->
<script setup>
import List from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({

  purchaseOrders: Array,
  warehouses: Array,
  suppliers: Array,
  currentWarehouse: [String, Number],
  filters: Object,
})

const action = ref('Lists')
let rowdata = ref(null)

const changeWindow = (actionWindow, data) => {
  rowdata.value = data ?? null
  action.value = actionWindow
}
</script>

<template>
  <div class="received-shipment-container">
    <List
      v-if="action === 'Lists'"
      :purchase-orders="purchaseOrders"
      :warehouses="warehouses"
      :suppliers="suppliers"
      :current-warehouse="currentWarehouse"
      :filters="filters"
      @triggerTopRightButton="changeWindow"
    />
    <Manage
      v-else-if="action === 'Add' || action === 'Manage'"
      :action="action"
      :formdata="rowdata"
      :warehouses="warehouses"
      :suppliers="suppliers"
      :current-warehouse="currentWarehouse"
      @triggerTopRightButton="changeWindow"
    />
  </div>
</template>
