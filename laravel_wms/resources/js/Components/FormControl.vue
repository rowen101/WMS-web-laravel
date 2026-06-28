<template>
  <div class="relative">
    <!-- Outside Icon Container (left of the input box) -->
    <div 
      v-if="outsideIcon && !hasAction"
      class="absolute left-0 top-1/2 -translate-y-1/2 flex items-center justify-center pointer-events-none z-10"
      :style="{ left: '-30px' }"
    >
      <BaseIcon
        :path="outsideIcon"
        size="20"
        class="text-gray-400 dark:text-slate-500"
      />
    </div>

    <div
      v-if="hasAction"
      class="flex items-stretch w-full group rounded-xl border border-gray-200 dark:border-slate-600 bg-gray-50 dark:bg-slate-800/50 overflow-hidden transition-all duration-200"
      :class="{ 'ring-2 ring-indigo-500 border-indigo-500 dark:border-indigo-400 z-10 bg-white dark:bg-slate-800': inputHasFocus }"
    >
      <select
        v-if="computedType === 'select'"
        :id="id"
        v-model="computedValue"
        :name="name"
        :class="[inputElClass, 'flex-1']"
        :disabled="disabled"
        @focus="inputHasFocus = true"
        @blur="inputHasFocus = false"
      >
        <option
          v-for="option in options"
          :key="option.id ?? option.value ?? option"
          :value="option.id ?? option.value ?? option"
        >
          {{
            dualColumn && (option[secondaryLabelField] ?? option.longname)
              ? `${(option.label ?? option.text ?? option)}${dualSeparator}${(option[secondaryLabelField] ?? option.longname)}`
              : (option.label ?? option.text ?? option)
          }}
        </option>
      </select>
      <textarea
        v-else-if="computedType === 'textarea'"
        :id="id"
        v-model="computedValue"
        :class="[inputElClass, 'flex-1', 'resize-y']"
        :name="name"
        :placeholder="placeholder"
        :required="required"
        :maxlength="max"
        :disabled="disabled"
        @focus="inputHasFocus = true"
        @blur="inputHasFocus = false"
      />
      <input
        v-else
        :id="id"
        ref="inputEl"
        v-model="computedValue"
        :name="name"
        :inputmode="inputmode"
        :autocomplete="autocomplete"
        :required="required"
        :placeholder="placeholder"
        :type="computedType"
        :class="[inputElClass, 'flex-1']"
        :min="min"
        :maxlength="max"
        :disabled="disabled"
        @focus="inputHasFocus = true"
        @blur="inputHasFocus = false"
      />

      <button
        type="button"
        @click="handleActionClick"
        :class="[
          actionButtonClass,
          'rounded-none',
          inputHasFocus ? 'z-10' : ''
        ]"
        :disabled="disabled || actionDisabled"
      >
        <BaseIcon
          v-if="actionIcon"
          :path="actionIcon"
          size="20"
          :class="actionIconClass"
        />
        <span v-else>{{ actionLabel }}</span>
      </button>
    </div>

    <div v-else>
      <select
        v-if="computedType === 'select'"
        :id="id"
        v-model="computedValue"
        :name="name"
        :class="inputElClass"
        :disabled="disabled"
      >
        <option
          v-for="option in options"
          :key="option.id ?? option.value ?? option"
          :value="option.id ?? option.value ?? option"
        >
          {{
            dualColumn && (option[secondaryLabelField] ?? option.longname)
              ? `${(option.label ?? option.text ?? option)}${dualSeparator}${(option[secondaryLabelField] ?? option.longname)}`
              : (option.label ?? option.text ?? option)
          }}
        </option>
      </select>
      <textarea
        v-else-if="computedType === 'textarea'"
        :id="id"
        v-model="computedValue"
        :class="[inputElClass, 'resize-y']"
        :name="name"
        :placeholder="placeholder"
        :required="required"
        :maxlength="max"
        :disabled="disabled"
      />
      <input
        v-else
        :id="id"
        ref="inputEl"
        v-model="computedValue"
        :name="name"
        :inputmode="inputmode"
        :autocomplete="autocomplete"
        :required="required"
        :placeholder="placeholder"
        :type="computedType"
        :class="inputElClass"
        :min="min"
        :maxlength="max"
        :disabled="disabled"
      />
    </div>

    <!-- Left MDI Icon (small, inside input like the image) -->
    <BaseIcon
      v-if="leftIcon && !hasAction && computedType !== 'select' && computedType !== 'textarea'"
      :path="leftIcon"
      size="16"
      class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 pointer-events-none"
    />

    <FormControlIcon v-if="icon" :icon="icon" :h="controlIconH" />
    
    <BaseIcon
      v-if="showClearIcon"
      :path="mdiClose"
      w="w-10"
      :h="controlIconH"
      class="absolute top-0 right-0 z-10 cursor-pointer text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300 transition-colors"
      @click="computedValue = ''"
    />
    
    <span
      v-if="suffixText && !hasAction && computedType !== 'select' && computedType !== 'textarea'"
      class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 dark:text-slate-500 select-none pointer-events-none"
    >
      {{ suffixText }}
    </span>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from "vue";
