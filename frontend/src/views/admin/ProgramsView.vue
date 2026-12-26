<script setup lang="ts">
import { ref, reactive, computed, inject, onMounted, type Ref } from 'vue';
import api from '../../services/api';

const lang = inject<Ref<'EN' | 'KM'>>('lang', ref('EN'));

const programs = ref<any[]>([]);
const departments = ref<any[]>([]);
const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

// Filters
const searchQuery = ref('');
const selectedDept = ref<string | number>('');
const selectedStatus = ref('');

const form = reactive({
  name: '',
  department_id: '' as number | string,
  degree_level: 'bachelor',
  duration_months: 48,
  status: 'active',
});

const loadData = async () => {
  try {
    const [progRes, deptRes] = await Promise.all([
      api.get('/programs', { params: { all: 1 } }),
      api.get('/departments'),
    ]);
    programs.value = progRes.data.data || [];
    departments.value = deptRes.data.data || [];

    if (!form.department_id && departments.value.length) {
      form.department_id = departments.value[0].id;
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load programs from server.';
  }
};

// KPI Metrics
const totalPrograms = computed(() => programs.value.length);
const activePrograms = computed(
  () =>
    programs.value.filter(
      (p) => (p.status || 'active').toLowerCase() === 'active'
    ).length
);
const inactivePrograms = computed(
  () =>
    programs.value.filter(
      (p) => (p.status || '').toLowerCase() === 'inactive'
    ).length
);
const totalDepartments = computed(() => departments.value.length);

// Filtered Table Rows
const filteredPrograms = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return programs.value.filter((prog) => {
    const code = formatProgramCode(prog.id).toLowerCase();
    const name = (prog.name || '').toLowerCase();
    const deptName = (prog.department?.name || '').toLowerCase();
    const matchesSearch =
      !q || code.includes(q) || name.includes(q) || deptName.includes(q);
    const matchesDept =
      !selectedDept.value ||
      Number(prog.department_id) === Number(selectedDept.value);
    const matchesStatus =
      !selectedStatus.value ||
      (prog.status || 'active').toLowerCase() === selectedStatus.value;
    return matchesSearch && matchesDept && matchesStatus;
  });
});

const formatProgramCode = (id: number) => `P-${String(id).padStart(2, '0')}`;

const formatType = (level: string) => {
  if (!level) return 'Bachelor';
  return level.charAt(0).toUpperCase() + level.slice(1).toLowerCase();
};

const formatDate = (iso?: string) => {
  if (!iso) return '—';
  return new Date(iso).toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
};

const resetForm = () => {
  editingId.value = null;
  form.name = '';
  form.degree_level = 'bachelor';
  form.duration_months = 48;
  form.status = 'active';
  if (departments.value.length) {
    form.department_id = departments.value[0].id;
  }
};

const startEdit = (prog: any) => {
  editingId.value = prog.id;
  form.name = prog.name || '';
  form.department_id = prog.department_id || (departments.value[0]?.id ?? '');
  form.degree_level = (prog.degree_level || 'bachelor').toLowerCase();
  form.duration_months = Number(prog.duration_months || 48);
  form.status = (prog.status || 'active').toLowerCase();
  feedback.value = '';
  isError.value = false;
};

const submitProgram = async () => {
  if (!form.name.trim() || !form.department_id) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    name: form.name.trim(),
    department_id: Number(form.department_id),
    degree_level: form.degree_level,
    duration_months: Number(form.duration_months),
    status: form.status,
  };

  try {
    if (editingId.value) {
      await api.put(`/programs/${editingId.value}`, payload);
      feedback.value = `Updated program ${formatProgramCode(editingId.value)}.`;
    } else {
      await api.post('/programs', payload);
      feedback.value = `Added program "${payload.name}".`;
    }
    resetForm();
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save program.';
  } finally {
    saving.value = false;
  }
};

