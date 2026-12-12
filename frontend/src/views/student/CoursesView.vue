<script setup lang="ts">
import { computed, inject, onMounted, ref, watch, type Ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import api from "../../services/api";

const router = useRouter();
const route = useRoute();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

interface CourseCard {
  id: number;
  code: string;
  title: string;
  department: string;
  instructor: string;
  credits: number;
  enrolled: number;
  capacity: number;
  schedule: string;
  room: string;
  status: "open" | "full" | "closed";
  description: string;
  fromApi: boolean;
}

const fallbackCourses: CourseCard[] = [
  {
    id: 101,
    code: "CS301",
    title: "Algorithms & Data Structures",
    department: "Computer Science",
    instructor: "Dr. Sokha Meas",
    credits: 3,
    enrolled: 28,
    capacity: 35,
    schedule: "Mon & Wed · 08:00 – 09:30",
    room: "Building B · Room 204",
    status: "open",
    description:
      "Design and analysis of efficient algorithms including dynamic programming, graph traversal, and complexity proofs.",
    fromApi: false,
  },
  {
    id: 102,
    code: "CS315",
    title: "Database Systems & SQL",
    department: "Computer Science",
    instructor: "Prof. Dara Kem",
    credits: 3,
    enrolled: 31,
    capacity: 35,
    schedule: "Tue & Thu · 10:00 – 11:30",
    room: "Lab C · Room 102",
    status: "open",
    description:
      "Relational modeling, query optimization, indexing, transactions, and distributed database fundamentals.",
    fromApi: false,
  },
  {
    id: 103,
    code: "CS340",
    title: "Human-Computer Interaction",
    department: "Information Technology",
    instructor: "Ms. Sreypov Chhim",
    credits: 3,
    enrolled: 22,
    capacity: 30,
    schedule: "Mon & Wed · 13:30 – 15:00",
    room: "Design Studio 3A",
    status: "open",
    description:
      "User research, wireframing, Figma prototyping, accessibility standards, and usability evaluation.",
    fromApi: false,
  },
  {
    id: 104,
    code: "IT220",
    title: "Web Application Engineering",
    department: "Information Technology",
    instructor: "Mr. Virak Seng",
    credits: 4,
    enrolled: 35,
    capacity: 35,
    schedule: "Tue & Thu · 13:30 – 15:30",
    room: "Lab A · Room 305",
    status: "full",
    description:
      "Full-stack web development with Vue, TypeScript, Laravel REST APIs, authentication, and deployment.",
    fromApi: false,
  },
  {
    id: 105,
    code: "BA210",
    title: "Principles of Management",
    department: "Business Administration",
    instructor: "Dr. Bopha Lim",
    credits: 3,
    enrolled: 19,
    capacity: 40,
    schedule: "Fri · 08:00 – 11:00",
    room: "Hall A · Room 110",
    status: "open",
    description:
      "Organizational strategy, leadership principles, team operations, and decision-making in modern enterprises.",
    fromApi: false,
  },
  {
    id: 106,
    code: "EN205",
    title: "Academic & Technical Writing",
    department: "English Literature",
    instructor: "Mr. James Carter",
    credits: 2,
    enrolled: 24,
    capacity: 30,
    schedule: "Sat · 08:30 – 10:30",
    room: "Building A · Room 208",
    status: "open",
    description:
      "Structured research writing, technical documentation, citation standards, and professional presentations.",
    fromApi: false,
  },
];

const courses = ref<CourseCard[]>([]);
const loading = ref(false);
const isPreview = ref(false);
const search = ref(String(route.query.q || ""));
const selectedDept = ref("All");
const selectedStatus = ref<"all" | "open" | "full">("all");
const enrolledIds = ref<number[]>([]);
const busyId = ref<number | null>(null);
const feedback = ref("");
const isError = ref(false);
const activeCourse = ref<CourseCard | null>(null);

watch(
  () => route.query.q,
  (val) => {
    if (typeof val === "string") search.value = val;
  }
);

const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}"
  )
);

const maxCredits = computed(() => Number(user.value.max_credit || 18));

const enrolledCredits = computed(() =>
  courses.value
    .filter((c) => enrolledIds.value.includes(c.id))
    .reduce((sum, c) => sum + c.credits, 0)
);

