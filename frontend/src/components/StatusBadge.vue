<script setup lang="ts">
import { statusLabel } from '../composables/useFormat'

defineProps<{
  status: string
}>()
</script>

<template>
  <span
    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
    :class="status === 'cancelled' ? 'bg-[#f4f1f1] text-[#7a4a4a]' : 'bg-[#e8f6f1] text-[#185646]'"
  >
    {{ statusLabel(status) }}
  </span>
</template>
