<script setup>
import List from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  dispatches: Array,
  warehouses: Array,
  currentWarehouse: [String, Number],
  filters: Object,
  issuances: Array,
})

const action = ref('Lists')
let rowdata = ref(null)

const changeWindow = (actionWindow, data) => {
  rowdata.value = data ?? null
  action.value = actionWindow
}
</script>

<template>
  <div class="dispatch-plan-container">
    <List
      v-if="action === 'Lists'"
      :dispatches="dispatches"
      :warehouses="warehouses"
      :current-warehouse="currentWarehouse"
      :filters="filters"
      :issuances="issuances"
      @triggerTopRightButton="changeWindow"
    />
    <Manage
      v-else-if="action === 'Add' || action === 'Manage'"
      :action="action"
      :formdata="rowdata"
      :warehouses="warehouses"
      :issuances="issuances"
      :current-warehouse="currentWarehouse"
      @triggerTopRightButton="changeWindow"
    />
  </div>
</template>
