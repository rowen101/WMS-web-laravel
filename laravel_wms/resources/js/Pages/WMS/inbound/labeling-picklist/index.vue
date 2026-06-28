<script setup>
import List from './List.vue'
import { ref } from 'vue'

const props = defineProps({
  list: {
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

    <List
      v-if="action === 'Lists'"
      :list="list"
      @triggerTopRightButton="changeWindow"
    />


</template>
