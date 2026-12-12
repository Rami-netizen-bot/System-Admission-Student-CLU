<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import api from '../../services/api';

const semesters = ref<any[]>([]);
const periods = ref<any[]>([]);

const feedback = ref('');
const isError = ref(false);
const saving = ref(false);
const busyKey = ref<string | null>(null);

// Semester modal state
const showSemesterModal = ref(false);
const editingSemesterId = ref<number | null>(null);
const semesterForm = reactive({
  name: '',
  start_date: '',
  end_date: '',
  is_current: false,
});

// Add/drop period modal state
const showPeriodModal = ref(false);
const editingPeriodId = ref<number | null>(null);
const viewingPeriodOnly = ref(false);
const periodForm = reactive({
  semester_id: '' as number | string,
  open_at: '',
  close_at: '',
});

const loadData = async () => {
  try {
    const [semRes, periodRes] = await Promise.all([
      api.get('/semesters'),
      api.get('/add-drop-periods'),
    ]);
    semesters.value = semRes.data.data || [];
    periods.value = periodRes.data.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load semesters from server.';
  }
};

// ---- Formatting Helpers ----
const formatDate = (val?: string) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
};

const formatDateTime = (val?: string) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  const datePart = d.toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
  const timePart = d.toLocaleTimeString('en-GB', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  });
  return `${datePart} · ${timePart}`;
};

const getYear = (period: any) => {
  const raw = period.open_at || period.semester?.start_date;
  if (!raw) return '—';
  const d = new Date(raw);
  return Number.isNaN(d.getTime()) ? '—' : d.getFullYear();
};

const toDateInput = (val?: string) => (val ? String(val).slice(0, 10) : '');

const toDateTimeLocalInput = (val?: string) => {
  if (!val) return '';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return String(val).replace(' ', 'T').slice(0, 16);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

const getPeriodStatus = (period: any): 'Open' | 'Scheduled' | 'Closed' => {
  const now = Date.now();
  const openMs = new Date(period.open_at).getTime();
  const closeMs = new Date(period.close_at).getTime();
  if (!Number.isNaN(openMs) && now < openMs) return 'Scheduled';
  if (!Number.isNaN(closeMs) && now > closeMs) return 'Closed';
  return 'Open';
};

const periodPillClass = (period: any) => {
  const status = getPeriodStatus(period);
  if (status === 'Open') return 'green';
  if (status === 'Scheduled') return 'gold';
  return 'red';
};

// ---- Semester CRUD ----
const openNewSemester = () => {
  editingSemesterId.value = null;
  semesterForm.name = '';
  semesterForm.start_date = '';
  semesterForm.end_date = '';
  semesterForm.is_current = false;
  showSemesterModal.value = true;
};

const openEditSemester = (sem: any) => {
  editingSemesterId.value = sem.id;
  semesterForm.name = sem.name || '';
  semesterForm.start_date = toDateInput(sem.start_date);
  semesterForm.end_date = toDateInput(sem.end_date);
  semesterForm.is_current = Boolean(sem.is_current);
  showSemesterModal.value = true;
};

const saveSemester = async () => {
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    name: semesterForm.name.trim(),
    start_date: semesterForm.start_date,
    end_date: semesterForm.end_date,
    is_current: semesterForm.is_current,
  };

  try {
    if (editingSemesterId.value) {
      await api.put(`/semesters/${editingSemesterId.value}`, payload);
      feedback.value = `Updated ${payload.name}.`;
    } else {
      await api.post('/semesters', payload);
      feedback.value = `Created ${payload.name}.`;
    }
    showSemesterModal.value = false;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save semester.';
  } finally {
    saving.value = false;
  }
};

