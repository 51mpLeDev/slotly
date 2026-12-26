<script setup lang="ts">
withDefaults(defineProps<{
  type?: 'button' | 'submit'
  variant?: 'primary' | 'secondary' | 'danger' | 'ghost'
  disabled?: boolean
  block?: boolean
}>(), {
  type: 'button',
  variant: 'primary',
  disabled: false,
  block: false,
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled"
    class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50"
    :class="[
      block ? 'w-full' : '',
      variant === 'primary' ? 'bg-[#1f6f5b] text-white hover:bg-[#185646]' : '',
      variant === 'secondary' ? 'border border-[#d7dee8] bg-white text-[#1c2430] hover:bg-[#f4f7f8]' : '',
      variant === 'danger' ? 'bg-[#9b3d3d] text-white hover:bg-[#7e3030]' : '',
      variant === 'ghost' ? 'text-[#1f6f5b] hover:bg-[#eef6f3]' : '',
    ]"
  >
    <slot />
  </button>
</template>
