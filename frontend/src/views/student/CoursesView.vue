<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../services/api';

const courses = ref<any[]>([
  {
    id: 1,
    code: 'ACC101',
    title: 'Intro to Accounting',
    department: 'Business',
    credits: 3,
    day: 'Mon / Wed',
    time: '09:00',
    status: 'Open',
    enrolled: false,
    image: 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?w=600&q=80',
  },
  {
    id: 2,
    code: 'MKT110',
    title: 'Principles of Marketing',
    department: 'Business',
    credits: 3,
    day: 'Tue / Thu',
    time: '13:00',
    status: 'Open',
    enrolled: false,
    image: 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&q=80',
  },
  {
    id: 3,
    code: 'ECO120',
    title: 'Microeconomics',
    department: 'Business',
    credits: 3,
    day: 'Fri',
    time: '08:30',
    status: 'Registered',
    enrolled: true,
    image: 'https://images.unsplash.com/photo-1611974789855-9c2a0a7236a3?w=600&q=80',
  },
  {
    id: 4,
    code: 'ENG100',
    title: 'Academic English',
    department: 'General',
    credits: 3,
    day: 'Mon',
    time: '15:00',
    status: 'Full',
    enrolled: false,
    image: 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=600&q=80',
  },
]);

const admission = ref(
  JSON.parse(localStorage.getItem('clu_admission') || 'null')
);
const search = ref('');
const selectedDept = ref('');
const selectedDay = ref('');
const maxCredits = ref(18);
const registeredCredits = ref(12);

const creditPercent = computed(() =>
  Math.min(100, Math.round((registeredCredits.value / maxCredits.value) * 100))
);

const filteredCourses = computed(() =>
  courses.value.filter((c) => {
    const q = search.value.trim().toLowerCase();
    const matchSearch =
      !q ||
      c.title.toLowerCase().includes(q) ||
      c.code.toLowerCase().includes(q);
    const matchDept = !selectedDept.value || c.department === selectedDept.value;
    const matchDay = !selectedDay.value || c.day.includes(selectedDay.value);
    return matchSearch && matchDept && matchDay;
  })
);

const enroll = async (course: any) => {
  try {
    await api.post('/enrollments', { course_id: course.id }).catch(() => {});
    course.enrolled = true;
    course.status = 'Registered';
    registeredCredits.value = Math.min(maxCredits.value, registeredCredits.value + course.credits);
  } catch (e) {
    console.error(e);
  }
};

const drop = async (course: any) => {
  course.enrolled = false;
  course.status = 'Open';
  registeredCredits.value = Math.max(0, registeredCredits.value - course.credits);
};

onMounted(async () => {
  try {
    const res = await api.get('/courses');
    if (Array.isArray(res.data?.data) && res.data.data.length) {
      courses.value = res.data.data.map((c: any, idx: number) => ({
        id: c.id,
        code: c.code,
        title: c.title || c.name,
        department: c.department?.name || 'Business',
        credits: c.credits || 3,
        day: c.day || 'Mon / Wed',
        time: c.time || '09:00',
        status: c.status === 'open' ? 'Open' : c.status || 'Open',
        enrolled: false,
        image: courses.value[idx % courses.value.length]?.image,
      }));
    }
  } catch {
    // Keeps fallback preview cards if API has no courses yet
  }
});
</script>

