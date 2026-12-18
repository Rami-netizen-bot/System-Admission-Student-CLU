<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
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

const page = ref(1);
const pageSize = 10;

const loading = ref(false);
const feedback = ref('');
const isError = ref(false);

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
    item.program_detail?.name ||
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

const stats = computed(() => ({
  total: rows.value.length,
  pending: rows.value.filter(
    (r) => r.status === 'Submitted' || r.status === 'Under review'
  ).length,
  approved: rows.value.filter((r) => r.status === 'Approved').length,
  rejected: rows.value.filter((r) => r.status === 'Rejected').length,
}));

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
      statusFilter.value === 'All'
        ? r.status !== 'Rejected'
        : r.status === statusFilter.value;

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

const tone = (s: string) => {
  if (s === 'Approved') return 'green';
  if (s === 'Rejected') return 'red';
  if (s === 'Under review') return 'gold';
  return 'gray';
};

onMounted(loadData);
</script>

<template>
  <div class="applications-admin">
    <!-- Hero Header -->
    <header class="hero-header">
      <div>
        <span class="hero-kicker">ADMISSIONS REVIEW · ២០២៦–២០២៧</span>
        <h1>Applications</h1>
        <p class="hero-sub">Review applicant files and filter by department or status.</p>
      </div>
    </header>

    <!-- 4 KPI Cards -->
    <section class="stats-grid">
      <div class="stat-card accent-maroon">
        <span class="stat-label">Total Applications</span>
        <strong class="stat-val">{{ stats.total }}</strong>
        <span class="stat-foot">All submissions</span>
      </div>
      <div class="stat-card accent-gold">
        <span class="stat-label">Submitted / Review</span>
        <strong class="stat-val">{{ stats.pending }}</strong>
        <span class="stat-foot">Needs action</span>
      </div>
      <div class="stat-card accent-green">
        <span class="stat-label">Approved</span>
        <strong class="stat-val">{{ stats.approved }}</strong>
        <span class="stat-foot">Admitted students</span>
      </div>
      <div class="stat-card accent-red">
        <span class="stat-label">Rejected</span>
        <strong class="stat-val">{{ stats.rejected }}</strong>
        <span class="stat-foot">Not admitted</span>
      </div>
    </section>

    <!-- Feedback Banner -->
    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- Main Table Card -->
    <section class="panel-card">
      <div class="card-head">
        <div>
          <h2>Applicant list</h2>
          <p class="card-sub">Click Review to inspect applicant documents and make a decision.</p>
        </div>
        <div class="head-badges">
          <span class="count-pill">{{ shown.length }} applications</span>
        </div>
      </div>

      <div class="filters-grid">
        <div class="search-box">
          <svg class="search-ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            v-model="q"
            type="text"
            placeholder="Search by name, email, or application ID..."
          />
        </div>

        <select v-model="statusFilter">
          <option value="All">All statuses</option>
          <option value="Submitted">Submitted</option>
          <option value="Under review">Under review</option>
          <option value="Approved">Approved</option>
          <option value="Rejected">Rejected</option>
        </select>

        <select v-model="deptFilter">
          <option value="All">All departments</option>
          <option v-for="dept in departments" :key="dept" :value="dept">
            {{ dept }}
          </option>
        </select>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Applicant</th>
              <th>Department / Major</th>
              <th>Submitted</th>
              <th>Test</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in paginatedRows" :key="row.id">
              <td>
                <div class="applicant-cell">
                  <span class="avatar-dot">{{ (row.name || '?').slice(0, 1).toUpperCase() }}</span>
                  <div>
                    <div class="applicant-name">{{ row.name }}</div>
                    <div class="applicant-sub">
                      {{ row.application_no }}<span v-if="row.email"> · {{ row.email }}</span>
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <span class="dept-chip">{{ row.dept }}</span>
              </td>
              <td class="muted-cell">{{ row.date }}</td>
              <td class="muted-cell">{{ row.test }}</td>
              <td>
                <span class="pill" :class="tone(row.status)">{{ row.status }}</span>
              </td>
              <td>
                <router-link
                  :to="`/admin/applications/${row.id}`"
                  class="review-btn"
                  :class="{ secondary: row.status === 'Rejected' || row.status === 'Approved' }"
                >
                  {{ row.status === 'Rejected' || row.status === 'Approved' ? 'View' : 'Review →' }}
                </router-link>
              </td>
            </tr>
            <tr v-if="!loading && !paginatedRows.length">
              <td colspan="6" class="empty-row">
                <div class="empty-box">
                  <span class="empty-ic">📂</span>
                  <strong>No applications found</strong>
                  <span>Try adjusting your search or filter criteria.</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pager-bar">
        <span class="pager-info">
          Showing <strong>{{ rangeStart }}–{{ rangeEnd }}</strong> of <strong>{{ shown.length }}</strong>
        </span>
        <div class="pager-btns">
          <button
            type="button"
            class="pager-btn"
            :disabled="page <= 1"
            @click="page--"
          >
            ← Previous
          </button>
          <span class="pager-page">Page {{ page }} / {{ totalPages }}</span>
          <button
            type="button"
            class="pager-btn"
            :disabled="page >= totalPages"
            @click="page++"
          >
            Next →
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.applications-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.hero-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.hero-kicker {
  display: inline-block;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #963424;
  background: #fbeee9;
  padding: 4px 10px;
  border-radius: 999px;
  margin-bottom: 6px;
}
.hero-header h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}
.hero-sub {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

.header-actions {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}
.btn-action {
  padding: 9px 18px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 13.5px;
  line-height: 1.2;
  cursor: pointer;
  transition: all 0.15s ease;
}
.btn-approve {
  background: #ffffff;
  border: 1.5px solid #15803d;
  color: #15803d;
}
.btn-approve:hover:not(:disabled) {
  background: #f0fdf4;
}
.btn-reject {
  background: #ffffff;
  border: 1.5px solid #b91c1c;
  color: #b91c1c;
}
.btn-reject:hover:not(:disabled) {
  background: #fef2f2;
}
.btn-export {
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  border: 1.5px solid #963424;
  color: #ffffff;
  box-shadow: 0 5px 14px rgba(150, 52, 36, 0.22);
}
.btn-export:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 18px rgba(150, 52, 36, 0.28);
}
.btn-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* KPI Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}
.stat-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-top: 3px solid #cbbcb4;
  border-radius: 14px;
  padding: 15px 18px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}
