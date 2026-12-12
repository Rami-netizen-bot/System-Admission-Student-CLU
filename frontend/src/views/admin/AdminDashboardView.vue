<script setup lang="ts">
import { computed, inject, onMounted, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}"
  )
);

const applications = ref<any[]>([]);
const students = ref<any[]>([]);
const courses = ref<any[]>([]);
const departments = ref<any[]>([]);
const usersCount = ref(0);

const loading = ref(false);
const busyId = ref<number | null>(null);
const search = ref("");
const statusFilter = ref("");
const feedback = ref("");
const isError = ref(false);

const loadDashboard = async () => {
  loading.value = true;
  isError.value = false;
  try {
    const [appRes, studentRes, courseRes, deptRes, userRes] = await Promise.all([
      api.get("/applications").catch(() => ({ data: { data: [] } })),
      api.get("/students").catch(() => ({ data: { data: [] } })),
      api.get("/courses").catch(() => ({ data: { data: [] } })),
      api.get("/departments").catch(() => ({ data: { data: [] } })),
      api.get("/users").catch(() => ({ data: { data: [] } })),
    ]);

    const rawApps = appRes.data?.data?.data || appRes.data?.data || [];
    applications.value = Array.isArray(rawApps) ? rawApps : [];

    const rawStudents = studentRes.data?.data?.data || studentRes.data?.data || [];
    students.value = Array.isArray(rawStudents) ? rawStudents : [];

    const rawCourses = courseRes.data?.data || [];
    courses.value = Array.isArray(rawCourses) ? rawCourses : [];

    const rawDepts = deptRes.data?.data || [];
    departments.value = Array.isArray(rawDepts) ? rawDepts : [];

    const rawUsers = userRes.data?.data?.data || userRes.data?.data || [];
    usersCount.value = Array.isArray(rawUsers) ? rawUsers.length : 0;
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || "Unable to load dashboard metrics.";
  } finally {
    loading.value = false;
  }
};

const stats = computed(() => ({
  totalApps: applications.value.length,
  pendingApps: applications.value.filter((a) =>
    ["pending", "under_review"].includes((a.status || "").toLowerCase())
  ).length,
  approvedApps: applications.value.filter(
    (a) => (a.status || "").toLowerCase() === "approved"
  ).length,
  totalStudents: students.value.length,
  openCourses: courses.value.filter((c) => c.status === "open").length,
  totalCourses: courses.value.length,
}));

const filteredApps = computed(() =>
  applications.value
    .filter((a) => {
      const q = search.value.trim().toLowerCase();
      const matchQ =
        !q ||
        (a.student_name || "").toLowerCase().includes(q) ||
        (a.application_no || "").toLowerCase().includes(q) ||
        (a.program || "").toLowerCase().includes(q);
      const matchS =
        !statusFilter.value || (a.status || "").toLowerCase() === statusFilter.value;
      return matchQ && matchS;
    })
    .slice(0, 8)
);

const seatCapacity = computed(() =>
  departments.value.map((d) => {
    const deptCourses = courses.value.filter(
      (c) => String(c.department_id) === String(d.id)
    );
    const total = deptCourses.reduce((sum, c) => sum + Number(c.capacity || 0), 0);
    const enrolled = deptCourses.reduce(
      (sum, c) => sum + Number(c.enrolled_count || 0),
      0
    );
    const pct = total ? Math.min(100, Math.round((enrolled / total) * 100)) : 0;
    return { id: d.id, name: d.name, enrolled, total, pct };
  })
);

const statusTone = (status?: string) => {
  const s = (status || "").toLowerCase();
  if (s === "approved") return "green";
  if (s === "rejected") return "red";
  return "gold";
};

const statusLabel = (status?: string) => {
  const s = (status || "pending").toLowerCase();
  if (lang.value === "KM") {
    if (s === "approved") return "បានអនុម័ត";
    if (s === "rejected") return "បដិសេធ";
    if (s === "under_review") return "កំពុងពិនិត្យ";
    return "រង់ចាំ";
  }
  if (s === "approved") return "Approved";
  if (s === "rejected") return "Rejected";
  if (s === "under_review") return "Under Review";
  return "Pending";
};

