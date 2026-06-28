<template>
  <WmsLayout>
    <CardBox class="flex-1 p-6" has-table>
      <SectionTitleLineWithButton :icon="'mdiPrinter'" title="Printing Layout" main>
        <BaseButtons>
          <BaseButton
            :icon="'mdiRefresh'"
            label="Load"
            color="contrast"
            rounded-full
            small
            @click="loadLayout"
            :disabled="isLoading"
          />
          <BaseButton
            :icon="'mdiContentSave'"
            label="Save"
            color="info"
            rounded-full
            small
            @click="saveLayout"
            :loading="form.processing"
            :disabled="form.processing || isLoading || !selectedWarehouseId"
          />
        </BaseButtons>
      </SectionTitleLineWithButton>

      <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-3 space-y-4">
          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Warehouse</div>
            <div class="mt-2">
              <FormControl
                v-model="selectedWarehouseId"
                type="select"
                :options="warehouseOptions"
              />
            </div>
          </div>

          <div class="rounded border border-gray-200 dark:border-slate-700 p-4 space-y-3">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Layout</div>
            <FormField label="Layout Code">
              <FormControl
                v-model="layoutCode"
                type="text"
                placeholder="DEFAULT"
              />
            </FormField>
            <div v-if="layoutcodes?.length" class="text-xs text-gray-500 dark:text-gray-400">
              Existing: {{ layoutcodes.join(', ') }}
            </div>
            <FormField label="Name">
              <FormControl
                v-model="layoutName"
                type="text"
                placeholder="Receipt / Picklist layout"
              />
            </FormField>
            <div class="grid grid-cols-2 gap-2">
              <FormField label="Width">
                <FormControl v-model="canvasWidth" type="number" min="100" />
              </FormField>
              <FormField label="Height">
                <FormControl v-model="canvasHeight" type="number" min="100" />
              </FormField>
            </div>
          </div>

          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Tokens</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">Drag to canvas</div>
            </div>
            <div class="mt-3 space-y-2">
              <div
                v-for="token in tokens"
                :key="token"
                class="cursor-grab active:cursor-grabbing select-none rounded border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-gray-800 dark:text-gray-100"
                draggable="true"
                @dragstart="onTokenDragStart($event, token)"
                @dblclick="addTokenAtDefault(token)"
              >
                {{ token }}
              </div>
            </div>
          </div>

          <div class="rounded border border-gray-200 dark:border-slate-700 p-4 space-y-3">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Selected</div>
            <div v-if="selectedElement" class="space-y-3">
              <div class="text-xs text-gray-500 dark:text-gray-400 break-words">
                {{ selectedElement.token }}
              </div>
              <div class="grid grid-cols-3 gap-2">
                <FormField label="X">
                  <FormControl v-model="selectedElement.x" type="number" />
                </FormField>
                <FormField label="Y">
                  <FormControl v-model="selectedElement.y" type="number" />
                </FormField>
                <FormField label="Size">
                  <FormControl v-model="selectedElement.fontSize" type="number" min="8" max="72" />
                </FormField>
              </div>
              <BaseButtons>
                <BaseButton
                  :icon="'mdiDelete'"
                  label="Remove"
                  color="danger"
                  rounded-full
                  small
                  @click="removeSelected"
                />
              </BaseButtons>
            </div>
            <div v-else class="text-sm text-gray-500 dark:text-gray-400">
              Click an item on the canvas
            </div>
          </div>
        </div>

        <div class="col-span-12 md:col-span-6">
          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Canvas</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ canvasWidth }} × {{ canvasHeight }}
              </div>
            </div>
            <div class="mt-3 overflow-auto">
              <div
                ref="canvasRef"
                class="relative bg-white dark:bg-slate-950 border border-dashed border-gray-300 dark:border-slate-600"
                :style="canvasStyle"
                @dragover.prevent
                @drop.prevent="onCanvasDrop"
                @mousedown="onCanvasMouseDown"
              >
                <div
                  v-for="el in layoutElements"
                  :key="el.id"
                  class="absolute px-1 rounded"
                  :class="el.id === selectedId ? 'ring-2 ring-blue-500' : ''"
                  :style="elementStyle(el)"
                  @mousedown.stop="startMove(el, $event)"
                  @click.stop="selectElement(el.id)"
                >
                  <span class="whitespace-nowrap">
                    {{ resolveToken(el.token) }}
                  </span>
                </div>
              </div>
            </div>
            <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
              Drag token on canvas. Drag text to reposition.
            </div>
          </div>
        </div>

        <div class="col-span-12 md:col-span-3 space-y-4">
          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Preview Data</div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 whitespace-pre-wrap break-words">
              {{ JSON.stringify(sampleItem, null, 2) }}
            </div>
          </div>

          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Elements</div>
            <div class="mt-3 space-y-2">
              <div
                v-for="el in layoutElements"
                :key="`list-${el.id}`"
                class="rounded border border-gray-200 dark:border-slate-700 px-3 py-2 text-xs text-gray-700 dark:text-gray-200"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="truncate">{{ el.token }}</div>
                    <div class="text-gray-500 dark:text-gray-400">({{ el.x }}, {{ el.y }})</div>
                  </div>
                  <BaseButton
                    :icon="'mdiCursorDefaultClick'"
                    color="contrast"
                    rounded-full
                    small
                    @click="selectElement(el.id)"
                  />
                </div>
              </div>
              <div v-if="!layoutElements.length" class="text-sm text-gray-500 dark:text-gray-400">
                No elements yet
              </div>
            </div>
          </div>

          <div class="rounded border border-gray-200 dark:border-slate-700 p-4">
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Clear</div>
            <div class="mt-3">
              <BaseButton
                :icon="'mdiBroom'"
                label="Clear Canvas"
                color="warning"
                rounded-full
                small
                @click="clearCanvas"
              />
            </div>
          </div>
        </div>
      </div>
    </CardBox>
  </WmsLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'

