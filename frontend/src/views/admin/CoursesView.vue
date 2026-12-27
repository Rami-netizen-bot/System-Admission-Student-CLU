<script setup lang="ts">
import { ref, reactive, computed, onMounted } from "vue";
import api from "../../services/api";
import { useAppLang } from "../../i18n";
import CourseCard, {
  type CourseItem,
} from "../../components/Ui/CourseCard.vue";

const { lang, t } = useAppLang();

const courses = ref<any[]>([]);
const programs = ref<any[]>([]);
const semesters = ref<any[]>([]);

const search = ref("");
const selectedProgram = ref("");
const selectedStatus = ref("");

const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref("");
const isError = ref(false);

const programTranslations: Record<string, string> = {
  "Computer Science": "វិទ្យាសាស្ត្រកុំព្យូទ័រ",
  "Information Technology": "ព័ត៌មានវិទ្យា",
  "Business Administration": "គ្រប់គ្រងពាណិជ្ជកម្ម",
  "Accounting & Finance": "គណនេយ្យ និងហិរញ្ញវត្ថុ",
  "English Literature": "អក្សរសាស្ត្រអង់គ្លេស",
  "Law & Public Administration": "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ",
};

const programLabel = (name?: string) => {
  if (!name) return "—";
  return lang.value === "KM" ? programTranslations[name] || name : name;
};

const form = reactive({
  code: "",
  title: "",
  program_id: "" as number | string,
  semester_id: "" as number | string,
  credits: 3,
  capacity: 35,
});

const clampCredits = () => {
  if (form.credits > 18) form.credits = 18;
  if (form.credits < 1 || Number.isNaN(form.credits)) form.credits = 1;
};

const clampStudents = () => {
  if (form.capacity > 35) form.capacity = 35;
  if (form.capacity < 1 || Number.isNaN(form.capacity)) form.capacity = 1;
};

const previewCourse = computed<CourseItem>(() => {
  const prog = programs.value.find(
    (p: any) => String(p.id) === String(form.program_id),
  );
  const editingCourse = editingId.value
    ? courses.value.find((c: any) => c.id === editingId.value)
    : null;

  return {
    id: editingId.value || 0,
    code: form.code.trim().toUpperCase() || "NEW101",
    title: form.title.trim() || t("courses.preview.defaultTitle"),
    department: prog
      ? programLabel(prog.name)
      : t("courses.preview.defaultDepartment"),
    instructor:
      editingCourse?.instructor?.name || t("courses.preview.defaultInstructor"),
    credits: Number(form.credits) || 3,
    enrolled: Number(editingCourse?.enrolled_count ?? 0),
    capacity: Math.min(35, Number(form.capacity) || 35),
    schedule: t("courses.preview.defaultSchedule"),
    room: t("courses.preview.defaultRoom"),
    status: editingCourse?.status || "open",
    description:
      editingCourse?.description || t("courses.preview.defaultDescription"),
    fromApi: true,
  };
});