.stat-card.accent-maroon {
  border-top-color: #963424;
}
.stat-card.accent-gold {
  border-top-color: #d97706;
}
.stat-card.accent-green {
  border-top-color: #15803d;
}
.stat-card.accent-red {
  border-top-color: #b91c1c;
}
.stat-label {
  font-size: 11.5px;
  font-weight: 700;
  color: #7c6a63;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.stat-val {
  font-size: 25px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.2;
}
.stat-foot {
  font-size: 12px;
  color: #94847d;
}

/* Alert Banner */
.alert-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}
.alert-banner.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}
.alert-dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: currentColor;
  flex-shrink: 0;
}

/* Main Panel Card */
.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  padding: 20px 22px;
  box-shadow: 0 6px 20px rgba(43, 26, 23, 0.04);
}
.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.card-head h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #2b1a17;
}
.card-sub {
  margin: 3px 0 0;
  font-size: 12.5px;
  color: #82726b;
}
.head-badges {
  display: flex;
  align-items: center;
  gap: 8px;
}
.sel-pill {
  background: #fbeee9;
  color: #963424;
  border: 1px solid #eabcb0;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
}
.count-pill {
  background: #faf3ea;
  border: 1px solid #ead8c3;
  color: #8a4b14;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
}

/* Filters */
.filters-grid {
  display: grid;
  grid-template-columns: 1.9fr 1fr 1fr;
  gap: 10px;
  margin-bottom: 16px;
}
.search-box {
  position: relative;
  display: flex;
  align-items: center;
}
.search-ic {
  position: absolute;
  left: 13px;
  color: #9a8a82;
  pointer-events: none;
}
.search-box input {
  width: 100%;
  height: 42px;
  padding: 0 14px 0 38px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
}
.filters-grid select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
}
.search-box input:focus,
.filters-grid select:focus {
  border-color: #963424;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(150, 52, 36, 0.1);
}