import BaseButton from '@/Components/BaseButton.vue'
import BaseButtons from '@/Components/BaseButtons.vue'
import CardBox from '@/Components/CardBox.vue'
import FormControl from '@/Components/FormControl.vue'
import FormField from '@/Components/FormField.vue'
import SectionTitleLineWithButton from '@/Components/SectionTitleLineWithButton.vue'
import WmsLayout from '@/Layouts/WmsLayout.vue'

const props = defineProps({
  warehouses: {
    type: Array,
    default: () => [],
  },
  selectedWarehouse: {
    type: [Number, String, null],
    default: null,
  },
  layoutcode: {
    type: String,
    default: 'DEFAULT',
  },
  layoutcodes: {
    type: Array,
    default: () => [],
  },
  layout: {
    type: Object,
    default: null,
  },
})

const isLoading = ref(false)

const selectedWarehouseId = ref(props.selectedWarehouse ? Number(props.selectedWarehouse) : null)
const layoutCode = ref(props.layoutcode || 'DEFAULT')
const layoutName = ref(props.layout?.name || '')

const tokens = [
  'item.receiptno',
  'item.warehouseCode',
  'item.warehouseName',
  'item.itemcode',
  'item.description',
  'item.lotno',
  'item.expirydate',
  'item.manufacturingdate',
  'item.qty',
  'item.uom',
]

const sampleItem = {
  receiptno: 'RR00000001',
  warehouseCode: 'WH01',
  warehouseName: 'Main Warehouse',
  itemcode: 'ITM0001',
  description: 'Sample Item Description',
  lotno: 'LOT001',
  expirydate: '2026-12-31',
  manufacturingdate: '2026-01-01',
  qty: 10,
  uom: 'PCS',
}

const normalizeLayoutFromProps = (layoutRecord) => {
  const base = {
    elements: [],
    canvas_width: 500,
    canvas_height: 300,
  }

  if (!layoutRecord) return base

  const l = layoutRecord.layout || {}
  const elements = Array.isArray(l.elements) ? l.elements : []

  return {
    elements: elements.map((e) => ({
      id: String(e?.id ?? newId()),
      token: String(e?.token ?? 'item.receiptno'),
      x: Number(e?.x ?? 10),
      y: Number(e?.y ?? 10),
      fontSize: Number(e?.fontSize ?? 12),
    })),
    canvas_width: Number(layoutRecord.canvas_width ?? l.canvas_width ?? 500),
    canvas_height: Number(layoutRecord.canvas_height ?? l.canvas_height ?? 300),
  }
}

const layoutState = ref(normalizeLayoutFromProps(props.layout))

const canvasWidth = computed({
  get: () => layoutState.value.canvas_width,
  set: (v) => {
    layoutState.value.canvas_width = Number(v || 0)
  },
})

const canvasHeight = computed({
  get: () => layoutState.value.canvas_height,
  set: (v) => {
    layoutState.value.canvas_height = Number(v || 0)
  },
})

const layoutElements = computed(() => layoutState.value.elements)

const warehouseOptions = computed(() => {
  return (props.warehouses || []).map((w) => ({
    value: w.id,
    label: `${w.code} - ${w.description}`,
  }))
})

const canvasStyle = computed(() => ({
  width: `${canvasWidth.value}px`,
  height: `${canvasHeight.value}px`,
}))

const canvasRef = ref(null)
const selectedId = ref(null)

const selectedElement = computed({
  get: () => layoutElements.value.find((e) => e.id === selectedId.value) || null,
  set: (v) => v,
})

const newId = () => `${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 9)}`

const resolveToken = (token) => {
  const parts = String(token || '').split('.').filter(Boolean)
  if (!parts.length) return ''
  if (parts[0] !== 'item') return ''
  let cur = sampleItem
  for (let i = 1; i < parts.length; i++) {
    cur = cur?.[parts[i]]
  }
  if (cur === null || cur === undefined) return ''
  return String(cur)
}

