<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, provide, ref } from "vue";
import { useRouter } from "vue-router";
import api from "../services/api";
import { clearStudentSession, getStudentUser } from "../services/authSession";
import Footer from "./Footer.vue";

const router = useRouter();

const savedLang = localStorage.getItem("clu_lang");
const lang = ref<"EN" | "KM">(savedLang === "KM" ? "KM" : "EN");
const searchQuery = ref("");
const searchInputRef = ref<HTMLInputElement | null>(null);
const searchWrapRef = ref<HTMLElement | null>(null);
const searchOpen = ref(false);
const searchLoaded = ref(false);
const searchLoading = ref(false);
const allCourses = ref<any[]>([]);
const allSchedules = ref<any[]>([]);
const allInstructors = ref<any[]>([]);
const mobileSearchOpen = ref(false);
const menuOpen = ref(false);
const menuRef = ref<HTMLElement | null>(null);

interface SearchResultItem {
  id: string;
  category: "course" | "schedule" | "instructor" | "page";
  badgeEn: string;
  badgeKm: string;
  title: string;
  sub: string;
  to: string;
  query?: Record<string, string>;
}

const programTranslations: Record<string, string> = {
  "Computer Science": "វិទ្យាសាស្ត្រកុំព្យូទ័រ",
  "Information Technology": "ព័ត៌មានវិទ្យា",
  "Business Administration": "គ្រប់គ្រងពាណិជ្ជកម្ម",
  "Accounting & Finance": "គណនេយ្យ និងហិរញ្ញវត្ថុ",
  "English Literature": "អក្សរសាស្ត្រអង់គ្លេស",
  "Law & Public Administration": "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ",
};

const dayNamesKm: Record<number, string> = {
  1: "ច័ន្ទ", 2: "អង្គារ", 3: "ពុធ", 4: "ព្រហស្បតិ៍", 5: "សុក្រ", 6: "សៅរ៍", 7: "អាទិត្យ",
};
const dayNamesEn: Record<number, string> = {
  1: "Mon", 2: "Tue", 3: "Wed", 4: "Thu", 5: "Fri", 6: "Sat", 7: "Sun",
};

const loadSearchIndex = async () => {
  if (searchLoaded.value || searchLoading.value) return;
  searchLoading.value = true;
  try {
    const [cRes, sRes, iRes] = await Promise.all([
      api.get("/courses").catch(() => ({ data: { data: [] } })),
      api.get("/course-schedules").catch(() => ({ data: { data: [] } })),
      api.get("/instructors").catch(() => ({ data: { data: [] } })),
    ]);
    allCourses.value = cRes.data?.data || [];
    allSchedules.value = sRes.data?.data || [];
    allInstructors.value = iRes.data?.data || [];
    searchLoaded.value = true;
  } finally {
    searchLoading.value = false;
  }
};

const openSearchDropdown = () => {
  searchOpen.value = true;
  loadSearchIndex();
};

const quickPages = [
  {
    to: "/student/courses",
    en: "Courses Catalog",
    km: "បញ្ជីមុខវិជ្ជាសិក្សា",
    keywords: "course courses catalog subject មុខវិជ្ជា សិក្សា ក្រេឌីត",
  },
  {
    to: "/student/application",
    en: "Admission Application",
    km: "ពាក្យស្នើសុំចូលរៀន",
    keywords: "apply application register admission ពាក្យស្នើសុំ ចុះឈ្មោះ ចូលរៀន ឯកសារ",
  },
  {
    to: "/student/schedule",
    en: "My Class Schedule",
    km: "កាលវិភាគសិក្សា",
    keywords: "schedule timetable class room time កាលវិភាគ ម៉ោងសិក្សា បន្ទប់រៀន",
  },
  {
    to: "/student/admission",
    en: "Admission Status",
    km: "ស្ថានភាពចូលរៀន",
    keywords: "status admission result approved pending ស្ថានភាព លទ្ធផល ចូលរៀន",
  },
  {
    to: "/student/fees",
    en: "Tuition & Fees",
    km: "ថ្លៃសិក្សា និងការបង់ប្រាក់",
    keywords: "fee fees tuition payment price ថ្លៃសិក្សា តម្លៃសិក្សា បង់ប្រាក់",
  },
  {
    to: "/student/profile",
    en: "My Profile",
    km: "ប្រវត្តិរូបនិស្សិត",
    keywords: "profile account settings ប្រវត្តិរូប គណនី",
  },
];

