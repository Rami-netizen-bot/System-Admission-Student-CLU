<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import api from '../../services/api';

const instructors = ref<any[]>([]);
const departments = ref<any[]>([]);
const programs = ref<any[]>([]);
const semesters = ref<any[]>([]);
const classrooms = ref<any[]>([]);

const search = ref('');
const deptFilter = ref('all');

const editingId = ref<number | null>(null);
const saving = ref(false);
const feedback = ref('');
const isError = ref(false);

const form = reactive({
  name: '',
  email: '',
  phone: '',
  department_id: '' as number | string,
  program_id: '' as number | string,
  semester_id: '' as number | string,
  classroom_id: '' as number | string,
});

const loadAll = async () => {
  try {
    const [instRes, deptRes, progRes, semRes, roomRes] = await Promise.all([
      api.get('/instructors'),
      api.get('/departments'),
      api.get('/programs?all=1'),
      api.get('/semesters'),
      api.get('/classrooms'),
    ]);

    instructors.value = instRes.data.data || [];
    departments.value = deptRes.data.data || [];
    programs.value = progRes.data.data || [];
    semesters.value = semRes.data.data || [];
    classrooms.value = roomRes.data.data || [];

    if (!editingId.value) {
      resetDefaults();
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load instructors.';
  }
};

const resetDefaults = () => {
  editingId.value = null;
  form.name = '';
  form.email = '';
  form.phone = '';
  form.department_id = departments.value[0]?.id ?? '';
  form.program_id = programs.value[0]?.id ?? '';
  const currentSem =
    semesters.value.find((s) => s.is_current) || semesters.value[0];
  form.semester_id = currentSem?.id ?? '';
  form.classroom_id = classrooms.value[0]?.id ?? '';
};

const filteredPrograms = computed(() => {
  if (!form.department_id) return programs.value;
  const matched = programs.value.filter(
    (p) => Number(p.department_id) === Number(form.department_id)
  );
  return matched.length ? matched : programs.value;
});

const enrichedInstructors = computed(() =>
  instructors.value.map((inst) => {
    const dept =
      departments.value.find(
        (d) => Number(d.id) === Number(inst.department_id)
      ) || inst.department;
    const prog =
      programs.value.find((p) => Number(p.id) === Number(inst.program_id)) ||
      inst.program;
    const sem =
      semesters.value.find((s) => Number(s.id) === Number(inst.semester_id)) ||
      inst.semester;
    const room =
      classrooms.value.find(
        (r) => Number(r.id) === Number(inst.classroom_id)
      ) || inst.classroom;

    const firstCourse = inst.courses?.[0];
    const firstSchedule = firstCourse?.schedules?.[0];

    return {
      ...inst,
      dept_name: dept?.name || '—',
      program_label: prog?.degree_level
        ? prog.degree_level.charAt(0).toUpperCase() + prog.degree_level.slice(1)
        : prog?.name || '—',
      semester_label:
        (sem?.name || firstCourse?.semester?.name || 'Semester 1')
          .split(',')[0]
          .trim(),
      room_label:
        room?.room_number ||
        firstSchedule?.classroom?.room_number ||
        '—',
    };
  })
);

const visibleInstructors = computed(() =>
  enrichedInstructors.value.filter((inst) => {
    const q = search.value.trim().toLowerCase();
    const matchSearch =
      !q ||
      (inst.name || '').toLowerCase().includes(q) ||
      (inst.email || '').toLowerCase().includes(q) ||
      (inst.phone || '').toLowerCase().includes(q);

    const matchDept =
      deptFilter.value === 'all' ||
      String(inst.department_id) === deptFilter.value;

    return matchSearch && matchDept;
  })
);

const startEdit = (inst: any) => {
  editingId.value = inst.id;
  form.name = inst.name || '';
  form.email = inst.email || '';
  form.phone = inst.phone || '';
  form.department_id = inst.department_id ?? '';
  form.program_id = inst.program_id ?? programs.value[0]?.id ?? '';
  form.semester_id = inst.semester_id ?? semesters.value[0]?.id ?? '';
  form.classroom_id = inst.classroom_id ?? classrooms.value[0]?.id ?? '';
};

const saveInstructor = async () => {
  if (!form.name.trim() || !form.department_id) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    name: form.name.trim(),
    email: form.email.trim() || null,
    phone: form.phone.trim() || null,
    department_id: Number(form.department_id),
    program_id: form.program_id ? Number(form.program_id) : null,
    semester_id: form.semester_id ? Number(form.semester_id) : null,
    classroom_id: form.classroom_id ? Number(form.classroom_id) : null,
  };

  try {
    if (editingId.value) {
      await api.put(`/instructors/${editingId.value}`, payload);
      feedback.value = 'Instructor updated.';
    } else {
      await api.post('/instructors', payload);
      feedback.value = 'Instructor added.';
    }
    resetDefaults();
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to save instructor.';
  } finally {
    saving.value = false;
  }
};

