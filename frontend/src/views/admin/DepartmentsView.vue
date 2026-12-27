<script setup lang="ts">
import { ref, reactive, computed, onMounted } from "vue";
import api from "../../services/api";
import { useAppLang } from "../../i18n";

const { t } = useAppLang();

interface DepartmentItem {
  id: number;
  code: string;
  name: string;
  description?: string | null;
  instructors_count?: number;
  courses_count?: number;
  programs_count?: number;
}

const departments = ref<DepartmentItem[]>([]);
const search = ref("");
const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref("");
const isError = ref(false);

const form = reactive({
  name: "",
  code: "",
  description: "",
});

const loadDepartments = async () => {
  try {
    const res = await api.get("/departments");
    departments.value = res.data?.data || res.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || t("departments.messages.loadError");
  }
};

const stats = computed(() => {
  const total = departments.value.length;
  const totalPrograms = departments.value.reduce(
    (sum, d) => sum + Number(d.programs_count ?? 0),
    0
  );
  const totalCourses = departments.value.reduce(
    (sum, d) => sum + Number(d.courses_count ?? 0),
    0
  );
  const totalInstructors = departments.value.reduce(
    (sum, d) => sum + Number(d.instructors_count ?? 0),
    0
  );
  return { total, totalPrograms, totalCourses, totalInstructors };
});

const filteredDepartments = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return departments.value;
  return departments.value.filter(
    (d) =>
      (d.code || "").toLowerCase().includes(q) ||
      (d.name || "").toLowerCase().includes(q)
  );
});

const resetForm = () => {
  editingId.value = null;
  form.name = "";
  form.code = "";
  form.description = "";
};

const startEdit = (dept: DepartmentItem) => {
  editingId.value = dept.id;
  form.name = dept.name || "";
  form.code = dept.code || "";
  form.description = dept.description || "";
  feedback.value = t("departments.messages.editing", { code: dept.code });
  isError.value = false;
};

const submitDepartment = async () => {
  if (!form.name.trim() || !form.code.trim()) {
    isError.value = true;
    feedback.value = t("departments.messages.validationRequired");
    return;
  }

  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const payload = {
    name: form.name.trim(),
    code: form.code.trim().toUpperCase(),
    description: form.description.trim() || null,
  };

  try {
    if (editingId.value) {
      await api.put(`/departments/${editingId.value}`, payload);
      feedback.value = t("departments.messages.savedChanges", {
        code: payload.code,
      });
    } else {
      await api.post("/departments", payload);
      feedback.value = t("departments.messages.savedNew", {
        code: payload.code,
      });
    }
    resetForm();
    await loadDepartments();
  } catch (err: any) {
    isError.value = true;
    const errors = err.response?.data?.errors;
    const firstErr = errors ? Object.values(errors).flat()[0] : null;
    feedback.value =
      (firstErr as string) ||
      err.response?.data?.message ||
      t("departments.messages.saveError");
  } finally {
    saving.value = false;
  }
};

const deleteDepartment = async (dept: DepartmentItem) => {
  const msg = t("departments.messages.confirmDelete", {
    code: dept.code,
    name: dept.name,
  });
  if (!confirm(msg)) return;

  busyId.value = dept.id;
  feedback.value = "";
  isError.value = false;

  try {
    await api.delete(`/departments/${dept.id}`);
    if (editingId.value === dept.id) resetForm();
    feedback.value = t("departments.messages.deleted", { code: dept.code });
    await loadDepartments();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || t("departments.messages.deleteError");
  } finally {
    busyId.value = null;
  }
};

onMounted(loadDepartments);
</script>

