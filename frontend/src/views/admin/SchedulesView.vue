<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import api from '../../services/api';

const schedules = ref<any[]>([]);
const courses = ref<any[]>([]);
const classrooms = ref<any[]>([]);
const semesters = ref<any[]>([]);
const programs = ref<any[]>([]);
const instructors = ref<any[]>([]);
const students = ref<any[]>([]);

const selectedSemester = ref<number | string>('');
const selectedProgram = ref<number | string>('');
const viewBy = ref<'group' | 'room' | 'instructor'>('group');
const selectedSubFilter = ref<string>('all');

const published = ref(false);
const publishing = ref(false);
const saving = ref(false);
const deleting = ref(false);
const feedback = ref('');
const isError = ref(false);

const showModal = ref(false);
const editingId = ref<number | null>(null);
const form = reactive({
  course_id: '' as number | string,
  classroom_id: '' as number | string,
  day_of_week: 1,
  start_time: '08:30',
  end_time: '10:00',
  group_name: 'Year 1, Group A',
});

const days = [
  { id: 1, label: 'Mon' },
  { id: 2, label: 'Tue' },
  { id: 3, label: 'Wed' },
  { id: 4, label: 'Thu' },
  { id: 5, label: 'Fri' },
];

const loadAll = async () => {
  try {
    const [schedRes, courseRes, roomRes, semRes, progRes, instRes, studRes] =
      await Promise.all([
        api.get('/course-schedules'),
        api.get('/courses'),
        api.get('/classrooms'),
        api.get('/semesters'),
        api.get('/programs?all=1'),
        api.get('/instructors'),
        api.get('/students').catch(() => ({ data: { data: [] } })),
      ]);

    schedules.value = schedRes.data.data || [];
    courses.value = courseRes.data.data || [];
    classrooms.value = roomRes.data.data || [];
    semesters.value = semRes.data.data || [];
    programs.value = progRes.data.data || [];
    instructors.value = instRes.data.data || [];
    students.value = studRes.data.data || [];

    const currentSem =
      semesters.value.find((s) => s.is_current) || semesters.value[0];
    if (currentSem && !selectedSemester.value) {
      selectedSemester.value = currentSem.id;
    }
    if (programs.value.length && !selectedProgram.value) {
      selectedProgram.value = programs.value[0].id;
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load timetable data.';
  }
};

const formatTime = (t?: string) => (t ? String(t).slice(0, 5) : '08:30');

const toMinutes = (t?: string) => {
  const [h = 0, m = 0] = formatTime(t).split(':').map(Number);
  return h * 60 + m;
};

const enrichedSchedules = computed(() =>
  schedules.value.map((s) => {
    const course =
      courses.value.find((c) => Number(c.id) === Number(s.course_id)) ||
      s.course ||
      {};
    const classroom =
      classrooms.value.find((r) => Number(r.id) === Number(s.classroom_id)) ||
      s.classroom ||
      {};
    const instructor =
      instructors.value.find(
        (i) => Number(i.id) === Number(course.instructor_id)
      ) ||
      course.instructor ||
      {};

    return {
      ...s,
      start_short: formatTime(s.start_time),
      end_short: formatTime(s.end_time),
      course_code: course.code || 'COURSE',
      course_title: course.title || '',
      semester_id: course.semester_id,
      department_id: course.department_id,
      instructor_id: course.instructor_id,
      instructor_name: instructor.name || 'TBA',
      room_number: classroom.room_number || 'TBA',
      building: classroom.building || '',
      group_label: s.group_name || 'Year 1, Group A',
    };
  })
);

const activeProgram = computed(() =>
  programs.value.find((p) => Number(p.id) === Number(selectedProgram.value))
);

const subFilterOptions = computed(() => {
  if (viewBy.value === 'room') {
    return classrooms.value.map((r) => ({
      value: String(r.id),
      label: `Room ${r.room_number} (${r.building})`,
    }));
  }
  if (viewBy.value === 'instructor') {
    return instructors.value.map((i) => ({
      value: String(i.id),
      label: i.name,
    }));
  }
  const customGroups = [
    ...new Set(enrichedSchedules.value.map((s) => s.group_label)),
  ];
  const base = customGroups.length
    ? customGroups
    : ['Year 1, Group A', 'Year 1, Group B', 'Year 2, Group A'];
  return base.map((g) => ({ value: g, label: g }));
});

const visibleSchedules = computed(() =>
  enrichedSchedules.value.filter((s) => {
    if (
      selectedSemester.value &&
      s.semester_id &&
      Number(s.semester_id) !== Number(selectedSemester.value)
    ) {
      return false;
    }
    if (
      activeProgram.value?.department_id &&
      s.department_id &&
      Number(s.department_id) !== Number(activeProgram.value.department_id)
    ) {
      return false;
    }
    if (selectedSubFilter.value !== 'all') {
      if (viewBy.value === 'room') {
        return String(s.classroom_id) === selectedSubFilter.value;
      }
      if (viewBy.value === 'instructor') {
        return String(s.instructor_id) === selectedSubFilter.value;
      }
      return s.group_label === selectedSubFilter.value;
    }
    return true;
  })
);

const timeSlots = computed(() => {
  const defaults = ['08:30', '09:00', '13:00', '15:00'];
  const dynamic = visibleSchedules.value.map((s) => s.start_short);
  return [...new Set([...defaults, ...dynamic])].sort();
});

const sessionsAt = (time: string, dayId: number) =>
  visibleSchedules.value.filter(
    (s) => s.start_short === time && Number(s.day_of_week) === dayId
  );

const dayName = (dayId: number) =>
  days.find((d) => d.id === Number(dayId))?.label || `Day ${dayId}`;

const conflicts = computed(() => {
  const list: Array<{
    id: string;
    first: any;
    second: any;
    message: string;
  }> = [];

  const items = visibleSchedules.value;
  for (let i = 0; i < items.length; i++) {
    for (let j = i + 1; j < items.length; j++) {
      const a = items[i];
      const b = items[j];
      const sameRoom = Number(a.classroom_id) === Number(b.classroom_id);
      const sameDay = Number(a.day_of_week) === Number(b.day_of_week);
      const overlaps =
        toMinutes(a.start_short) < toMinutes(b.end_short) &&
        toMinutes(a.end_short) > toMinutes(b.start_short);

      if (sameRoom && sameDay && overlaps) {
        list.push({
          id: `${a.id}-${b.id}`,
          first: a,
          second: b,
          message: `Room ${a.room_number} is booked twice on ${dayName(a.day_of_week)} ${a.start_short} (${a.course_code} and ${b.course_code}).`,
        });
      }
    }
  }
  return list;
});

const groupStudentCount = computed(() => {
  if (!activeProgram.value?.department_id) return students.value.length;
  const matching = students.value.filter(
    (st) =>
      (st.department_name || '').toLowerCase() ===
      (activeProgram.value?.department?.name || '').toLowerCase()
  );
  return matching.length || students.value.length;
});

const timetableHeading = computed(() => {
  const progLabel = activeProgram.value?.name || 'All Programs';
  const subLabel =
    selectedSubFilter.value === 'all'
      ? 'All groups'
      : subFilterOptions.value.find((o) => o.value === selectedSubFilter.value)
          ?.label || selectedSubFilter.value;
  return `Weekly timetable, ${progLabel} — ${subLabel}`;
});

// ---- Modal Actions (Edit / Fix Conflict) ----
const openEditModal = (session: any) => {
  editingId.value = session.id;
  form.course_id = session.course_id;
  form.classroom_id = session.classroom_id;
  form.day_of_week = Number(session.day_of_week);
  form.start_time = session.start_short;
  form.end_time = session.end_short;
  form.group_name = session.group_label;
  showModal.value = true;
};

const saveSchedule = async () => {
  if (!editingId.value) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    course_id: Number(form.course_id),
    classroom_id: Number(form.classroom_id),
    day_of_week: Number(form.day_of_week),
    start_time: form.start_time,
    end_time: form.end_time,
    group_name: form.group_name.trim() || null,
  };

  try {
    await api.put(`/course-schedules/${editingId.value}`, payload);
    feedback.value = 'Schedule session updated.';
    published.value = false;
    showModal.value = false;
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.error ||
      err.response?.data?.message ||
      'Could not save schedule session.';
  } finally {
    saving.value = false;
  }
};

