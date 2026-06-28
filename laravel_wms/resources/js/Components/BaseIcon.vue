<script setup lang="ts">
import { computed } from 'vue'
import * as mdiIcons from '@mdi/js'

const props = defineProps({
  path: {
    type: String,
    required: true
  },
  w: {
    type: String,
    default: 'w-6'
  },
  h: {
    type: String,
    default: 'h-6'
  },
  size: {
    type: [String, Number],
    default: 16
  }
})

const spanClass = computed(() => `inline-flex justify-center items-center ${props.w} ${props.h}`)

const toPascalCase = (value: string) =>
  value
    .split(/[_-]+/)
    .filter(Boolean)
    .map(part => part.charAt(0).toUpperCase() + part.slice(1))
    .join('')

const normalizeMdiKey = (raw: string) => {
  const trimmed = String(raw || '').trim()
  if (!trimmed) return null
  if ((mdiIcons as any)[trimmed]) return trimmed

  const withoutMdiPrefix = trimmed.replace(/^mdi[_-]?/i, '')
  if (withoutMdiPrefix && withoutMdiPrefix !== trimmed) {
    const key = `mdi${toPascalCase(withoutMdiPrefix)}`
    if ((mdiIcons as any)[key]) return key
  }

  if (trimmed.includes('_') || trimmed.includes('-')) {
    const key = `mdi${toPascalCase(trimmed)}`
    if ((mdiIcons as any)[key]) return key
  }

  return null
}

const resolvedPath = computed(() => {
  const raw = String(props.path || '').trim()
  const direct = (mdiIcons as any)[raw]
  if (direct) return direct
  
  // Check global property if available (though accessing it here might be tricky in setup without current instance proxy)
  // Ideally, mdiIcons is already imported at the top of this file, so we just use that.
  
  if (raw && /^[Mm]/.test(raw)) return raw

  const normalizedKey = normalizeMdiKey(raw)
  if (normalizedKey && (mdiIcons as any)[normalizedKey]) return (mdiIcons as any)[normalizedKey]

  return 'M0 0h0v0z'
})
</script>

<template>
  <span :class="spanClass">
    <svg
      viewBox="0 0 24 24"
      :width="size"
      :height="size"
      class="inline-block"
    >
      <path
        fill="currentColor"
        :d="resolvedPath"
      />
    </svg>
  </span>
</template>
