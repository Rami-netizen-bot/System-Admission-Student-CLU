<script setup lang="ts">
import { ref, reactive, computed, onMounted } from "vue";
import api from "../../services/api";
import { useAppLang } from "../../i18n";

const { t } = useAppLang();

type TabKey = "instructors" | "classrooms" | "schedules";
const activeTab = ref<TabKey>("schedules");

const departments = ref<any[]>([]);
const courses = ref<any[]>([]);
const instructors = ref<any[]>([]);
const classrooms = ref<any[]>([]);
const schedules = ref<any[]>([]);

const search = ref("");
const filterDay = ref<number | string>("");
const filterRoom = ref("");

const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref("");
const isError = ref(false);

const editingInstructorId = ref<number | null>(null);
const editingClassroomId = ref<number | null>(null);
const editingScheduleId = ref<number | null>(null);

const instructorForm = reactive({
  department_id: "" as number | string,
  name: "",
  phone: "",
});

const classroomForm = reactive({
  building: "",
  room_number: "",
  capacity: 35,
});

const scheduleForm = reactive({
  course_id: "" as number | string,
  instructor_id: "" as number | string,
  classroom_id: "" as number | string,
  day_of_week: 1 as number,
  start_time: "08:00",
  end_time: "10:00",
});

const dayOptions = [
  { value: 1, labelKey: "schedules.days.mon" },
  { value: 2, labelKey: "schedules.days.tue" },
  { value: 3, labelKey: "schedules.days.wed" },
  { value: 4, labelKey: "schedules.days.thu" },
  { value: 5, labelKey: "schedules.days.fri" },
  { value: 6, labelKey: "schedules.days.sat" },
  { value: 7, labelKey: "schedules.days.sun" },
];

const dayNumToName: Record<number, string> = {
  1: "Monday",
  2: "Tuesday",
  3: "Wednesday",
  4: "Thursday",
  5: "Friday",
  6: "Saturday",
  7: "Sunday",
};

const dayNameToNum: Record<string, number> = {
  monday: 1,
  tuesday: 2,
  wednesday: 3,
  thursday: 4,
  friday: 5,
  saturday: 6,
  sunday: 7,
};

const toDayNumber = (day: unknown): number => {
  const num = Number(day);
  if (num >= 1 && num <= 7) return num;
  return dayNameToNum[String(day ?? "").toLowerCase()] || 1;
};

const normalizeDay = (day: unknown): string => {
  return dayNumToName[toDayNumber(day)] || "Monday";
};

const formatTimeInput = (timeStr?: string) => {
  if (!timeStr) return "";
  return timeStr.slice(0, 5);
};

const formatTime12h = (timeStr?: string) => {
  if (!timeStr) return "";
  const [hStr, mStr = "00"] = timeStr.slice(0, 5).split(":");
  const h = Number(hStr);
  if (Number.isNaN(h)) return timeStr.slice(0, 5);
  const period = h >= 12 ? "PM" : "AM";
  const h12 = h % 12 || 12;
  return `${String(h12).padStart(2, "0")}:${mStr} ${period}`;
};

const extractValidationMessage = (err: any, fallback: string): string => {
  const errors = err?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const messages = Object.values(errors).flat().filter(Boolean);
    if (messages.length) return String(messages[0]);
  }
  return (
    err?.response?.data?.error ||
    err?.response?.data?.message ||
    fallback
  );
};

const loadAll = async () => {
  try {
    const [deptRes, courseRes, instRes, roomRes, schedRes] = await Promise.all([
      api.get("/departments"),
      api.get("/courses"),
      api.get("/instructors"),
      api.get("/classrooms"),
      api.get("/course-schedules"),
    ]);
    departments.value = deptRes.data?.data || deptRes.data || [];
    courses.value = courseRes.data?.data || courseRes.data || [];
    instructors.value = instRes.data?.data || instRes.data || [];
    classrooms.value = roomRes.data?.data || roomRes.data || [];
    schedules.value = schedRes.data?.data || schedRes.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.loadError")
    );
  }
};