const formatDate = (iso?: string) => {
  if (!iso) return "—";
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return iso;
  return d.toLocaleDateString("en-GB", { day: "numeric", month: "short" });
};

const decide = async (id: number, target: "approved" | "rejected") => {
  busyId.value = id;
  feedback.value = "";
  isError.value = false;
  try {
    await api.patch(`/applications/${id}/status`, { status: target });
    feedback.value =
      lang.value === "EN"
        ? `Application #${id} marked as ${target}.`
        : `បានធ្វើបច្ចុប្បន្នភាពពាក្យស្នើសុំ #${id} ដោយជោគជ័យ។`;
    await loadDashboard();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      "Failed to update status.";
  } finally {
    busyId.value = null;
  }
};

const exportCsv = () => {
  const rows = [
    ["Application No", "Applicant", "Program", "Submitted", "Status"],
    ...applications.value.map((a) => [
      a.application_no,
      a.student_name,
      a.program,
      a.created_at,
      a.status,
    ]),
  ];
  const csv = rows
    .map((r) => r.map((v) => `"${String(v ?? "").replace(/"/g, '""')}"`).join(","))
    .join("\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
  const link = document.createElement("a");
  link.href = URL.createObjectURL(blob);
  link.download = "clu-admin-dashboard-applications.csv";
  link.click();
};

const quickLinks = [
  { to: "/admin/applications", en: "Applications", km: "ពាក្យស្នើសុំ" },
  { to: "/admin/courses", en: "Courses", km: "មុខវិជ្ជា" },
  { to: "/admin/requests", en: "Requests", km: "សំណើរដ្ឋបាល" },
  { to: "/admin/schedules", en: "Schedules", km: "កាលវិភាគ" },
  { to: "/admin/reports", en: "Reports", km: "របាយការណ៍" },
  { to: "/admin/settings", en: "Settings", km: "ការកំណត់" },
];

onMounted(loadDashboard);
</script>

<template>
  <div class="admin-dashboard">
    <!-- Hero Welcome Banner -->
    <section class="hero-card">
      <div>
        <div class="status-chip">
          <span class="dot"></span>
          <span>
            {{
              lang === "EN"
                ? "Admin Control Center · Academic Year 2026–2027"
                : "មជ្ឈមណ្ឌលគ្រប់គ្រងរដ្ឋបាល · ឆ្នាំសិក្សា ២០២៦–២០២៧"
            }}
          </span>
        </div>
        <h1 class="hero-title">
          {{
            lang === "EN"
              ? `Welcome back, ${user.user_name || "Admin"}!`
              : `សូមស្វាគមន៍, ${user.user_name || "អ្នកគ្រប់គ្រង"}!`
          }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? `There are ${stats.pendingApps} application(s) waiting for review and ${stats.openCourses} open course(s) this term.`
              : `មានពាក្យស្នើសុំចំនួន ${stats.pendingApps} កំពុងរង់ចាំការពិនិត្យ និងមុខវិជ្ជាបើកបង្រៀនចំនួន ${stats.openCourses} ក្នុងឆមាសនេះ។`
          }}
        </p>
      </div>

      <div class="hero-actions">
        <button type="button" class="btn-outline" @click="exportCsv">
          {{ lang === "EN" ? "Export CSV" : "ទាញយក CSV" }}
        </button>
        <button
          type="button"
          class="btn-maroon"
          @click="router.push('/admin/applications')"
        >
          {{ lang === "EN" ? "Review Applications →" : "ពិនិត្យពាក្យស្នើសុំ →" }}
        </button>
      </div>
    </section>

    <div v-if="feedback" class="banner-alert" :class="{ error: isError }">
      {{ feedback }}
    </div>

    <!-- 4 Executive KPI Cards -->
    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="kpi-head">
          <span class="kpi-label">
            {{ lang === "EN" ? "TOTAL APPLICATIONS" : "ពាក្យស្នើសុំសរុប" }}
          </span>
          <span class="kpi-ic maroon">📋</span>
        </div>
        <strong class="kpi-val">{{ stats.totalApps }}</strong>
        <span class="kpi-sub">
          {{ stats.approvedApps }} {{ lang === "EN" ? "approved" : "បានអនុម័ត" }}
        </span>
      </article>

      <article class="kpi-card">
        <div class="kpi-head">
          <span class="kpi-label">
            {{ lang === "EN" ? "PENDING REVIEW" : "កំពុងរង់ចាំពិនិត្យ" }}
          </span>
          <span class="kpi-ic gold">⏳</span>
        </div>
        <strong class="kpi-val gold-text">{{ stats.pendingApps }}</strong>
        <span class="kpi-sub">
          {{ lang === "EN" ? "Requires admissions action" : "ត្រូវការការសម្រេច" }}
        </span>
      </article>

      <article class="kpi-card">
        <div class="kpi-head">
          <span class="kpi-label">
            {{ lang === "EN" ? "ACTIVE STUDENTS" : "និស្សិតសរុប" }}
          </span>
          <span class="kpi-ic green">🎓</span>
        </div>
        <strong class="kpi-val">{{ stats.totalStudents }}</strong>
        <span class="kpi-sub">
          {{ usersCount }} {{ lang === "EN" ? "total portal accounts" : "គណនីក្នុងប្រព័ន្ធ" }}
        </span>
      </article>

      <article class="kpi-card">
        <div class="kpi-head">
          <span class="kpi-label">
            {{ lang === "EN" ? "OPEN COURSES" : "មុខវិជ្ជាបើកបង្រៀន" }}
          </span>
          <span class="kpi-ic blue">📚</span>
        </div>
        <strong class="kpi-val">{{ stats.openCourses }}</strong>
        <span class="kpi-sub">
          {{ stats.totalCourses }} {{ lang === "EN" ? "total in catalog" : "សរុបក្នុងបញ្ជី" }}
        </span>
      </article>
    </section>

    <!-- Main 2-Column Workspace -->
    <section class="workspace-grid">
      <!-- Left: Recent Applications Table -->
      <div class="panel-card">
        <div class="panel-head">
          <div>
            <h2>{{ lang === "EN" ? "Recent Applications" : "ពាក្យស្នើសុំថ្មីៗ" }}</h2>
            <p class="panel-sub">
              {{
                lang === "EN"
                  ? "Approve, reject, or open full applicant review"
                  : "អនុម័ត បដិសេធ ឬបើកមើលព័ត៌មានលម្អិតរបស់បេក្ខជន"
              }}
            </p>
          </div>
          <button
            type="button"
            class="btn-link"
            @click="router.push('/admin/applications')"
          >
            {{ lang === "EN" ? "View all" : "មើលទាំងអស់" }}
          </button>
        </div>

        <div class="filter-bar">
          <input
            v-model="search"
            type="text"
            :placeholder="
              lang === 'EN'
                ? 'Search applicant, ID, or program...'
                : 'ស្វែងរកឈ្មោះ លេខពាក្យ ឬជំនាញ...'
            "
          />
          <select v-model="statusFilter">
            <option value="">{{ lang === "EN" ? "All Statuses" : "គ្រប់ស្ថានភាព" }}</option>
            <option value="pending">{{ lang === "EN" ? "Pending" : "រង់ចាំ" }}</option>
            <option value="under_review">{{ lang === "EN" ? "Under Review" : "កំពុងពិនិត្យ" }}</option>
            <option value="approved">{{ lang === "EN" ? "Approved" : "បានអនុម័ត" }}</option>
            <option value="rejected">{{ lang === "EN" ? "Rejected" : "បដិសេធ" }}</option>
          </select>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{{ lang === "EN" ? "Applicant" : "បេក្ខជន" }}</th>
                <th>{{ lang === "EN" ? "Program" : "ជំនាញ" }}</th>
                <th>{{ lang === "EN" ? "Date" : "កាលបរិច្ឆេទ" }}</th>
                <th>{{ lang === "EN" ? "Status" : "ស្ថានភាព" }}</th>
                <th>{{ lang === "EN" ? "Actions" : "សកម្មភាព" }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td colspan="5" class="empty-cell">
                  {{ lang === "EN" ? "Loading applications..." : "កំពុងទាញយកទិន្នន័យ..." }}
                </td>
              </tr>
              <tr v-else-if="filteredApps.length === 0">
                <td colspan="5" class="empty-cell">
                  {{ lang === "EN" ? "No applications found." : "មិនមានពាក្យស្នើសុំទេ។" }}
                </td>
              </tr>
              <tr v-for="app in filteredApps" :key="app.id">
                <td>
                  <div class="app-name">{{ app.student_name || "Applicant" }}</div>
                  <div class="app-no">{{ app.application_no || `ADM-${app.id}` }}</div>
                </td>
                <td>{{ app.program || "—" }}</td>
                <td>{{ formatDate(app.created_at) }}</td>
                <td>
                  <span class="pill" :class="statusTone(app.status)">
                    {{ statusLabel(app.status) }}
                  </span>
                </td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="router.push(`/admin/applications/${app.id}`)"
                  >
                    {{ lang === "EN" ? "Review" : "ពិនិត្យ" }}
                  </button>
                  <button
                    type="button"
                    class="btn-sm green"
                    :disabled="busyId === app.id || app.status === 'approved'"
                    @click="decide(app.id, 'approved')"
                  >
                    ✓
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="busyId === app.id || app.status === 'rejected'"
                    @click="decide(app.id, 'rejected')"
                  >
                    ✕
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right Column: Department Capacity & Quick Links -->
      <aside class="side-stack">
        <div class="panel-card">
          <div class="panel-head">
            <h2>{{ lang === "EN" ? "Department Seat Capacity" : "ចំនួនកៅអីតាមមហាវិទ្យាល័យ" }}</h2>
          </div>

          <div v-if="seatCapacity.length === 0" class="empty-note">
            {{
              lang === "EN"
                ? "No department capacity records yet."
                : "មិនទាន់មានទិន្នន័យមហាវិទ្យាល័យនៅឡើយទេ។"
            }}
          </div>

          <div v-else class="cap-list">
            <div v-for="d in seatCapacity" :key="d.id" class="cap-item">
              <div class="cap-row">
                <span>{{ d.name }}</span>
                <strong>{{ d.enrolled }} / {{ d.total }}</strong>
              </div>
              <div class="progress-track">
                <div class="progress-fill" :style="{ width: `${d.pct}%` }"></div>
              </div>
            </div>
          </div>

          <button
            type="button"
            class="btn-outline full"
            @click="router.push('/admin/courses')"
          >
            {{ lang === "EN" ? "Manage Courses" : "គ្រប់គ្រងមុខវិជ្ជា" }}
          </button>
        </div>

        <div class="panel-card">
          <div class="panel-head">
            <h2>{{ lang === "EN" ? "Quick Management" : "ការគ្រប់គ្រងរហ័ស" }}</h2>
          </div>
          <div class="quick-grid">
            <router-link
              v-for="item in quickLinks"
              :key="item.to"
              :to="item.to"
              class="quick-tile"
            >
              <span>{{ lang === "EN" ? item.en : item.km }}</span>
              <span aria-hidden="true">→</span>
            </router-link>
          </div>
        </div>
      </aside>
    </section>
  </div>
</template>

<style scoped>
.admin-dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.hero-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  padding: 1.4rem 1.65rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  box-shadow: 0 4px 14px rgba(34, 24, 20, 0.03);
}

