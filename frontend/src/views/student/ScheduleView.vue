<script setup lang="ts">
import { computed, inject, onMounted, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

type DayKey = "Mon" | "Tue" | "Wed" | "Thu" | "Fri" | "Sat" | "Sun";

interface ScheduleItem {
  id: number;
  day: DayKey;
  start: string;
  end: string;
  code: string;
  title: string;
  instructor: string;
  instructorPhone: string;
  instructorProgram: string;
  building: string;
  room: string;
  roomCapacity: number | null;
  degree_level: string;
  semester: string;
  tone: "maroon" | "gold" | "teal" | "blue";
}

const days: { key: DayKey; en: string; km: string }[] = [
  { key: "Mon", en: "Monday", km: "ច័ន្ទ" },
  { key: "Tue", en: "Tuesday", km: "អង្គារ" },
  { key: "Wed", en: "Wednesday", km: "ពុធ" },
  { key: "Thu", en: "Thursday", km: "ព្រហស្បតិ៍" },
  { key: "Fri", en: "Friday", km: "សុក្រ" },
  { key: "Sat", en: "Saturday", km: "សៅរ៍" },
  { key: "Sun", en: "Sunday", km: "អាទិត្យ" },
];

const degreeLabelsEn: Record<string, string> = {
  bachelor: "Bachelor",
  associate: "Associate",
  master: "Master",
};

const degreeLabelsKm: Record<string, string> = {
  bachelor: "បរិញ្ញាបត្រ",
  associate: "បរិញ្ញាបត្ររង",
  master: "បរិញ្ញាបត្រជាន់ខ្ពស់",
};

const programTranslations: Record<string, string> = {
  "Computer Science": "វិទ្យាសាស្ត្រកុំព្យូទ័រ",
  "Information Technology": "ព័ត៌មានវិទ្យា",
  "Business Administration": "គ្រប់គ្រងពាណិជ្ជកម្ម",
  "Accounting & Finance": "គណនេយ្យ និងហិរញ្ញវត្ថុ",
  "English Literature": "អក្សរសាស្ត្រអង់គ្លេស",
  "Law & Public Administration": "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ",
};

const programLabel = (name?: string) => {
  if (!name) return lang.value === "EN" ? "TBA" : "មិនទាន់កំណត់";
  return lang.value === "KM" ? programTranslations[name] || name : name;
};

const degreeLabel = (level?: string) => {
  const key = (level || "bachelor").toLowerCase();
  return lang.value === "EN"
    ? degreeLabelsEn[key] || level || "Bachelor"
    : degreeLabelsKm[key] || level || "បរិញ្ញាបត្រ";
};

const schedules = ref<ScheduleItem[]>([]);
const instructorsCount = ref(0);
const classroomsCount = ref(0);
const loading = ref(false);
const errorMsg = ref("");
const viewMode = ref<"week" | "list">("week");
const selectedDay = ref<DayKey | "All">("All");
const selectedSession = ref<ScheduleItem | null>(null);

const tones: ScheduleItem["tone"][] = ["maroon", "gold", "teal", "blue"];

const normalizeDay = (val?: number | string): DayKey => {
  const num = Number(val);
  if (!Number.isNaN(num) && num >= 1 && num <= 7) {
    const map: Record<number, DayKey> = {
      1: "Mon",
      2: "Tue",
      3: "Wed",
      4: "Thu",
      5: "Fri",
      6: "Sat",
      7: "Sun",
    };
    return map[num] || "Mon";
  }
  const s = String(val || "Mon")
    .slice(0, 3)
    .toLowerCase();
  if (s === "tue") return "Tue";
  if (s === "wed") return "Wed";
  if (s === "thu") return "Thu";
  if (s === "fri") return "Fri";
  if (s === "sat") return "Sat";
  if (s === "sun") return "Sun";
  return "Mon";
};

const loadSchedules = async () => {
  loading.value = true;
  errorMsg.value = "";
  try {
    const [schedRes, instRes, roomRes] = await Promise.all([
      api.get("/course-schedules"),
      api.get("/instructors").catch(() => ({ data: { data: [] } })),
      api.get("/classrooms").catch(() => ({ data: { data: [] } })),
    ]);
    const list = schedRes.data?.data || schedRes.data || [];
    const instList = instRes.data?.data || [];
    const roomList = roomRes.data?.data || [];
    instructorsCount.value = Array.isArray(instList) ? instList.length : 0;
    classroomsCount.value = Array.isArray(roomList) ? roomList.length : 0;

    if (Array.isArray(list)) {
      schedules.value = list.map((raw: any, idx: number) => {
        const inst = raw.instructor || raw.course?.instructor || null;
        return {
          id: Number(raw.id || idx + 1),
          day: normalizeDay(raw.day_of_week),
          start: String(raw.start_time || "08:00").slice(0, 5),
          end: String(raw.end_time || "10:00").slice(0, 5),
          code: raw.course?.code || "",
          title: raw.subject_name || raw.course?.title || "Scheduled Class",
          instructor:
            inst?.name || (lang.value === "EN" ? "TBA" : "មិនទាន់កំណត់"),
          instructorPhone: inst?.phone || "",
          instructorProgram: inst?.program?.name || "",
          building: raw.classroom?.building || "—",
          room: raw.classroom?.room_number || raw.room || "—",
          roomCapacity: raw.classroom?.capacity ?? null,
          degree_level: raw.degree_level || "bachelor",
          semester: raw.course?.semester?.name || "",
          tone: tones[idx % tones.length],
        };
      });
    } else {
      schedules.value = [];
    }
  } catch (e: any) {
    schedules.value = [];
    errorMsg.value = e?.response?.data?.error || "";
  } finally {
    selectedSession.value = schedules.value[0] || null;
    loading.value = false;
  }
};

const uniqueCourseCount = computed(() => {
  return new Set(schedules.value.map((s) => s.code || s.title)).size;
});

const totalStudyHours = computed(() => {
  const totalMins = schedules.value.reduce((sum, s) => {
    const [sh, sm] = s.start.split(":").map(Number);
    const [eh, em] = s.end.split(":").map(Number);
    if ([sh, sm, eh, em].some((n) => Number.isNaN(n))) return sum;
    const diff = eh * 60 + em - (sh * 60 + sm);
    return sum + (diff > 0 ? diff : 0);
  }, 0);
  const hrs = totalMins / 60;
  return Number.isInteger(hrs) ? `${hrs}` : hrs.toFixed(1);
});

const visibleDays = computed(() =>
  selectedDay.value === "All"
    ? days
    : days.filter((d) => d.key === selectedDay.value),
);

const sessionsByDay = (day: DayKey) =>
  schedules.value
    .filter((s) => s.day === day)
    .sort((a, b) => a.start.localeCompare(b.start));

const filteredList = computed(() =>
  schedules.value.filter(
    (s) => selectedDay.value === "All" || s.day === selectedDay.value,
  ),
);

const campusBuildings = computed(() => {
  const unique = Array.from(
    new Set(
      schedules.value.map((s) => s.building).filter((b) => b && b !== "—"),
    ),
  );
  if (unique.length > 0) {
    return unique.map((name) => ({ name, labelEn: name, labelKm: name }));
  }
  return [
    { name: "Building A", labelEn: "Building A", labelKm: "អគារ A" },
    { name: "Building B", labelEn: "Building B", labelKm: "អគារ B" },
  ];
});

const dayLabel = (key: DayKey) => {
  const found = days.find((d) => d.key === key);
  return found ? (lang.value === "EN" ? found.en : found.km) : key;
};

onMounted(loadSchedules);
</script>

<template>
  <div class="schedule-page">
    <!-- Banner -->
    <section class="hero-card">
      <div>
        <div class="term-chip">
          <span class="dot"></span>
          <span>
            {{
              lang === "EN"
                ? "Academic Year 2026–2027 · Semester 1"
                : "ឆ្នាំសិក្សា ២០២៦–២០២៧ · ឆមាសទី ១"
            }}
          </span>
        </div>
        <h1 class="hero-title">
          {{
            lang === "EN"
              ? "My Schedule & Campus Map"
              : "កាលវិភាគសិក្សា និងទីតាំងបន្ទប់រៀន"
          }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? "View your weekly timetable, room assignments, and campus building locations."
              : "ពិនិត្យមើលតារាងម៉ោងសិក្សាប្រចាំសប្តាហ៍ បន្ទប់រៀន និងទីតាំងអគារក្នុងសាកលវិទ្យាល័យ។"
          }}
        </p>
      </div>

      <div class="hero-actions">
        <div class="mode-switch">
          <button
            type="button"
            class="mode-btn"
            :class="{ active: viewMode === 'week' }"
            @click="viewMode = 'week'"
          >
            {{ lang === "EN" ? "Weekly Grid" : "ប្រចាំសប្តាហ៍" }}
          </button>
          <button
            type="button"
            class="mode-btn"
            :class="{ active: viewMode === 'list' }"
            @click="viewMode = 'list'"
          >
            {{ lang === "EN" ? "List View" : "បញ្ជី" }}
          </button>
        </div>

        <button
          type="button"
          class="btn-maroon"
          @click="router.push('/student/courses')"
        >
          <span>{{
            lang === "EN" ? "Browse Courses" : "រកមុខវិជ្ជាបន្ថែម"
          }}</span>
          <span aria-hidden="true">→</span>
        </button>
      </div>
    </section>

    <div v-if="!loading && schedules.length === 0" class="preview-note">
      <span>ℹ️</span>
      <span>
        {{
          errorMsg ||
          (lang === "EN"
            ? "No course schedules have been added by Admin yet."
            : "មិនទាន់មានកាលវិភាគសិក្សាដែលបានបញ្ចូលដោយអ្នកគ្រប់គ្រងនៅឡើយទេ។")
        }}
      </span>
    </div>

    <!-- Summary Strip -->
    <section class="summary-grid">
      <div class="summary-card">
        <span class="summary-label">
          {{ lang === "EN" ? "WEEKLY SESSIONS" : "ម៉ោងសិក្សាប្រចាំសប្តាហ៍" }}
        </span>
        <strong class="summary-val">{{ schedules.length }}</strong>
        <span class="summary-sub">
          {{
            lang === "EN"
              ? `${uniqueCourseCount} subjects · ${instructorsCount} instructors · ${classroomsCount} rooms`
              : `${uniqueCourseCount} មុខវិជ្ជា · ${instructorsCount} សាស្ត្រាចារ្យ · ${classroomsCount} បន្ទប់`
          }}
        </span>
      </div>

      <div class="summary-card">
        <span class="summary-label">
          {{
            lang === "EN" ? "STUDY HOURS / WEEK" : "ចំនួនម៉ោងសិក្សា / សប្តាហ៍"
          }}
        </span>
        <strong class="summary-val"
          >{{ totalStudyHours }} {{ lang === "EN" ? "hrs" : "ម៉ោង" }}</strong
        >
        <span class="summary-sub">
          {{
            lang === "EN"
              ? "Synced from Admin schedule"
              : "ទិន្នន័យផ្ទាល់ពីប្រព័ន្ធអ្នកគ្រប់គ្រង"
          }}
        </span>
      </div>

      <div class="summary-card highlight">
        <span class="summary-label">
          {{ lang === "EN" ? "NEXT UPCOMING CLASS" : "ម៉ោងសិក្សាបន្ទាប់" }}
        </span>
        <strong class="summary-val">
          {{
            schedules[0]
              ? `${schedules[0].code || schedules[0].title} · ${schedules[0].start}`
              : "—"
          }}
        </strong>
        <span class="summary-sub">
          {{
            schedules[0]
              ? `${schedules[0].building} · ${schedules[0].room}`
              : lang === "EN"
                ? "No scheduled class yet"
                : "មិនទាន់មានម៉ោងសិក្សា"
          }}
        </span>
      </div>
    </section>

    <!-- Day Filter Pills -->
    <div class="day-bar">
      <button
        type="button"
        class="day-pill"
        :class="{ active: selectedDay === 'All' }"
        @click="selectedDay = 'All'"
      >
        {{ lang === "EN" ? "All Days" : "គ្រប់ថ្ងៃ" }}
      </button>
      <button
        v-for="d in days"
        :key="d.key"
        type="button"
        class="day-pill"
        :class="{ active: selectedDay === d.key }"
        @click="selectedDay = d.key"
      >
        {{ lang === "EN" ? d.en : d.km }}
      </button>
    </div>

    <!-- Main 2-Column Content -->
    <section class="main-grid">
      <!-- Left: Timetable or List -->
      <div class="panel-card">
        <div v-if="loading" class="empty-note">
          {{ lang === "EN" ? "Loading schedule..." : "កំពុងទាញយកកាលវិភាគ..." }}
        </div>

        <!-- Weekly Grid Mode -->
        <div v-else-if="viewMode === 'week'" class="week-grid">
          <div v-for="d in visibleDays" :key="d.key" class="day-col">
            <div class="day-col-head">
              <span>{{ lang === "EN" ? d.en : d.km }}</span>
              <span class="day-count">{{ sessionsByDay(d.key).length }}</span>
            </div>

            <div v-if="sessionsByDay(d.key).length === 0" class="free-slot">
              {{ lang === "EN" ? "No classes" : "គ្មានម៉ោងសិក្សា" }}
            </div>

            <button
              v-for="item in sessionsByDay(d.key)"
              :key="item.id"
              type="button"
              class="session-card"
              :class="[
                item.tone,
                { selected: selectedSession?.id === item.id },
              ]"
              @click="selectedSession = item"
            >
              <div class="session-time">{{ item.start }} – {{ item.end }}</div>
              <div v-if="item.code" class="session-code">{{ item.code }}</div>
              <div class="session-title">{{ item.title }}</div>
              <div class="session-room">
                🎓 {{ degreeLabel(item.degree_level) }}
              </div>
              <div class="session-room">
                📚 {{ programLabel(item.instructorProgram) }}
              </div>
              <div class="session-room">👤 {{ item.instructor }}</div>
              <div class="session-room">
                📞 {{ item.instructorPhone || "—" }}
              </div>
              <div class="session-room">
                📍 {{ item.building }} {{ item.room }}
                <span v-if="item.roomCapacity"> ({{ item.roomCapacity }})</span>
              </div>
            </button>
          </div>
        </div>

        <!-- List Mode -->
        <div v-else class="list-stack">
          <div v-if="filteredList.length === 0" class="empty-note">
            {{ lang === "EN" ? "No classes scheduled." : "គ្មានម៉ោងសិក្សាទេ។" }}
          </div>
          <button
            v-for="item in filteredList"
            :key="item.id"
            type="button"
            class="list-row"
            :class="{ selected: selectedSession?.id === item.id }"
            @click="selectedSession = item"
          >
            <div class="list-day">
              <strong>{{ dayLabel(item.day) }}</strong>
              <span>{{ item.start }} – {{ item.end }}</span>
            </div>
            <div class="list-main">
              <div class="list-top">
                <span v-if="item.code" class="code-pill" :class="item.tone">{{
                  item.code
                }}</span>
                <span class="type-pill">{{
                  degreeLabel(item.degree_level)
                }}</span>
              </div>
              <div class="list-title">{{ item.title }}</div>
              <div class="list-meta">
                📚 {{ programLabel(item.instructorProgram) }} · 👤
                {{ item.instructor }}
              </div>
              <div class="list-meta">
                📞 {{ item.instructorPhone || "—" }} · 📍 {{ item.building }},
                {{ item.room }}
              </div>
            </div>
          </button>
        </div>
      </div>

      <!-- Right: Campus Map & Selected Room Details -->
      <aside class="panel-card map-panel">
        <div class="map-head">
          <h2>
            {{
              lang === "EN" ? "Campus Room Locator" : "ទីតាំងអគារ និងបន្ទប់រៀន"
            }}
          </h2>
          <span class="campus-tag">
            {{ lang === "EN" ? "Phnom Penh Campus" : "សាខាភ្នំពេញ" }}
          </span>
        </div>

        <div v-if="selectedSession" class="selected-box">
          <div class="selected-top">
            <span
              v-if="selectedSession.code"
              class="code-pill"
              :class="selectedSession.tone"
              >{{ selectedSession.code }}</span
            >
            <span class="selected-time">
              {{ dayLabel(selectedSession.day) }} ·
              {{ selectedSession.start }} – {{ selectedSession.end }}
            </span>
          </div>
          <h3>{{ selectedSession.title }}</h3>
          <div class="selected-details">
            <div>🎓 {{ degreeLabel(selectedSession.degree_level) }}</div>
            <div>
              👤 {{ selectedSession.instructor }}
              <span v-if="selectedSession.instructorProgram">
                · {{ programLabel(selectedSession.instructorProgram) }}</span
              >
            </div>
            <div v-if="selectedSession.instructorPhone">
              📞 {{ selectedSession.instructorPhone }}
            </div>
            <div>
              🏢 {{ selectedSession.building }} ·
              <strong>{{ selectedSession.room }}</strong>
              <span v-if="selectedSession.roomCapacity">
                ({{ selectedSession.roomCapacity }}
                {{ lang === "EN" ? "seats" : "កៅអី" }})</span
              >
            </div>
          </div>
        </div>

        <!-- Interactive Campus Block Map -->
        <div class="campus-map">
          <div class="map-grid">
            <div
              v-for="b in campusBuildings"
              :key="b.name"
              class="building-block"
              :class="{ active: selectedSession?.building === b.name }"
            >
              <span class="pin" v-if="selectedSession?.building === b.name"
                >📍</span
              >
              <span class="b-name">{{
                lang === "EN" ? b.labelEn : b.labelKm
              }}</span>
            </div>
          </div>
          <div class="map-legend">
            <span class="legend-dot"></span>
            <span>
              {{
                lang === "EN"
                  ? "Click any class on the schedule to highlight its building"
                  : "ចុចលើម៉ោងសិក្សាណាមួយ ដើម្បីមើលទីតាំងអគាររបស់វា"
              }}
            </span>
          </div>
        </div>
      </aside>
    </section>
  </div>