const normalizeCourse = (raw: any): CourseCard => {
  const cap = Number(raw.capacity || 35);
  const enr = Number(raw.enrolled_count || 0);
  const firstSched = Array.isArray(raw.schedules) ? raw.schedules[0] : null;
  const schedLabel = firstSched
    ? `${firstSched.day_of_week || "TBA"} · ${firstSched.start_time || ""}${
        firstSched.end_time ? ` – ${firstSched.end_time}` : ""
      }`
    : "Schedule TBA";

  let status: "open" | "full" | "closed" = "open";
  if (raw.status === "closed") status = "closed";
  else if (raw.status === "full" || enr >= cap) status = "full";

  return {
    id: Number(raw.id),
    code: raw.code || `CRS-${raw.id}`,
    title: raw.title || "Untitled Course",
    department: raw.department?.name || "General Studies",
    instructor: raw.instructor?.name || "Faculty TBA",
    credits: Number(raw.credits || 3),
    enrolled: enr,
    capacity: cap,
    schedule: schedLabel,
    room: firstSched?.room || "Main Campus",
    status,
    description:
      raw.description ||
      "Core academic course offered for the current semester at Chenla University.",
    fromApi: true,
  };
};

const loadCourses = async () => {
  loading.value = true;
  try {
    const res = await api.get("/courses");
    const list = res.data?.data || res.data || [];
    if (Array.isArray(list) && list.length > 0) {
      courses.value = list.map(normalizeCourse);
      isPreview.value = false;
    } else {
      courses.value = fallbackCourses;
      isPreview.value = true;
    }
  } catch {
    courses.value = fallbackCourses;
    isPreview.value = true;
  } finally {
    loading.value = false;
  }
};

const departments = computed(() => {
  const unique = [...new Set(courses.value.map((c) => c.department).filter(Boolean))];
  return ["All", ...unique];
});

const filteredCourses = computed(() => {
  const q = search.value.trim().toLowerCase();
  return courses.value.filter((c) => {
    const matchQuery =
      !q ||
      c.code.toLowerCase().includes(q) ||
      c.title.toLowerCase().includes(q) ||
      c.instructor.toLowerCase().includes(q) ||
      c.department.toLowerCase().includes(q);
    const matchDept = selectedDept.value === "All" || c.department === selectedDept.value;
    const matchStatus =
      selectedStatus.value === "all" || c.status === selectedStatus.value;
    return matchQuery && matchDept && matchStatus;
  });
});

const seatPercent = (c: CourseCard) =>
  Math.min(100, Math.round((c.enrolled / Math.max(1, c.capacity)) * 100));

const seatTone = (c: CourseCard) => {
  if (c.status === "full" || c.enrolled >= c.capacity) return "red";
  if (seatPercent(c) >= 80) return "gold";
  return "green";
};

const statusText = (c: CourseCard) => {
  if (c.status === "closed") return lang.value === "EN" ? "Closed" : "បានបិទ";
  if (c.status === "full" || c.enrolled >= c.capacity) {
    return lang.value === "EN" ? "Full" : "ពេញកៅអី";
  }
  if (seatPercent(c) >= 80) {
    return lang.value === "EN" ? "Almost Full" : "ជិតពេញ";
  }
  return lang.value === "EN" ? "Open" : "បើកចុះឈ្មោះ";
};

const handleEnroll = async (course: CourseCard) => {
  if (enrolledIds.value.includes(course.id) || course.status !== "open") return;
  busyId.value = course.id;
  feedback.value = "";
  isError.value = false;

  if (!course.fromApi) {
    enrolledIds.value.push(course.id);
    course.enrolled = Math.min(course.capacity, course.enrolled + 1);
    feedback.value =
      lang.value === "EN"
        ? `Added ${course.code} — ${course.title} to your preview schedule.`
        : `បានចុះឈ្មោះមុខវិជ្ជា ${course.code} — ${course.title} ដោយជោគជ័យ។`;
    busyId.value = null;
    return;
  }

  try {
    await api.post("/enrollments", { course_id: course.id });
    enrolledIds.value.push(course.id);
    course.enrolled = Math.min(course.capacity, course.enrolled + 1);
    feedback.value =
      lang.value === "EN"
        ? `Successfully enrolled in ${course.code} — ${course.title}.`
        : `បានចុះឈ្មោះមុខវិជ្ជា ${course.code} — ${course.title} ដោយជោគជ័យ។`;
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.error ||
      err.response?.data?.message ||
      (lang.value === "EN"
        ? "Unable to enroll in this course."
        : "មិនអាចចុះឈ្មោះមុខវិជ្ជានេះបានទេ។");
  } finally {
    busyId.value = null;
  }
};