const searchResults = computed<SearchResultItem[]>(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) {
    return quickPages.map((p) => ({
      id: `page-${p.to}`,
      category: "page",
      badgeEn: "Page",
      badgeKm: "ទំព័រ",
      title: lang.value === "EN" ? p.en : p.km,
      sub: lang.value === "EN" ? p.km : p.en,
      to: p.to,
    }));
  }

  const results: SearchResultItem[] = [];

  // 1. Courses
  for (const c of allCourses.value) {
    const rawMajor = c.program?.name || c.department?.name || "";
    const kmMajor = programTranslations[rawMajor] || rawMajor;
    const hay = `${c.code || ""} ${c.title || ""} ${rawMajor} ${kmMajor} ${c.semester?.name || ""}`.toLowerCase();
    if (hay.includes(q)) {
      results.push({
        id: `course-${c.id}`,
        category: "course",
        badgeEn: "Course",
        badgeKm: "មុខវិជ្ជា",
        title: `${c.code ? c.code + " · " : ""}${c.title}`,
        sub: `${lang.value === "KM" ? kmMajor : rawMajor} · ${c.credits || 3} credits`,
        to: "/student/courses",
        query: { q: c.code || c.title },
      });
    }
  }

  // 2. Schedules
  for (const s of allSchedules.value) {
    const subj = s.subject_name || s.course?.title || "";
    const inst = s.instructor?.name || s.course?.instructor?.name || "";
    const room = `${s.classroom?.building || ""} ${s.classroom?.room_number || ""}`.trim();
    const dayKm = dayNamesKm[Number(s.day_of_week)] || "";
    const dayEn = dayNamesEn[Number(s.day_of_week)] || "";
    const time = `${String(s.start_time || "").slice(0, 5)}–${String(s.end_time || "").slice(0, 5)}`;
    const hay = `${subj} ${inst} ${room} ${dayKm} ${dayEn} ${s.degree_level || ""} ${time}`.toLowerCase();
    if (hay.includes(q)) {
      results.push({
        id: `sched-${s.id}`,
        category: "schedule",
        badgeEn: "Schedule",
        badgeKm: "កាលវិភាគ",
        title: subj || "Scheduled Class",
        sub: `${lang.value === "KM" ? dayKm : dayEn} ${time}${room ? ` · ${room}` : ""}${inst ? ` · ${inst}` : ""}`,
        to: "/student/schedule",
      });
    }
  }

  // 3. Instructors
  for (const i of allInstructors.value) {
    const rawMajor = i.program?.name || "";
    const kmMajor = programTranslations[rawMajor] || rawMajor;
    const hay = `${i.name || ""} ${i.phone || ""} ${rawMajor} ${kmMajor}`.toLowerCase();
    if (hay.includes(q)) {
      results.push({
        id: `inst-${i.id}`,
        category: "instructor",
        badgeEn: "Instructor",
        badgeKm: "សាស្ត្រាចារ្យ",
        title: i.name,
        sub: `${lang.value === "KM" ? kmMajor : rawMajor}${i.phone ? ` · ${i.phone}` : ""}`,
        to: "/student/schedule",
      });
    }
  }

  // 4. Portal Pages
  for (const p of quickPages) {
    if (`${p.en} ${p.km} ${p.keywords}`.toLowerCase().includes(q)) {
      results.push({
        id: `page-${p.to}`,
        category: "page",
        badgeEn: "Page",
        badgeKm: "ទំព័រ",
        title: lang.value === "EN" ? p.en : p.km,
        sub: lang.value === "EN" ? p.km : p.en,
        to: p.to,
      });
    }
  }

  return results.slice(0, 10);
});

const selectSearchResult = (item: SearchResultItem) => {
  searchOpen.value = false;
  mobileSearchOpen.value = false;
  router.push(item.query ? { path: item.to, query: item.query } : { path: item.to });
};

