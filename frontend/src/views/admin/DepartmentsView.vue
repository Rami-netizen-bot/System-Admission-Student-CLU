<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import api from '../../services/api';

const departments = ref<any[]>([]);
const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

const form = reactive({
  name: '',
  code: '',
});

const loadDepartments = async () => {
  try {
    const res = await api.get('/departments');
    departments.value = res.data.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load departments.';
  }
};

const resetForm = () => {
  editingId.value = null;
  form.name = '';
  form.code = '';
};

const startEdit = (dept: any) => {
  editingId.value = dept.id;
  form.name = dept.name;
  form.code = dept.code;
  feedback.value = '';
  isError.value = false;
};

const submitDepartment = async () => {
  if (!form.name.trim() || !form.code.trim()) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    name: form.name.trim(),
    code: form.code.trim().toUpperCase(),
  };

  try {
    if (editingId.value) {
      await api.put(`/departments/${editingId.value}`, payload);
      feedback.value = `Updated department ${payload.code}.`;
    } else {
      await api.post('/departments', payload);
      feedback.value = `Added department ${payload.code}.`;
    }
    resetForm();
    await loadDepartments();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save department.';
  } finally {
    saving.value = false;
  }
};

const deleteDepartment = async (dept: any) => {
  if (!confirm(`Delete department "${dept.name}" (${dept.code})?`)) return;
  busyId.value = dept.id;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/departments/${dept.id}`);
    if (editingId.value === dept.id) resetForm();
    feedback.value = `Deleted department ${dept.code}.`;
    await loadDepartments();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to delete department (it may still have programs or courses).';
  } finally {
    busyId.value = null;
  }
};

onMounted(loadDepartments);
</script>

<template>
  <div class="departments-admin">
    <div class="page-header">
      <h1>Departments</h1>
      <p>Faculties that own courses and instructors.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Card: All Departments Table -->
      <section class="panel-card">
        <h2>All departments</h2>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th class="id-col">ID</th>
                <th>Code</th>
                <th>Department name</th>
                <th>Instructors</th>
                <th>Courses</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="dept in departments" :key="dept.id">
                <td class="id-cell">#{{ dept.id }}</td>
                <td class="code-cell">{{ dept.code }}</td>
                <td>{{ dept.name }}</td>
                <td>{{ dept.instructors_count ?? 0 }}</td>
                <td>{{ dept.courses_count ?? 0 }}</td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="startEdit(dept)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="busyId === dept.id"
                    @click="deleteDepartment(dept)"
                  >
                    Delete
                  </button>
                </td>
              </tr>
              <tr v-if="!departments.length">
                <td colspan="6" class="empty-row">No departments found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Department Form -->
      <aside class="panel-card form-card">
        <div class="form-head">
          <h2>{{ editingId ? 'Edit department' : 'Add department' }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="submitDepartment" class="dept-form">
          <div class="field">
            <label for="dept-name">Department name</label>
            <input
              id="dept-name"
              v-model="form.name"
              type="text"
              placeholder="e.g. Information Technology"
              required
            />
          </div>

          <div class="field">
            <label for="dept-code">Department code</label>
            <input
              id="dept-code"
              v-model="form.code"
              type="text"
              maxlength="10"
              placeholder="e.g. ITC"
              required
            />
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? 'Saving...'
                : editingId
                  ? 'Save changes'
                  : 'Add department'
            }}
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
  grid-template-columns: 2.15fr 1fr;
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
}
thead th.id-col {
  width: 64px;
  text-align: center;
}
tbody td {
  padding: 14px;
  border-bottom: 1px solid #eee5df;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
tbody td.id-cell {
  background: #eef5b8;
  text-align: center;
  font-weight: 600;
  color: #4a4a2a;
}
.code-cell {
  font-weight: 600;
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
.dept-form {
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
.field input {
  height: 44px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 14px;
  color: #2b1a17;
  outline: none;
}
.field input:focus {
  border-color: #9e3321;
  background: #ffffff;
}
.btn-submit {
  margin-top: 4px;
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