const loadData = async () => {
  try {
    const [courseRes, progRes, semRes] = await Promise.all([
      api.get("/courses"),
      api.get("/programs"),
      api.get("/semesters"),
    ]);
    courses.value = courseRes.data.data || [];
    programs.value = progRes.data.data || [];
    semesters.value = semRes.data.data || [];

    if (!form.semester_id && semesters.value.length) {
      const current = semesters.value.find((s: any) => s.is_current);
      form.semester_id = current ? current.id : semesters.value[0].id;
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || t("courses.messages.loadError");
  }
};

const getStatusKey = (course: any): "open" | "full" | "closed" => {
  if (course.status === "closed") return "closed";
  const enrolled = Number(course.enrolled_count ?? 0);
  const cap = Number(course.capacity ?? 0);
  if (course.status === "full" || (cap > 0 && enrolled >= cap)) return "full";
  return "open";
};

const getStatusLabel = (course: any) =>
  t(`courses.status.${getStatusKey(course)}`);

const pillClass = (course: any) => {
  const status = getStatusKey(course);
  if (status === "open") return "green";
  if (status === "full") return "red";
  return "gray";
};

const seatPercent = (course: any) => {
  const enrolled = Number(course.enrolled_count ?? 0);
  const cap = Math.max(1, Number(course.capacity ?? 35));
  return Math.min(100, Math.round((enrolled / cap) * 100));
};

const stats = computed(() => {
  const total = courses.value.length;
  const open = courses.value.filter((c) => getStatusKey(c) === "open").length;
  const closedOrFull = total - open;
  const totalCapacity = courses.value.reduce(
    (sum, c) => sum + Number(c.capacity ?? 0),
    0,
  );
  return { total, open, closedOrFull, totalCapacity };
});

const filteredCourses = computed(() =>
  courses.value.filter((c) => {
    const q = search.value.trim().toLowerCase();
    const matchText =
      !q ||
      (c.code || "").toLowerCase().includes(q) ||
      (c.title || "").toLowerCase().includes(q);
    const matchProgram =
      !selectedProgram.value ||
      String(c.program_id || "") === String(selectedProgram.value);
    const matchStatus =
      !selectedStatus.value || getStatusKey(c) === selectedStatus.value;
    return matchText && matchProgram && matchStatus;
  }),
);

const resetForm = () => {
  editingId.value = null;
  form.code = "";
  form.title = "";
  form.program_id = "";
  form.credits = 3;
  form.capacity = 35;
};

const startEdit = (course: any) => {
  editingId.value = course.id;
  form.code = course.code;
  form.title = course.title;
  form.program_id = course.program_id || "";
  form.semester_id = course.semester_id;
  form.credits = Math.min(18, Number(course.credits || 3));
  form.capacity = Math.min(35, Number(course.capacity || 35));
  feedback.value = t("courses.messages.editing", { code: course.code });
  isError.value = false;
};

const submitCourse = async () => {
  clampCredits();
  clampStudents();

  if (
    !form.code.trim() ||
    !form.title.trim() ||
    !form.program_id ||
    !form.semester_id
  ) {
    isError.value = true;
    feedback.value = t("courses.messages.validationRequired");
    return;
  }

  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const selectedProgObj = programs.value.find(
    (p) => String(p.id) === String(form.program_id),
  );

  const payload = {
    code: form.code.trim().toUpperCase(),
    title: form.title.trim(),
    program_id: Number(form.program_id),
    department_id: selectedProgObj?.department_id || null,
    semester_id: Number(form.semester_id),
    credits: Number(form.credits),
    capacity: Number(form.capacity),
  };

  try {
    if (editingId.value) {
      await api.put(`/courses/${editingId.value}`, payload);
      feedback.value = t("courses.messages.savedChanges", {
        code: payload.code,
      });
    } else {
      await api.post("/courses", {
        ...payload,
        status: "open",
      });
      feedback.value = t("courses.messages.savedNew", { code: payload.code });
    }
    resetForm();
    await loadData();
  } catch (err: any) {
    isError.value = true;
    const errors = err.response?.data?.errors;
    const firstErr = errors ? Object.values(errors).flat()[0] : null;
    feedback.value =
      (firstErr as string) ||
      err.response?.data?.message ||
      err.response?.data?.error ||
      t("courses.messages.saveError");
  } finally {
    saving.value = false;
  }
};

const toggleCloseCourse = async (course: any) => {
  busyId.value = course.id;
  feedback.value = "";
  isError.value = false;
  const nextStatus = course.status === "closed" ? "open" : "closed";

  try {
    await api.put(`/courses/${course.id}`, {
      code: course.code,
      title: course.title,
      program_id: course.program_id,
      department_id: course.department_id,
      semester_id: course.semester_id,
      credits: Math.min(18, Number(course.credits || 3)),
      capacity: Math.min(35, Number(course.capacity || 35)),
      status: nextStatus,
    });
    feedback.value =
      nextStatus === "closed"
        ? t("courses.messages.closed", { code: course.code })
        : t("courses.messages.reopened", { code: course.code });
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || t("courses.messages.statusError");
  } finally {
    busyId.value = null;
  }
};

const deleteCourse = async (course: any) => {
  const msg = t("courses.messages.confirmDelete", {
    code: course.code,
    title: course.title,
  });
  if (!confirm(msg)) return;
  busyId.value = course.id;
  feedback.value = "";
  isError.value = false;

  try {
    await api.delete(`/courses/${course.id}`);
    if (editingId.value === course.id) resetForm();
    feedback.value = t("courses.messages.deleted", { code: course.code });
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      t("courses.messages.deleteError");
  } finally {
    busyId.value = null;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="courses-admin">
    <!-- Hero Header -->
    <header class="hero-header">
      <div class="hero-copy">
        <span class="hero-kicker">{{ $t("courses.eyebrow") }}</span>
        <h1>{{ $t("courses.title") }}</h1>
        <p>{{ $t("courses.subtitle") }}</p>
      </div>
    </header>

    <!-- KPI Summary Strip -->
    <section class="stats-strip">
      <div class="stat-tile">
        <span class="stat-label">{{ $t("courses.stats.total") }}</span>
        <strong class="stat-value">{{ stats.total }}</strong>
        <span class="stat-foot">{{ $t("courses.stats.totalFoot") }}</span>
      </div>
      <div class="stat-tile accent-green">
        <span class="stat-label">{{ $t("courses.stats.open") }}</span>
        <strong class="stat-value">{{ stats.open }}</strong>
        <span class="stat-foot">{{ $t("courses.stats.openFoot") }}</span>
      </div>
      <div class="stat-tile accent-gold">
        <span class="stat-label">{{ $t("courses.stats.closedOrFull") }}</span>
        <strong class="stat-value">{{ stats.closedOrFull }}</strong>
        <span class="stat-foot">{{
          $t("courses.stats.closedOrFullFoot")
        }}</span>
      </div>
      <div class="stat-tile accent-maroon">
        <span class="stat-label">{{ $t("courses.stats.totalSeats") }}</span>
        <strong class="stat-value">{{ stats.totalCapacity }}</strong>
        <span class="stat-foot">{{ $t("courses.stats.totalSeatsFoot") }}</span>
      </div>
    </section>

    <!-- Feedback Banner -->
    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- Main Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left Card: Search, Filters & Course Table -->
      <section class="panel-card list-card">
        <div class="card-head">
          <div>
            <h2>{{ $t("courses.list.title") }}</h2>
            <p class="card-sub">{{ $t("courses.list.subtitle") }}</p>
          </div>
          <span class="count-badge">
            {{ $t("courses.list.count", { count: filteredCourses.length }) }}
          </span>
        </div>

        <div class="filters-row">
          <div class="search-box">
            <svg
              class="search-ic"
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <circle cx="11" cy="11" r="7" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              v-model="search"
              type="text"
              :placeholder="$t('courses.list.searchPlaceholder')"
            />
          </div>

          <select v-model="selectedProgram">
            <option value="">{{ $t("courses.list.allMajors") }}</option>
            <option v-for="p in programs" :key="p.id" :value="p.id">
              {{ programLabel(p.name) }}
            </option>
          </select>

          <select v-model="selectedStatus">
            <option value="">{{ $t("courses.list.allStatuses") }}</option>
            <option value="open">{{ $t("courses.status.open") }}</option>
            <option value="full">{{ $t("courses.status.full") }}</option>
            <option value="closed">{{ $t("courses.status.closed") }}</option>
          </select>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{{ $t("courses.table.code") }}</th>
                <th>{{ $t("courses.table.course") }}</th>
                <th>{{ $t("courses.table.department") }}</th>
                <th>{{ $t("courses.table.student") }}</th>
                <th>{{ $t("courses.table.status") }}</th>
                <th>{{ $t("courses.table.action") }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="course in filteredCourses" :key="course.id">
                <td>
                  <span class="code-chip">{{ course.code }}</span>
                </td>
                <td>
                  <div class="course-title">{{ course.title }}</div>
                  <div class="course-meta">
                    {{ course.credits }} {{ $t("courses.table.creditsUnit") }}
                    <span v-if="course.semester?.name">
                      · {{ course.semester.name }}
                    </span>
                  </div>
                </td>
                <td>
                  <span class="dept-chip">
                    {{
                      programLabel(
                        course.program?.name || course.department?.name,
                      )
                    }}
                  </span>
                </td>
                <td>
                  <div class="seat-cell">
                    <span class="seat-text">
                      <strong>{{ course.enrolled_count ?? 0 }}</strong> /
                      {{ course.capacity }}
                    </span>
                    <div class="seat-bar">
                      <div
                        class="seat-fill"
                        :style="{ width: `${seatPercent(course)}%` }"
                      ></div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="pill" :class="pillClass(course)">
                    {{ getStatusLabel(course) }}
                  </span>
                </td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="startEdit(course)"
                  >
                    {{ $t("courses.actions.edit") }}
                  </button>
                  <button
                    type="button"
                    class="btn-sm"
                    :class="course.status === 'closed' ? 'green' : 'gold'"
                    :disabled="busyId === course.id"
                    @click="toggleCloseCourse(course)"
                  >
                    {{
                      course.status === "closed"
                        ? $t("courses.actions.open")
                        : $t("courses.actions.close")
                    }}
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="busyId === course.id"
                    @click="deleteCourse(course)"
                  >
                    {{ $t("courses.actions.delete") }}
                  </button>
                </td>
              </tr>
              <tr v-if="!filteredCourses.length">
                <td colspan="6" class="empty-row">
                  <div class="empty-box">
                    <span class="empty-icon">📚</span>
                    <strong>{{ $t("courses.list.emptyTitle") }}</strong>
                    <span>{{ $t("courses.list.emptySub") }}</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Course Form -->
      <aside class="panel-card form-card">
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{ editingId ? "✎" : "+" }}</span>
            <div>
              <h2>
                {{
                  editingId
                    ? $t("courses.form.editTitle")
                    : $t("courses.form.addTitle")
                }}
              </h2>
              <p>
                {{
                  editingId
                    ? $t("courses.form.editSubtitle")
                    : $t("courses.form.addSubtitle")
                }}
              </p>
            </div>
          </div>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            {{ $t("courses.actions.cancel") }}
          </button>
        </div>

        <form @submit.prevent="submitCourse" class="course-form">
          <div class="field">
            <label for="course-code">{{ $t("courses.form.code") }}</label>
            <input
              id="course-code"
              v-model="form.code"
              type="text"
              :placeholder="$t('courses.form.codePlaceholder')"
              required
            />
          </div>

          <div class="field">
            <label for="course-name">{{ $t("courses.form.name") }}</label>
            <input
              id="course-name"
              v-model="form.title"
              type="text"
              :placeholder="$t('courses.form.namePlaceholder')"
              required
            />
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="course-dept">{{
                $t("courses.form.department")
              }}</label>
              <select id="course-dept" v-model="form.program_id" required>
                <option value="" disabled>
                  {{ $t("courses.form.selectMajor") }}
                </option>
                <option v-for="p in programs" :key="p.id" :value="p.id">
                  {{ programLabel(p.name) }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="course-sem">{{ $t("courses.form.semester") }}</label>
              <select id="course-sem" v-model="form.semester_id" required>
                <option value="" disabled>
                  {{ $t("courses.form.selectSemester") }}
                </option>
                <option v-for="s in semesters" :key="s.id" :value="s.id">
                  {{ s.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="course-credits">{{
                $t("courses.form.credits")
              }}</label>
              <input
                id="course-credits"
                v-model.number="form.credits"
                type="number"
                min="1"
                max="18"
                @change="clampCredits"
                required
              />
            </div>

            <div class="field">
              <label for="course-seats">{{ $t("courses.form.seats") }}</label>
              <input
                id="course-seats"
                v-model.number="form.capacity"
                type="number"
                min="1"
                max="35"
                @change="clampStudents"
                required
              />
            </div>
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? $t("courses.form.saving")
                : editingId
                  ? $t("courses.form.saveChanges")
                  : $t("courses.form.saveCourse")
            }}
          </button>
        </form>
        <div class="preview-section">
          <p class="preview-label">{{ $t("courses.preview.label") }}</p>
          <CourseCard
            :course="previewCourse"
            :lang="lang"
            :is-new-preview="!editingId"
          />
        </div>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.courses-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.hero-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.hero-kicker {
  display: inline-block;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #963424;
  background: #fbeee9;
  padding: 4px 10px;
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
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}
.stat-tile.accent-green {
  border-top-color: #15803d;
}
.stat-tile.accent-gold {
  border-top-color: #d97706;
}
.stat-tile.accent-maroon {
  border-top-color: #963424;
}
.stat-label {
  font-size: 11.5px;
  font-weight: 700;
  color: #7c6a63;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.stat-value {
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.2;
}
.stat-foot {
  font-size: 12px;
  color: #94847d;
}

/* Feedback Banner */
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
  flex-shrink: 0;
}

/* Workspace Grid */
.workspace-grid {
  display: grid;
  grid-template-columns: 2.15fr 1fr;
  gap: 20px;
  align-items: start;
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
  background: #faf3ea;
  border: 1px solid #ead8c3;
  color: #8a4b14;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

/* Filters */
.filters-row {
  display: grid;
  grid-template-columns: 1.8fr 1fr 0.9fr;
  gap: 10px;
  margin-bottom: 16px;
}
.search-box {
  position: relative;
  display: flex;
  align-items: center;
}
.search-ic {
  position: absolute;
  left: 13px;
  color: #9a8a82;
  pointer-events: none;
}
.search-box input {
  width: 100%;
  height: 42px;
  padding: 0 14px 0 38px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease,
    background-color 0.15s ease;
}
.filters-row select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease,
    background-color 0.15s ease;
}
.search-box input:focus,
.filters-row select:focus,
.field input:focus,
.field select:focus {
  border-color: #963424;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(150, 52, 36, 0.1);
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
  background: #e2a052;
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
.code-chip {
  display: inline-block;
  font-weight: 800;
  font-size: 12px;
  color: #8b2619;
  background: #fbeee9;
  padding: 4px 9px;
  border-radius: 8px;
  letter-spacing: 0.03em;
}
.course-title {
  font-weight: 700;
  color: #1f1a17;
}
.course-meta {
  font-size: 12px;
  color: #8c7b74;
  margin-top: 2px;
}
.dept-chip {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  color: #5c504b;
  background: #f5f1ee;
  padding: 3px 10px;
  border-radius: 999px;
}
.seat-cell {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 78px;
}
.seat-text {
  font-size: 12.5px;
  color: #5c504b;
}
.seat-text strong {
  color: #2b1a17;
}
.seat-bar {
  height: 5px;
  border-radius: 999px;
  background: #efe7e1;
  overflow: hidden;
}
.seat-fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #e2a052, #963424);
}
.actions-cell {
  white-space: nowrap;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 11px;
  font-size: 12px;
  font-weight: 700;
}
.pill.green {
  color: #15803d;
  border-color: #86efac;
  background: #f0fdf4;
}
.pill.red {
  color: #b91c1c;
  border-color: #fca5a5;
  background: #fef2f2;
}
.pill.gray {
  color: #6e5e59;
  border-color: #d6cbc4;
  background: #f7f4f2;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #d2c6bf;
  border-radius: 8px;
  padding: 6px 11px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  margin-right: 5px;
  transition: all 0.14s ease;
}
.btn-sm:last-child {
  margin-right: 0;
}
.btn-sm.gray {
  color: #2b1a17;
}
.btn-sm.gray:hover {
  background: #f5f0ec;
}
.btn-sm.gold {
  color: #a16207;
  border-color: #f3c46b;
  background: #fffbeb;
}
.btn-sm.gold:hover {
  background: #fef3c7;
}
.btn-sm.red {
  color: #b91c1c;
  border-color: #fca5a5;
}
.btn-sm.red:hover {
  background: #fef2f2;
}
.btn-sm.green {
  color: #15803d;
  border-color: #86efac;
}
.btn-sm.green:hover {
  background: #f0fdf4;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

/* Empty State */
.empty-row {
  padding: 36px 16px;
}
.empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  text-align: center;
  color: #7c6b64;
}
.empty-icon {
  font-size: 28px;
  margin-bottom: 2px;
}
.empty-box strong {
  font-size: 14.5px;
  color: #2b1a17;
}
.empty-box span {
  font-size: 12.5px;
}

/* Right Form Card */
.form-card {
  overflow: hidden;
  position: sticky;
  top: 18px;
}
.form-banner {
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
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
  color: #ffffff;
  font-size: 18px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.form-banner h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #ffffff;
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
.cancel-link:hover {
  background: rgba(255, 255, 255, 0.25);
}

.course-form {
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
  font-size: 14px;
  color: #2b1a17;
  outline: none;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease,
    background-color 0.15s ease;
}
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.btn-submit {
  margin-top: 6px;
  height: 46px;
  width: 100%;
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  color: #ffffff;
  border: none;
  border-radius: 11px;
  font-size: 14.5px;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(150, 52, 36, 0.24);
  transition:
    transform 0.14s ease,
    box-shadow 0.14s ease,
    opacity 0.14s ease;
}
.btn-submit:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 10px 20px rgba(150, 52, 36, 0.3);
}
.btn-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.preview-section {
  margin-top: 20px;
  padding: 16px 20px 20px;
  border-top: 1px solid #eee5df;
}
.preview-label {
  margin: 0 0 10px;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #6e5e59;
}

@media (max-width: 1100px) {
  .stats-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
  .form-card {
    position: static;
  }
}
@media (max-width: 640px) {
  .stats-strip {
    grid-template-columns: 1fr;
  }
  .filters-row {
    grid-template-columns: 1fr;
  }
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>