const toggleLanguage = () => {
  lang.value = lang.value === "EN" ? "KM" : "EN";
  localStorage.setItem("clu_lang", lang.value);
};

provide("lang", lang);

const user = computed(() => getStudentUser());

const displayName = computed(() => user.value.user_name || "Student");
const displayEmail = computed(() => user.value.email || "student@chenla.edu.kh");

const initials = computed(() => {
  const parts = String(displayName.value).trim().split(/\s+/);
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
  }
  return String(displayName.value).slice(0, 2).toUpperCase() || "ST";
});

const tabs = [
  { to: "/student/courses", en: "Courses", km: "មុខវិជ្ជា" },
  { to: "/student/application", en: "Application", km: "ពាក្យស្នើសុំ" },
  { to: "/student/schedule", en: "My Schedule", km: "កាលវិភាគ" },
  { to: "/student/admission", en: "Admission Status", km: "ស្ថានភាពចូលរៀន" },
  { to: "/student/fees", en: "Fees", km: "ថ្លៃសិក្សា" },
  { to: "/student/profile", en: "Profile", km: "ប្រវត្តិរូប" },
];

const mobileNav = [
  { to: "/student/courses", en: "Courses", km: "មុខវិជ្ជា", icon: "book" },
  { to: "/student/admission", en: "Admission", km: "ចូលរៀន", icon: "list" },
  { to: "/student/schedule", en: "Schedule", km: "កាលវិភាគ", icon: "calendar" },
  { to: "/student/fees", en: "Fees", km: "ថ្លៃសិក្សា", icon: "wallet" },
  { to: "/student/profile", en: "Profile", km: "ប្រវត្តិរូប", icon: "user" },
];

const handleSearch = () => {
  const q = searchQuery.value.trim();
  if (!q) return;
  if (searchResults.value.length > 0) {
    selectSearchResult(searchResults.value[0]);
    return;
  }
  searchOpen.value = false;
  mobileSearchOpen.value = false;
  router.push({ path: "/student/courses", query: { q } });
};

const signOut = async () => {
  menuOpen.value = false;
  try {
    await api.post("/logout");
  } catch {
    // Clear local session even if token already expired
  } finally {
    clearStudentSession();
    router.push("/login");
  }
};

const handleOutsideClick = (e: MouseEvent) => {
  if (menuOpen.value && menuRef.value && !menuRef.value.contains(e.target as Node)) {
    menuOpen.value = false;
  }
  if (searchOpen.value && searchWrapRef.value && !searchWrapRef.value.contains(e.target as Node)) {
    searchOpen.value = false;
  }
};

const handleKeydown = (e: KeyboardEvent) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
    e.preventDefault();
    searchInputRef.value?.focus();
  }
};

onMounted(() => {
  document.addEventListener("click", handleOutsideClick);
  window.addEventListener("keydown", handleKeydown);
});

onBeforeUnmount(() => {
  document.removeEventListener("click", handleOutsideClick);
  window.removeEventListener("keydown", handleKeydown);
});
</script>