</template>

<style scoped>
.schedule-page {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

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

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.mode-switch {
  display: inline-flex;
  background: #f4f0e8;
  border-radius: 10px;
  padding: 3px;
  gap: 3px;
}

.mode-btn {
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

.mode-btn.active {
  background: #ffffff;
  color: #651619;
  box-shadow: 0 2px 5px rgba(34, 24, 20, 0.08);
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

.btn-maroon:hover {
  filter: brightness(1.07);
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

/* Summary Strip */
.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.summary-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 14px;
  padding: 1rem 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.summary-card.highlight {
  background: linear-gradient(135deg, #fffdf9 0%, #fdf4f4 100%);
  border-color: #eed6d6;
}

.summary-label {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: #78716c;
}

.summary-val {
  font-size: 1.35rem;
  font-weight: 800;
  color: #1f1a17;
}

.summary-card.highlight .summary-val {
  color: #7b1e22;
}

.summary-sub {
  font-size: 0.75rem;
  color: #8c837a;
}

/* Day Bar */
.day-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.day-pill {
  padding: 0.4rem 0.95rem;
  border-radius: 999px;
  border: 1px solid #e5dfd5;
  background: #ffffff;
  color: #57534e;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.day-pill.active {
  background: #651619;
  border-color: #651619;
  color: #ffffff;
}

/* Main Grid */
.main-grid {
  display: grid;
  grid-template-columns: 1.75fr 1fr;
  gap: 1.15rem;
  align-items: start;
}

.panel-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.25rem;
  box-shadow: 0 4px 16px rgba(34, 24, 20, 0.025);
}

.week-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.75rem;
}

.day-col {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.day-col-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.45rem 0.65rem;
  background: #f6f4ef;
  border-radius: 9px;
  font-size: 0.78rem;
  font-weight: 700;
  color: #292524;
}

.day-count {
  background: #ffffff;
  border: 1px solid #e5dfd5;
  border-radius: 999px;
  padding: 0.05rem 0.45rem;
  font-size: 0.7rem;
  color: #7b1e22;
}

.free-slot {
  padding: 1rem 0.5rem;
  text-align: center;
  font-size: 0.75rem;
  color: #a8a29e;
  border: 1px dashed #e5dfd5;
  border-radius: 10px;
}

.session-card {
  text-align: left;
  width: 100%;
  border-radius: 11px;
  padding: 0.75rem;
  border: 1px solid transparent;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  transition:
    transform 0.12s,
    box-shadow 0.12s;
}

.session-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 14px rgba(34, 24, 20, 0.08);
}

.session-card.selected {
  outline: 2px solid #7b1e22;
  outline-offset: 1px;
}

.session-card.maroon {
  background: #fdf2f2;
  border-color: #f3d2d2;
}

.session-card.gold {
  background: #fef9e7;
  border-color: #f7e1a0;
}

.session-card.teal {
  background: #ecfdf5;
  border-color: #bcebd2;
}

.session-card.blue {
  background: #eff6ff;
  border-color: #c7dffe;
}

.session-time {
  font-size: 0.7rem;
  font-weight: 700;
  color: #6b635b;
}

.session-code {
  font-size: 0.76rem;
  font-weight: 800;
  color: #7b1e22;
}

.session-title {
  font-size: 0.8rem;
  font-weight: 700;
  color: #1f1a17;
  line-height: 1.3;
}

.session-room {
  font-size: 0.7rem;
  color: #57534e;
  margin-top: 2px;
}

/* List View */
.list-stack {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.list-row {
  width: 100%;
  text-align: left;
  display: grid;
  grid-template-columns: 120px 1fr;
  gap: 0.85rem;
  align-items: center;
  padding: 0.85rem 1rem;
  border-radius: 12px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
  cursor: pointer;
}

.list-row.selected {
  border-color: #7b1e22;
  background: #fffafa;
}

.list-day {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 0.76rem;
  color: #6b635b;
}

.list-day strong {
  color: #1f1a17;
  font-size: 0.82rem;
}

.list-top {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  margin-bottom: 0.25rem;
}

.code-pill {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 0.14rem 0.5rem;
  border-radius: 6px;
}

.code-pill.maroon {
  background: #fdf2f2;
  color: #7b1e22;
}

.code-pill.gold {
  background: #fef3c7;
  color: #92400e;
}

.code-pill.teal {
  background: #dcfce7;
  color: #15803d;
}

.code-pill.blue {
  background: #dbeafe;
  color: #1d4ed8;
}

.type-pill {
  font-size: 0.68rem;
  font-weight: 600;
  color: #78716c;
  background: #f0ebe3;
  border-radius: 6px;
  padding: 0.12rem 0.45rem;
}

.list-title {
  font-size: 0.9rem;
  font-weight: 700;
  color: #1f1a17;
}

.list-meta {
  font-size: 0.75rem;
  color: #6b635b;
  margin-top: 2px;
}

/* Map Panel */
.map-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.9rem;
}

.map-head h2 {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
}

.campus-tag {
  font-size: 0.7rem;
  font-weight: 700;
  color: #7b1e22;
  background: #fdf2f2;
  border-radius: 999px;
  padding: 0.18rem 0.6rem;
}

.selected-box {
  background: #faf9f6;
  border: 1px solid #ece6dc;
  border-radius: 12px;
  padding: 0.9rem 1rem;
  margin-bottom: 1rem;
}

.selected-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.4rem;
}

.selected-time {
  font-size: 0.72rem;
  font-weight: 600;
  color: #6b635b;
}

.selected-box h3 {
  margin: 0 0 0.45rem;
  font-size: 0.92rem;
  font-weight: 800;
  color: #1f1a17;
}

.selected-details {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  font-size: 0.78rem;
  color: #57534e;
}

.campus-map {
  background: #f6f4ef;
  border: 1px solid #e6dfd5;
  border-radius: 12px;
  padding: 0.85rem;
}

.map-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.55rem;
}

.building-block {
  min-height: 54px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #e2dbd0;
  padding: 0.55rem 0.65rem;
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.74rem;
  font-weight: 600;
  color: #57534e;
  transition: all 0.16s ease;
}

.building-block.active {
  background: linear-gradient(135deg, #5e1417 0%, #7d1d21 100%);
  border-color: #f0c05a;
  color: #ffffff;
  box-shadow: 0 6px 14px rgba(94, 20, 23, 0.22);
}

.map-legend {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  margin-top: 0.7rem;
  font-size: 0.71rem;
  color: #78716c;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #7b1e22;
  flex-shrink: 0;
}

.empty-note {
  padding: 2rem;
  text-align: center;
  color: #78716c;
  font-size: 0.85rem;
}

@media (max-width: 1024px) {
  .main-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .summary-grid {
    grid-template-columns: 1fr;
  }
  .list-row {
    grid-template-columns: 1fr;
  }
}
</style>
