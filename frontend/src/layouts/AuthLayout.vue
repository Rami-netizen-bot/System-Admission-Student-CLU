<script setup lang="ts">
import { computed, provide, ref } from "vue";

export type TrackKey = "undergraduate" | "transfer" | "international" | "returning";

const props = withDefaults(
  defineProps<{
    selectedTrack?: TrackKey;
  }>(),
  {
    selectedTrack: "undergraduate",
  }
);

const emit = defineEmits<{
  (e: "demo-fill"): void;
  (e: "update:selectedTrack", value: TrackKey): void;
}>();

const savedLang = localStorage.getItem("clu_lang");
const lang = ref<"EN" | "KM">(savedLang === "KM" ? "KM" : "EN");
const internalTrack = ref<TrackKey>(props.selectedTrack);

const activeTrack = computed({
  get: () => props.selectedTrack ?? internalTrack.value,
  set: (val: TrackKey) => {
    internalTrack.value = val;
    emit("update:selectedTrack", val);
  },
});

const toggleLanguage = () => {
  lang.value = lang.value === "EN" ? "KM" : "EN";
  localStorage.setItem("clu_lang", lang.value);
};

provide("lang", lang);

const tracks: { key: TrackKey; en: string; km: string }[] = [
  { key: "undergraduate", en: "Undergraduate", km: "ចុះឈ្មោះសិក្សា" },
  { key: "transfer", en: "Transfer", km: "ផ្ទេរការសិក្សា" },
  
];
</script>