<template>
  <div class="student-shell">
    <header class="student-header">
      <div class="header-inner">
        <!-- Top Row -->
        <div class="top-row">
          <router-link to="/student/courses" class="brand">
            <div class="brand-crest">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path
                  d="M12 3L4 6.5V11.8C4 16.5 7.4 20.6 12 22C16.6 20.6 20 16.5 20 11.8V6.5L12 3Z"
                  stroke="#F0C05A"
                  stroke-width="1.8"
                  fill="rgba(240,192,90,0.16)"
                />
                <path
                  d="M12 8V16M9 11H15"
                  stroke="#F0C05A"
                  stroke-width="1.6"
                  stroke-linecap="round"
                />
              </svg>
            </div>
            <div class="brand-meta">
              <div class="brand-title-row">
                <span class="uni-title">
                  {{ lang === "EN" ? "Chenla University" : "សាកលវិទ្យាល័យ ចេនឡា" }}
                </span>
                <span class="portal-badge">
                  {{ lang === "EN" ? "STUDENT PORTAL" : "ប្រព័ន្ធនិស្សិត" }}
                </span>
              </div>
              <div class="term-sub">
                {{
                  lang === "EN"
                    ? "Academic Year 2026–2027 · Phnom Penh Campus"
                    : "ឆ្នាំសិក្សា ២០២៦–២០២៧ · សាខាភ្នំពេញ"
                }}
              </div>
            </div>
          </router-link>

          <!-- Center Search Bar -->
          <div ref="searchWrapRef" class="search-wrap-outer">
            <form class="search-box" @submit.prevent="handleSearch">
              <svg class="search-ic" width="15" height="15" viewBox="0 0 24 24" fill="none">
                <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8" />
                <path
                  d="M20 20L16.5 16.5"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                />
              </svg>
              <input
                ref="searchInputRef"
                v-model="searchQuery"
                type="text"
                @focus="openSearchDropdown"
                @input="openSearchDropdown"
                :placeholder="
                  lang === 'EN'
                    ? 'Search courses, schedule, instructors, fees...'
                    : 'ស្វែងរកមុខវិជ្ជា កាលវិភាគ សាស្ត្រាចារ្យ ថ្លៃសិក្សា...'
                "
              />
              <button
                v-if="searchQuery"
                type="button"
                class="search-clear"
                @click="searchQuery = ''; searchInputRef?.focus()"
              >
                ✕
              </button>
            </form>

            <!-- Live Global Search Dropdown -->
            <div v-if="searchOpen" class="search-dropdown">
              <div v-if="searchLoading" class="search-empty">
                {{ lang === "EN" ? "Searching..." : "កំពុងស្វែងរក..." }}
              </div>
              <template v-else-if="searchResults.length">
                <div class="search-drop-head">
                  {{
                    searchQuery.trim()
                      ? lang === "EN"
                        ? `Found ${searchResults.length} result(s)`
                        : `រកឃើញ ${searchResults.length} លទ្ធផល`
                      : lang === "EN"
                        ? "Quick Navigation"
                        : "ស្វែងរករហ័ស"
                  }}
                </div>
                <button
                  v-for="item in searchResults"
                  :key="item.id"
                  type="button"
                  class="search-result-row"
                  @click="selectSearchResult(item)"
                >
                  <span class="sr-badge" :class="item.category">
                    {{ lang === "EN" ? item.badgeEn : item.badgeKm }}
                  </span>
                  <span class="sr-copy">
                    <strong>{{ item.title }}</strong>
                    <small>{{ item.sub }}</small>
                  </span>
                  <span class="sr-arrow">→</span>
                </button>
              </template>
              <div v-else class="search-empty">
                {{
                  lang === "EN"
                    ? `No results found for "${searchQuery}"`
                    : `រកមិនឃើញលទ្ធផលសម្រាប់ "${searchQuery}" ទេ`
                }}
              </div>
            </div>
          </div>

          <!-- Right Actions -->
          <div class="top-actions">
            <router-link
              v-if="user.user_role === 'admin'"
              to="/admin/dashboard"
              class="icon-btn admin-switch"
            >
              {{ lang === "EN" ? "Admin Panel" : "ផ្ទាំងរដ្ឋបាល" }}
            </router-link>

            <button
              type="button"
              class="icon-btn mobile-search-toggle"
              :aria-label="lang === 'EN' ? 'Search' : 'ស្វែងរក'"
              @click="mobileSearchOpen = !mobileSearchOpen"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8" />
                <path d="M20 20L16.5 16.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
              </svg>
            </button>

            <button
              type="button"
              class="icon-btn"
              :title="lang === 'EN' ? 'Switch to Khmer' : 'Switch to English'"
              @click="toggleLanguage"
            >
              {{ lang === "EN" ? "ខ្មែរ" : "EN" }}
            </button>

            <div ref="menuRef" class="user-menu-wrap">
              <button
                type="button"
                class="user-chip"
                @click="menuOpen = !menuOpen"
              >
                <span class="avatar-circle">{{ initials }}</span>
                <span class="user-info">
                  <span class="user-name">{{ displayName }}</span>
                  <span class="user-email">{{ displayEmail }}</span>
                </span>
                <span class="caret" aria-hidden="true">▾</span>
              </button>

              <div v-if="menuOpen" class="user-dropdown">
                <router-link
                  to="/student/profile"
                  class="dropdown-item"
                  @click="menuOpen = false"
                >
                  {{ lang === "EN" ? "My Profile" : "ប្រវត្តិរូប" }}
                </router-link>
                <router-link
                  to="/student/application"
                  class="dropdown-item"
                  @click="menuOpen = false"
                >
                  {{ lang === "EN" ? "My Application" : "ពាក្យស្នើសុំ" }}
                </router-link>
                <button type="button" class="dropdown-item danger" @click="signOut">
                  {{ lang === "EN" ? "Sign Out" : "ចាកចេញ" }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <form
          v-if="mobileSearchOpen"
          class="mobile-search-bar"
          @submit.prevent="handleSearch"
        >
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="
              lang === 'EN'
                ? 'Search courses, schedule, fees...'
                : 'ស្វែងរកមុខវិជ្ជា កាលវិភាគ ថ្លៃសិក្សា...'
            "
          />
          <button type="submit">
            {{ lang === "EN" ? "Go" : "ស្វែងរក" }}
          </button>
        </form>

        <div class="header-divider"></div>

        <!-- Bottom Navigation Row -->
        <nav class="tab-bar">
          <router-link
            v-for="tab in tabs"
            :key="tab.to"
            :to="tab.to"
            class="tab-link"
            active-class="active-tab"
          >
            {{ lang === "EN" ? tab.en : tab.km }}
          </router-link>
        </nav>
      </div>
      <div class="gold-accent"></div>
    </header>

    <main class="page-wrap">
      <router-view />
    </main>

    <Footer />

    <!-- Mobile App-Style Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
      <router-link
        v-for="item in mobileNav"
        :key="item.to"
        :to="item.to"
        class="bottom-item"
        active-class="active"
      >
        <svg v-if="item.icon === 'book'" width="19" height="19" viewBox="0 0 24 24" fill="none">
          <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H12V20H6.5A2.5 2.5 0 0 0 4 22V5.5Z" stroke="currentColor" stroke-width="1.7" />
          <path d="M20 5.5A2.5 2.5 0 0 0 17.5 3H12V20H17.5A2.5 2.5 0 0 1 20 22V5.5Z" stroke="currentColor" stroke-width="1.7" />
        </svg>
        <svg v-else-if="item.icon === 'calendar'" width="19" height="19" viewBox="0 0 24 24" fill="none">
          <rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.7" />
          <path d="M3 10H21M8 3V6M16 3V6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
        </svg>
        <svg v-else-if="item.icon === 'list'" width="19" height="19" viewBox="0 0 24 24" fill="none">
          <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.7" />
          <path d="M8 8H16M8 12H16M8 16H12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
        </svg>
        <svg v-else-if="item.icon === 'wallet'" width="19" height="19" viewBox="0 0 24 24" fill="none">
          <rect x="3" y="6" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.7" />
          <path d="M3 10H21" stroke="currentColor" stroke-width="1.7" />
        </svg>
        <svg v-else width="19" height="19" viewBox="0 0 24 24" fill="none">
          <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7" />
          <path d="M5 20C6.4 16.8 9 15 12 15C15 15 17.6 16.8 19 20" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
        </svg>
        <span>{{ lang === "EN" ? item.en : item.km }}</span>
      </router-link>
    </nav>
  </div>
</template>

<style scoped>
.student-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: #f6f4ef;
  font-family: "Inter", "Kantumruy Pro", system-ui, sans-serif;
  color: #1f1a17;
}

