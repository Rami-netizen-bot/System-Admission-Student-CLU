<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../services/api';

const enrollments = ref<any[]>([]);
const semesters = ref<any[]>([]);
const addDropPeriods = ref<any[]>([]);
const profile = ref<any>({});

const loading = ref(true);
const actionId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

const loadData = async () => {
  loading.value = true;
  try {
    const [meRes, semRes, periodRes] = await Promise.all([
      api.get('/me'),
      api.get('/semesters').catch(() => ({ data: { data: [] } })),
      api.get('/add-drop-periods').catch(() => ({ data: { data: [] } })),
    ]);

    const meData = meRes.data?.data || meRes.data || {};
    profile.value = meData;
    semesters.value = semRes.data?.data || [];
    addDropPeriods.value = periodRes.data?.data || [];

    const studentId = meData.student?.id || meData.student_id || meData.id;
    if (studentId) {
      const enrRes = await api.get(`/students/${studentId}/enrollments`);
      enrollments.value = enrRes.data?.data || [];
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load enrollments.';
  } finally {
    loading.value = false;
  }
};

const currentSemester = computed(
  () => semesters.value.find((s) => s.is_current) || semesters.value[0]
);

const semesterLabel = computed(
  () => currentSemester.value?.name || 'Semester 1, 2026–27'
);

const activePeriod = computed(() => {
  if (!addDropPeriods.value.length) return null;
  if (currentSemester.value) {
    const match = addDropPeriods.value.find(
      (p) => Number(p.semester_id) === Number(currentSemester.value.id)
    );
    if (match) return match;
  }
  return addDropPeriods.value[0];
});

const isPeriodOpen = computed(() => {
  if (!activePeriod.value) return true;
  const now = Date.now();
  const openAt = new Date(activePeriod.value.open_at).getTime();
  const closeAt = new Date(activePeriod.value.close_at).getTime();
  return now >= openAt && now <= closeAt;
});

const formatShortDate = (val?: string | null) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return '—';
  return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
};

const maxCredit = computed(() =>
  Number(profile.value.max_credit ?? profile.value.user?.max_credit ?? 18)
);

const activeEnrollments = computed(() =>
  enrollments.value.filter((e) =>
    ['enrolled', 'registered'].includes(String(e.status || '').toLowerCase())
  )
);

const creditsEnrolled = computed(() =>
  activeEnrollments.value.reduce(
    (sum, e) => sum + Number(e.course?.credits ?? e.credits ?? 0),
    0
  )
);

const enrolledCount = computed(() => activeEnrollments.value.length);

const creditPercent = computed(() => {
  if (!maxCredit.value) return 0;
  return Math.min(100, Math.round((creditsEnrolled.value / maxCredit.value) * 100));
});

const isWaitlisted = (row: any) =>
  String(row.status || '').toLowerCase() === 'waitlisted';

const isDropped = (row: any) =>
  String(row.status || '').toLowerCase() === 'dropped';

const statusLabel = (row: any) => {
  const s = String(row.status || 'enrolled').toLowerCase();
  if (s === 'waitlisted') return 'Waitlisted';
  if (s === 'dropped') return 'Dropped';
  return 'Enrolled';
};