<template>
  <div class="departments-admin">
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
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
            <path
              d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"
            />
          </svg>
          {{ $t("departments.eyebrow") }}
        </span>
        <h1>{{ $t("departments.title") }}</h1>
        <p>{{ $t("departments.subtitle") }}</p>
      </div>
    </header>

    <!-- KPI Summary Strip -->
    <section class="stats-strip">
      <div class="stat-tile">
        <span class="stat-label">{{ $t("departments.stats.total") }}</span>
        <strong class="stat-value">{{ stats.total }}</strong>
        <span class="stat-foot">{{ $t("departments.stats.totalFoot") }}</span>
      </div>
      <div class="stat-tile accent-green">
        <span class="stat-label">{{ $t("departments.stats.programs") }}</span>
        <strong class="stat-value">{{ stats.totalPrograms }}</strong>
        <span class="stat-foot">{{ $t("departments.stats.programsFoot") }}</span>
      </div>
      <div class="stat-tile accent-gold">
        <span class="stat-label">{{ $t("departments.stats.courses") }}</span>
        <strong class="stat-value">{{ stats.totalCourses }}</strong>
        <span class="stat-foot">{{ $t("departments.stats.coursesFoot") }}</span>
      </div>
      <div class="stat-tile accent-maroon">
        <span class="stat-label">{{ $t("departments.stats.instructors") }}</span>
        <strong class="stat-value">{{ stats.totalInstructors }}</strong>
        <span class="stat-foot">
          {{ $t("departments.stats.instructorsFoot") }}
        </span>
      </div>
    </section>

    <!-- Feedback Banner -->
    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- Main Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left Card: Search & Departments Table -->
      <section class="panel-card list-card">
        <div class="card-head">
          <div>
            <h2>{{ $t("departments.list.title") }}</h2>
            <p class="card-sub">{{ $t("departments.list.subtitle") }}</p>
          </div>
          <span class="count-badge">
            {{
              $t("departments.list.count", {
                count: filteredDepartments.length,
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
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <circle cx="11" cy="11" r="7" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            v-model="search"
            type="text"
            :placeholder="$t('departments.list.searchPlaceholder')"
          />
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{{ $t("departments.table.code") }}</th>
                <th>{{ $t("departments.table.department") }}</th>
                <th>{{ $t("departments.table.instructors") }}</th>
                <th>{{ $t("departments.table.courses") }}</th>
                <th>{{ $t("departments.table.action") }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="dept in filteredDepartments" :key="dept.id">
                <td>
                  <span class="code-chip"># {{ dept.code }}</span>
                </td>
                <td>
                  <div class="dept-name">{{ dept.name }}</div>
                  <div v-if="dept.description" class="dept-desc">
                    {{ dept.description }}
                  </div>
                </td>
                <td>
                  <span class="metric-num">{{ dept.instructors_count ?? 0 }}</span>
                </td>
                <td>
                  <span class="metric-num">{{ dept.courses_count ?? 0 }}</span>
                </td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm edit"
                    @click="startEdit(dept)"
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
                      aria-hidden="true"
                    >
                      <path
                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                      />
                      <path
                        d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                      />
                    </svg>
                    <span>{{ $t("departments.actions.edit") }}</span>
                  </button>
                  <button
                    type="button"
                    class="btn-sm delete"
                    :disabled="busyId === dept.id"
                    @click="deleteDepartment(dept)"
                  >
                    {{ $t("departments.actions.delete") }}
                  </button>
                </td>
              </tr>

              <tr v-if="!filteredDepartments.length">
                <td colspan="5" class="empty-row">
                  <div class="empty-box">
                    <strong>{{ $t("departments.list.emptyTitle") }}</strong>
                    <span>{{ $t("departments.list.emptySub") }}</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Department Form -->
      <aside class="panel-card form-card">
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{ editingId ? "✎" : "+" }}</span>
            <div>
              <h2>
                {{
                  editingId
                    ? $t("departments.form.editTitle")
                    : $t("departments.form.addTitle")
                }}
              </h2>
              <p>
                {{
                  editingId
                    ? $t("departments.form.editSubtitle")
                    : $t("departments.form.addSubtitle")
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
            {{ $t("departments.actions.cancel") }}
          </button>
        </div>

        <form @submit.prevent="submitDepartment" class="dept-form">
          <div class="field">
            <label for="dept-name">{{ $t("departments.form.name") }}</label>
            <input
              id="dept-name"
              v-model="form.name"
              type="text"
              :placeholder="$t('departments.form.namePlaceholder')"
              required
            />
          </div>

          <div class="field">
            <label for="dept-code">{{ $t("departments.form.code") }}</label>
            <input
              id="dept-code"
              v-model="form.code"
              type="text"
              :placeholder="$t('departments.form.codePlaceholder')"
              required
            />
          </div>

          <div class="field">
            <label for="dept-desc">{{ $t("departments.form.description") }}</label>
            <textarea
              id="dept-desc"
              v-model="form.description"
              rows="3"
              :placeholder="$t('departments.form.descriptionPlaceholder')"
            ></textarea>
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
              aria-hidden="true"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <span>
              {{
                saving
                  ? $t("departments.form.saving")
                  : editingId
                    ? $t("departments.form.saveChanges")
                    : $t("departments.form.saveDepartment")
              }}
            </span>
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.departments-admin {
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
  grid-template-columns: 2fr 1fr;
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
  background: #fbf3df;
  border: 1px solid #edd9b0;
  color: #9e6b24;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

/* Search */
.search-box {
  position: relative;
  display: flex;
  align-items: center;
  margin-bottom: 16px;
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
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.search-box input:focus,
.field input:focus,
.field textarea:focus {
  border-color: #7b1e22;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(123, 30, 34, 0.1);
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

.code-chip {
  display: inline-block;
  font-weight: 800;
  font-size: 12px;
  color: #8b2619;
  background: #fbeee9;
  padding: 4px 10px;
  border-radius: 8px;
  letter-spacing: 0.03em;
  white-space: nowrap;
}

.dept-name {
  font-weight: 700;
  color: #1f1a17;
}

.dept-desc {
  font-size: 12px;
  color: #8c7b74;
  margin-top: 2px;
}

.metric-num {
  font-weight: 700;
  color: #3a2a26;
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

/* Empty State */
.empty-row {
  padding: 34px 16px;
}

.empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  text-align: center;
  color: #7c6b64;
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

.dept-form {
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
.field textarea {
  padding: 10px 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  font-family: inherit;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.field input {
  height: 42px;
}

.field textarea {
  resize: vertical;
  min-height: 82px;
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
}
</style>