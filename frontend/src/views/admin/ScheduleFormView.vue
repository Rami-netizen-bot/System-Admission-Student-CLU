<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../services/api';

const router = useRouter();

const courses = ref<any[]>([]);
const instructors = ref<any[]>([]);
const classrooms = ref<any[]>([]);
const semesters = ref<any[]>([]);
const schedules = ref<any[]>([]);
const students = ref<any[]>([]);

const saving = ref(false);
const feedback = ref('');
const isError = ref(false);

const weekDays = [
  { id: 1, label: 'Mon' },
  { id: 2, label: 'Tue' },
  { id: 3, label: 'Wed' },
  { id: 4, label: 'Thu' },
  { id: 5, label: 'Fri' },
  { id: 6, label: 'Sat' },
];

const form = reactive({
  course_id: '' as number | string,
  instructor_id: '' as number | string,
  classroom_id: '' as number | string,
  semester_id: '' as number | string,
  days: [1, 3] as number[],
  start_time: '09:00',
  end_time: '10:30',
  first_class_date: '',
  last_class_date: '',
  assign_mode: 'group' as 'group' | 'selected' | 'program',
  group_name: 'BBA Year 1, Group A',
  student_search: '',
  extra_students: [] as any[],
  save_anyway: false,
  email_students: true,
});