.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #fbf4f4;
  border: 1px solid #f0dede;
  color: #7b1e22;
  font-size: 0.73rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.24rem 0.75rem;
  margin-bottom: 0.6rem;
}

.status-chip .dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #16a34a;
}

.hero-title {
  margin: 0 0 0.3rem;
  font-size: 1.55rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #1f1a17;
}

.hero-sub {
  margin: 0;
  font-size: 0.84rem;
  color: #6b635b;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-shrink: 0;
}

.btn-outline {
  height: 40px;
  padding: 0 1rem;
  border-radius: 10px;
  border: 1px solid #d8cdc6;
  background: #faf9f6;
  color: #292524;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-outline:hover {
  background: #f2ede4;
}

.btn-outline.full {
  width: 100%;
  margin-top: 0.85rem;
}

.btn-maroon {
  height: 40px;
  padding: 0 1.1rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #831f23 100%);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 5px 14px rgba(101, 22, 25, 0.18);
}

.banner-alert {
  padding: 0.75rem 1rem;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 600;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  color: #15803d;
}

.banner-alert.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}

/* KPI Grid */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1rem;
}

.kpi-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 15px;
  padding: 1.1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.kpi-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.kpi-label {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: #78716c;
}

.kpi-ic {
  width: 30px;
  height: 30px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
}