onMounted(loadCourses);
</script>

<template>
  <div class="courses-page">
    <!-- Top Banner -->
    <section class="hero-card">
      <div class="hero-left">
        <div class="term-chip">
          <span class="dot"></span>
          <span>
            {{
              lang === "EN"
                ? "Academic Year 2026–2027 · Semester 1 Registration"
                : "ឆ្នាំសិក្សា ២០២៦–២០២៧ · ការចុះឈ្មោះមុខវិជ្ជា ឆមាសទី ១"
            }}
          </span>
        </div>
        <h1 class="hero-title">
          {{ lang === "EN" ? "Course Catalog" : "បញ្ជីមុខវិជ្ជាសិក្សា" }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? "Explore available classes, inspect schedules and seat counts, and enroll directly."
              : "ស្វែងរកមុខវិជ្ជាដែលបើកបង្រៀន ពិនិត្យកាលវិភាគ និងចំនួនកៅអី រួចចុះឈ្មោះរៀនដោយផ្ទាល់។"
          }}
        </p>
      </div>

      <div class="hero-right">
        <div class="credit-pill">
          <span class="credit-label">
            {{ lang === "EN" ? "Credits Selected" : "ក្រេឌីតបានជ្រើស" }}
          </span>
          <strong>{{ enrolledCredits }} / {{ maxCredits }}</strong>
        </div>
        <button
          type="button"
          class="btn-maroon"
          @click="router.push('/student/schedule')"
        >
          <span>{{ lang === "EN" ? "My Schedule" : "កាលវិភាគរបស់ខ្ញុំ" }}</span>
          <span aria-hidden="true">→</span>
        </button>
      </div>
    </section>

    <!-- Feedback / Preview Notice -->
    <div v-if="feedback" class="banner-alert" :class="{ error: isError }">
      {{ feedback }}
    </div>

    <div v-if="isPreview" class="preview-note">
      <span>ℹ️</span>
      <span>
        {{
          lang === "EN"
            ? "Showing sample catalog courses because no courses have been published in the database yet."
            : "កំពុងបង្ហាញមុខវិជ្ជាគំរូ ដោយសារមិនទាន់មានទិន្នន័យមុខវិជ្ជាក្នុងមូលដ្ឋានទិន្នន័យនៅឡើយ។"
        }}
      </span>
    </div>

    <!-- Search & Filter Bar -->
    <section class="filter-card">
      <div class="filter-top">
        <div class="search-wrap">
          <svg class="search-ic" width="16" height="16" viewBox="0 0 24 24" fill="none">
            <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8" />
            <path d="M20 20L16.5 16.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
          </svg>
          <input
            v-model="search"
            type="text"
            :placeholder="
              lang === 'EN'
                ? 'Search by code, course title, or instructor...'
                : 'ស្វែងរកតាមកូដ ឈ្មោះមុខវិជ្ជា ឬឈ្មោះសាស្ត្រាចារ្យ...'
            "
          />
        </div>

        <div class="status-tabs">
          <button
            type="button"
            class="status-tab"
            :class="{ active: selectedStatus === 'all' }"
            @click="selectedStatus = 'all'"
          >
            {{ lang === "EN" ? "All" : "ទាំងអស់" }} ({{ courses.length }})
          </button>
          <button
            type="button"
            class="status-tab"
            :class="{ active: selectedStatus === 'open' }"
            @click="selectedStatus = 'open'"
          >
            {{ lang === "EN" ? "Open" : "បើកចុះឈ្មោះ" }}
          </button>
          <button
            type="button"
            class="status-tab"
            :class="{ active: selectedStatus === 'full' }"
            @click="selectedStatus = 'full'"
          >
            {{ lang === "EN" ? "Full" : "ពេញកៅអី" }}
          </button>
        </div>
      </div>

      <div class="dept-pills">
        <button
          v-for="dept in departments"
          :key="dept"
          type="button"
          class="dept-pill"
          :class="{ active: selectedDept === dept }"
          @click="selectedDept = dept"
        >
          {{ dept === "All" && lang === "KM" ? "គ្រប់មហាវិទ្យាល័យ" : dept }}
        </button>
      </div>
    </section>

    <!-- Loading / Empty -->
    <div v-if="loading" class="empty-card">
      {{ lang === "EN" ? "Loading courses..." : "កំពុងទាញយកមុខវិជ្ជា..." }}
    </div>

    <div v-else-if="filteredCourses.length === 0" class="empty-card">
      {{
        lang === "EN"
          ? "No courses match your current search or filters."
          : "មិនមានមុខវិជ្ជាត្រូវនឹងការស្វែងរករបស់អ្នកទេ។"
      }}
    </div>

    <!-- Course Cards Grid -->
    <section v-else class="courses-grid">
      <article v-for="course in filteredCourses" :key="course.id" class="course-card">
        <div class="card-top">
          <div class="code-row">
            <span class="course-code">{{ course.code }}</span>
            <span class="credit-tag">
              {{ course.credits }} {{ lang === "EN" ? "Credits" : "ក្រេឌីត" }}
            </span>
          </div>
          <span class="status-pill" :class="seatTone(course)">
            {{ statusText(course) }}
          </span>
        </div>

        <h2 class="course-title">{{ course.title }}</h2>
        <div class="course-dept">{{ course.department }}</div>
        <p class="course-desc">{{ course.description }}</p>

        <div class="meta-list">
          <div class="meta-item">
            <span class="meta-ic">👤</span>
            <span>{{ course.instructor }}</span>
          </div>
          <div class="meta-item">
            <span class="meta-ic">🕒</span>
            <span>{{ course.schedule }}</span>
          </div>
          <div class="meta-item">
            <span class="meta-ic">📍</span>
            <span>{{ course.room }}</span>
          </div>
        </div>

        <div class="seat-box">
          <div class="seat-head">
            <span>{{ lang === "EN" ? "Seat Availability" : "ចំនួនកៅអីសិក្សា" }}</span>
            <strong>{{ course.enrolled }} / {{ course.capacity }}</strong>
          </div>
          <div class="seat-track">
            <div
              class="seat-fill"
              :class="seatTone(course)"
              :style="{ width: `${seatPercent(course)}%` }"
            ></div>
          </div>
        </div>

        <div class="card-actions">
          <button type="button" class="btn-outline" @click="activeCourse = course">
            {{ lang === "EN" ? "View Details" : "មើលព័ត៌មានលម្អិត" }}
          </button>

          <button
            v-if="enrolledIds.includes(course.id)"
            type="button"
            class="btn-enrolled"
            disabled
          >
            {{ lang === "EN" ? "Enrolled ✓" : "បានចុះឈ្មោះ ✓" }}
          </button>

          <button
            v-else
            type="button"
            class="btn-enroll"
            :disabled="course.status !== 'open' || busyId === course.id"
            @click="handleEnroll(course)"
          >
            {{
              busyId === course.id
                ? lang === "EN"
                  ? "Enrolling..."
                  : "កំពុងចុះឈ្មោះ..."
                : course.status !== "open"
                  ? lang === "EN"
                    ? "Class Full"
                    : "ពេញកៅអី"
                  : lang === "EN"
                    ? "Enroll Now"
                    : "ចុះឈ្មោះរៀន"
            }}
          </button>
        </div>
      </article>
    </section>

    <!-- Course Detail Modal -->
    <div v-if="activeCourse" class="modal-backdrop" @click.self="activeCourse = null">
      <div class="modal-card">
        <div class="modal-head">
          <div>
            <span class="course-code">{{ activeCourse.code }}</span>
            <h3>{{ activeCourse.title }}</h3>
          </div>
          <button type="button" class="close-btn" @click="activeCourse = null">✕</button>
        </div>

        <p class="modal-desc">{{ activeCourse.description }}</p>

        <dl class="detail-grid">
          <div>
            <dt>{{ lang === "EN" ? "Department" : "មហាវិទ្យាល័យ / ដេប៉ាតឺម៉ង់" }}</dt>
            <dd>{{ activeCourse.department }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Instructor" : "សាស្ត្រាចារ្យ" }}</dt>
            <dd>{{ activeCourse.instructor }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Schedule" : "កាលវិភាគ" }}</dt>
            <dd>{{ activeCourse.schedule }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Classroom" : "បន្ទប់រៀន" }}</dt>
            <dd>{{ activeCourse.room }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Credits" : "ក្រេឌីត" }}</dt>
            <dd>{{ activeCourse.credits }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Seats" : "កៅអី" }}</dt>
            <dd>{{ activeCourse.enrolled }} / {{ activeCourse.capacity }}</dd>
          </div>
        </dl>

        <div class="modal-actions">
          <button type="button" class="btn-outline" @click="activeCourse = null">
            {{ lang === "EN" ? "Close" : "បិទ" }}
          </button>
          <button
            type="button"
            class="btn-maroon"
            :disabled="
              enrolledIds.includes(activeCourse.id) ||
              activeCourse.status !== 'open' ||
              busyId === activeCourse.id
            "
            @click="handleEnroll(activeCourse)"
          >
            {{
              enrolledIds.includes(activeCourse.id)
                ? lang === "EN"
                  ? "Enrolled ✓"
                  : "បានចុះឈ្មោះ ✓"
                : lang === "EN"
                  ? "Enroll in Course"
                  : "ចុះឈ្មោះមុខវិជ្ជានេះ"
            }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.courses-page {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

/* Hero Card */
.hero-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.4rem 1.65rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  box-shadow: 0 4px 16px rgba(34, 24, 20, 0.03);
}

.term-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #fbf4f4;
  border: 1px solid #f0dede;
  color: #7b1e22;
  font-size: 0.73rem;
  font-weight: 600;
  border-radius: 999px;
  padding: 0.24rem 0.72rem;
  margin-bottom: 0.65rem;
}

.term-chip .dot {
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

.hero-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-shrink: 0;
}

.credit-pill {
  background: #faf7f2;
  border: 1px solid #e6dfd5;
  border-radius: 12px;
  padding: 0.45rem 0.85rem;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  line-height: 1.2;
}

.credit-label {
  font-size: 0.66rem;
  font-weight: 600;
  color: #8c837a;
}

.credit-pill strong {
  font-size: 0.92rem;
  color: #7b1e22;
}

.btn-maroon {
  height: 40px;
  padding: 0 1.1rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #7d1d21 100%);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  cursor: pointer;
  box-shadow: 0 5px 14px rgba(101, 22, 25, 0.18);
}

.btn-maroon:hover:not(:disabled) {
  filter: brightness(1.07);
}

.btn-maroon:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Alerts */
.banner-alert {
  padding: 0.75rem 1rem;
  border-radius: 11px;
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

.preview-note {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.6rem 0.95rem;
  border-radius: 10px;
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
  font-size: 0.78rem;
  font-weight: 500;
}

/* Filter Card */
.filter-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 15px;
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.filter-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.search-wrap {
  position: relative;
  flex: 1;
  min-width: 240px;
  display: flex;
  align-items: center;
}

.search-ic {
  position: absolute;
  left: 0.85rem;
  color: #8c837a;
}

.search-wrap input {
  width: 100%;
  height: 40px;
  padding: 0 0.9rem 0 2.4rem;
  border-radius: 10px;
  border: 1px solid #e2dbd0;
  background: #faf9f6;
  font-size: 0.84rem;
  color: #1f1a17;
  outline: none;
}

.search-wrap input:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.status-tabs {
  display: inline-flex;
  background: #f4f0e8;
  border-radius: 10px;
  padding: 3px;
  gap: 3px;
}

.status-tab {
  height: 34px;
  padding: 0 0.85rem;
  border: none;
  border-radius: 8px;
  background: transparent;
  color: #6b635b;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.status-tab.active {
  background: #ffffff;
  color: #651619;
  box-shadow: 0 2px 5px rgba(34, 24, 20, 0.08);
}

.dept-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.dept-pill {
  padding: 0.34rem 0.8rem;
  border-radius: 999px;
  border: 1px solid #e5dfd5;
  background: #faf9f6;
  color: #57534e;
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}

.dept-pill:hover {
  border-color: #c7b8ab;
}

.dept-pill.active {
  background: #651619;
  border-color: #651619;
  color: #ffffff;
}

/* Course Cards Grid */
.courses-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.1rem;
}

.course-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
  box-shadow: 0 4px 14px rgba(34, 24, 20, 0.025);
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.course-card:hover {
  transform: translateY(-2px);
  border-color: #d9cfc3;
  box-shadow: 0 10px 24px rgba(34, 24, 20, 0.06);
}

.card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.code-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.course-code {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  color: #7b1e22;
  background: #fdf2f2;
  border: 1px solid #f4d8d8;
  border-radius: 7px;
  padding: 0.18rem 0.55rem;
}

.credit-tag {
  font-size: 0.71rem;
  font-weight: 600;
  color: #6b635b;
  background: #f4f0e8;
  border-radius: 7px;
  padding: 0.18rem 0.5rem;
}

.status-pill {
  font-size: 0.69rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.18rem 0.6rem;
}

.status-pill.green {
  background: #dcfce7;
  color: #15803d;
}

.status-pill.gold {
  background: #fef3c7;
  color: #a16207;
}

.status-pill.red {
  background: #fee2e2;
  color: #b91c1c;
}

.course-title {
  margin: 0.1rem 0 0;
  font-size: 1.02rem;
  font-weight: 800;
  color: #1f1a17;
  line-height: 1.3;
}

.course-dept {
  font-size: 0.76rem;
  font-weight: 600;
  color: #8c837a;
  margin-top: -0.35rem;
}

.course-desc {
  margin: 0;
  font-size: 0.8rem;
  color: #57534e;
  line-height: 1.5;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.meta-list {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  padding: 0.65rem 0.75rem;
  background: #faf9f6;
  border: 1px solid #f0ebe3;
  border-radius: 10px;
  font-size: 0.76rem;
  color: #44403c;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.seat-box {
  margin-top: auto;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.seat-head {
  display: flex;
  justify-content: space-between;
  font-size: 0.73rem;
  color: #78716c;
}

.seat-head strong {
  color: #292524;
}

.seat-track {
  height: 6px;
  border-radius: 999px;
  background: #f0ebe3;
  overflow: hidden;
}

.seat-fill {
  height: 100%;
  border-radius: 999px;
}

.seat-fill.green {
  background: #16a34a;
}

.seat-fill.gold {
  background: #d97706;
}

.seat-fill.red {
  background: #dc2626;
}

.card-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.55rem;
  margin-top: 0.2rem;
}

.btn-outline {
  height: 36px;
  border-radius: 9px;
  border: 1px solid #e2dbd0;
  background: #ffffff;
  color: #292524;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-outline:hover {
  background: #f6f4ef;
}

.btn-enroll {
  height: 36px;
  border-radius: 9px;
  border: none;
  background: #6c181b;
  color: #ffffff;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-enroll:hover:not(:disabled) {
  background: #531214;
}

.btn-enroll:disabled {
  background: #d6cfc7;
  color: #78716c;
  cursor: not-allowed;
}

.btn-enrolled {
  height: 36px;
  border-radius: 9px;
  border: 1px solid #bbf7d0;
  background: #ecfdf5;
  color: #15803d;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: default;
}

.empty-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 14px;
  padding: 2.5rem;
  text-align: center;
  color: #78716c;
  font-size: 0.88rem;
}

/* Modal */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(24, 15, 12, 0.52);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 60;
}

.modal-card {
  width: 100%;
  max-width: 500px;
  background: #ffffff;
  border-radius: 16px;
  padding: 1.4rem 1.55rem;
  box-shadow: 0 20px 44px rgba(0, 0, 0, 0.24);
}

.modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.75rem;
}

.modal-head h3 {
  margin: 0.4rem 0 0;
  font-size: 1.15rem;
  font-weight: 800;
  color: #1f1a17;
}

.close-btn {
  background: transparent;
  border: none;
  font-size: 1rem;
  color: #78716c;
  cursor: pointer;
}

.modal-desc {
  margin: 0 0 1rem;
  font-size: 0.84rem;
  line-height: 1.55;
  color: #57534e;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem 1rem;
  background: #faf9f6;
  border: 1px solid #ece6dc;
  border-radius: 12px;
  padding: 0.9rem 1rem;
  margin: 0 0 1.1rem;
}

.detail-grid dt {
  font-size: 0.7rem;
  font-weight: 700;
  color: #8c837a;
}

.detail-grid dd {
  margin: 2px 0 0;
  font-size: 0.82rem;
  font-weight: 600;
  color: #1f1a17;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
}

.modal-actions .btn-outline {
  padding: 0 1rem;
}

@media (max-width: 1024px) {
  .courses-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .courses-grid {
    grid-template-columns: 1fr;
  }
}
</style>
