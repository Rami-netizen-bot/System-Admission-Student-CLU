<script setup lang="ts">
defineProps<{
  title: string;
  sub?: string;
}>();
</script>

<template>
  <div class="page-head">
    <div>
      <h1>{{ title }}</h1>
      <p v-if="sub">{{ sub }}</p>
    </div>
    <div class="head-actions">
      <slot />
    </div>
  </div>
</template>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.page-head h1 {
  margin: 0;
  font-size: 22px;
  color: #2b1a17;
}
.page-head p {
  margin: 4px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}
.head-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}
</style>