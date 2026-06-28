<script setup>
import Lists from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  data: Array,
})

const action = ref('Lists')
let rowdata = ref(null)

const changeWindow = (actionWindow, data) => {
  rowdata.value = data ?? null
  action.value = actionWindow
}
</script>

<template>
  <Lists
    v-if="action === 'Lists'"
    :masterlist="data"
    @triggerTopRightButton="changeWindow"
  />
  <Manage
    v-else-if="action === 'Add' || action === 'Manage'"
    :action="action"
    :formdata="rowdata"
    @triggerTopRightButton="changeWindow"
  />
</template>