const deleteSchedule = async () => {
  if (!editingId.value || !confirm('Remove this session from the timetable?')) {
    return;
  }
  deleting.value = true;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/course-schedules/${editingId.value}`);
    showModal.value = false;
    published.value = false;
    feedback.value = 'Session removed.';
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to delete schedule session.';
  } finally {
    deleting.value = false;
  }
};

const publishToStudents = async () => {
  if (conflicts.value.length) {
    isError.value = true;
    feedback.value = 'Resolve room conflicts before publishing to students.';
    return;
  }

  publishing.value = true;
  feedback.value = '';
  isError.value = false;

  const semName =
    semesters.value.find((s) => Number(s.id) === Number(selectedSemester.value))
      ?.name || 'the upcoming semester';

  try {
    await api.post('/announcements', {
      audience: 'active',
      message: `The weekly class timetable for ${semName} (${activeProgram.value?.name || 'All Programs'}) has been published. Check your Schedule tab to view rooms and times.`,
    });
    published.value = true;
    feedback.value = 'Timetable published and active students notified.';
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to publish timetable.';
  } finally {
    publishing.value = false;
  }
};

const exportPdf = () => {
  window.print();
};

onMounted(loadAll);
</script>

<template>
  <div class="schedules-admin">
    <!-- Top Header -->
    <div class="page-head">
      <div>
        <h1>Schedules</h1>
        <p>Build the weekly timetable students will see.</p>
      </div>
      <div class="head-actions">
        <button type="button" class="btn-outline" @click="exportPdf">
          Export PDF
        </button>
        <router-link to="/admin/schedules/create" class="btn-rust">
          Add schedule
        </router-link>
      </div>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- 4 Pastel Filter Cards -->
    <div class="filter-cards">
      <div class="filter-chip tan">
        <label for="sched-sem">Semester</label>
        <select id="sched-sem" v-model="selectedSemester">
          <option value="">All semesters</option>
          <option v-for="s in semesters" :key="s.id" :value="s.id">
            {{ s.name }}
          </option>
        </select>
      </div>

      <div class="filter-chip green">
        <label for="sched-prog">Program</label>
        <select id="sched-prog" v-model="selectedProgram">
          <option value="">All programs</option>
          <option v-for="p in programs" :key="p.id" :value="p.id">
            {{ p.name }}
          </option>
        </select>
      </div>

      <div class="filter-chip purple">
        <label for="sched-view">View by</label>
        <select
          id="sched-view"
          v-model="viewBy"
          @change="selectedSubFilter = 'all'"
        >
          <option value="group">Class group</option>
          <option value="room">Classroom</option>
          <option value="instructor">Instructor</option>
        </select>
      </div>

      <div class="filter-chip pink">
        <label for="sched-group">
          {{
            viewBy === 'room'
              ? 'Room'
              : viewBy === 'instructor'
                ? 'Instructor'
                : 'Group'
          }}
        </label>
        <select id="sched-group" v-model="selectedSubFilter">
          <option value="all">All</option>
          <option
            v-for="opt in subFilterOptions"
            :key="opt.value"
            :value="opt.value"
          >
            {{ opt.label }}
          </option>
        </select>
      </div>
    </div>

    <!-- Main Workspace: Timetable Grid + Right Sidebar -->
    <div class="workspace-grid">
      <!-- Left: Weekly Timetable -->
      <section class="panel-card">
        <h2>{{ timetableHeading }}</h2>

        <div class="timetable-wrap">
          <table class="timetable">
            <thead>
              <tr>
                <th class="time-col">Time</th>
                <th v-for="d in days" :key="d.id">{{ d.label }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="slot in timeSlots" :key="slot">
                <td class="time-col">{{ slot }}</td>
                <td v-for="d in days" :key="d.id" class="slot-cell">
                  <div
                    v-for="session in sessionsAt(slot, d.id)"
                    :key="session.id"
                    class="session-block"
                    :class="{
                      amber:
                        d.id === 5 ||
                        conflicts.some(
                          (c) =>
                            c.first.id === session.id ||
                            c.second.id === session.id
                        ),
                    }"
                    @click="openEditModal(session)"
                  >
                    <strong>{{ session.course_code }}</strong>
                    <span>Room {{ session.room_number }}</span>
                    <span>{{ session.instructor_name }}</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right: Conflicts + Summary -->
      <aside class="right-stack">
        <!-- Conflicts Card -->
        <section class="panel-card">
          <h2>Conflicts</h2>

          <template v-if="conflicts.length">
            <p class="conflict-count">
              {{ conflicts.length }}
              {{ conflicts.length === 1 ? 'conflict' : 'conflicts' }}
            </p>
            <p class="conflict-desc">{{ conflicts[0].message }}</p>
            <button
              type="button"
              class="btn-conflict"
              @click="openEditModal(conflicts[0].second)"
            >
              Fix conflict
            </button>
          </template>

          <p v-else class="clean-note">
            No classroom or time overlaps detected.
          </p>
        </section>

        <!-- Summary Card -->
        <section class="panel-card">
          <h2>Summary</h2>

          <div class="summary-row">
            <span>Sessions</span>
            <strong>{{ visibleSchedules.length }}</strong>
          </div>
          <div class="summary-row">
            <span>Students in group</span>
            <strong>{{ groupStudentCount }}</strong>
          </div>
          <div class="summary-row">
            <span>Published</span>
            <span class="pill" :class="published ? 'green' : 'gold'">
              {{ published ? 'Published' : 'Draft' }}
            </span>
          </div>

          <button
            type="button"
            class="btn-publish"
            :disabled="publishing"
            @click="publishToStudents"
          >
            {{ publishing ? 'Publishing...' : 'Publish to students' }}
          </button>
          <p class="publish-hint">Students are notified when you publish.</p>
        </section>
      </aside>
    </div>

    <!-- Modal: Edit / Resolve Conflict for Existing Session -->
    <div
      v-if="showModal"
      class="modal-backdrop"
      @click.self="showModal = false"
    >
      <div class="modal-card">
        <div class="modal-head">
          <h3>Edit schedule</h3>
          <button type="button" class="close-btn" @click="showModal = false">
            ✕
          </button>
        </div>

        <form @submit.prevent="saveSchedule" class="modal-form">
          <div class="field">
            <label for="sched-course">Course</label>
            <select id="sched-course" v-model="form.course_id" required>
              <option value="" disabled>Select course</option>
              <option v-for="c in courses" :key="c.id" :value="c.id">
                {{ c.code }} — {{ c.title }}
              </option>
            </select>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="sched-room">Classroom</label>
              <select id="sched-room" v-model="form.classroom_id" required>
                <option value="" disabled>Select room</option>
                <option v-for="r in classrooms" :key="r.id" :value="r.id">
                  {{ r.room_number }} ({{ r.building }})
                </option>
              </select>
            </div>

            <div class="field">
              <label for="sched-day">Day</label>
              <select id="sched-day" v-model.number="form.day_of_week" required>
                <option v-for="d in days" :key="d.id" :value="d.id">
                  {{ d.label }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="sched-start">Start time</label>
              <input
                id="sched-start"
                v-model="form.start_time"
                type="time"
                required
              />
            </div>

            <div class="field">
              <label for="sched-end">End time</label>
              <input
                id="sched-end"
                v-model="form.end_time"
                type="time"
                required
              />
            </div>
          </div>

          <div class="field">
            <label for="sched-grp">Class group</label>
            <input
              id="sched-grp"
              v-model="form.group_name"
              type="text"
              placeholder="e.g. BBA Year 1, Group A"
            />
          </div>

          <div class="modal-actions">
            <button
              type="button"
              class="btn-sm red"
              :disabled="deleting"
              @click="deleteSchedule"
            >
              {{ deleting ? 'Deleting...' : 'Delete' }}
            </button>
            <div class="spacer"></div>
            <button
              type="button"
              class="btn-sm gray"
              @click="showModal = false"
            >
              Cancel
            </button>
            <button type="submit" class="btn-rust" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save schedule' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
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
.head-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}
.btn-outline {
  background: #ffffff;
  color: #2b1a17;
  border: 1px solid #ccbfb8;
  border-radius: 10px;
  padding: 10px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.btn-rust {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  padding: 10px 18px;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}
.btn-rust:hover:not(:disabled) {
  background: #7a2414;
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
.filter-cards {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 18px;
}
.filter-chip {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.filter-chip label {
  font-size: 12.5px;
  font-weight: 700;
  color: #2b1a17;
}
.filter-chip select {
  height: 44px;
  padding: 0 12px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  outline: none;
  cursor: pointer;
}
.filter-chip.tan select {
  background: #e9c9a2;
  border: 1px solid #cfad82;
  color: #5c3a14;
}
.filter-chip.green select {
  background: #d3efb9;
  border: 1px solid #b5d696;
  color: #2e5917;
}
.filter-chip.purple select {
  background: #d8c2f3;
  border: 1px solid #bca2df;
  color: #46236b;
}
.filter-chip.pink select {
  background: #f5c3c2;
  border: 1px solid #dfa3a2;
  color: #6b2220;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 2.25fr 1fr;
  gap: 20px;
  align-items: start;
}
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
.timetable-wrap {
  border: 1px solid #eee5df;
  border-radius: 10px;
  overflow-x: auto;
}
.timetable {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  min-width: 640px;
}
.timetable thead th {
  background: #faf7f5;
  color: #2b1a17;
  font-size: 13px;
  font-weight: 700;
  text-align: left;
  padding: 12px;
  border-bottom: 1px solid #eee5df;
}
.timetable td {
  padding: 12px;
  border-bottom: 1px solid #eee5df;
  vertical-align: top;
  height: 88px;
}
.timetable tbody tr:last-child td {
  border-bottom: none;
}
.time-col {
  width: 68px;
  font-size: 13px;
  color: #6e5e59;
  font-weight: 600;
}
.session-block {
  background: #dff0f5;
  border-left: 3.5px solid #9e3321;
  border-radius: 8px;
  padding: 8px 10px;
  margin-bottom: 6px;
  cursor: pointer;
  transition: transform 0.1s;
}
.session-block:hover {
  transform: translateY(-1px);
}
.session-block.amber {
  background: #f9eed2;
}
.session-block strong {
  display: block;
  font-size: 12.5px;
  font-weight: 700;
  color: #2b1a17;
}
.session-block span {
  display: block;
  font-size: 11.5px;
  color: #5c504b;
  line-height: 1.35;
}
.conflict-count {
  margin: 0 0 8px;
  font-size: 14px;
  font-weight: 700;
  color: #b2261f;
}
.conflict-desc {
  margin: 0 0 14px;
  font-size: 13px;
  color: #6e5e59;
  line-height: 1.45;
}
.btn-conflict {
  background: #f6b2b0;
  color: #7c1c18;
  border: 1px solid #e28d8b;
  border-radius: 10px;
  padding: 10px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.clean-note {
  margin: 0;
  font-size: 13px;
  color: #6e5e59;
}
.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 0;
  border-bottom: 1px solid #eee5df;
  font-size: 13.5px;
  color: #5c504b;
}
.summary-row:last-of-type {
  border-bottom: none;
  margin-bottom: 14px;
}
.summary-row strong {
  color: #2b1a17;
  font-size: 14px;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 12px;
  font-size: 12px;
  font-weight: 600;
}
.pill.gold {
  color: #6b5200;
  border-color: #8a6b00;
}
.pill.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.btn-publish {
  width: 100%;
  height: 46px;
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}
.btn-publish:hover:not(:disabled) {
  background: #7a2414;
}
.publish-hint {
  margin: 10px 0 0;
  text-align: center;
  font-size: 12px;
  color: #6e5e59;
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
  width: 460px;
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
}
.field input,
.field select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 14px;
}
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.modal-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
}
.spacer {
  flex: 1;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 8px 14px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
@media (max-width: 1024px) {
  .filter-cards,
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>