const elementStyle = (el) => ({
  left: `${Number(el.x || 0)}px`,
  top: `${Number(el.y || 0)}px`,
  fontSize: `${Number(el.fontSize || 12)}px`,
  cursor: 'move',
  background: 'rgba(59, 130, 246, 0.06)',
})

const selectElement = (id) => {
  selectedId.value = id
}

const removeSelected = () => {
  if (!selectedId.value) return
  layoutState.value.elements = layoutState.value.elements.filter((e) => e.id !== selectedId.value)
  selectedId.value = null
}

const clearCanvas = () => {
  layoutState.value.elements = []
  selectedId.value = null
}

const onTokenDragStart = (e, token) => {
  if (!e?.dataTransfer) return
  e.dataTransfer.setData('text/plain', token)
}

const addTokenAtDefault = (token) => {
  layoutState.value.elements.push({
    id: newId(),
    token,
    x: 10,
    y: 10,
    fontSize: 12,
  })
}

const onCanvasDrop = (e) => {
  const token = e?.dataTransfer?.getData('text/plain')
  if (!token) return
  const rect = canvasRef.value?.getBoundingClientRect?.()
  if (!rect) return
  const x = Math.round(e.clientX - rect.left)
  const y = Math.round(e.clientY - rect.top)
  layoutState.value.elements.push({
    id: newId(),
    token,
    x: Math.max(0, Math.min(x, canvasWidth.value - 1)),
    y: Math.max(0, Math.min(y, canvasHeight.value - 1)),
    fontSize: 12,
  })
}

const dragState = ref({
  activeId: null,
  startX: 0,
  startY: 0,
  offsetX: 0,
  offsetY: 0,
})

const startMove = (el, e) => {
  dragState.value.activeId = el.id
  dragState.value.startX = e.clientX
  dragState.value.startY = e.clientY
  dragState.value.offsetX = e.clientX - Number(el.x || 0)
  dragState.value.offsetY = e.clientY - Number(el.y || 0)
}

const onCanvasMouseDown = () => {
  selectedId.value = null
}

const onMouseMove = (e) => {
  if (!dragState.value.activeId) return
  const el = layoutState.value.elements.find((x) => x.id === dragState.value.activeId)
  if (!el) return
  const rect = canvasRef.value?.getBoundingClientRect?.()
  if (!rect) return
  const x = Math.round(e.clientX - rect.left)
  const y = Math.round(e.clientY - rect.top)
  el.x = Math.max(0, Math.min(x, canvasWidth.value - 1))
  el.y = Math.max(0, Math.min(y, canvasHeight.value - 1))
}

const onMouseUp = () => {
  dragState.value.activeId = null
}

onMounted(() => {
  window.addEventListener('mousemove', onMouseMove)
  window.addEventListener('mouseup', onMouseUp)
})

onBeforeUnmount(() => {
  window.removeEventListener('mousemove', onMouseMove)
  window.removeEventListener('mouseup', onMouseUp)
})

const form = useForm({
  warehouse_id: selectedWarehouseId.value,
  layoutcode: layoutCode.value,
  name: layoutName.value,
  layout: null,
  canvas_width: canvasWidth.value,
  canvas_height: canvasHeight.value,
  isactive: true,
})

watch(
  () => props.layout,
  (next) => {
    layoutState.value = normalizeLayoutFromProps(next)
    layoutName.value = next?.name || ''
    selectedId.value = null
  }
)

watch(
  () => props.layoutcode,
  (next) => {
    layoutCode.value = next || 'DEFAULT'
  }
)

watch(
  () => props.selectedWarehouse,
  (next) => {
    selectedWarehouseId.value = next ? Number(next) : null
  }
)

const loadLayout = () => {
  if (!selectedWarehouseId.value) return
  isLoading.value = true
  router.get(
    route('wms.printinglayout.index'),
    {
      warehouse_id: selectedWarehouseId.value,
      layoutcode: layoutCode.value || 'DEFAULT',
    },
    {
      preserveScroll: true,
      preserveState: true,
      replace: true,
      onFinish: () => {
        isLoading.value = false
      },
    }
  )
}

const saveLayout = () => {
  if (!selectedWarehouseId.value) return
  form.warehouse_id = selectedWarehouseId.value
  form.layoutcode = layoutCode.value || 'DEFAULT'
  form.name = layoutName.value || null
  form.canvas_width = canvasWidth.value
  form.canvas_height = canvasHeight.value
  form.layout = JSON.stringify({
    elements: layoutElements.value.map((e) => ({
      id: e.id,
      token: e.token,
      x: Number(e.x || 0),
      y: Number(e.y || 0),
      fontSize: Number(e.fontSize || 12),
    })),
    canvas_width: canvasWidth.value,
    canvas_height: canvasHeight.value,
  })

  form.post(route('wms.printinglayout.store'), {
    preserveScroll: true,
    onFinish: () => {},
  })
}
</script>
