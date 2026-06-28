<!-- WMS/inbound/received-shipment/index.vue -->
<script setup>
import { mdiWarehouse } from '@mdi/js'
import List from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  receiptHeaders: Array,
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
      @triggerTopRightButton="changeWindow"
    />
    <Manage
      v-else-if="action === 'Add' || action === 'Manage'"
      :action="action"
      :formdata="rowdata"
      @triggerTopRightButton="changeWindow"
    />
  </div>
</template>
