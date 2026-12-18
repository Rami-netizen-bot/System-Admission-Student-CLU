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
const feedback = ref('');
const isError = ref(false);

const loadOverview = async () => {
  feedback.value = '';
  isError.value = false;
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
    isError.value = true;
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

const studentCapacity = computed(() =>
  departments.value.map((d) => {
    const deptCourses = courses.value.filter(
      (c) => String(c.department_id) === String(d.id)
    );
    const totalStudents = deptCourses.reduce(
      (sum, c) => sum + Number(c.capacity || 0),
      0
    );
    const enrolledStudents = deptCourses.reduce(
      (sum, c) => sum + Number(c.enrolled_count || 0),
      0
    );
    const pct = totalStudents
      ? Math.min(100, Math.round((enrolledStudents / totalStudents) * 100))
      : 0;
    return {
      id: d.id,
      name: d.name,
      enrolled: enrolledStudents,
      total: totalStudents,
      pct,
    };
  })
);

const statusTone = (status: string) => {
  if (status === 'approved') return 'green';
  if (status === 'rejected') return 'red';
  if (status === 'under_review') return 'blue';
  return 'gold';
};

const formatStatus = (status: string) => {
  if (status === 'approved') return 'Approved';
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

const escapeHtml = (val: unknown) =>
  String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

const exportExcel = () => {
  const headers = ['Application No', 'Applicant', 'Department / Program', 'Submitted', 'Status'];
  const bodyRows = filteredApps.value
    .map(
      (a) =>
        `<tr>` +
        `<td>${escapeHtml(a.application_no)}</td>` +
        `<td>${escapeHtml(a.student_name)}</td>` +
        `<td>${escapeHtml(a.program)}</td>` +
        `<td>${escapeHtml(a.created_at)}</td>` +
        `<td>${escapeHtml(a.status)}</td>` +
        `</tr>`
    )
    .join('');

  const html =
    `<html xmlns:o="urn:schemas-microsoft-com:office:office" ` +
    `xmlns:x="urn:schemas-microsoft-com:office:excel" ` +
    `xmlns="http://www.w3.org/TR/REC-html40">` +
    `<head><meta charset="UTF-8" />` +
    `<style>` +
    `table { border-collapse: collapse; font-family: Arial, "Khmer OS Battambang", sans-serif; font-size: 13px; }` +
    `th, td { border: 1px solid #cccccc; padding: 6px 10px; text-align: left; }` +
    `th { background-color: #963424; color: #ffffff; font-weight: bold; }` +
    `</style></head><body>` +
    `<table><thead><tr>${headers.map((h) => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>` +
    `<tbody>${bodyRows}</tbody></table></body></html>`;

  const blob = new Blob(['\uFEFF' + html], {
    type: 'application/vnd.ms-excel;charset=utf-8;',
  });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = 'clu-applications.xls';
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
};

onMounted(loadOverview);
</script>

<template>
  <div class="overview-page">
    <!-- Hero Header -->
    <header class="hero-header">
      <div>
        <span class="hero-kicker">ADMISSIONS CONSOLE · ២០២៦–២០២៧</span>
        <h1 class="page-title">Admissions overview</h1>
        <p class="page-sub">Review recent applicant submissions, approve admissions, and monitor class capacity.</p>
      </div>
      <button type="button" class="btn-export" @click="exportExcel">
        <span>⬇</span>
        <span>Export Excel</span>
      </button>
    </header>

    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- 4 KPI Stat Cards -->
    <section class="stats-grid">
      <div class="stat-card accent-maroon">
        <span class="stat-label">Applications</span>
        <strong class="stat-val">{{ stats.total.toLocaleString() }}</strong>
        <span class="stat-foot">Total submitted</span>
      </div>
      <div class="stat-card accent-gold">
        <span class="stat-label">Pending review</span>
        <strong class="stat-val">{{ stats.pending.toLocaleString() }}</strong>
        <span class="stat-foot">Awaiting decision</span>
      </div>
      <div class="stat-card accent-green">
        <span class="stat-label">Admitted</span>
        <strong class="stat-val">{{ stats.admitted.toLocaleString() }}</strong>
        <span class="stat-foot">Approved students</span>
      </div>
      <div class="stat-card accent-blue">
        <span class="stat-label">Open courses</span>
        <strong class="stat-val">{{ stats.openCourses.toLocaleString() }}</strong>
        <span class="stat-foot">Active this semester</span>
      </div>
    </section>

    <!-- Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left: Recent Applications -->
      <section class="panel-card recent-card">
        <div class="card-head">
          <div>
            <h2>Recent applications</h2>
            <p class="card-sub">Search applicants or filter by department and status.</p>
          </div>
          <span class="count-pill">{{ filteredApps.length }} applicants</span>
        </div>

        <div class="filter-row">
          <div class="search-box">
            <svg class="search-ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="7" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="search"
              type="text"
              placeholder="Search applicant name or ID..."
            />
          </div>
          <select v-model="selectedDept">
            <option value="">All departments</option>
            <option v-for="d in departments" :key="d.id" :value="d.name">
              {{ d.name }}
            </option>
          </select>
          <select v-model="selectedStatus">
            <option value="">All statuses</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="pending">Pending</option>
            <option value="under_review">Under review</option>
          </select>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Applicant</th>
                <th>Department / Program</th>
                <th>Submitted</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="app in filteredApps" :key="app.id">
                <td>
                  <div class="applicant-cell">
                    <span class="avatar-dot">{{ (app.student_name || '?').slice(0, 1).toUpperCase() }}</span>
                    <div>
                      <div class="applicant-name">{{ app.student_name }}</div>
                      <div class="applicant-no">{{ app.application_no || `ADM-${app.id}` }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="prog-chip">{{ app.program || '—' }}</span>
                </td>
                <td class="date-cell">{{ formatDate(app.created_at) }}</td>
                <td>
                  <span class="pill" :class="statusTone(app.status)">
                    {{ formatStatus(app.status) }}
                  </span>
                </td>
              </tr>
              <tr v-if="!filteredApps.length">
                <td colspan="4" class="empty-row">
                  <div class="empty-box">
                    <span class="empty-ic">📋</span>
                    <strong>No applications found</strong>
                    <span>New student applications will appear here automatically.</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right: Student Capacity Card -->
      <aside class="panel-card capacity-card">
        <div class="cap-banner">
          <div>
            <h2>Student capacity</h2>
            <p>Class capacity across departments</p>
          </div>
          <span class="cap-ic">🎓</span>
        </div>

        <div class="cap-body">
          <div class="cap-list">
            <div v-for="dept in studentCapacity" :key="dept.id" class="cap-item">
              <div class="cap-row">
                <span class="cap-name">{{ dept.name }}</span>
                <span class="cap-num">
                  <strong>{{ dept.enrolled }}</strong> / {{ dept.total }}
                </span>
              </div>
              <div class="cap-track">
                <div
                  class="cap-fill"
                  :class="dept.pct >= 90 ? 'red' : dept.pct >= 70 ? 'gold' : 'green'"
                  :style="{ width: `${dept.pct}%` }"
                ></div>
              </div>
            </div>
            <div v-if="!studentCapacity.length" class="empty-cap">
              No department course capacity data yet.
            </div>
          </div>

          <button
            type="button"
            class="btn-manage"
            @click="router.push('/admin/courses')"
          >
            Manage courses →
          </button>
        </div>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.overview-page {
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
.page-title {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}
.page-sub {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

.btn-export {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  color: #ffffff;
  border: none;
  border-radius: 12px;
  padding: 10px 20px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(150, 52, 36, 0.24);
  transition: transform 0.14s ease, box-shadow 0.14s ease;
}
.btn-export:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 20px rgba(150, 52, 36, 0.3);
}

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

/* KPI Grid */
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
.stat-card.accent-blue {
  border-top-color: #1d4ed8;
}
.stat-label {
  font-size: 11.5px;
  font-weight: 700;
  color: #7c6a63;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.stat-val {
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.2;
}
.stat-foot {
  font-size: 12px;
  color: #94847d;
}

/* Workspace Grid */
.workspace-grid {
  display: grid;
  grid-template-columns: 2.15fr 1fr;
  gap: 20px;
  align-items: start;
}
.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(43, 26, 23, 0.04);
}
.recent-card {
  padding: 20px 22px;
}
.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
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
.count-pill {
  background: #faf3ea;
  border: 1px solid #ead8c3;
  color: #8a4b14;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

/* Filters */
.filter-row {
  display: grid;
  grid-template-columns: 1.8fr 1fr 0.9fr;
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
.filter-row select {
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
.filter-row select:focus {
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
.applicant-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}
.avatar-dot {
  width: 32px;
  height: 32px;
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
.applicant-no {
  font-size: 11.5px;
  color: #8c7b74;
}
.prog-chip {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  color: #5c504b;
  background: #f5f1ee;
  padding: 3px 10px;
  border-radius: 999px;
}
.date-cell {
  color: #6e5e59;
  white-space: nowrap;
}
.actions-cell {
  white-space: nowrap;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 11px;
  font-size: 12px;
  font-weight: 700;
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
.pill.blue {
  color: #1d4ed8;
  border-color: #93c5fd;
  background: #eff6ff;
}
.btn-sm {
  background: #ffffff;
  border: 1.5px solid;
  border-radius: 9px;
  padding: 6px 12px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  margin-right: 6px;
  transition: all 0.14s ease;
}
.btn-sm:last-child {
  margin-right: 0;
}
.btn-sm.green {
  color: #15803d;
  border-color: #15803d;
}
.btn-sm.green:hover:not(:disabled) {
  background: #f0fdf4;
}
.btn-sm.red {
  color: #b91c1c;
  border-color: #b91c1c;
}
.btn-sm.red:hover:not(:disabled) {
  background: #fef2f2;
}
.btn-sm:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.decided-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 12px;
  border-radius: 9px;
  font-size: 12.5px;
  font-weight: 700;
  border: 1.5px solid;
}
.decided-badge.green {
  color: #15803d;
  border-color: #15803d;
  background: #f0fdf4;
}
.decided-badge.red {
  color: #b91c1c;
  border-color: #b91c1c;
  background: #fef2f2;
}

.empty-row {
  padding: 34px 16px;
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
  font-size: 26px;
}
.empty-box strong {
  font-size: 14.5px;
  color: #2b1a17;
}
.empty-box span {
  font-size: 12.5px;
}

/* Capacity Card */
.capacity-card {
  overflow: hidden;
  position: sticky;
  top: 18px;
}
.cap-banner {
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  color: #ffffff;
  padding: 16px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.cap-banner h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
}
.cap-banner p {
  margin: 2px 0 0;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.82);
}
.cap-ic {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
}
.cap-body {
  padding: 18px 20px 20px;
}
.cap-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin-bottom: 18px;
}
.cap-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin-bottom: 6px;
}
.cap-name {
  font-weight: 700;
  color: #2b1a17;
}
.cap-num {
  color: #7c6a63;
  font-size: 12.5px;
}
.cap-num strong {
  color: #2b1a17;
}
.cap-track {
  height: 7px;
  border-radius: 999px;
  background: #f0e8e2;
  overflow: hidden;
}
.cap-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.25s ease;
}
.cap-fill.green {
  background: #16a34a;
}
.cap-fill.gold {
  background: #d97706;
}
.cap-fill.red {
  background: #dc2626;
}
.empty-cap {
  text-align: center;
  color: #8c7b74;
  font-size: 13px;
  padding: 16px 0;
}
.btn-manage {
  width: 100%;
  height: 44px;
  border-radius: 11px;
  border: 1.5px solid #963424;
  background: #ffffff;
  color: #963424;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
}
.btn-manage:hover {
  background: #963424;
  color: #ffffff;
}

@media (max-width: 1100px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
  .capacity-card {
    position: static;
  }
}
@media (max-width: 640px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  .filter-row {
    grid-template-columns: 1fr;
  }
}
</style>