const stats = computed(() => {
  const totalCapacity = classrooms.value.reduce(
    (sum, r) => sum + Number(r.capacity ?? 0),
    0
  );
  return {
    instructors: instructors.value.length,
    classrooms: classrooms.value.length,
    schedules: schedules.value.length,
    totalCapacity,
  };
});

const filteredInstructors = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return instructors.value;
  return instructors.value.filter(
    (i) =>
      (i.name || "").toLowerCase().includes(q) ||
      (i.phone || "").toLowerCase().includes(q) ||
      (i.department?.name || "").toLowerCase().includes(q)
  );
});

const filteredClassrooms = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return classrooms.value;
  return classrooms.value.filter(
    (r) =>
      (r.building || "").toLowerCase().includes(q) ||
      (r.room_number || "").toLowerCase().includes(q)
  );
});

const filteredSchedules = computed(() => {
  const q = search.value.trim().toLowerCase();
  return schedules.value.filter((s) => {
    const courseText =
      `${s.course?.code || ""} ${s.course?.title || ""} ${s.subject_name || ""}`.toLowerCase();
    const instText = (s.instructor?.name || "").toLowerCase();
    const matchText = !q || courseText.includes(q) || instText.includes(q);
    const matchDay =
      !filterDay.value || toDayNumber(s.day_of_week) === Number(filterDay.value);
    const matchRoom =
      !filterRoom.value ||
      String(s.classroom_id || s.classroom?.id || "") ===
        String(filterRoom.value);
    return matchText && matchDay && matchRoom;
  });
});

const switchTab = (tab: TabKey) => {
  activeTab.value = tab;
  search.value = "";
  filterDay.value = "";
  filterRoom.value = "";
  feedback.value = "";
  isError.value = false;
};

// --- Instructors CRUD ---
const resetInstructorForm = () => {
  editingInstructorId.value = null;
  instructorForm.department_id = "";
  instructorForm.name = "";
  instructorForm.phone = "";
};

const startEditInstructor = (inst: any) => {
  editingInstructorId.value = inst.id;
  instructorForm.department_id = inst.department_id || "";
  instructorForm.name = inst.name || "";
  instructorForm.phone = inst.phone || "";
  feedback.value = t("schedules.messages.editing", { name: inst.name });
  isError.value = false;
};

const submitInstructor = async () => {
  if (!instructorForm.name.trim() || !instructorForm.department_id) {
    isError.value = true;
    feedback.value = t("schedules.messages.validationRequired");
    return;
  }
  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const payload = {
    department_id: Number(instructorForm.department_id),
    name: instructorForm.name.trim(),
    phone: instructorForm.phone.trim() || null,
  };

  try {
    if (editingInstructorId.value) {
      await api.put(`/instructors/${editingInstructorId.value}`, payload);
      feedback.value = t("schedules.messages.updated");
    } else {
      await api.post("/instructors", payload);
      feedback.value = t("schedules.messages.created");
    }
    resetInstructorForm();
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.saveError")
    );
  } finally {
    saving.value = false;
  }
};

const deleteInstructor = async (inst: any) => {
  if (!confirm(t("schedules.messages.confirmDelete", { name: inst.name })))
    return;
  busyId.value = inst.id;
  try {
    await api.delete(`/instructors/${inst.id}`);
    if (editingInstructorId.value === inst.id) resetInstructorForm();
    feedback.value = t("schedules.messages.deleted");
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.deleteError")
    );
  } finally {
    busyId.value = null;
  }
};

// --- Classrooms CRUD ---
const resetClassroomForm = () => {
  editingClassroomId.value = null;
  classroomForm.building = "";
  classroomForm.room_number = "";
  classroomForm.capacity = 35;
};

const startEditClassroom = (room: any) => {
  editingClassroomId.value = room.id;
  classroomForm.building = room.building || "";
  classroomForm.room_number = room.room_number || "";
  classroomForm.capacity = Number(room.capacity || 35);
  feedback.value = t("schedules.messages.editing", { name: room.room_number });
  isError.value = false;
};