.student-header {
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #4b1013 0%, #63161a 52%, #4b1013 100%);
  color: #ffffff;
  box-shadow: 0 4px 16px rgba(45, 10, 12, 0.16);
}

.header-inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0.75rem 1.5rem 0.65rem;
}

.top-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  text-decoration: none;
  color: #ffffff;
  flex-shrink: 0;
}

.brand-crest {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(240, 192, 90, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.uni-title {
  font-weight: 800;
  font-size: 1rem;
  letter-spacing: -0.01em;
}

.portal-badge {
  font-size: 0.62rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #f0c05a;
  background: rgba(240, 192, 90, 0.14);
  border: 1px solid rgba(240, 192, 90, 0.35);
  border-radius: 999px;
  padding: 0.14rem 0.5rem;
}

.term-sub {
  font-size: 0.7rem;
  color: rgba(255, 255, 255, 0.68);
  margin-top: 2px;
}

.search-wrap-outer {
  flex: 1;
  max-width: 400px;
  position: relative;
}

.search-box {
  width: 100%;
  position: relative;
  display: flex;
  align-items: center;
}

.search-ic {
  position: absolute;
  left: 0.85rem;
  color: rgba(240, 192, 90, 0.75);
  pointer-events: none;
}

.search-box input {
  width: 100%;
  height: 38px;
  padding: 0 2rem 0 2.3rem;
  border-radius: 11px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: rgba(0, 0, 0, 0.22);
  color: #ffffff;
  font-size: 0.8rem;
  outline: none;
  transition: border-color 0.15s, background-color 0.15s;
}

.search-clear {
  position: absolute;
  right: 0.55rem;
  background: transparent;
  border: none;
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.75rem;
  cursor: pointer;
  padding: 0.2rem 0.35rem;
  border-radius: 6px;
}

.search-clear:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.12);
}

