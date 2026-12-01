<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../services/api';

const router = useRouter();
const applications = ref<any[]>([]);
const courses = ref<any[]>([]);
const departments = ref<any[]>([]);
const search = ref('');
const selectedDept = ref('');
const selectedStatus = ref('');
const busyId = ref<number | null>(null);
const feedback = ref('');

const loadOverview = async () => {
  try {
    const [appRes, courseRes, deptRes] = await Promise.all([
      api.get('/applications'),
      api.get('/courses'),
      api.get('/departments'),
    ]);
    applications.value = appRes.data.data?.data || appRes.data.data || [];
    courses.value = courseRes.data.data || [];
    departments.value = deptRes.data.data || [];
  } catch (err: any) {
    feedback.value =
      err.response?.data?.message || 'Unable to load overview data.';
  }
};

const stats = computed(() => ({
  total: applications.value.length,
  pending: applications.value.filter((a) =>
    ['pending', 'under_review'].includes(a.status)
  ).length,
  admitted: applications.value.filter((a) => a.status === 'approved').length,
  openCourses: courses.value.filter((c) => c.status === 'open').length,
}));

const filteredApps = computed(() =>
  applications.value.filter((a) => {
    const q = search.value.trim().toLowerCase();
    const matchText =
      !q ||
      (a.student_name || '').toLowerCase().includes(q) ||
      (a.application_no || '').toLowerCase().includes(q) ||
      (a.program || '').toLowerCase().includes(q);
    const matchDept =
      !selectedDept.value ||
      String(a.program_detail?.department_id || a.department_id) ===
        String(selectedDept.value) ||
      (a.program || '').toLowerCase().includes(selectedDept.value.toLowerCase());
    const matchStatus = !selectedStatus.value || a.status === selectedStatus.value;
    return matchText && matchDept && matchStatus;
  })
);

const seatCapacity = computed(() =>
  departments.value.map((d) => {
    const deptCourses = courses.value.filter(
      (c) => String(c.department_id) === String(d.id)
    );
    const totalSeats = deptCourses.reduce(
      (sum, c) => sum + Number(c.capacity || 0),
      0
    );
    const enrolledSeats = deptCourses.reduce(
      (sum, c) => sum + Number(c.enrolled_count || 0),
      0
    );
    const pct = totalSeats
      ? Math.min(100, Math.round((enrolledSeats / totalSeats) * 100))
      : 0;
    return {
      id: d.id,
      name: d.name,
      enrolled: enrolledSeats,
      total: totalSeats,
      pct,
    };
  })
);

const statusTone = (status: string) => {
  if (status === 'approved') return 'green';
  if (status === 'rejected') return 'red';
  return 'gold';
};

const formatStatus = (status: string) => {
  if (status === 'approved') return 'Admitted';
  if (status === 'rejected') return 'Rejected';
  if (status === 'under_review') return 'Under review';
  return 'Pending';
};

const formatDate = (iso: string) => {
  if (!iso) return '—';
  return new Date(iso).toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
  });
};

const decide = async (id: number, status: 'approved' | 'rejected') => {
  busyId.value = id;
  feedback.value = '';
  try {
    await api.patch(`/applications/${id}/status`, { status });
    await loadOverview();
  } catch (err: any) {
    feedback.value =
      err.response?.data?.message || 'Failed to update application status.';
  } finally {
    busyId.value = null;
  }
};

const exportCsv = () => {
  const rows = [
    ['Application No', 'Applicant', 'Program', 'Submitted', 'Status'],
    ...filteredApps.value.map((a) => [
      a.application_no,
      a.student_name,
      a.program,
      a.created_at,
      a.status,
    ]),
  ];
  const csv = rows
    .map((r) => r.map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','))
    .join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'clu-applications.csv';
  link.click();
};

onMounted(loadOverview);
</script>

