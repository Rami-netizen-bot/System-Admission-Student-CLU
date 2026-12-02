<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import api from '../../services/api';

const students = ref<any[]>([]);
const departments = ref<any[]>([]);
const search = ref('');
const selectedStudent = ref<any | null>(null);

const busyId = ref<number | null>(null);
const sending = ref(false);
const feedback = ref('');
const isError = ref(false);

const announcement = reactive({
  audience: 'all',
  message: '',
});

const windowSettings = reactive({
  applications_open: true,
  registration_open: true,
});

const loadData = async () => {
  try {
    const [studRes, deptRes, settingsRes] = await Promise.all([
      api.get('/students'),
      api.get('/departments'),
      api.get('/site-settings').catch(() => ({ data: { data: {} } })),
    ]);

    students.value = studRes.data.data || [];
    departments.value = deptRes.data.data || [];

    const s = settingsRes.data?.data || {};
    if (typeof s.applications_open === 'boolean') {
      windowSettings.applications_open = s.applications_open;
    }
    if (typeof s.registration_open === 'boolean') {
      windowSettings.registration_open = s.registration_open;
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load students from server.';
  }
};

const getStudentName = (s: any) =>
  s.full_name || `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Student';

const getDepartmentName = (s: any) =>
  s.department_name || s.program?.department?.name || s.program?.name || 'General';

const getDisplayStatus = (s: any) => {
  if (s.status === 'suspended') return 'Suspended';
  if (Number(s.credits || 0) === 0) return 'Not enrolled';
  return 'Active';
};

const pillClass = (s: any) => {
  const label = getDisplayStatus(s);
  if (label === 'Active') return 'green';
  if (label === 'Suspended') return 'red';
  return 'gold';
};

const filteredStudents = computed(() =>
  students.value.filter((s) => {
    const q = search.value.trim().toLowerCase();
    if (!q) return true;
    return (
      getStudentName(s).toLowerCase().includes(q) ||
      (s.student_no || '').toLowerCase().includes(q) ||
      getDepartmentName(s).toLowerCase().includes(q)
    );
  })
);

const toggleSuspend = async (student: any) => {
  busyId.value = student.id;
  feedback.value = '';
  isError.value = false;
  const nextStatus = student.status === 'suspended' ? 'active' : 'suspended';

  try {
    await api.patch(`/students/${student.id}/status`, { status: nextStatus });
    student.status = nextStatus;
    feedback.value = `${getStudentName(student)} is now ${nextStatus}.`;
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Failed to update student status.';
  } finally {
    busyId.value = null;
  }
};

const sendAnnouncement = async () => {
  if (!announcement.message.trim()) return;
  sending.value = true;
  feedback.value = '';
  isError.value = false;

  try {
    await api.post('/announcements', {
      audience: announcement.audience,
      message: announcement.message.trim(),
    });
    announcement.message = '';
    feedback.value = 'Announcement sent successfully.';
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Failed to send announcement.';
  } finally {
    sending.value = false;
  }
};

const saveAdmissionWindow = async () => {
  feedback.value = '';
  isError.value = false;
  try {
    await api.put('/site-settings', {
      applications_open: windowSettings.applications_open,
      registration_open: windowSettings.registration_open,
    });
    feedback.value = 'Admission window settings updated.';
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to update admission window.';
  }
};

const exportCsv = () => {
  const rows = [
    ['Student No', 'Student', 'Department', 'Credits', 'Status'],
    ...filteredStudents.value.map((s) => [
      s.student_no || '',
      getStudentName(s),
      getDepartmentName(s),
      s.credits ?? 0,
      getDisplayStatus(s),
    ]),
  ];
  const csv = rows
    .map((r) => r.map((v) => `"${String(v).replace(/"/g, '""')}"`).join(','))
    .join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'clu-students.csv';
  link.click();
};

onMounted(loadData);
</script>

