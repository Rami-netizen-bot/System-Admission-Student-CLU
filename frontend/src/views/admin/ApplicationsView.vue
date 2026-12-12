<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import PageHead from '@/components/ui/PageHead.vue';
import DataTable from '@/components/ui/DataTable.vue';
import Pill from '@/components/ui/Pill.vue';
import api from '../../services/api';

interface ApplicationRow {
  id: number;
  application_no: string;
  name: string;
  email: string;
  dept: string;
  date: string;
  test: string;
  rawStatus: string;
  status: 'Submitted' | 'Under review' | 'Approved' | 'Rejected';
}

const rows = ref<ApplicationRow[]>([]);
const departments = ref<string[]>([]);

const q = ref('');
const statusFilter = ref('All');
const deptFilter = ref('All');
const selected = ref<number[]>([]);

const page = ref(1);
const pageSize = 10;

const loading = ref(false);
const bulkBusy = ref(false);
const feedback = ref('');
const isError = ref(false);

const columns = [
  { key: 'sel', label: '' },
  { key: 'name', label: 'Applicant' },
  { key: 'dept', label: 'Department' },
  { key: 'date', label: 'Submitted' },
  { key: 'test', label: 'Test' },
  { key: 'status', label: 'Status' },
  { key: 'action', label: 'Action' },
];

const formatShortDate = (val?: string) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
  });
};

const mapStatusLabel = (
  raw?: string
): 'Submitted' | 'Under review' | 'Approved' | 'Rejected' => {
  const s = (raw || 'pending').toLowerCase();
  if (s === 'under_review') return 'Under review';
  if (s === 'approved') return 'Approved';
  if (s === 'rejected') return 'Rejected';
  return 'Submitted';
};

const normalizeRow = (item: any): ApplicationRow => {
  const id = Number(item.id ?? item.application_id);
  const rawStatus = (item.status || 'pending').toLowerCase();
  const fullName =
    item.student_name ||
    item.full_name ||
    (item.student
      ? `${item.student.first_name || ''} ${item.student.last_name || ''}`.trim()
      : '') ||
    'Applicant';

  const deptName =
    item.program?.department?.name ||
    item.program?.name ||
    (typeof item.program === 'string' ? item.program : '') ||
    item.department ||
    item.major ||
    'General';

  let testDisplay = 'Not set';
  if (item.test_date) {
    testDisplay = formatShortDate(item.test_date);
  } else if (rawStatus === 'rejected') {
    testDisplay = '—';
  }

  return {
    id,
    application_no: item.application_no || `ADM-${id}`,
    name: fullName,
    email: item.email || item.student?.email || '',
    dept: deptName,
    date: formatShortDate(item.submitted_at || item.created_at),
    test: testDisplay,
    rawStatus,
    status: mapStatusLabel(rawStatus),
  };
};

const loadData = async () => {
  loading.value = true;
  isError.value = false;
  feedback.value = '';
  try {
    const [appRes, deptRes] = await Promise.all([
      api.get('/applications'),
      api.get('/departments').catch(() => ({ data: { data: [] } })),
    ]);

    const rawApps =
      appRes.data?.data?.data || appRes.data?.data || appRes.data || [];
    rows.value = Array.isArray(rawApps) ? rawApps.map(normalizeRow) : [];

    const apiDepts = (deptRes.data.data || [])
      .map((d: any) => d.name)
      .filter(Boolean);
    const rowDepts = rows.value.map((r) => r.dept).filter(Boolean);
    departments.value = [...new Set([...apiDepts, ...rowDepts])];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to load applications from server.';
  } finally {
    loading.value = false;
  }
};

const shown = computed(() =>
  rows.value.filter((r) => {
    const query = q.value.trim().toLowerCase();
    const matchQuery =
      !query ||
      r.name.toLowerCase().includes(query) ||
      r.email.toLowerCase().includes(query) ||
      r.application_no.toLowerCase().includes(query) ||
      String(r.id) === query;

    const matchStatus =
      statusFilter.value === 'All' || r.status === statusFilter.value;

    const matchDept =
      deptFilter.value === 'All' || r.dept === deptFilter.value;

    return matchQuery && matchStatus && matchDept;
  })
);

watch([q, statusFilter, deptFilter], () => {
  page.value = 1;
});

const totalPages = computed(() =>
  Math.max(1, Math.ceil(shown.value.length / pageSize))
);

const paginatedRows = computed(() => {
  const start = (page.value - 1) * pageSize;
  return shown.value.slice(start, start + pageSize);
});

const rangeStart = computed(() =>
  shown.value.length === 0 ? 0 : (page.value - 1) * pageSize + 1
);

const rangeEnd = computed(() =>
  Math.min(page.value * pageSize, shown.value.length)
);

const tone = (s: string) =>
  (
    {
      'Under review': 'gold',
      Submitted: 'gray',
      Approved: 'green',
      Rejected: 'red',
    }[s] || 'gray'
  ) as 'gold' | 'gray' | 'green' | 'red';

