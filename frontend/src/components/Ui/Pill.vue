<script setup lang="ts">
defineProps<{
  tone?: 'green' | 'red' | 'gold' | 'yellow' | 'gray' | string;
}>();
</script>

<template>
  <span class="clu-pill" :class="tone || 'gray'">
    <slot />
  </span>
</template>

<style scoped>
.clu-pill {
  display: inline-block;
  border: 1px solid #ccbfb8;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  padding: 3px 11px;
  color: #57534e;
  background: #f5f5f4;
  text-transform: capitalize;
}
.clu-pill.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
  background: #f0fdf4;
}
.clu-pill.red {
  color: #b2261f;
  border-color: #b2261f;
  background: #fef2f2;
}
.clu-pill.gold,
.clu-pill.yellow {
  color: #6b5200;
  border-color: #8a6b00;
  background: #fefce8;
}
</style>