const dropOrLeave = async (row: any) => {
  const label = isWaitlisted(row) ? 'leave the waitlist for' : 'drop';
  const courseCode = row.course?.code || 'this course';
  if (!confirm(`Are you sure you want to ${label} ${courseCode}?`)) return;

  actionId.value = row.id;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/enrollments/${row.id}`);
    feedback.value = isWaitlisted(row)
      ? `Removed from ${courseCode} waitlist.`
      : `Dropped ${courseCode}.`;
    await loadData();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.error ||
      err.response?.data?.message ||
      'Unable to update enrollment.';
  } finally {
    actionId.value = null;
  }
};

onMounted(loadData);
</script>

<template>
  <div class="student-enrollments">
    <!-- Page Header -->
    <div class="page-head">
      <h1>My enrollments</h1>
      <p>{{ semesterLabel }}</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- 3 Summary Cards -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <strong>{{ creditsEnrolled }}</strong>
        <span>Credits enrolled</span>
      </div>

      <div class="kpi-card">
        <strong>{{ maxCredit }}</strong>
        <span>Max credit</span>
      </div>

      <div class="kpi-card">
        <strong>{{ enrolledCount }}</strong>
        <span>Enrolled courses</span>
      </div>
    </div>

    <!-- Credit Load Bar Card -->
    <div class="load-card">
      <div class="load-head">
        <span>Credit load</span>
        <strong>{{ creditsEnrolled }} / {{ maxCredit }} max credit</strong>
      </div>
      <div class="progress-track">
        <div
          class="progress-fill"
          :style="{ width: creditPercent + '%' }"
        ></div>
      </div>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left: Gold-framed Enrolled Courses Card -->
      <section class="gold-panel">
        <h2>Enrolled courses</h2>

        <div class="table-card">
          <table class="enr-table">
            <thead>
              <tr>
                <th>Course</th>
                <th>Credits</th>
                <th>Status</th>
                <th>Enrolled</th>
                <th>Dropped</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in enrollments" :key="row.id">
                <td class="course-col">
                  {{ row.course?.code || 'COURSE' }} ·
                  {{ row.course?.title || 'Untitled Course' }}
                </td>
                <td>{{ row.course?.credits ?? row.credits ?? 3 }}</td>
                <td>
                  <span
                    class="status-pill"
                    :class="{
                      waitlist: isWaitlisted(row),
                      dropped: isDropped(row),
                    }"
                  >
                    {{ statusLabel(row) }}
                  </span>
                </td>
                <td>{{ formatShortDate(row.enrolled_at || row.created_at) }}</td>
                <td>{{ formatShortDate(row.dropped_at) }}</td>
                <td>
                  <button
                    v-if="!isDropped(row)"
                    type="button"
                    class="btn-drop"
                    :disabled="actionId === row.id"
                    @click="dropOrLeave(row)"
                  >
                    {{
                      actionId === row.id
                        ? '...'
                        : isWaitlisted(row)
                          ? 'Leave list'
                          : 'Drop'
                    }}
                  </button>
                  <span v-else class="muted">—</span>
                </td>
              </tr>

              <tr v-if="!loading && !enrollments.length">
                <td colspan="6" class="empty-cell">
                  No enrolled courses yet. Click "Add a course" to register.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right: Tan Add/drop period Card -->
      <aside class="tan-panel">
        <h2>Add/drop period</h2>

        <div class="period-row">
          <span>Opens</span>
          <strong>
            {{ activePeriod ? formatShortDate(activePeriod.open_at) : '1 Nov' }}
          </strong>
        </div>

        <div class="period-row">
          <span>Closes</span>
          <strong>
            {{ activePeriod ? formatShortDate(activePeriod.close_at) : '14 Nov' }}
          </strong>
        </div>

        <div class="period-row no-border">
          <span>Status</span>
          <span class="open-pill" :class="{ closed: !isPeriodOpen }">
            {{ isPeriodOpen ? 'Open' : 'Closed' }}
          </span>
        </div>

        <router-link to="/courses" class="btn-add-course">
          Add a course
        </router-link>

        <p class="period-note">
          Dropping after the window closes needs admin approval.
        </p>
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
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}
.page-head p {
  margin: 4px 0 0;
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
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  margin-bottom: 14px;
}
.kpi-card {
  background: #ffffff;
  border: 1px solid #e6dfd8;
  border-radius: 14px;
  padding: 18px 20px;
}
.kpi-card strong {
  display: block;
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.15;
}
.kpi-card span {
  display: block;
  margin-top: 6px;
  font-size: 12.5px;
  color: #6e5e59;
}
.load-card {
  background: #ffffff;
  border: 1px solid #e6dfd8;
  border-radius: 14px;
  padding: 16px 20px;
  margin-bottom: 18px;
}
.load-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin-bottom: 10px;
}
.load-head span {
  font-weight: 700;
  color: #2b1a17;
}
.load-head strong {
  font-weight: 700;
  color: #2b1a17;
}
.progress-track {
  height: 10px;
  background: #e6e0da;
  border-radius: 999px;
  overflow: hidden;
}
.progress-fill {
  height: 100%;
  background: #9e3321;
  border-radius: 999px;
  transition: width 0.25s ease;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 18px;
  align-items: start;
}
.gold-panel {
  background: #a47c32;
  border-radius: 16px;
  padding: 20px;
}
.gold-panel h2 {
  margin: 0 0 14px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.table-card {
  background: #ffffff;
  border-radius: 8px;
  overflow-x: auto;
}
.enr-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 580px;
}
.enr-table thead th {
  text-align: left;
  font-size: 12.5px;
  font-weight: 700;
  color: #2b1a17;
  padding: 13px 14px;
  border-bottom: 1px solid #ece5df;
}
.enr-table tbody td {
  padding: 16px 14px;
  border-bottom: 1px solid #f0eae4;
  font-size: 13px;
  color: #3d2e2a;
  vertical-align: middle;
}
.enr-table tbody tr:last-child td {
  border-bottom: none;
}
.course-col {
  font-weight: 500;
  color: #2b1a17;
}
.status-pill {
  display: inline-block;
  padding: 3px 12px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
  color: #1f8a4d;
  border: 1px solid #39a868;
  background: #ffffff;
}
.status-pill.waitlist {
  color: #946b14;
  border-color: #b88b28;
}
.status-pill.dropped {
  color: #7c726d;
  border-color: #c2b8b2;
}
.btn-drop {
  background: #ffffff;
  color: #b2261f;
  border: 1px solid #d46a64;
  border-radius: 8px;
  padding: 7px 14px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}
.btn-drop:hover:not(:disabled) {
  background: #fef2f2;
}
.btn-drop:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.muted {
  color: #9a8f8a;
}
.empty-cell {
  text-align: center;
  color: #6e5e59;
  padding: 26px 14px;
}
.tan-panel {
  background: #dec59c;
  border-radius: 16px;
  padding: 22px 20px;
}
.tan-panel h2 {
  margin: 0 0 14px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.period-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
  border-bottom: 1px solid rgba(43, 26, 23, 0.12);
  font-size: 13.5px;
  color: #4f4139;
}
.period-row.no-border {
  border-bottom: none;
  margin-bottom: 10px;
}
.period-row strong {
  color: #2b1a17;
  font-weight: 700;
}
.open-pill {
  display: inline-block;
  padding: 2px 12px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
  color: #1f8a4d;
  border: 1px solid #2b9358;
  background: rgba(255, 255, 255, 0.45);
}
.open-pill.closed {
  color: #b2261f;
  border-color: #b2261f;
}
.btn-add-course {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 44px;
  background: #9e3321;
  color: #ffffff;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
}
.btn-add-course:hover {
  background: #7a2414;
}
.period-note {
  margin: 12px 0 0;
  font-size: 11.5px;
  color: #6e5e59;
  line-height: 1.45;
  text-align: center;
}
@media (max-width: 960px) {
  .kpi-grid,
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>