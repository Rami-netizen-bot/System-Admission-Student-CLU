<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import axios from 'axios';

interface Classroom {
  id: number;
  room_number: string;
  building: string;
}

interface CourseSchedule {
  id: number;
  day_of_week: number; // 1 = Mon, 2 = Tue, 3 = Wed, 4 = Thu, 5 = Fri
  start_time: string;  // e.g. "08:30:00"
  end_time: string;
  classroom?: Classroom | null;
}

interface Instructor {
  id: number;
  name: string;
  email?: string;
}

interface Course {
  id: number;
  code: string;
  title: string;
  credits: number;
  description?: string;
  instructor?: Instructor | null;
  schedules: CourseSchedule[];
}

interface EnrollmentItem {
  id: number;
  student_id: number;
  course_id: number;
  status: string;
  course: Course;
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const weekDays = [
  { day: 1, label: 'Mon' },
  { day: 2, label: 'Tue' },
  { day: 3, label: 'Wed' },
  { day: 4, label: 'Thu' },
  { day: 5, label: 'Fri' },
];

const dayNameMap: Record<number, string> = {
  1: 'Mon',
  2: 'Tue',
  3: 'Wed',
  4: 'Thu',
  5: 'Fri',
  6: 'Sat',
  7: 'Sun',
};

const loading = ref(true);
const droppingId = ref<number | null>(null);
const semesterName = ref('Semester 1');
const totalCredits = ref(0);
const enrollments = ref<EnrollmentItem[]>([]);
const selectedCourse = ref<Course | null>(null);
const alert = reactive({ type: '', message: '' });

function showAlert(type: 'success' | 'error', message: string) {
  alert.type = type;
  alert.message = message;
  setTimeout(() => {
    alert.message = '';
  }, 4000);
}

function formatTime(timeStr: string): string {
  if (!timeStr) return '';
  return timeStr.slice(0, 5); // "08:30:00" -> "08:30"
}

// Extract unique sorted start times for timetable rows (e.g., 08:30, 09:00, 13:00)
const timeSlots = computed(() => {
  const times = new Set<string>();
  enrollments.value.forEach((enr) => {
    (enr.course?.schedules || []).forEach((s) => {
      times.add(formatTime(s.start_time));
    });
  });
  return Array.from(times).sort();
});

// Find course scheduled at a given time slot & weekday
function getCourseAtSlot(time: string, dayOfWeek: number): Course | null {
  for (const enr of enrollments.value) {
    const match = (enr.course?.schedules || []).find(
      (s) => formatTime(s.start_time) === time && Number(s.day_of_week) === dayOfWeek
    );
    if (match) return enr.course;
  }
  return null;
}

// Format "3 credits · Mon / Wed 09:00"
function formatCourseSubtext(course: Course): string {
  const schedules = course.schedules || [];
  if (!schedules.length) {
    return `${course.credits} credits · Schedule TBA`;
  }

  const days = Array.from(
    new Set(schedules.map((s) => dayNameMap[Number(s.day_of_week)] || ''))
  ).filter(Boolean);

  const firstTime = formatTime(schedules[0].start_time);
  return `${course.credits} credits · ${days.join(' / ')} ${firstTime}`;
}

async function fetchSchedule() {
  loading.value = true;
  try {
    const { data } = await api.get('/my-schedule');
    semesterName.value = data.semester_name || 'Semester 1';
    totalCredits.value = data.total_credits ?? 0;
    enrollments.value = data.enrollments || [];
  } catch (err: any) {
    showAlert('error', err.response?.data?.error || 'Failed to load schedule.');
  } finally {
    loading.value = false;
  }
}

async function dropCourse(enrollment: EnrollmentItem) {
  if (!confirm(`Are you sure you want to drop "${enrollment.course.title}"?`)) {
    return;
  }

  droppingId.value = enrollment.id;
  try {
    await api.delete(`/enrollments/${enrollment.id}`);
    showAlert('success', `Dropped ${enrollment.course.title}.`);
    await fetchSchedule();
  } catch (err: any) {
    showAlert('error', err.response?.data?.error || 'Unable to drop course.');
  } finally {
    droppingId.value = null;
  }
}

function handlePrintOrPdf() {
  window.print();
}

onMounted(fetchSchedule);
</script>

<template>
  <div class="schedule-page">
    <div class="container">
      <!-- Page Header -->
      <div class="page-header">
        <h1>My schedule</h1>
        <p>{{ semesterName }} · {{ totalCredits }} credits registered</p>
      </div>

