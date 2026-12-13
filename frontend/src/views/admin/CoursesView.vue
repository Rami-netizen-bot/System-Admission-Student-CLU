<script setup lang="ts">
import { ref, reactive, computed, onMounted } from "vue";
import api from "../../services/api";
import CourseCard, {
  type CourseItem,
} from "../../components/Ui/CourseCard.vue";

const courses = ref<any[]>([]);
const departments = ref<any[]>([]);
const semesters = ref<any[]>([]);

const search = ref("");
const selectedDept = ref("");
const selectedStatus = ref("");

const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref("");
const isError = ref(false);

const form = reactive({
  code: "",
  title: "",
  department_id: "" as number | string,
  semester_id: "" as number | string,
  credits: 3,
  capacity: 30,
});

const previewCourse = computed<CourseItem>(() => {
  const dept = departments.value.find(
    (d: any) => String(d.id) === String(form.department_id),
  );
  const editingCourse = editingId.value
    ? courses.value.find((c: any) => c.id === editingId.value)
    : null;

  return {
    id: editingId.value || 0,
    code: form.code.trim().toUpperCase() || "NEW101",
    title: form.title.trim() || "New Course Title",
    department: dept?.name || "General Studies",
    instructor: editingCourse?.instructor?.name || "Faculty TBA",
    credits: Number(form.credits) || 3,
    enrolled: Number(editingCourse?.enrolled_count ?? 0),
    capacity: Number(form.capacity) || 30,
    schedule: "Schedule TBA",
    room: "Main Campus",
    status: editingCourse?.status || "open",
    description:
      editingCourse?.description ||
      "Core academic course offered for the current semester at Chenla University.",
    fromApi: true,
  };
});