const submitClassroom = async () => {
  if (!classroomForm.building.trim() || !classroomForm.room_number.trim()) {
    isError.value = true;
    feedback.value = t("schedules.messages.validationRequired");
    return;
  }
  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const payload = {
    building: classroomForm.building.trim(),
    room_number: classroomForm.room_number.trim(),
    capacity: Math.max(1, Number(classroomForm.capacity) || 35),
  };

  try {
    if (editingClassroomId.value) {
      await api.put(`/classrooms/${editingClassroomId.value}`, payload);
      feedback.value = t("schedules.messages.updated");
    } else {
      await api.post("/classrooms", payload);
      feedback.value = t("schedules.messages.created");
    }
    resetClassroomForm();
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.saveError")
    );
  } finally {
    saving.value = false;
  }
};

const deleteClassroom = async (room: any) => {
  if (
    !confirm(t("schedules.messages.confirmDelete", { name: room.room_number }))
  )
    return;
  busyId.value = room.id;
  try {
    await api.delete(`/classrooms/${room.id}`);
    if (editingClassroomId.value === room.id) resetClassroomForm();
    feedback.value = t("schedules.messages.deleted");
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.deleteError")
    );
  } finally {
    busyId.value = null;
  }
};

// --- Schedules CRUD ---
const resetScheduleForm = () => {
  editingScheduleId.value = null;
  scheduleForm.course_id = "";
  scheduleForm.instructor_id = "";
  scheduleForm.classroom_id = "";
  scheduleForm.day_of_week = 1;
  scheduleForm.start_time = "08:00";
  scheduleForm.end_time = "10:00";
};

const startEditSchedule = (s: any) => {
  editingScheduleId.value = s.id;
  scheduleForm.course_id = s.course_id || "";
  scheduleForm.instructor_id = s.instructor_id || "";
  scheduleForm.classroom_id = s.classroom_id || "";
  scheduleForm.day_of_week = toDayNumber(s.day_of_week);
  scheduleForm.start_time = formatTimeInput(s.start_time) || "08:00";
  scheduleForm.end_time = formatTimeInput(s.end_time) || "10:00";
  feedback.value = t("schedules.messages.editing", {
    name: s.course?.code || s.subject_name || `#${s.id}`,
  });
  isError.value = false;
};

const submitSchedule = async () => {
  if (!scheduleForm.course_id || !scheduleForm.classroom_id) {
    isError.value = true;
    feedback.value = t("schedules.messages.validationRequired");
    return;
  }
  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const selectedCourse = courses.value.find(
    (c) => Number(c.id) === Number(scheduleForm.course_id)
  );

  const payload = {
    course_id: Number(scheduleForm.course_id),
    subject_name: selectedCourse?.title || undefined,
    instructor_id: scheduleForm.instructor_id
      ? Number(scheduleForm.instructor_id)
      : null,
    classroom_id: Number(scheduleForm.classroom_id),
    day_of_week: toDayNumber(scheduleForm.day_of_week),
    start_time: formatTimeInput(scheduleForm.start_time),
    end_time: formatTimeInput(scheduleForm.end_time),
  };

  try {
    if (editingScheduleId.value) {
      await api.put(`/course-schedules/${editingScheduleId.value}`, payload);
      feedback.value = t("schedules.messages.updated");
    } else {
      await api.post("/course-schedules", payload);
      feedback.value = t("schedules.messages.created");
    }
    resetScheduleForm();
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.saveError")
    );
  } finally {
    saving.value = false;
  }
};

const deleteSchedule = async (s: any) => {
  const label = s.course?.code || s.subject_name || `#${s.id}`;
  if (!confirm(t("schedules.messages.confirmDelete", { name: label }))) return;
  busyId.value = s.id;
  try {
    await api.delete(`/course-schedules/${s.id}`);
    if (editingScheduleId.value === s.id) resetScheduleForm();
    feedback.value = t("schedules.messages.deleted");
    await loadAll();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractValidationMessage(
      err,
      t("schedules.messages.deleteError")
    );
  } finally {
    busyId.value = null;
  }
};

onMounted(loadAll);
</script>