.search-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  right: 0;
  background: #ffffff;
  color: #2b1a17;
  border: 1px solid #e6ddd7;
  border-radius: 14px;
  box-shadow: 0 16px 36px rgba(34, 20, 18, 0.22);
  overflow: hidden;
  max-height: 380px;
  overflow-y: auto;
  z-index: 80;
}

.search-drop-head {
  padding: 0.55rem 0.9rem;
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #8c7b74;
  background: #faf7f5;
  border-bottom: 1px solid #f0e8e2;
}

.search-result-row {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.65rem 0.9rem;
  background: #ffffff;
  border: none;
  border-bottom: 1px solid #f4ede8;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.search-result-row:last-child {
  border-bottom: none;
}

.search-result-row:hover {
  background: #fdf6f0;
}

.sr-badge {
  font-size: 0.66rem;
  font-weight: 800;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  flex-shrink: 0;
  white-space: nowrap;
}

.sr-badge.course {
  background: #fbeee9;
  color: #8b2619;
}

.sr-badge.schedule {
  background: #fef3c7;
  color: #92400e;
}

.sr-badge.instructor {
  background: #d1fae5;
  color: #065f46;
}

.sr-badge.page {
  background: #eff6ff;
  color: #1d4ed8;
}

.sr-copy {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.sr-copy strong {
  font-size: 0.82rem;
  font-weight: 700;
  color: #1f1a17;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sr-copy small {
  font-size: 0.72rem;
  color: #7c6b64;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sr-arrow {
  color: #a89990;
  font-size: 0.85rem;
  flex-shrink: 0;
}

.search-empty {
  padding: 1rem;
  text-align: center;
  font-size: 0.8rem;
  color: #7c6b64;
}

.search-box input::placeholder {
  color: rgba(255, 255, 255, 0.58);
}

.search-box input:focus {
  border-color: rgba(240, 192, 90, 0.55);
  background: rgba(0, 0, 0, 0.32);
}

.top-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-shrink: 0;
}

.icon-btn {
  min-width: 36px;
  height: 36px;
  padding: 0 0.6rem;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.09);
  border: 1px solid rgba(255, 255, 255, 0.14);
  color: #ffffff;
  font-size: 0.74rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  cursor: pointer;
}

.icon-btn:hover {
  background: rgba(255, 255, 255, 0.18);
}

.admin-switch {
  background: rgba(240, 192, 90, 0.2);
  border-color: rgba(240, 192, 90, 0.5);
  color: #f0c05a;
}

.user-menu-wrap {
  position: relative;
}

.user-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  background: rgba(0, 0, 0, 0.22);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 999px;
  padding: 0.22rem 0.8rem 0.22rem 0.28rem;
  color: #ffffff;
  cursor: pointer;
  text-align: left;
}

