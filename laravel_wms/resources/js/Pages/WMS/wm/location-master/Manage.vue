<template>
  <WmsLayout>
    <SectionTitleLineWithButton
      :icon="'mdiFileDocumentPlus'"
      :title="(props.action === 'Add' ? 'Add Location' : 'Update Location') "
      main
    >
      <BaseButton @click="emit('triggerTopRightButton', 'Lists')" :icon="'mdiViewList'" label="Location Lists" color="contrast" rounded-full small />
    </SectionTitleLineWithButton>

    <CardBox is-form @submit.prevent="handleSubmit">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">


        <div>
          <FormField
            label="Location Code"
            :error="!!form.errors.loccode"
            :error-messages="form.errors.loccode"
            required
          >
            <FormControl v-model="form.loccode" />
          </FormField>
        </div>

        <div v-if="isWarehouseCold">
          <FormField
            label="Room"
            :error="!!form.errors.room_id"
            :error-messages="form.errors.room_id"
          >
            <FormControl :options="roomsOptions" v-model="form.room_id" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Location Group"
            :error="!!form.errors.locationgroup"
            :error-messages="form.errors.locationgroup"
          >
            <FormControl :options="onlocationgroup" v-model="form.locationgroup" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Location Type"
            :error="!!form.errors.locationtype"
            :error-messages="form.errors.locationtype"
            required
          >
            <FormControl v-model="form.locationtype" :options="onlocationtype" />
          </FormField>
        </div>

        <div>
          <FormField
            label="ABC Code"
            :error="!!form.errors.abccode"
            :error-messages="form.errors.abccode"
            required
          >
            <FormControl v-model="form.abccode" :options="onabccodetype" />
          </FormField>
        </div>

        <div class="md:col-span-2">
          <FormField
            label="Description"
            :error="!!form.errors.description"
            :error-messages="form.errors.description"
            required
          >
            <FormControl v-model="form.description" type="textarea" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Batch Capacity"
            :error="!!form.errors.batchcapacity"
            :error-messages="form.errors.batchcapacity"
             required
          >
            <FormControl v-model="form.batchcapacity" type="number" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Drive Zone"
            :error="!!form.errors.drivezone"
            :error-messages="form.errors.drivezone"
          >
            <FormControl v-model="form.drivezone" />
          </FormField>
        </div>

        <div>
          <FormField
            label="Putaway Order"
            :error="!!form.errors.putawayorder"
            :error-messages="form.errors.putawayorder"
          >
            <FormControl v-model="form.putawayorder" type="number" />
          </FormField>
        </div>

        <div class="md:col-span-2">
          <div class="flex flex-wrap items-center gap-10">
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm">Status</span>
              <Checkbox v-model:checked="statusValue" />
            </div>
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm">Lockin</span>
              <Checkbox v-model:checked="lockinValue" />
            </div>
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm">Lockout</span>
              <Checkbox v-model:checked="lockoutValue" />
            </div>
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm">Overflow</span>
              <Checkbox v-model:checked="overflowValue" />
            </div>
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm">Virtual</span>
              <Checkbox v-model:checked="virtualValue" />
            </div>
          </div>
        </div>
      </div>

      <BaseButtons>
        <BaseButton type="submit" color="info" label="Save" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" />
        <BaseButton v-if="action === 'Add'" id="reset" type="reset" color="info" outline label="Clear" />
      </BaseButtons>
    </CardBox>
  </WmsLayout>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import FormControl from '@/Components/FormControl.vue'
import FormField from '@/Components/FormField.vue'
import BaseButton from '@/Components/BaseButton.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import BaseButtons from '@/Components/BaseButtons.vue'
import CardBox from '@/Components/CardBox.vue'
import Checkbox from '@/Components/Checkbox.vue'
const props = defineProps({
  action: {
    type: String,
    default: 'Manage',
  },
  formdata: {
    type: Object,
    default: null,
  },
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

const emit = defineEmits(['triggerTopRightButton'])
const page = usePage()


const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";
});

const rooms = ref([])