const deleteProgram = async (prog: any) => {
  const code = formatProgramCode(prog.id);
  if (!confirm(`Delete program ${code} (${prog.name})?`)) return;

  busyId.value = prog.id;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/programs/${prog.id}`);
    if (editingId.value === prog.id) resetForm();
    feedback.value = `Deleted program ${code}.`;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to delete program (it may have active students or applications).';
  } finally {
    busyId.value = null;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="programs-admin">
    <!-- Page Header -->
    <div class="page-header">
      <span class="eyebrow">
        {{
          lang === 'EN'
            ? 'ACADEMIC CATALOG · 2026–2027'
            : 'កាតាឡុកសិក្សា · ២០២៦–២០២៧'
        }}
      </span>
      <h1>
        {{ lang === 'EN' ? 'Program management' : 'ការគ្រប់គ្រងកម្មវិធីសិក្សា' }}
      </h1>
      <p>
        {{
          lang === 'EN'
            ? 'Add, edit, and manage study programs students apply to and instructors teach in.'
            : 'បន្ថែម កែប្រែ និងគ្រប់គ្រងកម្មវិធីសិក្សាសម្រាប់និស្សិតដាក់ពាក្យ និងសាស្ត្រាចារ្យបង្រៀន។'
        }}
      </p>
    </div>

    <!-- 4 KPI Stat Cards -->
    <div class="stats-grid">
      <div class="stat-card maroon">
        <span class="stat-label">{{
          lang === 'EN' ? 'TOTAL PROGRAMS' : 'កម្មវិធីសិក្សាសរុប'
        }}</span>
        <strong class="stat-value">{{ totalPrograms }}</strong>
        <span class="stat-sub">{{
          lang === 'EN' ? 'Registered in catalog' : 'បានចុះក្នុងប្រព័ន្ធ'
        }}</span>
      </div>
      <div class="stat-card green">
        <span class="stat-label">{{
          lang === 'EN' ? 'ACTIVE PROGRAMS' : 'កំពុងបើកដំណើរការ'
        }}</span>
        <strong class="stat-value">{{ activePrograms }}</strong>
        <span class="stat-sub">{{
          lang === 'EN' ? 'Open for admission' : 'បើកទទួលពាក្យស្នើសុំ'
        }}</span>
      </div>
      <div class="stat-card amber">
        <span class="stat-label">{{
          lang === 'EN' ? 'INACTIVE / PAUSED' : 'ផ្អាកដំណើរការ'
        }}</span>
        <strong class="stat-value">{{ inactivePrograms }}</strong>
        <span class="stat-sub">{{
          lang === 'EN' ? 'Not accepting applicants' : 'មិនទទួលពាក្យបណ្តោះអាសន្ន'
        }}</span>
      </div>
      <div class="stat-card slate">
        <span class="stat-label">{{
          lang === 'EN' ? 'DEPARTMENTS' : 'ដេប៉ាតឺម៉ង់'
        }}</span>
        <strong class="stat-value">{{ totalDepartments }}</strong>
        <span class="stat-sub">{{
          lang === 'EN' ? 'Academic units' : 'អង្គភាពសិក្សាសរុប'
        }}</span>
      </div>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- Main 2-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left Card: All Programs Table -->
      <section class="panel-card">
        <div class="card-head">
          <div>
            <h2>
              {{ lang === 'EN' ? 'All programs' : 'កម្មវិធីសិក្សាទាំងអស់' }}
            </h2>
            <p class="card-sub">
              {{
                lang === 'EN'
                  ? 'Filter by keyword, department, or availability status'
                  : 'ស្វែងរកតាមឈ្មោះ ដេប៉ាតឺម៉ង់ ឬស្ថានភាពកម្មវិធីសិក្សា'
              }}
            </p>
          </div>
          <span class="count-pill">
            {{ filteredPrograms.length }}
            {{ lang === 'EN' ? 'programs' : 'កម្មវិធី' }}
          </span>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
          <div class="search-box">
            <svg
              class="search-ic"
              width="15"
              height="15"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="searchQuery"
              type="text"
              :placeholder="
                lang === 'EN'
                  ? 'Search program code or name...'
                  : 'ស្វែងរកកូដ ឬឈ្មោះកម្មវិធី...'
              "
            />
          </div>

          <select v-model="selectedDept" class="filter-select">
            <option value="">
              {{ lang === 'EN' ? '— All departments —' : '— គ្រប់ជំនាញ —' }}
            </option>
            <option v-for="d in departments" :key="d.id" :value="d.id">
              {{ d.name }}
            </option>
          </select>

          <select v-model="selectedStatus" class="filter-select">
            <option value="">
              {{ lang === 'EN' ? 'All statuses' : 'គ្រប់ស្ថានភាព' }}
            </option>
            <option value="active">
              {{ lang === 'EN' ? 'Active' : 'សកម្ម' }}
            </option>
            <option value="inactive">
              {{ lang === 'EN' ? 'Inactive' : 'ផ្អាក' }}
            </option>
          </select>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Code</th>
                <th>Program</th>
                <th>Department</th>
                <th>Type</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Updated</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="prog in filteredPrograms" :key="prog.id">
                <td class="code-col">{{ formatProgramCode(prog.id) }}</td>
                <td>
                  <div class="prog-cell">
                    <strong class="prog-name">{{ prog.name }}</strong>
                    <span v-if="prog.department?.name" class="prog-sub">
                      Dept: {{ prog.department.name }}
                    </span>
                  </div>
                </td>
                <td class="dept-col">
                  {{ prog.department?.name || '—' }}
                </td>
                <td>{{ formatType(prog.degree_level) }}</td>
                <td class="dur-col">{{ prog.duration_months }} mo</td>
                <td>
                  <span
                    class="pill"
                    :class="prog.status === 'inactive' ? 'red' : 'green'"
                  >
                    {{ prog.status === 'inactive' ? 'Inactive' : 'Active' }}
                  </span>
                </td>
                <td class="date-col">
                  {{ formatDate(prog.updated_at || prog.created_at) }}
                </td>
                <td>
                  <div class="action-row">
                    <button
                      type="button"
                      class="icon-btn edit"
                      :title="lang === 'EN' ? 'Edit program' : 'កែប្រែកម្មវិធីសិក្សា'"
                      :aria-label="lang === 'EN' ? 'Edit program' : 'កែប្រែកម្មវិធីសិក្សា'"
                      @click="startEdit(prog)"
                    >
                      <svg
                        width="15"
                        height="15"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <path d="M12 20h9" />
                        <path
                          d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"
                        />
                      </svg>
                    </button>

                    <button
                      type="button"
                      class="icon-btn delete"
                      :title="lang === 'EN' ? 'Delete program' : 'លុបកម្មវិធីសិក្សា'"
                      :aria-label="lang === 'EN' ? 'Delete program' : 'លុបកម្មវិធីសិក្សា'"
                      :disabled="busyId === prog.id"
                      @click="deleteProgram(prog)"
                    >
                      <svg
                        width="15"
                        height="15"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <polyline points="3 6 5 6 21 6" />
                        <path
                          d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"
                        />
                        <path d="M10 11v6" />
                        <path d="M14 11v6" />
                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!filteredPrograms.length">
                <td colspan="8" class="empty-row">
                  No matching programs found.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Maroon Header Add / Edit Program Form -->
      <aside class="form-card">
        <div class="form-banner">
          <div class="banner-left">
            <span class="banner-icon">{{ editingId ? '✎' : '+' }}</span>
            <div>
              <h2>
                {{
                  editingId
                    ? lang === 'EN'
                      ? 'Edit program'
                      : 'កែប្រែកម្មវិធីសិក្សា'
                    : lang === 'EN'
                      ? 'Add program'
                      : 'បន្ថែមកម្មវិធីសិក្សា'
                }}
              </h2>
              <p>
                {{
                  editingId
                    ? `Updating ${formatProgramCode(editingId)}`
                    : lang === 'EN'
                      ? 'Create a new academic study program'
                      : 'បង្កើតកម្មវិធីសិក្សាថ្មីក្នុងប្រព័ន្ធ'
                }}
              </p>
            </div>
          </div>
          <button
            v-if="editingId"
            type="button"
            class="cancel-btn"
            @click="resetForm"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="submitProgram" class="prog-form">
          <div class="field">
            <label for="prog-name">Program name</label>
            <input
              id="prog-name"
              v-model="form.name"
              type="text"
              placeholder="e.g. Business Administration"
              required
            />
          </div>

          <div class="field">
            <label for="prog-dept">Department</label>
            <select id="prog-dept" v-model="form.department_id" required>
              <option value="" disabled>Select department</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">
                {{ d.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="prog-type">Program type</label>
            <select id="prog-type" v-model="form.degree_level" required>
              <option value="associate">Associate</option>
              <option value="bachelor">Bachelor</option>
              <option value="master">Master</option>
              <option value="certificate">Certificate</option>
            </select>
          </div>

          <div class="field">
            <label for="prog-duration">Duration (months)</label>
            <input
              id="prog-duration"
              v-model.number="form.duration_months"
              type="number"
              min="1"
              max="120"
              placeholder="48"
              required
            />
          </div>

          <div class="field">
            <label for="prog-status">Status</label>
            <select id="prog-status" v-model="form.status" required>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? 'Saving...'
                : editingId
                  ? 'Update program'
                  : 'Save program'
            }}
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.programs-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

/* Header */
.eyebrow {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 999px;
  background: #f9ece6;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #963424;
  text-transform: uppercase;
  margin-bottom: 6px;
}

.page-header h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}

.page-header p {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

/* 4 KPI Stat Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
}

.stat-card {
  background: #ffffff;
  border: 1px solid #e7dfd8;
  border-top: 3px solid #963424;
  border-radius: 14px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  box-shadow: 0 2px 8px rgba(43, 26, 23, 0.03);
}

.stat-card.green {
  border-top-color: #1f8a4d;
}

.stat-card.amber {
  border-top-color: #d97706;
}

.stat-card.slate {
  border-top-color: #64748b;
}

.stat-label {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: #7c6a63;
}

.stat-value {
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.2;
}

.stat-sub {
  font-size: 11.5px;
  color: #8c7a72;
}

/* Feedback Banner */
.feedback {
  margin: 0;
  padding: 10px 14px;
  border-radius: 10px;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  font-size: 13px;
  font-weight: 600;
  color: #15803d;
}

.feedback.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b2261f;
}

/* 2-Column Grid */
.workspace-grid {
  display: grid;
  grid-template-columns: 2.15fr 1fr;
  gap: 18px;
  align-items: start;
}

/* Left Table Card */
.panel-card {
  background: #ffffff;
  border: 1px solid #e7dfd8;
  border-radius: 16px;
  padding: 20px;
  box-shadow: 0 4px 14px rgba(43, 26, 23, 0.03);
}

.card-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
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
  color: #7c6a63;
}

.count-pill {
  background: #fdf6ef;
  border: 1px solid #edd9cd;
  color: #963424;
  font-size: 12px;
  font-weight: 700;
  padding: 4px 11px;
  border-radius: 999px;
  white-space: nowrap;
}

/* Filter Bar */
.filter-bar {
  display: grid;
  grid-template-columns: 1.5fr 1fr 0.8fr;
  gap: 10px;
  margin-bottom: 14px;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
}

.search-ic {
  position: absolute;
  left: 11px;
  color: #8c7a72;
  pointer-events: none;
}

.search-box input,
.filter-select {
  width: 100%;
  height: 38px;
  border: 1px solid #dfd6ce;
  border-radius: 10px;
  background: #faf8f6;
  font-size: 13px;
  color: #2b1a17;
  outline: none;
}

.search-box input {
  padding: 0 12px 0 34px;
}

.filter-select {
  padding: 0 10px;
}

.search-box input:focus,
.filter-select:focus {
  border-color: #963424;
  background: #ffffff;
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
  font-size: 13px;
}

thead th {
  background: #f5c38a;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 11px 12px;
  white-space: nowrap;
}

tbody td {
  padding: 12px;
  border-bottom: 1px solid #f0e8e2;
  vertical-align: middle;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: #fcfaf8;
}

.code-col {
  font-weight: 700;
  color: #4a3a36;
  white-space: nowrap;
}

.prog-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.prog-name {
  color: #2b1a17;
  font-weight: 700;
}

.prog-sub {
  font-size: 11.5px;
  color: #7c6a63;
}

.dept-col {
  color: #4a3a36;
}

.dur-col,
.date-col {
  white-space: nowrap;
  color: #5c4b46;
}

.pill {
  display: inline-block;
  border-radius: 999px;
  padding: 3px 10px;
  font-size: 11.5px;
  font-weight: 700;
}

.pill.green {
  background: #dcfce7;
  color: #15803d;
}

.pill.red {
  background: #fee2e2;
  color: #b91c1c;
}

/* Icon Action Buttons */
.action-row {
  display: flex;
  align-items: center;
  gap: 6px;
}

.icon-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 0.14s ease, border-color 0.14s ease;
}

.icon-btn.edit {
  background: #ffffff;
  border: 1px solid #d5c9c1;
  color: #4a3a36;
}

.icon-btn.edit:hover {
  background: #f5f0ec;
  border-color: #963424;
  color: #963424;
}

.icon-btn.delete {
  background: #fff5f5;
  border: 1px solid #f2c6c3;
  color: #c53030;
}

.icon-btn.delete:hover:not(:disabled) {
  background: #fee2e2;
  border-color: #dc2626;
}

.icon-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Right Maroon-Header Form Card */
.form-card {
  background: #ffffff;
  border: 1px solid #e7dfd8;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 6px 18px rgba(43, 26, 23, 0.05);
}

.form-banner {
  background: linear-gradient(135deg, #963424 0%, #6e1c1f 100%);
  color: #ffffff;
  padding: 16px 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.banner-left {
  display: flex;
  align-items: center;
  gap: 11px;
}

.banner-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  font-weight: 800;
  flex-shrink: 0;
}

.form-banner h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  color: #ffffff;
}

.form-banner p {
  margin: 2px 0 0;
  font-size: 11.5px;
  color: rgba(255, 255, 255, 0.82);
}

.cancel-btn {
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: #ffffff;
  border-radius: 8px;
  padding: 5px 10px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.prog-form {
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 13px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.field label {
  font-size: 12.5px;
  font-weight: 700;
  color: #3a2a26;
}

.field input,
.field select {
  height: 40px;
  padding: 0 11px;
  background: #faf8f6;
  border: 1px solid #dcd1c9;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}

.field input:focus,
.field select:focus {
  border-color: #963424;
  background: #ffffff;
}

.btn-submit {
  margin-top: 4px;
  height: 44px;
  width: 100%;
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(150, 52, 36, 0.22);
  transition: opacity 0.15s ease;
}

.btn-submit:hover:not(:disabled) {
  opacity: 0.93;
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.empty-row {
  text-align: center;
  color: #7c6a63;
  padding: 24px;
}

@media (max-width: 1100px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .stats-grid,
  .filter-bar {
    grid-template-columns: 1fr;
  }
}
</style>