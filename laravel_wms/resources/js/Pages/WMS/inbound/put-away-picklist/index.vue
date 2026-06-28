<script setup>
import List from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  receiptHeaders: {
    type: Array,
    default: () => []
  },
  picklistHeader: {
    type: Object,
    default: () => null
  },
  movementItems: {
    type: Array,
    default: () => []
  },
  picklistId: {
    type: [Number, String],
    default: 0
  }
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
      :receiptHeaders="receiptHeaders"
      :movementItems="movementItems"
      @triggerTopRightButton="changeWindow"
    />
    <Manage
      v-else-if="action === 'Add' || action === 'Manage'"
      :action="action"
      :formdata="rowdata"
      :picklistHeader="picklistHeader"
     :movementItems="movementItems"
      @triggerTopRightButton="changeWindow"
    />
  </div>
</template>