const bulk = async (target: 'approved' | 'rejected') => {
  if (!selected.value.length) {
    isError.value = true;
    feedback.value = 'Select at least one application first.';
    return;
  }

  bulkBusy.value = true;
  feedback.value = '';
  isError.value = false;

  try {
    await Promise.all(
      selected.value.map((id) =>
        api.patch(`/applications/${id}/status`, { status: target })
      )
    );
    const count = selected.value.length;
    selected.value = [];
    feedback.value = `${count} application(s) ${target}.`;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Bulk update failed.';
  } finally {
    bulkBusy.value = false;
  }
};

const exportCsv = () => {
  const targetRows = selected.value.length
    ? shown.value.filter((r) => selected.value.includes(r.id))
    : shown.value;

  const csvRows = [
    ['Application No', 'Applicant', 'Email', 'Department', 'Submitted', 'Test', 'Status'],
    ...targetRows.map((r) => [
      r.application_no,
      r.name,
      r.email,
      r.dept,
      r.date,
      r.test,
      r.status,
    ]),
  ];

  const csv = csvRows
    .map((line) =>
      line.map((val) => `"${String(val ?? '').replace(/"/g, '""')}"`).join(',')
    )
    .join('\n');

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'clu-applications.csv';
  link.click();
};

onMounted(loadData);
</script>

<template>
  <div class="applications-admin">
    <PageHead title="Applications" sub="Review, filter and decide in bulk.">
      <div class="header-actions">
        <button
          type="button"
          class="btn-sm green"
          :disabled="bulkBusy"
          @click="bulk('approved')"
        >
          Approve
        </button>
        <button
          type="button"
          class="btn-sm red"
          :disabled="bulkBusy"
          @click="bulk('rejected')"
        >
          Reject
        </button>
        <button type="button" class="btn-p" @click="exportCsv">
          Export CSV
        </button>
      </div>
    </PageHead>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="filters-grid">
      <div class="filter-field">
        <label for="app-search">Search</label>
        <input
          id="app-search"
          v-model="q"
          type="text"
          placeholder="Name, email or ID"
        />
      </div>

      <div class="filter-field">
        <label for="app-status">Status</label>
        <select id="app-status" v-model="statusFilter">
          <option value="All">All</option>
          <option value="Submitted">Submitted</option>
          <option value="Under review">Under review</option>
          <option value="Approved">Approved</option>
          <option value="Rejected">Rejected</option>
        </select>
      </div>

      <div class="filter-field">
        <label for="app-dept">Department</label>
        <select id="app-dept" v-model="deptFilter">
          <option value="All">All</option>
          <option v-for="dept in departments" :key="dept" :value="dept">
            {{ dept }}
          </option>
        </select>
      </div>
    </div>

    <p class="selected-note">{{ selected.length }} selected</p>

    <DataTable :columns="columns" :rows="paginatedRows">
      <template #cell-sel="{ row }">
        <input
          v-model="selected"
          type="checkbox"
          :value="row.id"
          class="row-check"
        />
      </template>
      <template #cell-status="{ value }">
        <Pill :tone="tone(value)">{{ value }}</Pill>
      </template>
      <template #cell-action="{ row }">
        <RouterLink :to="`/admin/applications/${row.id}`">
          <button type="button" class="btn-sm gray">
            {{ ['Approved', 'Rejected'].includes(row.status) ? 'View' : 'Review' }}
          </button>
        </RouterLink>
      </template>
    </DataTable>

    <div class="pagination-bar">
      <span class="muted-note">
        <template v-if="loading">Loading applications...</template>
        <template v-else>
          Showing {{ rangeStart }}–{{ rangeEnd }} of {{ shown.length }}.
        </template>
      </span>
      <div class="page-btns">
        <button
          type="button"
          class="btn-sm gray"
          :disabled="page <= 1"
          @click="page--"
        >
          Previous
        </button>
        <button
          type="button"
          class="btn-sm gray"
          :disabled="page >= totalPages"
          @click="page++"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.feedback {
  margin: 0 0 14px;
  font-size: 13.5px;
  font-weight: 600;
  color: #1f8a4d;
}
.feedback.error {
  color: #b2261f;
}
.filters-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 14px;
  margin-bottom: 14px;
}
.filter-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.filter-field label {
  font-size: 13px;
  font-weight: 600;
  color: #2b1a17;
}
.filter-field input,
.filter-field select {
  height: 42px;
  padding: 0 12px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.filter-field input:focus,
.filter-field select:focus {
  border-color: #9e3321;
}
.selected-note {
  margin: 0 0 12px;
  font-size: 13px;
  font-weight: 600;
  color: #6e5e59;
}
.row-check {
  width: 16px;
  height: 16px;
  accent-color: #9e3321;
  cursor: pointer;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 7px 14px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-sm.gray {
  color: #2b1a17;
}
.btn-sm.gray:hover:not(:disabled) {
  background: #faf7f5;
}
.btn-sm.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.btn-sm.green:hover:not(:disabled) {
  background: #f0fdf4;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
.btn-sm.red:hover:not(:disabled) {
  background: #fef2f2;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.btn-p {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-p:hover {
  background: #7a2414;
}
.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 14px;
  gap: 12px;
}
.muted-note {
  font-size: 13px;
  color: #6e5e59;
}
.page-btns {
  display: flex;
  gap: 8px;
}
@media (max-width: 900px) {
  .filters-grid {
    grid-template-columns: 1fr;
  }
}
</style>