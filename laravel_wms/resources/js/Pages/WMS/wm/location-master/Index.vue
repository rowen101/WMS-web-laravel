<script setup>
import Lists from './List.vue'
import Manage from './Manage.vue'
import { ref } from 'vue'

const props = defineProps({
  masterlist: Array,
  locationtypes: {
    type: Array,
    default: () => [],
  },
  locationgroup: {
    type: Array,
    default: () => [],
  },
  abctype: {
    type: Array,
    default: () => [],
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

        <Lists
            v-if="action === 'Lists'"
            :masterlist="masterlist"
            @triggerTopRightButton="changeWindow"
        />
        <Manage
            v-else-if="action === 'Add' || action === 'Manage'"
            :action="action"
            :formdata="rowdata"
            :locationtypes="locationtypes"
            :locationgroup="locationgroup"
            :abctype="abctype"
            @triggerTopRightButton="changeWindow"
        />

</template>