/* Table */
.table-wrap {
  border: 1px solid #eee5df;
  border-radius: 12px;
  overflow-x: auto;
}
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
thead th {
  background: #e2a052;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  white-space: nowrap;
}
tbody td {
  padding: 13px 14px;
  border-bottom: 1px solid #f1e9e4;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
tbody tr:hover {
  background: #fdfaf7;
}
tbody tr.row-selected {
  background: #fef2f2;
}
.col-check {
  width: 48px;
  text-align: center !important;
}
.row-check {
  width: 16px;
  height: 16px;
  accent-color: #963424;
  cursor: pointer;
}
.applicant-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}
.avatar-dot {
  width: 34px;
  height: 34px;
  border-radius: 999px;
  background: #fbeee9;
  color: #8b2619;
  font-weight: 800;
  font-size: 13px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.applicant-name {
  font-weight: 700;
  color: #1f1a17;
}
.applicant-sub {
  font-size: 12px;
  color: #8c7b74;
}
.dept-chip {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  color: #5c504b;
  background: #f5f1ee;
  padding: 3px 10px;
  border-radius: 999px;
}
.muted-cell {
  color: #6e5e59;
  white-space: nowrap;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 3px 11px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}
.pill.green {
  color: #15803d;
  border-color: #86efac;
  background: #f0fdf4;
}
.pill.gold {
  color: #a16207;
  border-color: #fcd34d;
  background: #fffbeb;
}
.pill.red {
  color: #b91c1c;
  border-color: #fca5a5;
  background: #fef2f2;
}
.pill.gray {
  color: #5c504b;
  border-color: #d6cbc4;
  background: #f7f4f2;
}
.review-btn {
  display: inline-flex;
  align-items: center;
  padding: 6px 14px;
  border-radius: 9px;
  background: #963424;
  color: #ffffff;
  font-size: 12.5px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 0.14s ease;
}
.review-btn:hover {
  background: #7c281b;
}
.review-btn.secondary {
  background: #ffffff;
  color: #2b1a17;
  border: 1px solid #d2c6bf;
}
.review-btn.secondary:hover {
  background: #f5f0ec;
}

/* Empty State */
.empty-row {
  padding: 36px 16px;
}
.empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  color: #7c6b64;
  text-align: center;
}
.empty-ic {
  font-size: 28px;
}
.empty-box strong {
  font-size: 14.5px;
  color: #2b1a17;
}
.empty-box span {
  font-size: 12.5px;
}

/* Pagination */
.pager-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 14px;
}
.pager-info {
  font-size: 13px;
  color: #6e5e59;
}
.pager-btns {
  display: flex;
  align-items: center;
  gap: 8px;
}
.pager-page {
  font-size: 12.5px;
  font-weight: 700;
  color: #5c504b;
  padding: 0 6px;
}
.pager-btn {
  background: #ffffff;
  border: 1px solid #d6cbc4;
  border-radius: 9px;
  padding: 7px 14px;
  font-size: 12.5px;
  font-weight: 700;
  color: #2b1a17;
  cursor: pointer;
  transition: all 0.14s ease;
}
.pager-btn:hover:not(:disabled) {
  background: #faf7f5;
  border-color: #963424;
  color: #963424;
}
.pager-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .filters-grid {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 640px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
}
</style>