const deleteSemester = async (sem: any) => {
  if (!confirm(`Delete "${sem.name}"?`)) return;
  busyKey.value = `sem-${sem.id}`;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/semesters/${sem.id}`);
    feedback.value = `Deleted ${sem.name}.`;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to delete semester (it may have active courses).';
  } finally {
    busyKey.value = null;
  }
};

// ---- Add/Drop Period CRUD ----
const openNewPeriod = () => {
  editingPeriodId.value = null;
  viewingPeriodOnly.value = false;
  periodForm.semester_id = semesters.value[0]?.id ?? '';
  periodForm.open_at = '';
  periodForm.close_at = '';
  showPeriodModal.value = true;
};

const openEditPeriod = (period: any, readOnly = false) => {
  editingPeriodId.value = period.id;
  viewingPeriodOnly.value = readOnly;
  periodForm.semester_id = period.semester_id;
  periodForm.open_at = toDateTimeLocalInput(period.open_at);
  periodForm.close_at = toDateTimeLocalInput(period.close_at);
  showPeriodModal.value = true;
};

const savePeriod = async () => {
  if (viewingPeriodOnly.value) {
    showPeriodModal.value = false;
    return;
  }
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    semester_id: Number(periodForm.semester_id),
    open_at: periodForm.open_at,
    close_at: periodForm.close_at,
  };

  try {
    if (editingPeriodId.value) {
      await api.put(`/add-drop-periods/${editingPeriodId.value}`, payload);
      feedback.value = 'Updated add/drop period.';
    } else {
      await api.post('/add-drop-periods', payload);
      feedback.value = 'Created add/drop period.';
    }
    showPeriodModal.value = false;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save add/drop period.';
  } finally {
    saving.value = false;
  }
};

const closePeriodNow = async (period: any) => {
  if (!confirm('Close this add/drop period immediately?')) return;
  busyKey.value = `period-${period.id}`;
  feedback.value = '';
  isError.value = false;

  try {
    await api.patch(`/add-drop-periods/${period.id}/close`);
    feedback.value = 'Add/drop period closed.';
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to close add/drop period.';
  } finally {
    busyKey.value = null;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="semesters-admin">
    <div class="page-header">
      <h1>Semesters</h1>
      <p>Academic terms and their add/drop periods.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- Card 1: Semesters -->
    <section class="panel-card">
      <div class="card-head">
        <h2>Semesters</h2>
        <button type="button" class="btn-rust" @click="openNewSemester">
          New semester
        </button>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Semester</th>
              <th>Start date</th>
              <th>End date</th>
              <th>Current</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sem in semesters" :key="sem.id">
              <td>{{ sem.name }}</td>
              <td>{{ formatDate(sem.start_date) }}</td>
              <td>{{ formatDate(sem.end_date) }}</td>
              <td>
                <span v-if="sem.is_current" class="pill green">Current</span>
                <span v-else class="dash">—</span>
              </td>
              <td class="actions-cell">
                <button
                  type="button"
                  class="btn-sm gray"
                  @click="openEditSemester(sem)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="btn-sm red"
                  :disabled="busyKey === `sem-${sem.id}`"
                  @click="deleteSemester(sem)"
                >
                  Delete
                </button>
              </td>
            </tr>
            <tr v-if="!semesters.length">
              <td colspan="5" class="empty-row">No semesters found.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Card 2: Add/drop periods -->
    <section class="panel-card">
      <div class="card-head">
        <h2>Add/drop periods</h2>
        <button type="button" class="btn-rust" @click="openNewPeriod">
          New period
        </button>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Semester</th>
              <th>Year</th>
              <th>Opens</th>
              <th>Closes</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="period in periods" :key="period.id">
              <td>{{ period.semester?.name || `Semester #${period.semester_id}` }}</td>
              <td>{{ getYear(period) }}</td>
              <td>{{ formatDateTime(period.open_at) }}</td>
              <td>{{ formatDateTime(period.close_at) }}</td>
              <td>
                <span class="pill" :class="periodPillClass(period)">
                  {{ getPeriodStatus(period) }}
                </span>
              </td>
              <td class="actions-cell">
                <template v-if="getPeriodStatus(period) === 'Closed'">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="openEditPeriod(period, true)"
                  >
                    View
                  </button>
                </template>
                <template v-else>
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="openEditPeriod(period, false)"
                  >
                    Edit
                  </button>
                  <button
                    v-if="getPeriodStatus(period) === 'Open'"
                    type="button"
                    class="btn-sm red"
                    :disabled="busyKey === `period-${period.id}`"
                    @click="closePeriodNow(period)"
                  >
                    Close now
                  </button>
                </template>
              </td>
            </tr>
            <tr v-if="!periods.length">
              <td colspan="6" class="empty-row">No add/drop periods configured.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Modal 1: New / Edit Semester -->
    <div
      v-if="showSemesterModal"
      class="modal-backdrop"
      @click.self="showSemesterModal = false"
    >
      <div class="modal-card">
        <div class="modal-head">
          <h3>{{ editingSemesterId ? 'Edit semester' : 'New semester' }}</h3>
          <button
            type="button"
            class="close-btn"
            @click="showSemesterModal = false"
          >
            ✕
          </button>
        </div>

        <form @submit.prevent="saveSemester" class="modal-form">
          <div class="field">
            <label for="sem-name">Semester name</label>
            <input
              id="sem-name"
              v-model="semesterForm.name"
              type="text"
              placeholder="e.g. Semester 1, 2026–27"
              required
            />
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="sem-start">Start date</label>
              <input
                id="sem-start"
                v-model="semesterForm.start_date"
                type="date"
                required
              />
            </div>

            <div class="field">
              <label for="sem-end">End date</label>
              <input
                id="sem-end"
                v-model="semesterForm.end_date"
                type="date"
                required
              />
            </div>
          </div>

          <label class="check-row">
            <input v-model="semesterForm.is_current" type="checkbox" />
            <span>Set as current semester</span>
          </label>

          <div class="modal-actions">
            <button
              type="button"
              class="btn-sm gray"
              @click="showSemesterModal = false"
            >
              Cancel
            </button>
            <button type="submit" class="btn-rust" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save semester' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal 2: New / Edit / View Add/Drop Period -->
    <div
      v-if="showPeriodModal"
      class="modal-backdrop"
      @click.self="showPeriodModal = false"
    >
      <div class="modal-card">
        <div class="modal-head">
          <h3>
            {{
              viewingPeriodOnly
                ? 'Add/drop period details'
                : editingPeriodId
                  ? 'Edit add/drop period'
                  : 'New add/drop period'
            }}
          </h3>
          <button
            type="button"
            class="close-btn"
            @click="showPeriodModal = false"
          >
            ✕
          </button>
        </div>

        <form @submit.prevent="savePeriod" class="modal-form">
          <div class="field">
            <label for="period-sem">Semester</label>
            <select
              id="period-sem"
              v-model="periodForm.semester_id"
              :disabled="viewingPeriodOnly"
              required
            >
              <option value="" disabled>Select semester</option>
              <option v-for="s in semesters" :key="s.id" :value="s.id">
                {{ s.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="period-open">Opens</label>
            <input
              id="period-open"
              v-model="periodForm.open_at"
              type="datetime-local"
              :disabled="viewingPeriodOnly"
              required
            />
          </div>

          <div class="field">
            <label for="period-close">Closes</label>
            <input
              id="period-close"
              v-model="periodForm.close_at"
              type="datetime-local"
              :disabled="viewingPeriodOnly"
              required
            />
          </div>

          <div class="modal-actions">
            <button
              type="button"
              class="btn-sm gray"
              @click="showPeriodModal = false"
            >
              {{ viewingPeriodOnly ? 'Close' : 'Cancel' }}
            </button>
            <button
              v-if="!viewingPeriodOnly"
              type="submit"
              class="btn-rust"
              :disabled="saving"
            >
              {{ saving ? 'Saving...' : 'Save period' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page-header {
  margin-bottom: 18px;
}
.page-header h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #2b1a17;
}
.page-header p {
  margin: 6px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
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
.panel-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 16px;
  padding: 22px;
  margin-bottom: 20px;
}
.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.card-head h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.btn-rust {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  padding: 11px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-rust:hover:not(:disabled) {
  background: #7a2414;
}
.btn-rust:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}
.table-wrap {
  border: 1px solid #eee5df;
  border-radius: 10px;
  overflow-x: auto;
}
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
thead th {
  background: #f5c38a;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  white-space: nowrap;
}
tbody td {
  padding: 14px;
  border-bottom: 1px solid #eee5df;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
.dash {
  color: #6e5e59;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 12px;
  font-size: 12px;
  font-weight: 600;
}
.pill.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.pill.gold {
  color: #6b5200;
  border-color: #8a6b00;
}
.pill.red {
  color: #b2261f;
  border-color: #b2261f;
}
.actions-cell {
  white-space: nowrap;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 7px 14px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  margin-right: 6px;
}
.btn-sm.gray {
  color: #2b1a17;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.empty-row {
  text-align: center;
  color: #6e5e59;
  padding: 22px;
}
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(30, 18, 14, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 50;
}
.modal-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 16px;
  width: 440px;
  max-width: 92vw;
  padding: 22px;
}
.modal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.modal-head h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
}
.close-btn {
  background: none;
  border: none;
  font-size: 18px;
  cursor: pointer;
}
.modal-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.field label {
  font-size: 13px;
  font-weight: 600;
  color: #2b1a17;
}
.field input,
.field select {
  height: 44px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 14px;
  color: #2b1a17;
  outline: none;
}
.field input:focus,
.field select:focus {
  border-color: #9e3321;
  background: #ffffff;
}
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.check-row {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
  cursor: pointer;
}
.check-row input[type='checkbox'] {
  width: 18px;
  height: 18px;
  accent-color: #9e3321;
}
.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}
</style>