<template>
  <div class="schedules-admin">
    <!-- Hero Header -->
    <header class="hero-header">
      <div class="hero-copy">
        <span class="hero-kicker">
          <svg
            width="13"
            height="13"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          {{ $t("schedules.eyebrow") }}
        </span>
        <h1>{{ $t("schedules.title") }}</h1>
        <p>{{ $t("schedules.subtitle") }}</p>
      </div>
    </header>

    <!-- KPI Summary Strip -->
    <section class="stats-strip">
      <div class="stat-tile">
        <span class="stat-label">{{ $t("schedules.stats.instructors") }}</span>
        <strong class="stat-value">{{ stats.instructors }}</strong>
        <span class="stat-foot">{{
          $t("schedules.stats.instructorsFoot")
        }}</span>
      </div>
      <div class="stat-tile accent-green">
        <span class="stat-label">{{ $t("schedules.stats.classrooms") }}</span>
        <strong class="stat-value">{{ stats.classrooms }}</strong>
        <span class="stat-foot">{{
          $t("schedules.stats.classroomsFoot")
        }}</span>
      </div>
      <div class="stat-tile accent-gold">
        <span class="stat-label">{{ $t("schedules.stats.classes") }}</span>
        <strong class="stat-value">{{ stats.schedules }}</strong>
        <span class="stat-foot">{{ $t("schedules.stats.classesFoot") }}</span>
      </div>
      <div class="stat-tile accent-maroon">
        <span class="stat-label">{{ $t("schedules.stats.capacity") }}</span>
        <strong class="stat-value">{{ stats.totalCapacity }}</strong>
        <span class="stat-foot">{{ $t("schedules.stats.capacityFoot") }}</span>
      </div>
    </section>

    <!-- Feedback Banner -->
    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="workspace-grid">
      <!-- LEFT COLUMN: 3-Tab Pill Switcher + Active Table Card -->
      <div class="left-column">
        <div class="tab-bar" role="tablist">
          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'instructors' }"
            @click="switchTab('instructors')"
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
              aria-hidden="true"
            >
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <span>{{ $t("schedules.tabs.instructors") }}</span>
          </button>

          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'classrooms' }"
            @click="switchTab('classrooms')"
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
              aria-hidden="true"
            >
              <path d="M3 21h18" />
              <path d="M5 21V7l8-4v18" />
              <path d="M19 21V11l-6-4" />
              <path d="M9 9v.01" />
              <path d="M9 12v.01" />
              <path d="M9 15v.01" />
            </svg>
            <span>{{ $t("schedules.tabs.classrooms") }}</span>
          </button>

          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'schedules' }"
            @click="switchTab('schedules')"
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
              aria-hidden="true"
            >
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
              <line x1="16" y1="2" x2="16" y2="6" />
              <line x1="8" y1="2" x2="8" y2="6" />
              <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <span>{{ $t("schedules.tabs.schedules") }}</span>
          </button>
        </div>

        <!-- TAB 1: Instructors Table -->
        <section
          v-if="activeTab === 'instructors'"
          class="panel-card list-card"
        >
          <div class="card-head">
            <div>
              <h2>{{ $t("schedules.instructors.title") }}</h2>
              <p class="card-sub">{{ $t("schedules.instructors.subtitle") }}</p>
            </div>
            <span class="count-badge">
              {{
                $t("schedules.instructors.count", {
                  count: filteredInstructors.length,
                })
              }}
            </span>
          </div>

          <div class="search-box">
            <svg
              class="search-ic"
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="11" cy="11" r="7" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="search"
              type="text"
              :placeholder="$t('schedules.instructors.searchPlaceholder')"
            />
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{{ $t("schedules.instructors.name") }}</th>
                  <th>{{ $t("schedules.instructors.department") }}</th>
                  <th>{{ $t("schedules.instructors.phone") }}</th>
                  <th>{{ $t("schedules.table.action") }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="inst in filteredInstructors" :key="inst.id">
                  <td>
                    <strong class="primary-txt">{{ inst.name }}</strong>
                  </td>
                  <td>
                    <span class="room-pill">{{
                      inst.department?.name || "—"
                    }}</span>
                  </td>
                  <td>{{ inst.phone || "—" }}</td>
                  <td class="actions-cell">
                    <button
                      type="button"
                      class="btn-sm edit"
                      @click="startEditInstructor(inst)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <path
                          d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                        />
                        <path
                          d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.edit") }}</span>
                    </button>
                    <button
                      type="button"
                      class="btn-sm delete"
                      :disabled="busyId === inst.id"
                      @click="deleteInstructor(inst)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <polyline points="3 6 5 6 21 6" />
                        <path
                          d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.delete") }}</span>
                    </button>
                  </td>
                </tr>
                <tr v-if="!filteredInstructors.length">
                  <td colspan="4" class="empty-row">
                    {{ $t("schedules.instructors.empty") }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- TAB 2: Classrooms Table -->
        <section
          v-else-if="activeTab === 'classrooms'"
          class="panel-card list-card"
        >
          <div class="card-head">
            <div>
              <h2>{{ $t("schedules.classrooms.title") }}</h2>
              <p class="card-sub">{{ $t("schedules.classrooms.subtitle") }}</p>
            </div>
            <span class="count-badge">
              {{
                $t("schedules.classrooms.count", {
                  count: filteredClassrooms.length,
                })
              }}
            </span>
          </div>

          <div class="search-box">
            <svg
              class="search-ic"
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="11" cy="11" r="7" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="search"
              type="text"
              :placeholder="$t('schedules.classrooms.searchPlaceholder')"
            />
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{{ $t("schedules.classrooms.building") }}</th>
                  <th>{{ $t("schedules.classrooms.roomNumber") }}</th>
                  <th>{{ $t("schedules.classrooms.capacity") }}</th>
                  <th>{{ $t("schedules.table.action") }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="room in filteredClassrooms" :key="room.id">
                  <td>
                    <strong class="primary-txt">{{ room.building }}</strong>
                  </td>
                  <td>
                    <span class="room-pill">{{ room.room_number }}</span>
                  </td>
                  <td>{{ room.capacity }}</td>
                  <td class="actions-cell">
                    <button
                      type="button"
                      class="btn-sm edit"
                      @click="startEditClassroom(room)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <path
                          d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                        />
                        <path
                          d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.edit") }}</span>
                    </button>
                    <button
                      type="button"
                      class="btn-sm delete"
                      :disabled="busyId === room.id"
                      @click="deleteClassroom(room)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <polyline points="3 6 5 6 21 6" />
                        <path
                          d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.delete") }}</span>
                    </button>
                  </td>
                </tr>
                <tr v-if="!filteredClassrooms.length">
                  <td colspan="4" class="empty-row">
                    {{ $t("schedules.classrooms.empty") }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- TAB 3: Course Schedules Table -->
        <section v-else class="panel-card list-card">
          <div class="card-head">
            <div>
              <h2>{{ $t("schedules.timetable.title") }}</h2>
              <p class="card-sub">{{ $t("schedules.timetable.subtitle") }}</p>
            </div>
            <span class="count-badge">
              {{
                $t("schedules.timetable.count", {
                  count: filteredSchedules.length,
                })
              }}
            </span>
          </div>

          <div class="filters-row">
            <div class="search-box no-mb">
              <svg
                class="search-ic"
                width="16"
                height="16"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <circle cx="11" cy="11" r="7" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
              </svg>
              <input
                v-model="search"
                type="text"
                :placeholder="$t('schedules.timetable.searchPlaceholder')"
              />
            </div>

            <select v-model="filterDay">
              <option value="">{{ $t("schedules.timetable.allDays") }}</option>
              <option v-for="d in dayOptions" :key="d.value" :value="d.value">
                {{ $t(d.labelKey) }}
              </option>
            </select>

            <select v-model="filterRoom">
              <option value="">{{ $t("schedules.timetable.allRooms") }}</option>
              <option v-for="r in classrooms" :key="r.id" :value="r.id">
                {{ r.room_number }}
              </option>
            </select>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{{ $t("schedules.table.course") }}</th>
                  <th>{{ $t("schedules.table.instructor") }}</th>
                  <th>{{ $t("schedules.table.room") }}</th>
                  <th>{{ $t("schedules.table.dayTime") }}</th>
                  <th>{{ $t("schedules.table.action") }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in filteredSchedules" :key="s.id">
                  <td>
                    <div class="course-cell">
                      <span v-if="s.course?.code" class="code-chip">{{
                        s.course.code
                      }}</span>
                      <strong class="primary-txt">
                        {{ s.course?.title || s.subject_name || "—" }}
                      </strong>
                    </div>
                  </td>
                  <td>{{ s.instructor?.name || "—" }}</td>
                  <td>
                    <span class="room-pill">{{
                      s.classroom?.room_number || "—"
                    }}</span>
                  </td>
                  <td>
                    <span class="time-pill">
                      {{ normalizeDay(s.day_of_week).slice(0, 3) }} ·
                      {{ formatTime12h(s.start_time) }} -
                      {{ formatTime12h(s.end_time) }}
                    </span>
                  </td>
                  <td class="actions-cell">
                    <button
                      type="button"
                      class="btn-sm edit"
                      @click="startEditSchedule(s)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <path
                          d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                        />
                        <path
                          d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.edit") }}</span>
                    </button>
                    <button
                      type="button"
                      class="btn-sm delete"
                      :disabled="busyId === s.id"
                      @click="deleteSchedule(s)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <polyline points="3 6 5 6 21 6" />
                        <path
                          d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                        />
                      </svg>
                      <span>{{ $t("schedules.actions.delete") }}</span>
                    </button>
                  </td>
                </tr>
                <tr v-if="!filteredSchedules.length">
                  <td colspan="5" class="empty-row">
                    {{ $t("schedules.timetable.empty") }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <!-- RIGHT COLUMN: Active Add / Edit Form Card (aligned flush with tab-bar) -->
      <aside v-if="activeTab === 'instructors'" class="panel-card form-card">
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{
              editingInstructorId ? "✎" : "+"
            }}</span>
            <div>
              <h2>
                {{
                  editingInstructorId
                    ? $t("schedules.instructors.editTitle")
                    : $t("schedules.instructors.addTitle")
                }}
              </h2>
              <p>{{ $t("schedules.instructors.formSub") }}</p>
            </div>
          </div>
          <button
            v-if="editingInstructorId"
            type="button"
            class="cancel-link"
            @click="resetInstructorForm"
          >
            {{ $t("schedules.actions.cancel") }}
          </button>
        </div>

        <form @submit.prevent="submitInstructor" class="side-form">
          <div class="field">
            <label>{{ $t("schedules.instructors.department") }}</label>
            <select v-model="instructorForm.department_id" required>
              <option value="" disabled>
                {{ $t("schedules.instructors.selectDept") }}
              </option>
              <option v-for="d in departments" :key="d.id" :value="d.id">
                {{ d.name }}
              </option>
            </select>
          </div>
          <div class="field">
            <label>{{ $t("schedules.instructors.name") }}</label>
            <input
              v-model="instructorForm.name"
              type="text"
              :placeholder="$t('schedules.instructors.namePlaceholder')"
              required
            />
          </div>
          <div class="field">
            <label>{{ $t("schedules.instructors.phone") }}</label>
            <input
              v-model="instructorForm.phone"
              type="text"
              :placeholder="$t('schedules.instructors.phonePlaceholder')"
            />
          </div>
          <button type="submit" class="btn-submit" :disabled="saving">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <span>{{
              saving
                ? $t("schedules.actions.saving")
                : $t("schedules.instructors.saveBtn")
            }}</span>
          </button>
        </form>
      </aside>

      <aside
        v-else-if="activeTab === 'classrooms'"
        class="panel-card form-card"
      >
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{
              editingClassroomId ? "✎" : "+"
            }}</span>
            <div>
              <h2>
                {{
                  editingClassroomId
                    ? $t("schedules.classrooms.editTitle")
                    : $t("schedules.classrooms.addTitle")
                }}
              </h2>
              <p>{{ $t("schedules.classrooms.formSub") }}</p>
            </div>
          </div>
          <button
            v-if="editingClassroomId"
            type="button"
            class="cancel-link"
            @click="resetClassroomForm"
          >
            {{ $t("schedules.actions.cancel") }}
          </button>
        </div>

        <form @submit.prevent="submitClassroom" class="side-form">
          <div class="field">
            <label>{{ $t("schedules.classrooms.building") }}</label>
            <input
              v-model="classroomForm.building"
              type="text"
              :placeholder="$t('schedules.classrooms.buildingPlaceholder')"
              required
            />
          </div>
          <div class="field">
            <label>{{ $t("schedules.classrooms.roomNumber") }}</label>
            <input
              v-model="classroomForm.room_number"
              type="text"
              :placeholder="$t('schedules.classrooms.roomPlaceholder')"
              required
            />
          </div>
          <div class="field">
            <label>{{ $t("schedules.classrooms.capacity") }}</label>
            <input
              v-model.number="classroomForm.capacity"
              type="number"
              min="1"
              max="300"
              required
            />
          </div>
          <button type="submit" class="btn-submit" :disabled="saving">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <span>{{
              saving
                ? $t("schedules.actions.saving")
                : $t("schedules.classrooms.saveBtn")
            }}</span>
          </button>
        </form>
      </aside>

      <aside v-else class="panel-card form-card">
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{
              editingScheduleId ? "✎" : "+"
            }}</span>
            <div>
              <h2>
                {{
                  editingScheduleId
                    ? $t("schedules.timetable.editTitle")
                    : $t("schedules.timetable.addTitle")
                }}
              </h2>
              <p>{{ $t("schedules.timetable.formSub") }}</p>
            </div>
          </div>
          <button
            v-if="editingScheduleId"
            type="button"
            class="cancel-link"
            @click="resetScheduleForm"
          >
            {{ $t("schedules.actions.cancel") }}
          </button>
        </div>

        <form @submit.prevent="submitSchedule" class="side-form">
          <div class="field">
            <label>{{ $t("schedules.table.course") }}</label>
            <select v-model="scheduleForm.course_id" required>
              <option value="" disabled>
                {{ $t("schedules.timetable.selectCourse") }}
              </option>
              <option v-for="c in courses" :key="c.id" :value="c.id">
                {{ c.code }} — {{ c.title }}
              </option>
            </select>
          </div>

          <div class="field">
            <label>{{ $t("schedules.table.instructor") }}</label>
            <select v-model="scheduleForm.instructor_id">
              <option value="">
                {{ $t("schedules.timetable.selectInstructor") }}
              </option>
              <option v-for="i in instructors" :key="i.id" :value="i.id">
                {{ i.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label>{{ $t("schedules.table.room") }}</label>
            <select v-model="scheduleForm.classroom_id" required>
              <option value="" disabled>
                {{ $t("schedules.timetable.selectRoom") }}
              </option>
              <option v-for="r in classrooms" :key="r.id" :value="r.id">
                {{ r.building }} · {{ r.room_number }}
              </option>
            </select>
          </div>

          <div class="field">
            <label>{{ $t("schedules.timetable.dayOfWeek") }}</label>
            <select v-model="scheduleForm.day_of_week" required>
              <option v-for="d in dayOptions" :key="d.value" :value="d.value">
                {{ $t(d.labelKey) }}
              </option>
            </select>
          </div>

          <div class="grid-2">
            <div class="field">
              <label>{{ $t("schedules.timetable.startTime") }}</label>
              <input v-model="scheduleForm.start_time" type="time" required />
            </div>
            <div class="field">
              <label>{{ $t("schedules.timetable.endTime") }}</label>
              <input v-model="scheduleForm.end_time" type="time" required />
            </div>
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <span>{{
              saving
                ? $t("schedules.actions.saving")
                : $t("schedules.timetable.saveBtn")
            }}</span>
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.schedules-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.hero-kicker {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #9e6b24;
  background: #fbf3df;
  padding: 5px 11px;
  border-radius: 999px;
  margin-bottom: 6px;
}

.hero-copy h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}

.hero-copy p {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

/* KPI Strip */
.stats-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.stat-tile {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-top: 3px solid #cbbcb4;
  border-radius: 14px;
  padding: 15px 17px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}

.stat-tile.accent-green {
  border-top-color: #16a34a;
}
.stat-tile.accent-gold {
  border-top-color: #d97706;
}
.stat-tile.accent-maroon {
  border-top-color: #7b1e22;
}

.stat-label {
  font-size: 11px;
  font-weight: 700;
  color: #7c6a63;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.stat-value {
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
}
.stat-foot {
  font-size: 12px;
  color: #94847d;
}

/* Alert */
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
}

/* Workspace */
.workspace-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 20px;
  align-items: start;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}

/* Pill Tab Bar */
.tab-bar {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 14px;
  padding: 6px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}

.tab-pill {
  height: 42px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: #5c4b45;
  font-size: 13.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.tab-pill:hover {
  background: #f7f3ef;
}

.tab-pill.active {
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  box-shadow: 0 4px 10px rgba(107, 29, 29, 0.22);
}

.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(43, 26, 23, 0.04);
}

.list-card {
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

.count-badge {
  background: #fbf3df;
  border: 1px solid #edd9b0;
  color: #9e6b24;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
}

/* Filters */
.filters-row {
  display: grid;
  grid-template-columns: 1.7fr 0.9fr 0.9fr;
  gap: 10px;
  margin-bottom: 16px;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
  margin-bottom: 16px;
}
.search-box.no-mb {
  margin-bottom: 0;
}
.search-ic {
  position: absolute;
  left: 13px;
  color: #9a8a82;
  pointer-events: none;
}

.search-box input,
.filters-row select {
  width: 100%;
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.search-box input {
  padding-left: 38px;
}

.search-box input:focus,
.filters-row select:focus {
  border-color: #7b1e22;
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
  font-size: 13.5px;
}

thead th {
  background: #f2c47d;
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

.course-cell {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.code-chip {
  font-weight: 800;
  font-size: 12px;
  color: #8b2619;
  background: #fbeee9;
  padding: 4px 9px;
  border-radius: 7px;
}

.primary-txt {
  font-weight: 700;
  color: #1f1a17;
}

.room-pill {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  color: #4a3a36;
  background: #f5f1ee;
  padding: 4px 10px;
  border-radius: 999px;
}

.time-pill {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  color: #9e6b24;
  background: #fbf3df;
  padding: 4px 10px;
  border-radius: 8px;
  white-space: nowrap;
}

.actions-cell {
  white-space: nowrap;
}

.btn-sm {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #ffffff;
  border: 1px solid #d2c6bf;
  border-radius: 8px;
  padding: 6px 11px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  margin-right: 6px;
  transition: all 0.14s ease;
}
.btn-sm:last-child {
  margin-right: 0;
}
.btn-sm.edit {
  color: #2b1a17;
}
.btn-sm.edit:hover {
  background: #f5f0ec;
}
.btn-sm.delete {
  color: #b91c1c;
  border-color: #fca5a5;
}
.btn-sm.delete:hover {
  background: #fef2f2;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.empty-row {
  text-align: center;
  padding: 30px 14px;
  color: #82726b;
}

/* Right Form Card */
.form-card {
  overflow: hidden;
  position: sticky;
  top: 86px;
}

.form-banner {
  background: linear-gradient(135deg, #963424 0%, #6b1d1d 100%);
  color: #ffffff;
  padding: 16px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.form-banner-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.form-badge-ic {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  font-size: 18px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.form-banner h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
}
.form-banner p {
  margin: 2px 0 0;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.82);
}

.cancel-link {
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  padding: 5px 11px;
  border-radius: 8px;
  cursor: pointer;
}

.side-form {
  padding: 20px;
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
  font-size: 12.5px;
  font-weight: 700;
  color: #4a3a36;
}

.field input,
.field select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}

.field input:focus,
.field select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.btn-submit {
  margin-top: 6px;
  height: 44px;
  width: 100%;
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(107, 29, 29, 0.22);
}

.btn-submit:hover:not(:disabled) {
  opacity: 0.92;
}

.btn-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

@media (max-width: 1100px) {
  .stats-strip {
    grid-template-columns: repeat(2, 1fr);
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
  .form-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .stats-strip,
  .tab-bar,
  .filters-row,
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>