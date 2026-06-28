<template>
  <WmsLayout>


    <CardBox is-form @submit.prevent="handleSubmit">
<SectionTitleLineWithButton
      :icon="'mdiShippingPallet'"
      :title="(props.action === 'Add' ? 'Add Item' : 'Update Item') "
      main
    >
      <BaseButton @click="emit('triggerTopRightButton', 'Lists')" :icon="'mdiViewList'" label="Item Lists" color="contrast" rounded-full small />
    </SectionTitleLineWithButton>
      <!-- Tabs Header -->
      <div class="mb-6 border-b border-gray-200 dark:border-gray-700 overflow-x-auto">
           <ul
                class="mb-5 flex flex-wrap-mb-px text-sm font-medium text-center whitespace-nowrap"
            >
          <li class="mr-2">
            <Tab label="General" name="general" :active-tab="activeTab" @click.prevent="activeTab = 'general'" />
          </li>
          <li class="mr-2">
            <Tab label="Inventory & Storage" name="inventory" :active-tab="activeTab" @click.prevent="activeTab = 'inventory'" />
          </li>
          <li class="mr-2">
            <Tab label="Units & Measures" name="units" :active-tab="activeTab" @click.prevent="activeTab = 'units'" />
          </li>
          <li class="mr-2">
            <Tab label="Replenishment" name="replenishment" :active-tab="activeTab" @click.prevent="activeTab = 'replenishment'" />
          </li>
        </ul>
      </div>

      <!-- General Tab -->
      <div v-show="activeTab === 'general'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField label="Item Code" help="Auto Generate" :error="!!form.errors.itemcode" :error-messages="form.errors.itemcode" required>
            <FormControl v-model="form.itemcode" />
          </FormField>
        </div>
        <div>
          <FormField label="Description" :error="!!form.errors.description" :error-messages="form.errors.description" required>
            <FormControl v-model="form.description" />
          </FormField>
        </div>
        <div>
          <FormField label="Short Description" :error="!!form.errors.shortdesc" :error-messages="form.errors.shortdesc">
            <FormControl v-model="form.shortdesc" />
          </FormField>
        </div>
        <div>
          <FormField label="Reference Code" :error="!!form.errors.referencecode" :error-messages="form.errors.referencecode">
            <FormControl v-model="form.referencecode" />
          </FormField>
        </div>
        <div>
          <FormField label="ABC Code" :error="!!form.errors.abccode" :error-messages="form.errors.abccode" required>
            <FormControl v-model="form.abccode"  :options="props.abctype" />
          </FormField>
        </div>
        <div>
          <FormField label="Item Type" :error="!!form.errors.type" :error-messages="form.errors.type">
            <FormControl v-model="form.type" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Cost" :error="!!form.errors.unitcost" :error-messages="form.errors.unitcost">
            <FormControl v-model="form.unitcost" type="number" step="0.01" />
          </FormField>
        </div>
        <div class="flex items-center gap-2 mt-4">
          <span class="font-bold text-sm">Status</span>
          <Checkbox v-model:checked="statusValue" />
        </div>
      </div>

      <!-- Inventory & Storage Tab -->
      <div v-show="activeTab === 'inventory'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField label="Shelf Life (Days)" :error="!!form.errors.shelflife" :error-messages="form.errors.shelflife" required>
            <FormControl v-model="form.shelflife" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Shelf Life Unit" :error="!!form.errors.shelflifeunit" :error-messages="form.errors.shelflifeunit">
            <FormControl v-model="form.shelflifeunit" :options="shelflifeunitSelectOptions" />
          </FormField>
        </div>
        <div>
          <FormField label="Salvage Days" :error="!!form.errors.salvagedays" :error-messages="form.errors.salvagedays" required>
            <FormControl v-model="form.salvagedays" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Stock Restriction" :error="!!form.errors.stockrestriction" :error-messages="form.errors.stockrestriction">
            <FormControl v-model="form.stockrestriction" :options="stockRestrictionSelectOptions" />
          </FormField>
        </div>
        <div>
          <FormField label="Batch Find Strategy" :error="!!form.errors.batchfindstrategy" :error-messages="form.errors.batchfindstrategy">
            <FormControl v-model="form.batchfindstrategy" :options="batchfindstrategySelectOptions" />
          </FormField>
        </div>
        <div>
          <FormField label="Lot Format" :error="!!form.errors.lotformat" :error-messages="form.errors.lotformat" required>
            <FormControl v-model="form.lotformat" />
          </FormField>
        </div>
        <div>
          <FormField label="Lot For Date" :error="!!form.errors.lotformatdate" :error-messages="form.errors.lotformatdate" required>
            <FormControl v-model="form.lotformatdate" :options="lotForDateSelectOptions" />
          </FormField>
        </div>
        <div class="flex items-center gap-2 mt-4">
          <span class="font-bold text-sm">Batch Managed</span>
          <Checkbox v-model:checked="batchManagedValue" />
        </div>
      </div>

      <!-- Units & Measures Tab -->
      <div v-show="activeTab === 'units'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField label="Handling Unit" :error="!!form.errors.handlingunit" :error-messages="form.errors.handlingunit" required>
            <FormControl v-model="form.handlingunit" :options="props.unitofmeasures" :dualColumn="true" />
          </FormField>
        </div>
        <div>
          <FormField label="Each UOM" :error="!!form.errors.eachuom" :error-messages="form.errors.eachuom" required>
            <FormControl v-model="form.eachuom" :options="props.unitofmeasures" :dualColumn="true" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Qty Per Batch" :error="!!form.errors.unitqtyperbatch" :error-messages="form.errors.unitqtyperbatch">
            <FormControl v-model="form.unitqtyperbatch" type="number" />
          </FormField>
        </div>
        <div>
          <FormField :label="eachQtyPerHuLabel" :error="!!form.errors.eachqtyperhandlingunit" :error-messages="form.errors.eachqtyperhandlingunit">
            <FormControl v-model="form.eachqtyperhandlingunit" type="number" :disabled="isSameUOM" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Content UOM" :error="!!form.errors.unitcontentuom" :error-messages="form.errors.unitcontentuom">
            <FormControl v-model="form.unitcontentuom" :options="props.unitofmeasures" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Content Qty" :error="!!form.errors.unitcontentqty" :error-messages="form.errors.unitcontentqty">
            <FormControl v-model="form.unitcontentqty" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Volume" :error="!!form.errors.unitvolume" :error-messages="form.errors.unitvolume">
            <FormControl v-model="form.unitvolume" type="number" step="0.0001" suffixText="cu.m" />
          </FormField>
        </div>
        <div>
          <FormField label="Unit Weight" :error="!!form.errors.unitweight" :error-messages="form.errors.unitweight">
            <FormControl v-model="form.unitweight" type="number" step="0.0001" suffixText="KL" />
          </FormField>
        </div>
        <div>
          <FormField label="HU Barcode" :error="!!form.errors.handlingunitbarcode" :error-messages="form.errors.handlingunitbarcode">
            <FormControl v-model="form.handlingunitbarcode" />
          </FormField>
        </div>
        <div>
          <FormField label="Eaches Barcode" :error="!!form.errors.eachbarcode" :error-messages="form.errors.eachbarcode">
            <FormControl v-model="form.eachbarcode" :disabled="isSameUOM" />
          </FormField>
        </div>
      </div>

      <!-- Replenishment Tab -->
      <div v-show="activeTab === 'replenishment'" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
        <div>
          <FormField label="Min Replenishment Level" :error="!!form.errors.minreplenishmentlvl" :error-messages="form.errors.minreplenishmentlvl">
            <FormControl v-model="form.minreplenishmentlvl" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Max Replenishment Qty" :error="!!form.errors.maxreplenishmentqty" :error-messages="form.errors.maxreplenishmentqty">
            <FormControl v-model="form.maxreplenishmentqty" type="number" />
          </FormField>
        </div>
        <div v-show="!isSameUOM">
          <FormField label="Each Replenishment Level" :error="!!form.errors.eachreplenishmentlvl" :error-messages="form.errors.eachreplenishmentlvl">
            <FormControl v-model="form.eachreplenishmentlvl" type="number" />
          </FormField>
        </div>
        <div v-show="!isSameUOM">
          <FormField label="Each HU Replenishment Qty" :error="!!form.errors.eachhureplenishmentqty" :error-messages="form.errors.eachhureplenishmentqty">
            <FormControl v-model="form.eachhureplenishmentqty" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Safety Stock Level" :error="!!form.errors.safestocklevel" :error-messages="form.errors.safestocklevel">
            <FormControl v-model="form.safestocklevel" type="number" />
          </FormField>
        </div>
        <div>
          <FormField label="Case Location" :error="!!form.errors.caselocation" :error-messages="form.errors.caselocation">
            <FormControl v-model="form.caselocation" />
          </FormField>
        </div>
        <div>
          <FormField label="Each Location" :error="!!form.errors.eachlocation" :error-messages="form.errors.eachlocation">
            <FormControl v-model="form.eachlocation" />
          </FormField>
        </div>
      </div>

      <BaseButtons class="mt-6">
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
import Tab from '@/Components/Tab.vue'
const props = defineProps({
  action: {
    type: String,
    default: 'Manage',
  },
  formdata: {
    type: Object,
    default: null,
  },
  unitofmeasures: {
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
const activeTab = ref('general')

const form = useForm({
  _token: page.props.csrf_token,
  warehouse_id: page.props.auth?.warehouse?.id,
  itemcode: '',
  description: '',
  shortdesc: '',
  referencecode: '',
  abccode: '',
  type: '',
  unitcost: 0,
  shelflife: 0,
  shelflifeunit: 'D',
  salvagedays: 0,
  stockrestriction: 'N',
  lotformat: '',
  lotformatdate: 'M',
  batchfindstrategy: 'FIFO',
  safestocklevel: 0,
  handlingunit: '',
  eachuom: '',
  unitqtyperbatch: 1,
  eachqtyperhandlingunit: 1,
  unitcontentuom: '',
  unitcontentqty: 0,
  unitvolume: 0,
  unitweight: 0,
  handlingunitbarcode: '',
  eachbarcode: '',
  minreplenishmentlvl: 0,
  maxreplenishmentqty: 0,
  eachreplenishmentlvl: 0,
  eachhureplenishmentqty: 0,
  caselocation: '',
  eachlocation: '',
  isbatchmanaged: 0,
  isactive: 1,
})

// Define select options
const shelflifeunitSelectOptions = [
  { text: 'Days', value: 'D' },
  { text: 'Months', value: 'M' },
  { text: 'Years', value: 'Y' },
]

const lotForDateSelectOptions = [
  { text: 'Expiry Date', value: 'E' },
  { text: 'Manufacturing Date', value: 'M' },
]

const stockRestrictionSelectOptions = [
  { text: 'Restrict By Same Month Expiry', value: 'M' },
  { text: 'Restrict By Same Date Expiry', value: 'D' },
  { text: 'Restrict By Same Item', value: 'N' },
]

const batchfindstrategySelectOptions = [
  { text: 'FIFO', value: 'FIFO' },
  { text: 'FEFO', value: 'FEFO' },
]

const statusValue = ref(form.isactive === 1)
const batchManagedValue = ref(form.isbatchmanaged === 1)

const isSameUOM = computed(() => {
  const hu = (form.handlingunit || '').toString().trim().toUpperCase()
  const eu = (form.eachuom || '').toString().trim().toUpperCase()
  return hu !== '' && hu === eu
})

const eachQtyPerHuLabel = computed(() => {
  const hu = (form.handlingunit || '').toString().trim()
  const eu = (form.eachuom || '').toString().trim()
  if (hu !== '' && eu !== '') {
    return `${eu} Qty per ${hu}`
  }
  return 'Each Qty per HU'
})

watch(statusValue, (val) => {
  form.isactive = val ? 1 : 0
})

watch(batchManagedValue, (val) => {
  form.isbatchmanaged = val ? 1 : 0
})

watch(
  () => props.formdata,
  (val) => {
    if (val) {
      form.warehouse_id = val.warehouse_id ?? form.warehouse_id
      form.itemcode = val.itemcode ?? ''
      form.description = val.description ?? ''
      form.shortdesc = val.shortdesc ?? ''
      form.referencecode = val.referencecode ?? ''
      form.abccode = val.abccode ?? ''
      form.type = val.type ?? ''
      form.unitcost = parseFloat(val.unitcost) || 0

      // Inventory
      form.shelflife = parseInt(val.shelflife) || 0
      form.shelflifeunit = val.shelflifeunit ?? 'D'
      form.salvagedays = parseInt(val.salvagedays) || 0
      form.stockrestriction = val.stockrestriction ?? 'N'
      form.lotformat = val.lotformat ?? ''
      form.lotformatdate = val.lotformatdate ?? 'M'
      form.batchfindstrategy = val.batchfindstrategy ?? 'FIFO'

      // Units
      form.handlingunit = val.handlingunit ?? ''
      form.eachuom = val.eachuom ?? ''
      form.unitqtyperbatch = parseInt(val.unitqtyperbatch) || 1
      form.eachqtyperhandlingunit = parseInt(val.eachqtyperhandlingunit) || 1
      form.unitcontentuom = val.unitcontentuom ?? ''
      form.unitcontentqty = parseInt(val.unitcontentqty) || 0
      form.unitvolume = parseFloat(val.unitvolume) || 0
      form.unitweight = parseFloat(val.unitweight) || 0
      form.handlingunitbarcode = val.handlingunitbarcode ?? ''
      form.eachbarcode = val.eachbarcode ?? ''

      // Replenishment
      form.minreplenishmentlvl = parseInt(val.minreplenishmentlvl) || 0
      form.maxreplenishmentqty = parseInt(val.maxreplenishmentqty) || 0
      form.eachreplenishmentlvl = parseInt(val.eachreplenishmentlvl) || 0
      form.eachhureplenishmentqty = parseInt(val.eachhureplenishmentqty) || 0
      form.safestocklevel = parseFloat(val.safestocklevel) || 0
      form.caselocation = val.caselocation ?? ''
      form.eachlocation = val.eachlocation ?? ''

      form.isbatchmanaged = typeof val.isbatchmanaged === 'number' ? val.isbatchmanaged : (val.isbatchmanaged ? 1 : 0)
      form.isactive = typeof val.isactive === 'number' ? val.isactive : (val.isactive ? 1 : 0)

      statusValue.value = form.isactive === 1
      batchManagedValue.value = form.isbatchmanaged === 1
    } else {
      form.reset()
      form.warehouse_id = page.props.auth?.warehouse?.id
      form.isactive = 1
      statusValue.value = true
      form.isbatchmanaged = 0
      batchManagedValue.value = false
    }
  },
  { immediate: true }
)

const handleSubmit = () => {
  const isEdit = !!props.formdata?.id
  if (isEdit) {
    form.put(`/wms/wm/items/${props.formdata.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Item updated successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: () => {
        toast.error('Error updating item')
      },
    })
  } else {
    form.post('/wms/wm/items', {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Item created successfully')
        emit('triggerTopRightButton', 'Lists')
      },
      onError: () => {
        toast.error('Error creating item')
      },
    })
  }
}
</script>

<style scoped></style>