.user-chip:hover {
  background: rgba(0, 0, 0, 0.34);
}

.avatar-circle {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #f3c499;
  color: #4b1013;
  font-size: 0.74rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.user-info {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.user-name {
  font-size: 0.78rem;
  font-weight: 700;
}

.user-email {
  font-size: 0.65rem;
  color: rgba(255, 255, 255, 0.68);
}

.caret {
  font-size: 0.7rem;
  color: rgba(255, 255, 255, 0.75);
  margin-left: 2px;
}

.user-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 190px;
  background: #ffffff;
  border: 1px solid #e6dfd5;
  border-radius: 12px;
  padding: 0.35rem;
  box-shadow: 0 12px 28px rgba(34, 24, 20, 0.16);
  z-index: 40;
  display: flex;
  flex-direction: column;
}

.dropdown-item {
  width: 100%;
  text-align: left;
  padding: 0.55rem 0.75rem;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #292524;
  font-size: 0.82rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.dropdown-item:hover {
  background: #f6f4ef;
}

.dropdown-item.danger {
  color: #b91c1c;
}

.header-divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.1);
  margin: 0.75rem 0 0.6rem;
}

.tab-bar {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  overflow-x: auto;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}

.tab-bar::-webkit-scrollbar {
  display: none;
}

.mobile-search-toggle {
  display: none;
}

.mobile-search-bar {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.7rem;
}

.mobile-search-bar input {
  flex: 1;
  height: 38px;
  padding: 0 0.9rem;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  background: rgba(0, 0, 0, 0.25);
  color: #ffffff;
  font-size: 0.84rem;
  outline: none;
}

.mobile-search-bar input::placeholder {
  color: rgba(255, 255, 255, 0.6);
}

.mobile-search-bar button {
  height: 38px;
  padding: 0 1rem;
  border-radius: 10px;
  border: none;
  background: #f0c05a;
  color: #3d0e11;
  font-size: 0.8rem;
  font-weight: 800;
  cursor: pointer;
}

.mobile-bottom-nav {
  display: none;
}

.tab-link {
  color: rgba(255, 255, 255, 0.86);
  text-decoration: none;
  padding: 0.48rem 0.95rem;
  font-size: 0.8rem;
  font-weight: 600;
  border-radius: 9px;
  white-space: nowrap;
  transition: background-color 0.15s, color 0.15s;
}

.tab-link:hover {
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

.tab-link.active-tab {
  background: #ffffff;
  color: #5a1417;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.16);
}

.gold-accent {
  height: 3px;
  background: linear-gradient(90deg, #b88728 0%, #f0c05a 50%, #b88728 100%);
}

.page-wrap {
  flex: 1;
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
  padding: 1.5rem 1.5rem 3rem;
}

@media (max-width: 1024px) {
  .header-inner {
    padding: 0.7rem 1rem 0.6rem;
  }
  .search-wrap-outer {
    max-width: 260px;
  }
  .page-wrap {
    padding: 1.25rem 1rem 2.5rem;
  }
}

@media (max-width: 920px) {
  .search-wrap-outer {
    display: none;
  }
  .mobile-search-toggle {
    display: inline-flex;
  }
}

@media (max-width: 680px) {
  .user-info,
  .portal-badge,
  .term-sub,
  .caret {
    display: none;
  }
  .uni-title {
    font-size: 0.94rem;
  }
  .user-chip {
    padding: 0.2rem;
  }
  .page-wrap {
    padding: 1rem 0.9rem 5.5rem;
  }
  .mobile-bottom-nav {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 55;
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(12px);
    border-top: 1px solid #e6dfd5;
    padding: 0.45rem 0.25rem calc(0.45rem + env(safe-area-inset-bottom, 0px));
    box-shadow: 0 -6px 20px rgba(34, 24, 20, 0.08);
  }
  .bottom-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.2rem;
    color: #78716c;
    text-decoration: none;
    font-size: 0.66rem;
    font-weight: 600;
    padding: 0.25rem 0;
    border-radius: 10px;
  }
  .bottom-item.active {
    color: #6c181b;
    font-weight: 800;
  }
}
</style>
