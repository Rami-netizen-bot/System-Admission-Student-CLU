<script setup lang="ts">
defineProps<{
  columns: Array<{ key: string; label: string }>;
  rows: Array<Record<string, any>>;
}>();
</script>

<template>
  <div class="table-wrap">
    <table class="clu-data-table">
      <thead>
        <tr>
          <th v-for="col in columns" :key="col.key">{{ col.label }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, idx) in rows" :key="row.id || idx">
          <td v-for="col in columns" :key="col.key">
            <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
              {{ row[col.key] }}
            </slot>
          </td>
        </tr>
        <tr v-if="!rows.length">
          <td :colspan="columns.length" class="empty-cell">
            មិនមានទិន្នន័យទេ (No records found)
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.table-wrap {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 12px;
  overflow-x: auto;
}
.clu-data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}
.clu-data-table th {
  background: #faf7f5;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  border-bottom: 1px solid #e3d9d4;
  color: #2b1a17;
}
.clu-data-table td {
  padding: 12px 14px;
  border-bottom: 1px solid #e3d9d4;
  vertical-align: middle;
}
.empty-cell {
  text-align: center;
  color: #6e5e59;
  padding: 24px;
}
</style>