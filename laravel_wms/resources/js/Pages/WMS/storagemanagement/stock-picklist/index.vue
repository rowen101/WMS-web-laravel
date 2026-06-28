<!-- WMS/storagemanagement/stock-picklist/index.vue -->
<script setup>
import List from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  picklistHeader: {
    type: Array,
    default: () => []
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
  <div class="stock-transfer-picklist-container">
    <List
      v-if="action === 'Lists'"
      :picklistHeaders="picklistHeader"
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