const loadData = async () => {
  try {
    const [courseRes, instRes, roomRes, semRes, schedRes, studRes] =
      await Promise.all([
        api.get('/courses'),
        api.get('/instructors'),
        api.get('/classrooms'),
        api.get('/semesters'),
        api.get('/course-schedules'),
        api.get('/students').catch(() => ({ data: { data: [] } })),
      ]);

    courses.value = courseRes.data.data || [];
    instructors.value = instRes.data.data || [];
    classrooms.value = roomRes.data.data || [];
    semesters.value = semRes.data.data || [];
    schedules.value = schedRes.data.data || [];
    students.value = studRes.data.data || [];

    if (courses.value.length && !form.course_id) {
      form.course_id = courses.value[0].id;
    }
    if (classrooms.value.length && !form.classroom_id) {
      form.classroom_id = classrooms.value[0].id;
    }
    const currentSem =
      semesters.value.find((s) => s.is_current) || semesters.value[0];
    if (currentSem && !form.semester_id) {
      form.semester_id = currentSem.id;
      form.first_class_date = currentSem.start_date?.slice(0, 10) || '';
      form.last_class_date = currentSem.end_date?.slice(0, 10) || '';
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load scheduling data.';
  }
};

const selectedCourse = computed(() =>
  courses.value.find((c) => Number(c.id) === Number(form.course_id))
);
const selectedClassroom = computed(() =>
  classrooms.value.find((r) => Number(r.id) === Number(form.classroom_id))
);
const selectedInstructor = computed(() =>
  instructors.value.find((i) => Number(i.id) === Number(form.instructor_id))
);

watch(
  () => form.course_id,
  () => {
    if (selectedCourse.value?.instructor_id) {
      form.instructor_id = selectedCourse.value.instructor_id;
    }
    if (selectedCourse.value?.semester_id) {
      form.semester_id = selectedCourse.value.semester_id;
    }
  }
);

const toggleDay = (dayId: number) => {
  const idx = form.days.indexOf(dayId);
  if (idx >= 0) {
    if (form.days.length > 1) form.days.splice(idx, 1);
  } else {
    form.days.push(dayId);
    form.days.sort((a, b) => a - b);
  }
};

const matchingStudents = computed(() => {
  const q = form.student_search.trim().toLowerCase();
  if (!q) return [];
  return students.value
    .filter(
      (s) =>
        !form.extra_students.some((ex) => ex.id === s.id) &&
        ((s.full_name || '').toLowerCase().includes(q) ||
          (s.student_no || '').toLowerCase().includes(q))
    )
    .slice(0, 6);
});

const addStudent = (student: any) => {
  if (!form.extra_students.some((s) => s.id === student.id)) {
    form.extra_students.push(student);
  }
  form.student_search = '';
};

const removeStudent = (id: number) => {
  form.extra_students = form.extra_students.filter((s) => s.id !== id);
};

const groupOptions = computed(() => {
  const depts = [
    ...new Set(students.value.map((s) => s.department_name).filter(Boolean)),
  ];
  return depts.length
    ? depts.map((d) => `${d} Year 1, Group A`)
    : ['BBA Year 1, Group A', 'BSCS Year 1, Group A', 'Engineering Year 1, Group A'];
});

const assignedStudents = computed(() => {
  if (form.assign_mode === 'selected') {
    return form.extra_students;
  }
  if (form.assign_mode === 'program' && selectedCourse.value?.department?.name) {
    const deptName = selectedCourse.value.department.name.toLowerCase();
    const matched = students.value.filter(
      (s) => (s.department_name || '').toLowerCase() === deptName
    );
    return matched.length ? matched : students.value;
  }
  const map = new Map<number, any>();
  students.value.forEach((s) => map.set(s.id, s));
  form.extra_students.forEach((s) => map.set(s.id, s));
  return Array.from(map.values());
});

// ---- Live Conflict Checks ----
const toMinutes = (t?: string) => {
  const [h = 0, m = 0] = String(t || '00:00')
    .slice(0, 5)
    .split(':')
    .map(Number);
  return h * 60 + m;
};

const overlapsSelectedSlot = (s: any) =>
  form.days.includes(Number(s.day_of_week)) &&
  toMinutes(s.start_time) < toMinutes(form.end_time) &&
  toMinutes(s.end_time) > toMinutes(form.start_time);

const classroomFree = computed(
  () =>
    !schedules.value.some(
      (s) =>
        Number(s.classroom_id) === Number(form.classroom_id) &&
        overlapsSelectedSlot(s)
    )
);

const instructorFree = computed(() => {
  if (!form.instructor_id) return true;
  return !schedules.value.some((s) => {
    const course =
      courses.value.find((c) => Number(c.id) === Number(s.course_id)) ||
      s.course;
    return (
      Number(course?.instructor_id) === Number(form.instructor_id) &&
      overlapsSelectedSlot(s)
    );
  });
});

const roomCapacity = computed(() =>
  Number(selectedClassroom.value?.capacity || 40)
);

const headcount = computed(() => assignedStudents.value.length);

const capacityOk = computed(() => headcount.value <= roomCapacity.value);

const dayNamesText = computed(() =>
  form.days
    .map((id) => weekDays.find((d) => d.id === id)?.label)
    .filter(Boolean)
    .join(' / ')
);

const saveSchedule = async (addAnother = false) => {
  if (!form.course_id || !form.classroom_id || !form.days.length) return;
  if ((!classroomFree.value || !instructorFree.value) && !form.save_anyway) {
    isError.value = true;
    feedback.value =
      'Resolve the classroom/instructor conflict or check "Save anyway and notify them".';
    return;
  }

  saving.value = true;
  feedback.value = '';
  isError.value = false;

  try {
    await api.post('/course-schedules', {
      course_id: Number(form.course_id),
      classroom_id: Number(form.classroom_id),
      days: form.days,
      start_time: form.start_time,
      end_time: form.end_time,
      group_name:
        form.assign_mode === 'group' ? form.group_name : 'Selected students',
      force: form.save_anyway,
    });

    if (form.email_students) {
      await api
        .post('/announcements', {
          audience: 'active',
          message: `New class scheduled: ${selectedCourse.value?.code || ''} (${dayNamesText.value} ${form.start_time}–${form.end_time}, Room ${selectedClassroom.value?.room_number || ''}).`,
        })
        .catch(() => null);
    }

    if (addAnother) {
      feedback.value = 'Schedule saved. Ready to add another session.';
      form.extra_students = [];
      await loadData();
    } else {
      router.push('/admin/schedules');
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.error ||
      err.response?.data?.message ||
      'Could not save schedule.';
  } finally {
    saving.value = false;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="add-schedule-admin">
    <router-link to="/admin/schedules" class="back-link">
      Back to schedules
    </router-link>

    <div class="page-header">
      <h1>Add schedule</h1>
      <p>Choose the class time, then who attends.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Column: Class Session + Assign to Students -->
      <div class="left-stack">
        <!-- Card 1: Class session -->
        <section class="panel-card">
          <h2>Class session</h2>

          <div class="grid-2">
            <div class="field">
              <label for="sess-course">Course</label>
              <select id="sess-course" v-model="form.course_id" required>
                <option value="" disabled>Select course</option>
                <option v-for="c in courses" :key="c.id" :value="c.id">
                  {{ c.code }} · {{ c.title }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="sess-inst">Instructor</label>
              <select id="sess-inst" v-model="form.instructor_id">
                <option value="">TBA / Unassigned</option>
                <option v-for="i in instructors" :key="i.id" :value="i.id">
                  {{ i.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid-2 mt-14">
            <div class="field">
              <label for="sess-room">Classroom</label>
              <select id="sess-room" v-model="form.classroom_id" required>
                <option value="" disabled>Select classroom</option>
                <option v-for="r in classrooms" :key="r.id" :value="r.id">
                  Room {{ r.room_number }}, capacity {{ r.capacity }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="sess-sem">Semester</label>
              <select id="sess-sem" v-model="form.semester_id">
                <option v-for="s in semesters" :key="s.id" :value="s.id">
                  {{ s.name }}
                </option>
              </select>
            </div>
          </div>

          <!-- Days checkboxes -->
          <div class="field mt-14">
            <label>Days</label>
            <div class="days-row">
              <button
                v-for="d in weekDays"
                :key="d.id"
                type="button"
                class="day-pill"
                :class="{ active: form.days.includes(d.id) }"
                @click="toggleDay(d.id)"
              >
                <span class="box">{{
                  form.days.includes(d.id) ? '✓' : ''
                }}</span>
                {{ d.label }}
              </button>
            </div>
          </div>

          <div class="grid-2 mt-14">
            <div class="field">
              <label for="sess-start">Start time</label>
              <input
                id="sess-start"
                v-model="form.start_time"
                type="time"
                required
              />
            </div>

            <div class="field">
              <label for="sess-end">End time</label>
              <input
                id="sess-end"
                v-model="form.end_time"
                type="time"
                required
              />
            </div>
          </div>

          <div class="grid-2 mt-14">
            <div class="field">
              <label for="sess-first">First class date</label>
              <input
                id="sess-first"
                v-model="form.first_class_date"
                type="date"
              />
            </div>

            <div class="field">
              <label for="sess-last">Last class date</label>
              <input
                id="sess-last"
                v-model="form.last_class_date"
                type="date"
              />
            </div>
          </div>
        </section>

        <!-- Card 2: Assign to students -->
        <section class="panel-card">
          <h2>Assign to students</h2>

          <div class="mode-row">
            <button
              type="button"
              class="mode-pill"
              :class="{ active: form.assign_mode === 'group' }"
              @click="form.assign_mode = 'group'"
            >
              <span class="box">{{
                form.assign_mode === 'group' ? '✓' : ''
              }}</span>
              Class group
            </button>

            <button
              type="button"
              class="mode-pill"
              :class="{ active: form.assign_mode === 'selected' }"
              @click="form.assign_mode = 'selected'"
            >
              <span class="box">{{
                form.assign_mode === 'selected' ? '✓' : ''
              }}</span>
              Selected students
            </button>

            <button
              type="button"
              class="mode-pill"
              :class="{ active: form.assign_mode === 'program' }"
              @click="form.assign_mode = 'program'"
            >
              <span class="box">{{
                form.assign_mode === 'program' ? '✓' : ''
              }}</span>
              All in program
            </button>
          </div>

          <div v-if="form.assign_mode === 'group'" class="field mt-14">
            <label for="assign-group">Class group</label>
            <select id="assign-group" v-model="form.group_name">
              <option v-for="g in groupOptions" :key="g" :value="g">
                {{ g }}, {{ students.length }} students
              </option>
            </select>
          </div>

          <div class="field mt-14 search-wrap">
            <label for="assign-search">Add individual students</label>
            <input
              id="assign-search"
              v-model="form.student_search"
              type="text"
              placeholder="Search name or student ID"
            />
            <div v-if="matchingStudents.length" class="search-dropdown">
              <button
                v-for="st in matchingStudents"
                :key="st.id"
                type="button"
                class="search-item"
                @click="addStudent(st)"
              >
                <span>{{ st.full_name }}</span>
                <small>{{ st.student_no }}</small>
              </button>
            </div>
          </div>

          <div v-if="form.extra_students.length" class="chips-list">
            <div
              v-for="st in form.extra_students"
              :key="st.id"
              class="student-chip"
            >
              <span>{{ st.full_name }}, {{ st.student_no }}</span>
              <button
                type="button"
                class="btn-remove"
                @click="removeStudent(st.id)"
              >
                Remove
              </button>
            </div>
          </div>
        </section>

        <!-- Bottom Action Buttons -->
        <div class="bottom-actions">
          <button
            type="button"
            class="btn-rust"
            :disabled="saving"
            @click="saveSchedule(false)"
          >
            {{ saving ? 'Saving...' : 'Save schedule' }}
          </button>
          <button
            type="button"
            class="btn-outline"
            :disabled="saving"
            @click="saveSchedule(true)"
          >
            Save and add another
          </button>
          <router-link to="/admin/schedules" class="btn-outline">
            Cancel
          </router-link>
        </div>
      </div>

      <!-- Right Column: Conflict Check + Preview -->
      <aside class="right-stack">
        <!-- Card 1: Conflict check -->
        <section class="panel-card">
          <h2>Conflict check</h2>

          <div class="check-row">
            <span>Classroom free</span>
            <strong :class="classroomFree ? 'ok' : 'bad'">
              {{ classroomFree ? 'Yes' : 'No' }}
            </strong>
          </div>

          <div class="check-row">
            <span>Instructor free</span>
            <strong :class="instructorFree ? 'ok' : 'bad'">
              {{ instructorFree ? 'Yes' : 'No' }}
            </strong>
          </div>

          <div class="check-row">
            <span>Room capacity</span>
            <strong :class="capacityOk ? 'ok' : 'bad'">
              {{ headcount }} of {{ roomCapacity }}
            </strong>
          </div>

          <div class="check-row">
            <span>Student clashes</span>
            <strong :class="classroomFree ? 'ok' : 'bad'">
              {{ classroomFree ? '0 students' : 'Overlap detected' }}
            </strong>
          </div>

          <p v-if="!classroomFree" class="clash-note">
            Room {{ selectedClassroom?.room_number }} already has a class during
            {{ dayNamesText }} {{ form.start_time }}.
          </p>

          <label class="checkbox-line mt-14">
            <input v-model="form.save_anyway" type="checkbox" />
            <span>Save anyway and notify them</span>
          </label>
        </section>

        <!-- Card 2: Preview -->
        <section class="panel-card">
          <h2>Preview</h2>

          <div class="preview-box">
            <strong>
              {{ selectedCourse?.code || 'COURSE' }} · {{ dayNamesText || 'Mon' }}
            </strong>
            <span>{{ form.start_time }}–{{ form.end_time }}</span>
            <span>
              Room {{ selectedClassroom?.room_number || 'TBA' }},
              {{ selectedInstructor?.name || 'TBA' }}
            </span>
          </div>

          <label class="checkbox-line mt-14">
            <input v-model="form.email_students" type="checkbox" />
            <span>Email students when saved</span>
          </label>
        </section>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.back-link {
  display: inline-block;
  margin-bottom: 10px;
  font-size: 13.5px;
  font-weight: 600;
  color: #9e3321;
  text-decoration: underline;
}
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
.left-stack,
.right-stack {
  display: flex;
  flex-direction: column;
  gap: 18px;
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
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
.mt-14 {
  margin-top: 14px;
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
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.field input:focus,
.field select:focus {
  border-color: #9e3321;
  background: #ffffff;
}
.days-row,
.mode-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.day-pill,
.mode-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  padding: 0 14px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  color: #2b1a17;
  cursor: pointer;
}
.day-pill.active,
.mode-pill.active {
  background: #f6e4de;
  border-color: #9e3321;
  color: #7a2414;
}
.box {
  width: 16px;
  height: 16px;
  border: 1px solid #ccbfb8;
  border-radius: 4px;
  background: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  color: #9e3321;
}
.search-wrap {
  position: relative;
}
.search-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  margin-top: 4px;
  z-index: 20;
  overflow: hidden;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}
.search-item {
  width: 100%;
  display: flex;
  justify-content: space-between;
  padding: 10px 12px;
  background: #ffffff;
  border: none;
  border-bottom: 1px solid #eee5df;
  font-size: 13px;
  cursor: pointer;
}
.search-item:hover {
  background: #faf7f5;
}
.chips-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
}
.student-chip {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: #5c504b;
}
.btn-remove {
  background: #f5a6a4;
  color: #7c1c18;
  border: 1px solid #e28d8b;
  border-radius: 8px;
  padding: 5px 12px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}
.bottom-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.btn-rust {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  padding: 11px 20px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}
.btn-rust:hover:not(:disabled) {
  background: #7a2414;
}
.btn-rust:disabled,
.btn-outline:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-outline {
  background: #ffffff;
  color: #2b1a17;
  border: 1px solid #ccbfb8;
  border-radius: 10px;
  padding: 10px 18px;
  font-size: 13.5px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}
.check-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 11px 0;
  border-bottom: 1px solid #eee5df;
  font-size: 13.5px;
  color: #5c504b;
}
.check-row strong.ok {
  color: #1f8a4d;
}
.check-row strong.bad {
  color: #b2261f;
}
.clash-note {
  margin: 10px 0 0;
  font-size: 12.5px;
  color: #6e5e59;
  line-height: 1.45;
}
.checkbox-line {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #4a3a36;
  cursor: pointer;
}
.checkbox-line input {
  width: 16px;
  height: 16px;
  accent-color: #9e3321;
}
.preview-box {
  background: #dff0f5;
  border-left: 3.5px solid #9e3321;
  border-radius: 8px;
  padding: 12px 14px;
}
.preview-box strong {
  display: block;
  font-size: 13.5px;
  color: #2b1a17;
}
.preview-box span {
  display: block;
  font-size: 12.5px;
  color: #5c504b;
  margin-top: 2px;
}
@media (max-width: 1024px) {
  .workspace-grid,
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>