const loadData = async () => {
  try {
    const [courseRes, deptRes, semRes] = await Promise.all([
      api.get("/courses"),
      api.get("/departments"),
      api.get("/semesters"),
    ]);
    courses.value = courseRes.data.data || [];
    departments.value = deptRes.data.data || [];
    semesters.value = semRes.data.data || [];

    if (!form.department_id && departments.value.length) {
      form.department_id = departments.value[0].id;
    }
    if (!form.semester_id && semesters.value.length) {
      const current = semesters.value.find((s: any) => s.is_current);
      form.semester_id = current ? current.id : semesters.value[0].id;
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || "Unable to load courses from server.";
  }
};

const getDisplayStatus = (course: any) => {
  if (course.status === "closed") return "Closed";
  const enrolled = Number(course.enrolled_count ?? 0);
  const cap = Number(course.capacity ?? 0);
  if (course.status === "full" || (cap > 0 && enrolled >= cap)) return "Full";
  return "Open";
};

const pillClass = (course: any) => {
  const status = getDisplayStatus(course);
  if (status === "Open") return "green";
  if (status === "Full") return "red";
  return "gray";
};

const filteredCourses = computed(() =>
  courses.value.filter((c) => {
    const q = search.value.trim().toLowerCase();
    const matchText =
      !q ||
      (c.code || "").toLowerCase().includes(q) ||
      (c.title || "").toLowerCase().includes(q);
    const matchDept =
      !selectedDept.value ||
      String(c.department_id) === String(selectedDept.value);
    const matchStatus =
      !selectedStatus.value ||
      getDisplayStatus(c).toLowerCase() === selectedStatus.value.toLowerCase();
    return matchText && matchDept && matchStatus;
  }),
);

const resetForm = () => {
  editingId.value = null;
  form.code = "";
  form.title = "";
  form.credits = 3;
  form.capacity = 30;
};

const startEdit = (course: any) => {
  editingId.value = course.id;
  form.code = course.code;
  form.title = course.title;
  form.department_id = course.department_id;
  form.semester_id = course.semester_id;
  form.credits = Number(course.credits || 3);
  form.capacity = Number(course.capacity || 30);
  feedback.value = "";
};

const submitCourse = async () => {
  if (!form.code.trim() || !form.title.trim()) return;
  saving.value = true;
  feedback.value = "";
  isError.value = false;

  try {
    if (editingId.value) {
      await api.put(`/courses/${editingId.value}`, form);
      feedback.value = `Updated course ${form.code.toUpperCase()}.`;
    } else {
      await api.post("/courses", {
        ...form,
        code: form.code.trim().toUpperCase(),
        status: "open",
      });
      feedback.value = `Added course ${form.code.toUpperCase()}.`;
    }
    resetForm();
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      "Could not save course.";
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
      department_id: course.department_id,
      semester_id: course.semester_id,
      credits: course.credits,
      capacity: course.capacity,
      status: nextStatus,
    });
    feedback.value =
      nextStatus === "closed"
        ? `Closed ${course.code}.`
        : `Reopened ${course.code}.`;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || "Unable to update course status.";
  } finally {
    busyId.value = null;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="courses-admin">
    <div class="page-header">
      <h1>Course management</h1>
      <p>Add, edit and close courses for the semester.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Card: Search, Filters & Course Table -->
      <section class="panel-card">
        <div class="filters-row">
          <input v-model="search" type="text" placeholder="Search course" />
          <select v-model="selectedDept">
            <option value="">All departments</option>
            <option v-for="d in departments" :key="d.id" :value="d.id">
              {{ d.name }}
            </option>
          </select>
          <select v-model="selectedStatus">
            <option value="">All statuses</option>
            <option value="Open">Open</option>
            <option value="Full">Full</option>
            <option value="Closed">Closed</option>
          </select>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Code</th>
                <th>Course</th>
                <th>Department</th>
                <th>Seats</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="course in filteredCourses" :key="course.id">
                <td>{{ course.code }}</td>
                <td>{{ course.title }}</td>
                <td>{{ course.department?.name || "General" }}</td>
                <td>
                  {{ course.enrolled_count ?? 0 }} / {{ course.capacity }}
                </td>
                <td>
                  <span class="pill" :class="pillClass(course)">
                    {{ getDisplayStatus(course) }}
                  </span>
                </td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="startEdit(course)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn-sm"
                    :class="course.status === 'closed' ? 'green' : 'red'"
                    :disabled="busyId === course.id"
                    @click="toggleCloseCourse(course)"
                  >
                    {{ course.status === "closed" ? "Open" : "Close" }}
                  </button>
                </td>
              </tr>
              <tr v-if="!filteredCourses.length">
                <td colspan="6" class="empty-row">No courses found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Course Form -->
      <aside class="panel-card form-card">
        <div class="form-head">
          <h2>{{ editingId ? "Edit course" : "Add course" }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="submitCourse" class="course-form">
          <div class="field">
            <label for="course-code">Code</label>
            <input
              id="course-code"
              v-model="form.code"
              type="text"
              placeholder="ACC101"
              required
            />
          </div>

          <div class="field">
            <label for="course-name">Course name</label>
            <input
              id="course-name"
              v-model="form.title"
              type="text"
              placeholder="Intro to Accounting"
              required
            />
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="course-dept">Department</label>
              <select id="course-dept" v-model="form.department_id" required>
                <option value="" disabled>Select</option>
                <option v-for="d in departments" :key="d.id" :value="d.id">
                  {{ d.name }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="course-sem">Semester</label>
              <select id="course-sem" v-model="form.semester_id" required>
                <option value="" disabled>Select</option>
                <option v-for="s in semesters" :key="s.id" :value="s.id">
                  {{ s.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="course-credits">Credits</label>
              <input
                id="course-credits"
                v-model.number="form.credits"
                type="number"
                min="1"
                max="12"
                required
              />
            </div>

            <div class="field">
              <label for="course-seats">Seats</label>
              <input
                id="course-seats"
                v-model.number="form.capacity"
                type="number"
                min="1"
                max="500"
                required
              />
            </div>
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving ? "Saving..." : editingId ? "Save changes" : "Add course"
            }}
          </button>
        </form>
        <div class="preview-section">
          <p class="preview-label">Live Student Card Preview</p>
          <CourseCard :course="previewCourse" :is-new-preview="!editingId" />
        </div>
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
  padding: 20px;
}
.filters-row {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 10px;
  margin-bottom: 16px;
}
.filters-row input,
.filters-row select {
  height: 44px;
  padding: 0 14px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.filters-row input:focus,
.filters-row select:focus,
.field input:focus,
.field select:focus {
  border-color: #9e3321;
  background: #ffffff;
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
.pill.gray {
  color: #6e5e59;
  border-color: #ccbfb8;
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
.form-card {
  padding: 22px;
}
.form-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.form-head h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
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
.course-form {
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
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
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
  .filters-row {
    grid-template-columns: 1fr;
  }
}
.preview-section {
  margin-top: 20px;
  padding-top: 16px;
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

</style>