const deleteInstructor = async (inst: any) => {
  if (!confirm(`Delete instructor "${inst.name}"?`)) return;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/instructors/${inst.id}`);
    if (editingId.value === inst.id) {
      resetDefaults();
    }
    feedback.value = 'Instructor deleted.';
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to delete instructor.';
  }
};

onMounted(loadAll);
</script>

<template>
  <div class="instructors-admin">
    <div class="page-head">
      <h1>Instructors</h1>
      <p>Manage teaching staff, their department, program and classroom.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- Search + Department Filter Bar -->
    <div class="filter-bar">
      <input
        v-model="search"
        type="text"
        class="search-input"
        placeholder="Search instructor"
      />
      <select v-model="deptFilter" class="dept-select">
        <option value="all">All departments</option>
        <option v-for="d in departments" :key="d.id" :value="String(d.id)">
          {{ d.name }}
        </option>
      </select>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="workspace-grid">
      <!-- Left: All Instructors Table Card -->
      <section class="panel-card">
        <h2>All instructors</h2>

        <div class="table-wrap">
          <table class="inst-table">
            <thead>
              <tr>
                <th>Instructor</th>
                <th>Phone</th>
                <th>Department</th>
                <th>Program</th>
                <th>Semester</th>
                <th>Room</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="inst in visibleInstructors" :key="inst.id">
                <td>
                  <strong class="inst-name">{{ inst.name }}</strong>
                  <span class="inst-email">{{ inst.email || '—' }}</span>
                </td>
                <td class="phone-col">{{ inst.phone || '—' }}</td>
                <td>{{ inst.dept_name }}</td>
                <td>{{ inst.program_label }}</td>
                <td>{{ inst.semester_label }}</td>
                <td>{{ inst.room_label }}</td>
                <td class="action-col">
                  <button
                    type="button"
                    class="btn-row edit"
                    @click="startEdit(inst)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn-row del"
                    @click="deleteInstructor(inst)"
                  >
                    Delete
                  </button>
                </td>
              </tr>
              <tr v-if="!visibleInstructors.length">
                <td colspan="7" class="empty-cell">No instructors found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right: Add / Edit Instructor Form Card -->
      <aside class="panel-card">
        <div class="form-head">
          <h2>{{ editingId ? 'Edit instructor' : 'Add instructor' }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetDefaults"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="saveInstructor" class="inst-form">
          <div class="field">
            <label for="inst-name">Name</label>
            <input
              id="inst-name"
              v-model="form.name"
              type="text"
              placeholder="e.g. Dr. Heng Sovann"
              required
            />
          </div>

          <div class="field">
            <label for="inst-email">Email</label>
            <input
              id="inst-email"
              v-model="form.email"
              type="email"
              placeholder="sovann.h@example.com"
            />
          </div>

          <div class="field">
            <label for="inst-phone">Phone number</label>
            <input
              id="inst-phone"
              v-model="form.phone"
              type="text"
              placeholder="012 345 678"
            />
          </div>

          <div class="field">
            <label for="inst-dept">Department</label>
            <select id="inst-dept" v-model="form.department_id" required>
              <option value="" disabled>Select department</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">
                {{ d.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="inst-prog">Program</label>
            <select id="inst-prog" v-model="form.program_id">
              <option value="">Select program</option>
              <option
                v-for="p in filteredPrograms"
                :key="p.id"
                :value="p.id"
              >
                {{
                  p.degree_level
                    ? p.degree_level.charAt(0).toUpperCase() +
                      p.degree_level.slice(1)
                    : p.name
                }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="inst-sem">Semester</label>
            <select id="inst-sem" v-model="form.semester_id">
              <option v-for="s in semesters" :key="s.id" :value="s.id">
                {{ s.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="inst-room">Classroom</label>
            <select id="inst-room" v-model="form.classroom_id">
              <option value="">Select room</option>
              <option v-for="r in classrooms" :key="r.id" :value="r.id">
                {{ r.room_number }}
              </option>
            </select>
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? 'Saving...'
                : editingId
                  ? 'Save changes'
                  : 'Add instructor'
            }}
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.page-head {
  margin-bottom: 18px;
}
.page-head h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #2b1a17;
}
.page-head p {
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
.filter-bar {
  display: grid;
  grid-template-columns: 2.2fr 1fr;
  gap: 14px;
  margin-bottom: 18px;
}
.search-input,
.dept-select {
  height: 44px;
  padding: 0 14px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.search-input:focus,
.dept-select:focus {
  border-color: #9e3321;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 2.2fr 1fr;
  gap: 20px;
  align-items: start;
}
.panel-card {
  background: #ffffff;
  border: 1px solid #f0c9ad;
  border-radius: 16px;
  padding: 22px;
}
.panel-card h2 {
  margin: 0 0 16px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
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
  cursor: pointer;
  text-decoration: underline;
}
.table-wrap {
  overflow-x: auto;
}
.inst-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 680px;
}
.inst-table thead th {
  background: #f5cfa9;
  color: #2b1a17;
  font-size: 12.5px;
  font-weight: 700;
  text-align: left;
  padding: 11px 12px;
}
.inst-table tbody td {
  padding: 14px 12px;
  border-bottom: 1px solid #eee5df;
  font-size: 13px;
  color: #3d2e2a;
  vertical-align: middle;
}
.inst-table tbody tr:last-child td {
  border-bottom: none;
}
.inst-name {
  display: block;
  font-size: 13.5px;
  font-weight: 700;
  color: #2b1a17;
}
.inst-email {
  display: block;
  font-size: 11.5px;
  color: #6e5e59;
  margin-top: 2px;
}
.phone-col {
  white-space: nowrap;
}
.action-col {
  display: flex;
  flex-direction: column;
  gap: 6px;
  width: 74px;
}
.btn-row {
  width: 100%;
  padding: 5px 10px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  background: #ffffff;
  cursor: pointer;
}
.btn-row.edit {
  color: #2b1a17;
  border: 1px solid #ccbfb8;
}
.btn-row.edit:hover {
  background: #faf7f5;
}
.btn-row.del {
  color: #b2261f;
  border: 1px solid #e28d8b;
}
.btn-row.del:hover {
  background: #fef2f2;
}
.empty-cell {
  text-align: center;
  color: #6e5e59;
  padding: 24px 0;
}
.inst-form {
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
  color: #2b1a17;
}
.field input,
.field select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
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
  height: 44px;
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}
.btn-submit:hover:not(:disabled) {
  background: #7a2414;
}
.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
@media (max-width: 1024px) {
  .filter-bar,
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>