<template>
  <div class="students-admin">
    <div class="page-header">
      <h1>Students and announcements</h1>
      <p>Review enrolled students, send notices and control the admission window.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Card: Search, Export CSV & Students Table -->
      <section class="panel-card">
        <div class="toolbar">
          <input
            v-model="search"
            type="text"
            class="search-input"
            placeholder="Search student"
          />
          <button type="button" class="btn-rust" @click="exportCsv">
            Export CSV
          </button>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Student</th>
                <th>Department</th>
                <th>Credits</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="student in filteredStudents" :key="student.id">
                <td>
                  <strong>{{ getStudentName(student) }}</strong>
                </td>
                <td>{{ getDepartmentName(student) }}</td>
                <td>{{ student.credits ?? 0 }}</td>
                <td>
                  <span class="pill" :class="pillClass(student)">
                    {{ getDisplayStatus(student) }}
                  </span>
                </td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="selectedStudent = student"
                  >
                    View
                  </button>
                  <button
                    type="button"
                    class="btn-sm"
                    :class="student.status === 'suspended' ? 'green' : 'red'"
                    :disabled="busyId === student.id"
                    @click="toggleSuspend(student)"
                  >
                    {{ student.status === 'suspended' ? 'Activate' : 'Suspend' }}
                  </button>
                </td>
              </tr>
              <tr v-if="!filteredStudents.length">
                <td colspan="5" class="empty-row">No students found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Column: Send Announcement + Admission Window -->
      <div class="side-stack">
        <!-- Card 1: Send announcement -->
        <section class="panel-card">
          <h2>Send announcement</h2>

          <form @submit.prevent="sendAnnouncement" class="announce-form">
            <div class="field">
              <label for="send-to">Send to</label>
              <select id="send-to" v-model="announcement.audience">
                <option value="all">All students</option>
                <option value="active">Active students</option>
                <option value="not_enrolled">Not enrolled</option>
                <option value="suspended">Suspended</option>
                <option
                  v-for="d in departments"
                  :key="d.id"
                  :value="`dept:${d.id}`"
                >
                  {{ d.name }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="notice-msg">Message</label>
              <textarea
                id="notice-msg"
                v-model="announcement.message"
                rows="4"
                placeholder="Write notice for students..."
                required
              ></textarea>
            </div>

            <button type="submit" class="btn-submit" :disabled="sending">
              {{ sending ? 'Sending...' : 'Send' }}
            </button>
          </form>
        </section>

        <!-- Card 2: Admission window -->
        <section class="panel-card">
          <h2>Admission window</h2>

          <label class="toggle-row border-bottom">
            <input
              v-model="windowSettings.applications_open"
              type="checkbox"
              @change="saveAdmissionWindow"
            />
            <span>Applications open</span>
          </label>

          <label class="toggle-row">
            <input
              v-model="windowSettings.registration_open"
              type="checkbox"
              @change="saveAdmissionWindow"
            />
            <span>Course registration open</span>
          </label>
        </section>
      </div>
    </div>

    <!-- Student Detail Modal -->
    <div
      v-if="selectedStudent"
      class="modal-backdrop"
      @click.self="selectedStudent = null"
    >
      <div class="modal-card">
        <div class="modal-head">
          <h3>{{ getStudentName(selectedStudent) }}</h3>
          <button
            type="button"
            class="close-btn"
            @click="selectedStudent = null"
          >
            ✕
          </button>
        </div>
        <div class="detail-list">
          <p><strong>Student ID:</strong> {{ selectedStudent.student_no || '—' }}</p>
          <p><strong>Department:</strong> {{ getDepartmentName(selectedStudent) }}</p>
          <p><strong>Phone:</strong> {{ selectedStudent.phone || '—' }}</p>
          <p><strong>Credits Enrolled:</strong> {{ selectedStudent.credits ?? 0 }} / 18</p>
          <p><strong>Status:</strong> {{ getDisplayStatus(selectedStudent) }}</p>
        </div>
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
  padding: 20px;
}
.panel-card h2 {
  margin: 0 0 14px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.search-input {
  flex: 1;
  max-width: 340px;
  height: 44px;
  padding: 0 14px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.search-input:focus,
.field select:focus,
.field textarea:focus {
  border-color: #9e3321;
  background: #ffffff;
}
.btn-rust {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  padding: 12px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.btn-rust:hover {
  background: #7a2414;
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
  background: #e2a052;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
}
tbody td {
  padding: 14px;
  border-bottom: 1px solid #eee5df;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
.actions-cell {
  white-space: nowrap;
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
.pill.gold {
  color: #6b5200;
  border-color: #8a6b00;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 7px 13px;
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
.btn-sm.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.side-stack {
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.announce-form {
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
.field textarea {
  padding: 10px 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-family: inherit;
  font-size: 14px;
  color: #2b1a17;
  resize: vertical;
  outline: none;
}
.btn-submit {
  height: 46px;
  width: 100%;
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
.toggle-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
  font-size: 14px;
  color: #2b1a17;
  cursor: pointer;
}
.toggle-row.border-bottom {
  border-bottom: 1px solid #eee5df;
}
.toggle-row input[type='checkbox'] {
  width: 18px;
  height: 18px;
  accent-color: #9e3321;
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
  border-radius: 16px;
  width: 420px;
  max-width: 92vw;
  padding: 22px;
  border: 1px solid #e3d9d4;
}
.modal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}
.modal-head h3 {
  margin: 0;
  font-size: 18px;
}
.close-btn {
  background: none;
  border: none;
  font-size: 18px;
  cursor: pointer;
}
.detail-list p {
  margin: 8px 0;
  font-size: 14px;
}
@media (max-width: 1024px) {
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>