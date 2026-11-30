<script setup lang="ts">
import { computed, ref } from 'vue'
import PageHead from '@/components/ui/PageHead.vue'
import StatCards from '@/components/ui/StatCards.vue'
import DataTable from '@/components/ui/DataTable.vue'
import Pill from '@/components/ui/Pill.vue'
import ProgressBar from '@/components/ui/ProgressBar.vue'

const maxCredit = 18
const rows = ref([
  { course: 'CS101 · Intro to Programming', credits: 3, status: 'Enrolled', enrolled: '3 Nov', dropped: '—' },
  { course: 'BUS110 · Principles of Management', credits: 3, status: 'Enrolled', enrolled: '3 Nov', dropped: '—' },
  { course: 'ENG120 · Academic English', credits: 3, status: 'Enrolled', enrolled: '4 Nov', dropped: '—' },
  { course: 'MTH101 · Calculus I', credits: 4, status: 'Enrolled', enrolled: '4 Nov', dropped: '—' },
  { course: 'ECO101 · Microeconomics', credits: 3, status: 'Waitlisted', enrolled: '4 Nov', dropped: '—' },
])
const columns = [
  { key: 'course', label: 'Course' }, { key: 'credits', label: 'Credits' }, { key: 'status', label: 'Status' },
  { key: 'enrolled', label: 'Enrolled' }, { key: 'dropped', label: 'Dropped' }, { key: 'action', label: 'Action' },
]
const active = computed(() => rows.value.filter(r => r.status === 'Enrolled'))
const credits = computed(() => active.value.reduce((n, r) => n + r.credits, 0))
const stats = computed(() => [
  { value: credits.value, label: 'Credits enrolled' }, { value: maxCredit, label: 'Max credit' }, { value: active.value.length, label: 'Enrolled courses' },
])
function drop(r: (typeof rows.value)[number]) {
  r.status = r.status === 'Waitlisted' ? 'Left list' : 'Dropped'
  r.dropped = new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })
}
</script>

<template>
  <PageHead title="My enrollments" sub="Semester 1, 2026–27" />
  <StatCards :items="stats" />
  <div class="credits" style="margin-top:0;margin-bottom:16px">
    <div class="top"><span>Credit load</span><span>{{ credits }} / {{ maxCredit }} max credit</span></div>
    <ProgressBar :value="credits" :max="maxCredit" />
  </div>

  <div class="cols-2">
    <div class="panel-card">
      <h3>Enrolled courses</h3>
      <DataTable :columns="columns" :rows="rows">
        <template #cell-status="{ value }">
          <Pill :tone="value === 'Enrolled' ? 'green' : value === 'Waitlisted' ? 'gold' : 'gray'">{{ value }}</Pill>
        </template>
        <template #cell-action="{ row }">
          <button v-if="row.status === 'Enrolled' || row.status === 'Waitlisted'" class="btn-sm red" @click="drop(row)">
            {{ row.status === 'Waitlisted' ? 'Leave list' : 'Drop' }}</button>
        </template>
      </DataTable>
    </div>

    <div class="panel-card">
      <h3>Add/drop period</h3>
      <div class="list-row"><span>Opens</span><b>1 Nov</b></div>
      <div class="list-row"><span>Closes</span><b>14 Nov</b></div>
      <div class="list-row"><span>Status</span><Pill tone="green">Open</Pill></div>
      <RouterLink to="/student/courses"><button class="btn-primary" style="margin-top:16px">Add a course</button></RouterLink>
      <p class="muted-note">Dropping after the window closes needs approval from the registrar.</p>
    </div>
  </div>
</template>
