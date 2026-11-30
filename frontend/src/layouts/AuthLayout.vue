<script setup>
import { ref, provide } from "vue";

defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, required: true },
  bullets: { type: Array, default: () => [] },
  campusImage: { type: String, default: "" },
});

const lang = ref("EN");
const toggleLanguage = () => {
  lang.value = lang.value === "EN" ? "KM" : "EN";
};

provide("lang", lang);
</script>

<template>
  <div class="clu-page">
    <header class="clu-topbar">
      <div class="clu-brand">
        <div class="clu-crest">
          <span>CLU</span>
        </div>
        <span class="clu-uni-name">
          {{ lang === "EN" ? "Chenla University" : "សាកលវិទ្យាល័យ ចេនឡា" }}
        </span>
      </div>

      <div class="clu-khmer-watermark" aria-hidden="true">ចេនឡា</div>

      <button type="button" class="clu-lang-btn" @click="toggleLanguage">
        EN / ខ្មែរ
      </button>
    </header>

    <div class="clu-gold-bar"></div>

    <main class="clu-split">
      <section
        class="clu-left-panel"
        :style="
          campusImage
            ? {
                backgroundImage: `linear-gradient(rgba(116, 36, 18, 0.88), rgba(116, 36, 18, 0.92)), url(${campusImage})`,
              }
            : {}
        "
      >
        <div class="clu-left-content">
          <h1 class="clu-hero-title">{{ title }}</h1>
          <p class="clu-hero-subtitle">{{ subtitle }}</p>

          <ul v-if="bullets.length" class="clu-feature-list">
            <li v-for="(item, idx) in bullets" :key="idx">{{ item }}</li>
          </ul>

          <div class="clu-photo-box">
            <img
              v-if="campusImage"
              :src="campusImage"
              alt="Chenla University Campus"
            />
            <span v-else>Add campus photo, 640×360</span>
          </div>
        </div>
      </section>

      <section class="clu-right-panel">
        <slot :lang="lang" />
      </section>
    </main>
  </div>
</template>

<style scoped>
.clu-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  font-family:
    "Inter",
    system-ui,
    -apple-system,
    sans-serif;
  background-color: #f6f3ec;
}

.clu-topbar {
  position: relative;
  height: 64px;
  background: linear-gradient(90deg, #5c1d10 0%, #7d2a18 50%, #5c1d10 100%);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 2.5rem;
  color: #ffffff;
  overflow: hidden;
}

.clu-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  z-index: 1;
}

.clu-crest {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: #f6f3ec;
  color: #782714;
  border: 2px solid #d4af37;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 0.72rem;
}

.clu-uni-name {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 1.05rem;
  font-weight: 700;
  letter-spacing: 0.2px;
}

.clu-khmer-watermark {
  position: absolute;
  left: 55%;
  transform: translateX(-50%);
  font-size: 2.3rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.08);
  pointer-events: none;
  user-select: none;
}

.clu-lang-btn {
  z-index: 1;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #ffffff;
  padding: 0.4rem 0.9rem;
  border-radius: 6px;
  font-size: 0.82rem;
  cursor: pointer;
  transition: background 0.2s;
}

.clu-lang-btn:hover {
  background: rgba(255, 255, 255, 0.18);
}

.clu-gold-bar {
  height: 3px;
  background-color: #d4a72c;
}

.clu-split {
  flex: 1;
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.clu-left-panel {
  background-color: #782714;
  background-size: cover;
  background-position: center;
  color: #ffffff;
  padding: 3.5rem 4rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
  border-right: 2px solid #d4a72c;
}

.clu-left-content {
  max-width: 500px;
}

.clu-hero-title {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 2.25rem;
  line-height: 1.2;
  font-weight: 700;
  margin: 0 0 1rem 0;
}

.clu-hero-subtitle {
  font-size: 0.95rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.85);
  margin: 0 0 1.75rem 0;
}

.clu-feature-list {
  list-style: none;
  padding: 0;
  margin: 0 0 2.5rem 0;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  font-size: 0.92rem;
  color: rgba(255, 255, 255, 0.92);
}

.clu-feature-list li::before {
  content: "• ";
  color: #d4a72c;
  font-weight: bold;
  margin-right: 0.35rem;
}

.clu-photo-box {
  width: 100%;
  aspect-ratio: 16 / 9;
  border: 1.5px dashed rgba(255, 255, 255, 0.4);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.82rem;
  overflow: hidden;
}

.clu-photo-box img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.clu-right-panel {
  background-color: #f6f3ec;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2.5rem 1.5rem;
}

@media (max-width: 960px) {
  .clu-split {
    grid-template-columns: 1fr;
  }
  .clu-left-panel {
    display: none;
  }
}
</style>