.kpi-ic.maroon {
  background: #fdf2f2;
}
.kpi-ic.gold {
  background: #fef9e7;
}
.kpi-ic.green {
  background: #ecfdf5;
}
.kpi-ic.blue {
  background: #eff6ff;
}

.kpi-val {
  font-size: 1.65rem;
  font-weight: 800;
  color: #1f1a17;
}

.kpi-val.gold-text {
  color: #b45309;
}

.kpi-sub {
  font-size: 0.75rem;
  color: #8c837a;
}

/* Workspace */
.workspace-grid {
  display: grid;
  grid-template-columns: 1.8fr 1fr;
  gap: 1.15rem;
  align-items: start;
}

.side-stack {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  padding: 1.25rem 1.4rem;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.95rem;
}

.panel-head h2 {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  color: #1f1a17;
}

.panel-sub {
  margin: 0.2rem 0 0;
  font-size: 0.76rem;
  color: #8c837a;
}

.btn-link {
  background: transparent;
  border: none;
  color: #7b1e22;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}

.filter-bar {
  display: grid;
  grid-template-columns: 1.6fr 1fr;
  gap: 0.65rem;
  margin-bottom: 0.9rem;
}

.filter-bar input,
.filter-bar select {
  height: 38px;
  padding: 0 0.85rem;
  border-radius: 9px;
  border: 1px solid #ded5cc;
  background: #faf9f6;
  font-size: 0.82rem;
  outline: none;
}

.filter-bar input:focus,
.filter-bar select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
}

