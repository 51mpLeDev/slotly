<script setup lang="ts">
defineProps<{
  tone?: 'error' | 'success' | 'info'
}>()
</script>

<template>
  <div
    class="rounded-xl px-3 py-2.5 text-sm"
    :class="{
      'bg-[#fdecec] text-[#8a3030]': tone === 'error' || !tone,
      'bg-[#e8f6f1] text-[#185646]': tone === 'success',
      'bg-[#eef3f8] text-[#314155]': tone === 'info',
    }"
  >
    <slot />
  </div>
</template>