<template>
  <div class="auth-shell">
    <!-- Left Hero Panel -->
    <aside class="hero-panel">
      <!-- Subtle decorative geometry -->
      <div class="geo-circle geo-circle-lg" aria-hidden="true"></div>
      <div class="geo-circle geo-circle-sm" aria-hidden="true"></div>
      <svg class="geo-temple" viewBox="0 0 420 200" fill="none" aria-hidden="true">
        <path
          d="M20 155 L210 35 L400 155 M0 155 H420 M165 155 V200 M255 155 V200"
          stroke="rgba(255,255,255,0.08)"
          stroke-width="1.2"
        />
      </svg>

      <!-- Top Brand -->
      <div class="hero-brand">
        <div class="brand-crest">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
            <path
              d="M12 3L4 6.5V11.8C4 16.5 7.4 20.6 12 22C16.6 20.6 20 16.5 20 11.8V6.5L12 3Z"
              stroke="#F0C05A"
              stroke-width="1.8"
              fill="rgba(240,192,90,0.16)"
            />
            <path d="M12 8V16M9 11H15" stroke="#F0C05A" stroke-width="1.6" stroke-linecap="round" />
          </svg>
        </div>
        <div class="brand-text">
          <div class="brand-name">
            {{ lang === "EN" ? "Chanla University" : "សាកលវិទ្យាល័យ ចេនឡា" }}
          </div>
          <div class="brand-sub"> CHANLA UNIVERSITY </div>
        </div>
      </div>

      <!-- Center Pitch -->
      <div class="hero-body">
        <div class="intake-pill">
          <span class="intake-dot"></span>
          <span>
            {{
              lang === "EN"
                ? "Spring 2027 Intake · Closes Jan 15, 2027"
                : "វគ្គសិក្សាថ្មី 2027 · ផុតកំណត់ 15 មករា 2027"
            }}
          </span>
          <span class="intake-timer"> 41d 14h left</span>
        </div>

        <h1 class="hero-title">
          <template v-if="lang === 'EN'">
            Begin your journey at <span class="gold">Chenla University</span>
          </template>
          <template v-else>
            ចាប់ផ្តើមដំណើរសិក្សានៅ <span class="gold">សាកលវិទ្យាល័យ ចេនឡា</span>
          </template>
        </h1>

        <p class="hero-desc">
          {{
            lang === "EN"
              ? "Access your personalized student dashboard, course enrollments, live GPA simulator, smart digital campus pass, and instant KHQR fee clearance."
              : "ចូលប្រើផ្ទាំងគ្រប់គ្រងនិស្សិត ការចុះឈ្មោះមុខវិជ្ជា តាមដានពាក្យស្នើសុំ កាតនិស្សិតឌីជីថល និងការទូទាត់ថ្លៃសិក្សាតាម KHQR យ៉ាងងាយស្រួល។"
          }}
        </p>

        <div class="track-section">
          <div class="track-label">
            {{
              lang === "EN"
                ? "SELECT TRACK TO PREVIEW PRESET PROFILE"
                : "ជ្រើសរើសប្រភេទកម្មវិធីសិក្សា"
            }}
          </div>
          <div class="track-pills">
            <button
              v-for="t in tracks"
              :key="t.key"
              type="button"
              class="track-pill"
              :class="{ active: activeTrack === t.key }"
              @click="activeTrack = t.key"
            >
              {{ lang === "EN" ? t.en : t.km }}
            </button>
          </div>
        </div>
      </div>

      <!-- Bottom Metrics by luk Leang Hay-->
      <div class="hero-stats">
        <div class="stat-item">
          <div class="stat-value">14,500+</div>
          <div class="stat-label">
            {{ lang === "EN" ? "Active Scholars" : "និស្សិតកំពុងសិក្សា" }}
          </div>
        </div>
        <div class="stat-item">
          <div class="stat-value">96.8%</div>
          <div class="stat-label">
            {{ lang === "EN" ? "Graduate Placement" : "អត្រាមានការងារធ្វើ" }}
          </div>
        </div>
        <div class="stat-item">
          <div class="stat-value">38 Majors</div>
          <div class="stat-label">
            {{ lang === "EN" ? "Accredited Programs" : "កម្មវិធីទទួលស្គាល់" }}
          </div>
        </div>
      </div>
    </aside>

    <!-- Right Workspace Panel by luk Leang Hay-->
    <main class="workspace-panel">
      <header class="workspace-topbar">
        <div class="campus-meta">
          <span class="campus-name">
            {{ lang === "EN" ? "Phnom Penh Campus" : "សាខាភ្នំពេញ" }}
          </span>
          <button
            type="button"
            class="lang-chip"
            :title="lang === 'EN' ? 'Switch to Khmer' : 'Switch to English'"
            @click="toggleLanguage"
          >
            {{ lang === "EN" ? "ខ្មែរ" : "EN" }}
          </button>
        </div>
      </header>

      <div class="workspace-center">
        <slot :lang="lang" :track="activeTrack" />
      </div>

      <footer class="workspace-footer">
        <span>
          {{
            lang === "EN"
              ? "© 2026 Chenla University Registrar & Admissions"
              : "© 2026 ការិយាល័យសិក្សា និងចុះឈ្មោះ សាកលវិទ្យាល័យ ចេនឡា"
          }}
        </span>
        <div class="footer-links">
          <a href="#" @click.prevent>{{ lang === "EN" ? "Helpdesk" : "ជំនួយ" }}</a>
          <span>·</span>
          <a href="#" @click.prevent>{{ lang === "EN" ? "System Status" : "ស្ថានភាពប្រព័ន្ធ" }}</a>
        </div>
      </footer>
    </main>
  </div>
</template>

<style scoped>
.auth-shell {
  min-height: 100vh;
  display: grid;
  grid-template-columns: minmax(420px, 46%) 1fr;
  font-family: "Inter", "Kantumruy Pro", system-ui, -apple-system, sans-serif;
  background: #f8f6f2;
}