th {
  text-align: left;
  padding: 0.65rem 0.7rem;
  background: #faf7f4;
  border-bottom: 1px solid #ebe5dc;
  font-size: 0.74rem;
  font-weight: 700;
  color: #6b635b;
}

td {
  padding: 0.7rem;
  border-bottom: 1px solid #f0ebe3;
  vertical-align: middle;
}

.app-name {
  font-weight: 700;
  color: #1f1a17;
}

.app-no {
  font-size: 0.72rem;
  color: #8c837a;
}

.pill {
  display: inline-block;
  border-radius: 999px;
  padding: 0.16rem 0.6rem;
  font-size: 0.7rem;
  font-weight: 700;
}

.pill.green {
  background: #dcfce7;
  color: #15803d;
}

.pill.gold {
  background: #fef3c7;
  color: #a16207;
}

.pill.red {
  background: #fee2e2;
  color: #b91c1c;
}

.actions-cell {
  white-space: nowrap;
  display: flex;
  gap: 0.35rem;
}

.btn-sm {
  height: 30px;
  padding: 0 0.65rem;
  border-radius: 7px;
  border: 1px solid #d8cdc6;
  background: #ffffff;
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-sm.gray {
  color: #292524;
}

.btn-sm.green {
  color: #15803d;
  border-color: #86efac;
}

.btn-sm.red {
  color: #b91c1c;
  border-color: #fecaca;
}

.btn-sm:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.empty-cell,
.empty-note {
  text-align: center;
  padding: 1.5rem 0;
  color: #8c837a;
  font-size: 0.82rem;
}

.cap-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.cap-item {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.cap-row {
  display: flex;
  justify-content: space-between;
  font-size: 0.8rem;
  color: #44403c;
}

.progress-track {
  height: 7px;
  border-radius: 999px;
  background: #f0ebe3;
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #7b1e22 0%, #9b2c2c 100%);
}

.quick-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.55rem;
}

.quick-tile {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.65rem 0.85rem;
  border-radius: 10px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
  color: #292524;
  font-size: 0.8rem;
  font-weight: 600;
  text-decoration: none;
  transition: border-color 0.15s, background-color 0.15s;
}

.quick-tile:hover {
  border-color: #7b1e22;
  background: #fdf6f6;
  color: #7b1e22;
}

@media (max-width: 1060px) {
  .kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 680px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .kpi-grid,
  .filter-bar {
    grid-template-columns: 1fr;
  }
}
</style>