const form = useForm({
  _token: page.props.csrf_token,
  warehouse_id: page.props.auth?.warehouse?.id,
  room_id: 0,
  loccode: '',
  locationgroup: '',
  locationtype: '',
  abccode: '',
  description: '',
  batchcapacity: 1,
  drivezone: '',
  putawayorder: 0,
  isactive: 1,
  islockin: 0,
  islockout: 0,
  isoverflow: 0,
  isvirtual: 0,
})

// Fetch rooms for the warehouse
const fetchRooms = async () => {
  try {
    const response = await fetch(`/wms/wm/rooms/by-warehouse/${page.props.auth?.warehouse?.id}`)
    if (response.ok) {
      rooms.value = await response.json()
    }
  } catch (error) {
    console.error('Error fetching rooms:', error)
  }
}

fetchRooms()

const roomsOptions = computed(() => {
  return rooms.value.map(room => ({
    id: room.id,
    label: room.code
  }))
})

const statusValue = ref(form.isactive === 1)
const lockinValue = ref(form.islockin === 1)
const lockoutValue = ref(form.islockout === 1)
const overflowValue = ref(form.isoverflow === 1)
const virtualValue = ref(form.isvirtual === 1)

const onlocationtype = computed(() => props.locationtypes ?? [])
const onlocationgroup = computed(() => props.locationgroup ?? [])
const onabccodetype = computed(() => props.abctype ?? [])

watch(statusValue, (val) => {
  form.isactive = val ? 1 : 0
})

watch(lockinValue, (val) => {
  form.islockin = val ? 1 : 0
})

watch(lockoutValue, (val) => {
  form.islockout = val ? 1 : 0
})

watch(overflowValue, (val) => {
  form.isoverflow = val ? 1 : 0
})

watch(virtualValue, (val) => {
  form.isvirtual = val ? 1 : 0
})

watch(
  () => props.formdata,
  (val) => {
    if (val) {
      form.warehouse_id = val.warehouse_id ?? form.warehouse_id
      form.room_id = val.room_id ?? 0
      form.loccode = val.loccode ?? ''
      form.locationgroup = val.locationgroup ?? ''
      form.locationtype = val.locationtype ?? ''
      form.abccode = val.abccode ?? ''
      form.description = val.description ?? ''
      form.batchcapacity = val.batchcapacity
      form.drivezone = val.drivezone ?? ''
      form.putawayorder = (val.putawayorder !== undefined && val.putawayorder !== null) ? Number(val.putawayorder) : 0
      form.isactive = typeof val.isactive === 'number' ? val.isactive : (val.isactive ? 1 : 0)
      statusValue.value = form.isactive === 1
      form.islockin = typeof val.islockin === 'number' ? val.islockin : (val.islockin ? 1 : 0)
      form.islockout = typeof val.islockout === 'number' ? val.islockout : (val.islockout ? 1 : 0)
      form.isoverflow = typeof val.isoverflow === 'number' ? val.isoverflow : (val.isoverflow ? 1 : 0)
      form.isvirtual = typeof val.isvirtual === 'number' ? val.isvirtual : (val.isvirtual ? 1 : 0)
      lockinValue.value = form.islockin === 1
      lockoutValue.value = form.islockout === 1
      overflowValue.value = form.isoverflow === 1
      virtualValue.value = form.isvirtual === 1
    } else {
      form.reset()
      form.warehouse_id = page.props.auth?.warehouse?.id
      form.room_id = 0
      form.isactive = 1
      statusValue.value = true
      form.islockin = 0
      form.islockout = 0
      form.isoverflow = 0
      form.isvirtual = 0
      lockinValue.value = false
      lockoutValue.value = false
      overflowValue.value = false
      virtualValue.value = false
    }
  },
  { immediate: true }
)

const handleSubmit = () => {
  const isEdit = !!props.formdata?.id
  if (isEdit) {
    form.put(`/wms/wm/locations/${props.formdata.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Location updated successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: () => {
        toast.error('Error updating location')
      },
    })
  } else {
    form.post('/wms/wm/locations', {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Location created successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: () => {
        toast.error('Error creating location')
      },
    })
  }
}
</script>

<style scoped></style>
