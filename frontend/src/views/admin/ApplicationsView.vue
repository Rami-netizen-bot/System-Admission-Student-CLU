<script setup lang="ts">
import { computed, ref } from 'vue'
import PageHead from "@/components/ui/PageHead.vue"
import DataTable from "@/components/ui/DataTable.vue"
import Pill from "@/components/ui/Pill.vue"
const rows = ref([
  { id: 1, name: 'Sok Dara', dept: 'Business', date: '2 Nov', test: '12 Dec', status: 'Under review' },
  { id: 2, name: 'Chea Sreyneang', dept: 'Engineering', date: '3 Nov', test: 'Not set', status: 'Submitted' },
  { id: 3, name: 'Vann Sophea', dept: 'Education', date: '4 Nov', test: '12 Dec', status: 'Approved' },
  { id: 4, name: 'Kim Rith', dept: 'Business', date: '4 Nov', test: '—', status: 'Rejected' },
])
const columns = [{ key: 'sel', label: '' }, ...[{key:'name',label:'Applicant'},{key:'dept',label:'Department'},{key:'date',label:'Submitted'},{key:'test',label:'Test'},{key:'status',label:'Status'},{key:'action',label:'Action'}].slice(0)]
const q = ref(''); const selected = ref<number[]>([1, 2, 3])
const shown = computed(() => rows.value.filter(r => !q.value || r.name.toLowerCase().includes(q.value.toLowerCase())))
const tone = (s: string) => ({ 'Under review': 'gold', Submitted: 'gray', Approved: 'green', Rejected: 'red' }[s] as any)
const bulk = (s: string) => rows.value.forEach(r => selected.value.includes(r.id) && (r.status = s))
</script>
<template>
  <PageHead title="Applications" sub="Review, filter and decide in bulk.">
    <button class="btn-sm green" @click="bulk('Approved')">Approve</button><button class="btn-sm red" @click="bulk('Rejected')">Reject</button>
    <button class="btn-p">Export CSV</button>
  </PageHead>
  <div class="filters" style="grid-template-columns:2fr 1fr 1fr">
    <div><label>Search</label><input v-model="q" placeholder="Name, email or ID" /></div>
    <div><label>Status</label><select><option>All</option></select></div>
    <div><label>Department</label><select><option>All</option></select></div>
  </div>
  <p class="muted-note" style="margin:0 0 10px">{{ selected.length }} selected</p>
  <DataTable :columns="columns" :rows="shown">
    <template #cell-sel="{ row }"><input v-model="selected" type="checkbox" :value="row.id" style="width:auto;height:auto" /></template>
    <template #cell-status="{ value }"><Pill :tone="tone(value)">{{ value }}</Pill></template>
    <template #cell-action="{ row }"><RouterLink :to="`/admin/applications/${row.id}`"><button class="btn-sm gray">{{ ['Approved','Rejected'].includes(row.status) ? 'View' : 'Review' }}</button></RouterLink></template>
  </DataTable>
  <p class="muted-note">Showing 1–{{ shown.length }} of 128.
    <button class="btn-sm gray" style="margin-left:12px">Previous</button> <button class="btn-sm gray">Next</button></p>
</template>