/* Left Panel */
.hero-panel {
  position: relative;
  overflow: hidden;
  background: radial-gradient(circle at 80% 20%, #6e1c20 0%, #4e1114 48%, #2e080a 100%);
  color: #ffffff;
  padding: 2.25rem 3rem 2.5rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.geo-circle {
  position: absolute;
  border-radius: 50%;
  border: 1px dashed rgba(255, 255, 255, 0.12);
  pointer-events: none;
}

.geo-circle-lg {
  width: 440px;
  height: 440px;
  top: -110px;
  right: -130px;
}

.geo-circle-sm {
  width: 300px;
  height: 300px;
  top: -40px;
  right: -60px;
  border-style: solid;
  border-color: rgba(255, 255, 255, 0.06);
}

.geo-temple {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  width: 100%;
  height: 220px;
  pointer-events: none;
}

.hero-brand {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.brand-crest {
  width: 40px;
  height: 40px;
  border-radius: 11px;
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(240, 192, 90, 0.35);
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-name {
  font-size: 1.02rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.brand-sub {
  font-size: 0.68rem;
  letter-spacing: 0.08em;
  color: rgba(240, 192, 90, 0.8);
  margin-top: 2px;
}

.hero-body {
  position: relative;
  z-index: 1;
  max-width: 480px;
  margin: 2rem 0;
}

.intake-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 999px;
  padding: 0.35rem 0.55rem 0.35rem 0.75rem;
  font-size: 0.74rem;
  color: rgba(255, 255, 255, 0.92);
  margin-bottom: 1.35rem;
  flex-wrap: wrap;
}

.intake-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #4ade80;
  box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.22);
}

.intake-timer {
  background: rgba(0, 0, 0, 0.28);
  border-radius: 999px;
  padding: 0.15rem 0.5rem;
  font-size: 0.7rem;
  color: rgba(255, 255, 255, 0.85);
}

.hero-title {
  font-size: 2.55rem;
  line-height: 1.12;
  font-weight: 800;
  letter-spacing: -0.025em;
  margin: 0 0 1rem;
}

.hero-title .gold {
  color: #f0c05a;
}

.hero-desc {
  font-size: 0.92rem;
  line-height: 1.65;
  color: rgba(255, 255, 255, 0.78);
  margin: 0 0 1.75rem;
}

.track-label {
  font-size: 0.68rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.55);
  margin-bottom: 0.65rem;
  font-weight: 600;
}

.track-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.track-pill {
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: rgba(255, 255, 255, 0.88);
  border-radius: 999px;
  padding: 0.42rem 0.95rem;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.16s ease;
}

.track-pill:hover {
  background: rgba(255, 255, 255, 0.16);
}

.track-pill.active {
  background: #ffffff;
  color: #4e1114;
  border-color: #ffffff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
}

.hero-stats {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  padding-top: 1.25rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-value {
  font-size: 1.2rem;
  font-weight: 800;
  color: #f0c05a;
}

.stat-label {
  font-size: 0.74rem;
  color: rgba(255, 255, 255, 0.68);
  margin-top: 2px;
}

/* Right Panel */
.workspace-panel {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 1.5rem 2.75rem 1.25rem;
  background: #f8f6f2;
}

.workspace-topbar {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 1rem;
}

.campus-meta {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.campus-name {
  font-size: 0.8rem;
  color: #78716c;
  font-weight: 500;
}

.lang-chip {
  height: 30px;
  min-width: 42px;
  padding: 0 0.65rem;
  border-radius: 999px;
  background: #ffffff;
  border: 1px solid #e5dfd5;
  color: #44403c;
  font-size: 0.75rem;
  font-weight: 700;
  cursor: pointer;
  transition: border-color 0.15s, color 0.15s;
}

.lang-chip:hover {
  border-color: #7b1e22;
  color: #7b1e22;
}

.workspace-center {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem 0;
}

.workspace-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.74rem;
  color: #8c837a;
  gap: 1rem;
  flex-wrap: wrap;
}

.footer-links {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.footer-links a {
  color: #8c837a;
  text-decoration: none;
}

.footer-links a:hover {
  color: #7b1e22;
}

@media (max-width: 980px) {
  .auth-shell {
    grid-template-columns: 1fr;
  }
  .hero-panel {
    display: flex;
    padding: 1.35rem 1.5rem 1.45rem;
    border-bottom: 3px solid #f0c05a;
  }
  .hero-body {
    margin: 1rem 0 0;
  }
  .hero-title {
    font-size: 1.55rem;
    margin-bottom: 0.45rem;
  }
  .hero-desc,
  .track-section,
  .hero-stats,
  .geo-temple {
    display: none;
  }
  .intake-pill {
    margin-bottom: 0.75rem;
  }
  .workspace-panel {
    padding: 1.15rem 1rem 1.5rem;
  }
  .workspace-center {
    padding: 1rem 0;
  }
}
</style>