import { useMainStore } from "@/Stores/main";
import { mdiClose, mdiSort } from "@mdi/js";
import FormControlIcon from "@/Components/FormControlIcon.vue";
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
  name: {
    type: String,
    default: null,
  },
  suffixText: {
    type: String,
    default: null
  },
  leftIcon: {
    type: String,
    default: null  // Accepts MDI icon paths for inside the input
  },
  outsideIcon: {
    type: String,
    default: null  // Accepts MDI icon paths for icon outside the input (left side)
  },
  dualColumn: {
    type: Boolean,
    default: false
  },
  secondaryLabelField: {
    type: String,
    default: 'longname'
  },
  dualSeparator: {
    type: String,
    default: ' — '
  },
  id: {
    type: String,
    default: null,
  },
  autocomplete: {
    type: String,
    default: null,
  },
  placeholder: {
    type: String,
    default: null,
  },
  inputmode: {
    type: String,
    default: null,
  },
  icon: {
    type: String,
    default: null,
  },
  options: {
    type: Array,
    default: null,
  },
  type: {
    type: String,
    default: "text",
  },
  modelValue: {
    type: [String, Number, Boolean, Array, Object],
    default: "",
  },
  required: Boolean,
  borderless: Boolean,
  transparent: Boolean,
  ctrlKFocus: Boolean,
  disabled: Boolean,
  min: [String, Number],
  max: [String, Number],
  inputClass: String,
  clearable: {
    type: Boolean,
    default: false
  },
  hasAction: {
    type: Boolean,
    default: false
  },
  actionIcon: {
    type: String,
    default: mdiSort
  },
  actionLabel: {
    type: String,
    default: "Sort"
  },
  actionDisabled: {
    type: Boolean,
    default: false
  },
  actionButtonClass: {
    type: String,
    default: "px-4 py-2 bg-indigo-500 hover:bg-indigo-600 text-white transition-colors duration-200 flex items-center justify-center focus:outline-none"
  },
  actionIconClass: {
    type: String,
    default: "text-white"
  }
});

const emit = defineEmits(["update:modelValue", "setRef", "actionClick"]);

const inputHasFocus = ref(false);

const computedValue = computed({
  get: () => props.modelValue,
  set: (value) => {
    emit("update:modelValue", value);
  },
});

const computedType = computed(() => (props.options ? "select" : props.type));

const showClearIcon = computed(() => {
  return (
    props.clearable &&
    !props.disabled &&
    computedValue.value &&
    computedType.value !== "select" &&
    computedType.value !== "textarea"
  );
});

const inputElClass = computed(() => {
  const base = [
    "px-4 py-2.5 w-full focus:outline-none text-sm",
    "dark:placeholder-gray-400",
    "bg-gray-50 dark:bg-slate-800/50",
    computedType.value === "textarea" ? "h-24" : "h-11",
    props.disabled ? "disabled:opacity-60 bg-gray-100 dark:bg-slate-900/30 cursor-not-allowed" : '',
    props.inputClass
  ];

  if (props.hasAction) {
    base.push("border-0 bg-transparent focus:ring-0");
  } else {
    base.push("border border-gray-200 dark:border-slate-600 rounded-xl");
    base.push(props.borderless ? "border-0" : "border");
    base.push(props.transparent ? "bg-transparent" : "bg-gray-50 dark:bg-slate-800/50");
    base.push("focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:bg-white dark:focus:bg-slate-800");
  }

  // Add padding for left icon (MDI icon inside input)
  if (props.leftIcon && !props.hasAction && computedType.value !== "select" && computedType.value !== "textarea") {
    base.push("pl-9");
  }

  // Add margin-left if there's an outside icon (to create space)
  if (props.outsideIcon && !props.hasAction) {
    base.push("ml-6");
  }

  if (props.icon && !props.hasAction) {
    base.push("pl-10");
  }

  if (!props.hasAction) {
    const needClearPad = props.clearable && computedType.value !== "select" && computedType.value !== "textarea";
    const needSuffixPad = !!props.suffixText && computedType.value !== "select" && computedType.value !== "textarea";
    if (needClearPad && needSuffixPad) base.push("pr-24");
    else if (needSuffixPad) base.push("pr-16");
    else if (needClearPad) base.push("pr-10");
  }

  if (props.hasAction && props.clearable) {
    const index = base.indexOf("pr-10");
    if (index > -1) {
      base.splice(index, 1);
    }
  }

  return base;
});

const controlIconH = computed(() =>
  props.type === "textarea" ? "h-full" : "h-12"
);

const handleActionClick = () => {
  emit("actionClick", computedValue.value);
};

const mainStore = useMainStore();

const selectEl = ref(null);
const textareaEl = ref(null);
const inputEl = ref(null);

onMounted(() => {
  if (selectEl.value) {
    emit("setRef", selectEl.value);
  } else if (textareaEl.value) {
    emit("setRef", textareaEl.value);
  } else {
    emit("setRef", inputEl.value);
  }
});

if (props.ctrlKFocus) {
  const fieldFocusHook = (e) => {
    if (e.ctrlKey && e.key === "k") {
      e.preventDefault();
      inputEl.value.focus();
    } else if (e.key === "Escape") {
      inputEl.value.blur();
    }
  };

  onMounted(() => {
    if (!mainStore.isFieldFocusRegistered) {
      window.addEventListener("keydown", fieldFocusHook);
      mainStore.isFieldFocusRegistered = true;
    }
  });

  onBeforeUnmount(() => {
    window.removeEventListener("keydown", fieldFocusHook);
    mainStore.isFieldFocusRegistered = false;
  });
}
</script>