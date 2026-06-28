
<script setup>
import List from './List.vue'
import { ref } from 'vue'

const props = defineProps({
  dispatches: {
    type: Array,
    default: () => []
  },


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
      :dispatches="dispatches"
      @triggerTopRightButton="changeWindow"
    />

  </div>
</template>
