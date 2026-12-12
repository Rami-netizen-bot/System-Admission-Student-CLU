<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import api from '../../services/api';

const programs = ref<any[]>([]);
const departments = ref<any[]>([]);
const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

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

const formatProgramCode = (id: number) =>
  `P-${String(id).padStart(2, '0')}`;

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
    <div class="page-header">
      <h1>Programs</h1>
      <p>Study programs students apply to and instructors teach in.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Card: All Programs Table -->
      <section class="panel-card">
        <h2>All programs</h2>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Program</th>
                <th>Type</th>
                <th>Duration (months)</th>
                <th>Status</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="prog in programs" :key="prog.id">
                <td class="code-col">{{ formatProgramCode(prog.id) }}</td>
                <td>
                  <strong>{{ prog.name }}</strong>
                  <span v-if="prog.department?.code" class="dept-sub">
                    {{ prog.department.code }}
                  </span>
                </td>
                <td>{{ formatType(prog.degree_level) }}</td>
                <td>{{ prog.duration_months }}</td>
                <td>
                  <span
                    class="pill"
                    :class="prog.status === 'inactive' ? 'red' : 'green'"
                  >
                    {{ prog.status === 'inactive' ? 'Inactive' : 'Active' }}
                  </span>
                </td>
                <td class="date-col">{{ formatDate(prog.created_at) }}</td>
                <td class="date-col">{{ formatDate(prog.updated_at) }}</td>
                <td>
                  <div class="action-stack">
                    <button
                      type="button"
                      class="btn-sm gray"
                      @click="startEdit(prog)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="btn-sm red"
                      :disabled="busyId === prog.id"
                      @click="deleteProgram(prog)"
                    >
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!programs.length">
                <td colspan="8" class="empty-row">No programs found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Program Form -->
      <aside class="panel-card form-card">
        <div class="form-head">
          <h2>{{ editingId ? 'Edit program' : 'Add program' }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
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
            {{ saving ? 'Saving...' : 'Save program' }}
          </button>
        </form>
      </aside>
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
.workspace-grid {
  display: grid;
  grid-template-columns: 2.25fr 1fr;
  gap: 20px;
  align-items: start;
}
.panel-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 16px;
  padding: 22px;
}
.panel-card h2 {
  margin: 0 0 16px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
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
.code-col {
  font-weight: 600;
  white-space: nowrap;
}
.dept-sub {
  display: inline-block;
  margin-left: 6px;
  font-size: 11.5px;
  color: #6e5e59;
  background: #faf7f5;
  border: 1px solid #e3d9d4;
  border-radius: 6px;
  padding: 1px 6px;
}
.date-col {
  white-space: nowrap;
  color: #4a3a36;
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
.pill.red {
  color: #b2261f;
  border-color: #b2261f;
}
.action-stack {
  display: flex;
  flex-direction: column;
  gap: 6px;
  width: 74px;
}
.btn-sm {
  width: 100%;
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 6px 10px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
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
.form-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.form-head h2 {
  margin: 0;
}
.cancel-link {
  background: none;
  border: none;
  color: #9e3321;
  font-size: 13px;
  font-weight: 600;
  text-decoration: underline;
  cursor: pointer;
}
.prog-form {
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
.btn-submit {
  margin-top: 6px;
  height: 46px;
  width: 100%;
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-submit:hover:not(:disabled) {
  background: #7a2414;
}
.btn-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}
.empty-row {
  text-align: center;
  color: #6e5e59;
  padding: 22px;
}
@media (max-width: 1024px) {
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>