<template>
  <div class="overview-page">
    <h1 class="page-title">Admissions overview</h1>
    <p v-if="feedback" class="alert-msg">{{ feedback }}</p>

    <!-- 4 KPI Stat Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <b>{{ stats.total.toLocaleString() }}</b>
        <span>Applications</span>
      </div>
      <div class="stat-card">
        <b>{{ stats.pending.toLocaleString() }}</b>
        <span>Pending review</span>
      </div>
      <div class="stat-card">
        <b>{{ stats.admitted.toLocaleString() }}</b>
        <span>Admitted</span>
      </div>
      <div class="stat-card">
        <b>{{ stats.openCourses.toLocaleString() }}</b>
        <span>Open courses</span>
      </div>
    </div>

    <!-- Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left: Recent Applications (Amber-Gold Card) -->
      <section class="recent-card">
        <div class="recent-head">
          <h2>Recent applications</h2>
          <button type="button" class="btn-rust" @click="exportCsv">
            Export list
          </button>
        </div>

        <div class="filter-row">
          <input
            v-model="search"
            type="text"
            placeholder="Search applicant"
          />
          <select v-model="selectedDept">
            <option value="">All departments</option>
            <option v-for="d in departments" :key="d.id" :value="d.name">
              {{ d.name }}
            </option>
          </select>
          <select v-model="selectedStatus">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="under_review">Under review</option>
            <option value="approved">Admitted</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>

        <div class="table-box">
          <table>
            <thead>
              <tr>
                <th>Applicant</th>
                <th>Department</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="app in filteredApps" :key="app.id">
                <td>
                  <strong>{{ app.student_name }}</strong>
                </td>
                <td>{{ app.program }}</td>
                <td>{{ formatDate(app.created_at) }}</td>
                <td>
                  <span class="pill" :class="statusTone(app.status)">
                    {{ formatStatus(app.status) }}
                  </span>
                </td>
                <td class="action-cell">
                  <button
                    type="button"
                    class="btn-sm green"
                    :disabled="busyId === app.id"
                    @click="decide(app.id, 'approved')"
                  >
                    Approve
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="busyId === app.id"
                    @click="decide(app.id, 'rejected')"
                  >
                    Reject
                  </button>
                </td>
              </tr>
              <tr v-if="!filteredApps.length">
                <td colspan="5" class="empty-row">No applications found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right: Seat Capacity Card -->
      <aside class="capacity-card">
        <h2>Seat capacity</h2>

        <div v-for="dept in seatCapacity" :key="dept.id" class="cap-item">
          <div class="cap-top">
            <span>{{ dept.name }}</span>
            <span>{{ dept.enrolled }} / {{ dept.total }}</span>
          </div>
          <div class="progress-track">
            <div class="progress-fill" :style="{ width: dept.pct + '%' }"></div>
          </div>
        </div>

        <p v-if="!seatCapacity.length" class="empty-cap">
          No department course capacity data yet.
        </p>

        <button
          type="button"
          class="btn-manage"
          @click="router.push('/admin/courses')"
        >
          Manage courses
        </button>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.page-title {
  font-size: 24px;
  font-weight: 700;
  margin: 0 0 16px;
}
.alert-msg {
  color: #9e3321;
  font-weight: 600;
  margin-bottom: 12px;
}
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 18px;
}
.stat-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 12px;
  padding: 18px 20px;
}
.stat-card b {
  display: block;
  font-size: 26px;
  font-weight: 700;
  color: #2b1a17;
}
.stat-card span {
  font-size: 13px;
  color: #6e5e59;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 18px;
  align-items: start;
}
.recent-card {
  background: #dcaf4f;
  border: 1px solid #d2a340;
  border-radius: 14px;
  padding: 22px 24px;
}
.recent-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}
.recent-head h2,
.capacity-card h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
}
.btn-rust {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 9px;
  padding: 10px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.filter-row {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 10px;
  margin-bottom: 14px;
}
.filter-row input,
.filter-row select {
  height: 42px;
  padding: 0 12px;
  border: 1px solid #d5c8b8;
  border-radius: 10px;
  background: #ffffff;
  font-size: 13.5px;
}
.table-box {
  background: #ffffff;
  border-radius: 10px;
  overflow-x: auto;
}
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
th {
  background: #faf7f5;
  text-align: left;
  padding: 12px;
  border-bottom: 1px solid #e3d9d4;
  font-weight: 700;
}
td {
  padding: 12px;
  border-bottom: 1px solid #e3d9d4;
}
.action-cell {
  white-space: nowrap;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 11px;
  font-size: 12px;
  font-weight: 600;
}
.pill.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.pill.red {
  color: #b2261f;
  border-color: #b2261f;
}
.pill.gold {
  color: #6b5200;
  border-color: #8a6b00;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid;
  border-radius: 8px;
  padding: 7px 12px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  margin-right: 4px;
}
.btn-sm.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
.capacity-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 14px;
  padding: 20px;
}
.cap-item {
  border: 1px solid #e3d9d4;
  border-radius: 12px;
  padding: 14px;
  margin-top: 12px;
}
.cap-top {
  display: flex;
  justify-content: space-between;
  font-size: 13.5px;
  font-weight: 600;
  margin-bottom: 10px;
}
.progress-track {
  height: 11px;
  background: #e3d9d4;
  border-radius: 999px;
  overflow: hidden;
}
.progress-fill {
  height: 100%;
  background: #9e3321;
  border-radius: 999px;
}
.btn-manage {
  width: 100%;
  margin-top: 14px;
  padding: 11px;
  background: #ffffff;
  border: 1px solid #b2261f;
  color: #2b1a17;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}
.empty-row,
.empty-cap {
  text-align: center;
  color: #6e5e59;
  padding: 18px 0;
  font-size: 13.5px;
}
@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .workspace-grid,
  .filter-row {
    grid-template-columns: 1fr;
  }
}
</style>