<template>
  <div class="courses-page">
    <!-- Application Status Card -->
    <section class="card status-card">
      <h2>Application status</h2>
      <div class="status-pill-row">
        <span class="pill green">{{ admission?.status || 'Admitted' }}</span>
      </div>
      <p class="muted">
        {{ admission?.program || 'Business Administration' }}, Intake September
      </p>
      <p class="muted small">Course registration is now open.</p>
    </section>

    <!-- Credits Registered Card -->
    <section class="card credits-card">
      <div class="credits-head">
        <strong>Credits registered</strong>
        <strong>{{ registeredCredits }} of {{ maxCredits }}</strong>
      </div>
      <div class="progress-track">
        <div class="progress-fill" :style="{ width: creditPercent + '%' }"></div>
      </div>
    </section>

    <!-- Search & Filters -->
    <section class="filters-grid">
      <div class="filter-field">
        <label>Search courses</label>
        <input v-model="search" placeholder="Course name or code" />
      </div>
      <div class="filter-field">
        <label>Department</label>
        <select v-model="selectedDept">
          <option value="">All departments</option>
          <option value="Business">Business</option>
          <option value="General">General</option>
          <option value="Computer Science">Computer Science</option>
        </select>
      </div>
      <div class="filter-field">
        <label>Day</label>
        <select v-model="selectedDay">
          <option value="">Any day</option>
          <option value="Mon">Monday</option>
          <option value="Tue">Tuesday</option>
          <option value="Wed">Wednesday</option>
          <option value="Thu">Thursday</option>
          <option value="Fri">Friday</option>
        </select>
      </div>
    </section>

    <!-- 4-Column Course Cards -->
    <section class="courses-grid">
      <article v-for="course in filteredCourses" :key="course.id" class="card course-card">
        <div class="course-img">
          <img :src="course.image" :alt="course.title" />
        </div>
        <div class="course-body">
          <h3>{{ course.title }}</h3>
          <p class="course-meta">
            {{ course.credits }} credits · {{ course.day }} · {{ course.time }}
          </p>

          <div class="course-footer">
            <template v-if="course.enrolled || course.status === 'Registered'">
              <span class="pill gray">Registered</span>
              <button class="action-btn red" @click="drop(course)">Drop</button>
            </template>

            <template v-else-if="course.status === 'Full'">
              <span class="pill red">Full</span>
              <button class="action-btn gray" disabled>Waitlist</button>
            </template>

            <template v-else>
              <span class="pill green">Open</span>
              <button class="action-btn green" @click="enroll(course)">Enroll</button>
            </template>
          </div>
        </div>
      </article>
    </section>
  </div>
</template>

<style scoped>
.card {
  background: #fff;
  border: 1px solid #e6dfd5;
  border-radius: 14px;
  padding: 20px 24px;
}
.status-card h2 {
  margin: 0 0 12px;
  font-size: 20px;
  color: #1f1a17;
}
.status-pill-row {
  margin-bottom: 10px;
}
.muted {
  margin: 4px 0;
  color: #6b635b;
  font-size: 14px;
}
.muted.small {
  margin-top: 12px;
  font-size: 13px;
}
.credits-card {
  margin-top: 16px;
}
.credits-head {
  display: flex;
  justify-content: space-between;
  font-size: 14px;
  margin-bottom: 10px;
}
.progress-track {
  height: 10px;
  background: #e9e2d9;
  border-radius: 999px;
  overflow: hidden;
}
.progress-fill {
  height: 100%;
  background: #93331a;
  border-radius: 999px;
  transition: width 0.25s ease;
}
.filters-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 12px;
  margin: 22px 0;
}
.filter-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.filter-field label {
  font-size: 12px;
  font-weight: 700;
  color: #2d2622;
}
.filter-field input,
.filter-field select {
  height: 42px;
  padding: 0 12px;
  border: 1px solid #d9d1c5;
  border-radius: 10px;
  background: #fff;
  font-size: 14px;
}
.courses-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}
.course-card {
  padding: 0;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.course-img {
  height: 150px;
  background: #eee;
}
.course-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.course-body {
  padding: 16px;
  display: flex;
  flex-direction: column;
  flex: 1;
}
.course-body h3 {
  margin: 0;
  font-size: 16px;
  color: #1f1a17;
}
.course-meta {
  margin: 6px 0 18px;
  font-size: 12.5px;
  color: #776f67;
}
.course-footer {
  margin-top: auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.pill {
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
  border: 1px solid;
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
  color: #57534e;
  border-color: #d6d3d1;
  background: #f5f5f4;
}
.action-btn {
  padding: 7px 14px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  background: #fff;
  border: 1px solid;
  cursor: pointer;
}
.action-btn.green {
  color: #15803d;
  border-color: #15803d;
}
.action-btn.red {
  color: #b91c1c;
  border-color: #b91c1c;
}
.action-btn.gray {
  color: #57534e;
  border-color: #a8a29e;
  cursor: not-allowed;
}
@media (max-width: 1024px) {
  .courses-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 640px) {
  .filters-grid,
  .courses-grid {
    grid-template-columns: 1fr;
  }
}
</style>