      <!-- Alert Banner -->
      <div v-if="alert.message" :class="['alert', alert.type]">
        {{ alert.message }}
      </div>

      <div v-if="loading" class="card">Loading schedule...</div>

      <template v-else>
        <!-- Card 1: Weekly Timetable Matrix -->
        <div class="card timetable-card">
          <div class="table-scroll">
            <table class="timetable">
              <thead>
                <tr>
                  <th class="time-col">Time</th>
                  <th v-for="d in weekDays" :key="d.day">{{ d.label }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="timeSlots.length === 0">
                  <td colspan="6" class="empty-cell">
                    No scheduled classes for this semester yet.
                  </td>
                </tr>
                <tr v-for="time in timeSlots" :key="time">
                  <td class="time-cell">{{ time }}</td>
                  <td v-for="d in weekDays" :key="d.day" class="slot-cell">
                    <button
                      v-if="getCourseAtSlot(time, d.day)"
                      type="button"
                      class="course-pill"
                      @click="selectedCourse = getCourseAtSlot(time, d.day)"
                    >
                      {{ getCourseAtSlot(time, d.day)?.title }}
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Card 2: Registered Courses List -->
        <div class="card courses-card">
          <h2 class="card-title">Registered courses</h2>

          <div v-if="enrollments.length === 0" class="empty-text">
            You have not registered for any courses yet.
          </div>

          <div v-else class="course-list">
            <div
              v-for="item in enrollments"
              :key="item.id"
              class="course-row"
            >
              <div class="course-info">
                <div class="course-name">{{ item.course.title }}</div>
                <div class="course-meta">{{ formatCourseSubtext(item.course) }}</div>
              </div>

              <div class="course-actions no-print">
                <button
                  type="button"
                  class="btn-details"
                  @click="selectedCourse = item.course"
                >
                  Details
                </button>
                <button
                  type="button"
                  class="btn-drop"
                  :disabled="droppingId === item.id"
                  @click="dropCourse(item)"
                >
                  {{ droppingId === item.id ? 'Dropping...' : 'Drop' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Bottom Export Actions -->
          <div class="export-actions no-print">
            <button type="button" class="btn-primary" @click="handlePrintOrPdf">
              Download schedule (PDF)
            </button>
            <button type="button" class="btn-outline" @click="handlePrintOrPdf">
              Print
            </button>
          </div>
        </div>
      </template>

      <!-- Course Details Modal -->
      <div v-if="selectedCourse" class="modal-backdrop" @click.self="selectedCourse = null">
        <div class="modal-box">
          <div class="modal-header">
            <h3>{{ selectedCourse.code }} — {{ selectedCourse.title }}</h3>
            <button type="button" class="close-btn" @click="selectedCourse = null">×</button>
          </div>

          <div class="modal-body">
            <p><strong>Credits:</strong> {{ selectedCourse.credits }}</p>
            <p><strong>Instructor:</strong> {{ selectedCourse.instructor?.name || 'TBA' }}</p>
            <div class="modal-schedules">
              <strong>Sessions:</strong>
              <ul>
                <li v-for="s in selectedCourse.schedules" :key="s.id">
                  {{ dayNameMap[Number(s.day_of_week)] }} ·
                  {{ formatTime(s.start_time) }} – {{ formatTime(s.end_time) }}
                  <span v-if="s.classroom">
                    ({{ s.classroom.building }} - Room {{ s.classroom.room_number }})
                  </span>
                </li>
              </ul>
            </div>
            <p v-if="selectedCourse.description" class="course-desc">
              {{ selectedCourse.description }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.schedule-page {
  background-color: #f5f2eb;
  min-height: 100vh;
  padding: 2rem 1.5rem;
  color: #1c1917;
  font-family: system-ui, -apple-system, sans-serif;
}

.container {
  max-width: 1120px;
  margin: 0 auto;
}

.page-header h1 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  color: #1c1917;
}

.page-header p {
  font-size: 0.875rem;
  color: #78716c;
  margin: 0.35rem 0 1.5rem;
}

.alert {
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.alert.success {
  background-color: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.alert.error {
  background-color: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.card {
  background: #ffffff;
  border-radius: 1rem;
  padding: 1.5rem;
  border: 1px solid #e7e5e4;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
  margin-bottom: 1.5rem;
}

.card-title {
  font-size: 1.05rem;
  font-weight: 700;
  margin: 0 0 1rem;
  color: #1c1917;
}

/* Weekly Timetable Table */
.table-scroll {
  overflow-x: auto;
}

.timetable {
  width: 100%;
  border-collapse: collapse;
  border: 1px solid #e7e5e4;
  border-radius: 0.75rem;
  overflow: hidden;
  table-layout: fixed;
  min-width: 720px;
}

.timetable thead th {
  background-color: #f7f4ee;
  color: #292524;
  font-size: 0.8rem;
  font-weight: 700;
  padding: 0.85rem 0.5rem;
  text-align: center;
  border-bottom: 1px solid #e7e5e4;
}

.timetable thead th.time-col {
  width: 110px;
}

.timetable tbody td {
  border-bottom: 1px solid #f0ede6;
  padding: 0.95rem 0.5rem;
  text-align: center;
  vertical-align: middle;
}

.timetable tbody tr:last-child td {
  border-bottom: none;
}

.time-cell {
  background-color: #faf8f4;
  font-size: 0.82rem;
  font-weight: 700;
  color: #292524;
}

.course-pill {
  background-color: #d7f2dc;
  color: #14532d;
  border: none;
  border-radius: 0.45rem;
  padding: 0.55rem 0.85rem;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  display: inline-block;
  max-width: 100%;
  transition: background-color 0.15s;
}

.course-pill:hover {
  background-color: #bbf7d0;
}

.empty-cell {
  padding: 2rem;
  color: #78716c;
  font-size: 0.875rem;
}

/* Registered Courses List */
.course-list {
  display: flex;
  flex-direction: column;
}

.course-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.05rem 0;
  border-bottom: 1px solid #e7e5e4;
}

.course-name {
  font-size: 0.92rem;
  font-weight: 700;
  color: #1c1917;
}

.course-meta {
  font-size: 0.78rem;
  color: #78716c;
  margin-top: 0.25rem;
}

.course-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-details {
  background: #ffffff;
  border: 1px solid #d6d3d1;
  border-radius: 0.45rem;
  padding: 0.5rem 0.9rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: #1c1917;
  cursor: pointer;
}

.btn-details:hover {
  background-color: #fafaf9;
}

.btn-drop {
  background: #ffffff;
  border: 1px solid #e5a9a9;
  border-radius: 0.45rem;
  padding: 0.5rem 0.9rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: #b91c1c;
  cursor: pointer;
}

.btn-drop:hover:not(:disabled) {
  background-color: #fef2f2;
}

.btn-drop:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Export Footer Buttons */
.export-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-top: 1.25rem;
}

.btn-primary {
  background-color: #9e2a22;
  color: #ffffff;
  border: none;
  border-radius: 0.5rem;
  padding: 0.75rem 1.2rem;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary:hover {
  background-color: #822019;
}

.btn-outline {
  background-color: #ffffff;
  color: #1c1917;
  border: 1px solid #d6d3d1;
  border-radius: 0.5rem;
  padding: 0.75rem 1.1rem;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-outline:hover {
  background-color: #fafaf9;
}

/* Details Modal */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 50;
}

.modal-box {
  background: #ffffff;
  border-radius: 0.85rem;
  max-width: 460px;
  width: 100%;
  padding: 1.5rem;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid #e7e5e4;
  padding-bottom: 0.75rem;
  margin-bottom: 1rem;
}

.modal-header h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.close-btn {
  background: none;
  border: none;
  font-size: 1.35rem;
  cursor: pointer;
  color: #78716c;
}

.modal-body {
  font-size: 0.875rem;
  color: #44403c;
  line-height: 1.5;
}

.modal-schedules ul {
  margin: 0.4rem 0 0.75rem;
  padding-left: 1.25rem;
}

@media print {
  .no-print {
    display: none !important;
  }
  .schedule-page {
    background: #ffffff;
    padding: 0;
  }
  .card {
    box-shadow: none;
    border: 1px solid #d6d3d1;
  }
}
</style>