<script setup>
import logoUrl from '../../assets/logo_clu.png'
defineProps({
  visible: {
    type: Boolean,
    default: true,
  },
  message: {
    type: String,
    default: 'Loading portal...',
  },
});
</script>

<template>
  <Transition name="loader-fade">
    <div v-if="visible" class="clu-loader-overlay" role="status" aria-live="polite">
      <!-- Ambient Background SVG matching Login/Register Hero -->
      <div class="loader-bg-svg" aria-hidden="true">
        <svg viewBox="0 0 600 800" fill="none">
          <circle cx="520" cy="120" r="240" stroke="#E5B84B" stroke-width="1.5" />
          <circle cx="520" cy="120" r="180" stroke="#FFFFFF" stroke-width="1" stroke-dasharray="6 6" />
          <path d="M-40 680 L180 520 L400 680 Z" stroke="#E5B84B" stroke-width="1.5" />
        </svg>
      </div>

      <div class="loader-content">
        <!-- Crest + Animated Gold Spinner Ring -->
        <div class="crest-spinner-wrap">
          <div class="spinner-ring"></div>
          <div class="crest-inner">
            <img
              :src="logoUrl"
              alt="Chenla University Logo"
              class="crest-logo"
            />
          </div>
        </div>

        <!-- University Title -->
        <h2 class="loader-title">Chenla University</h2>
        <p class="loader-khmer">សាកលវិទ្យាល័យ ចេនឡា</p>

        <!-- Sliding Gold Progress Bar -->
        <div class="progress-track">
          <div class="progress-bar"></div>
        </div>

        <p class="loader-message">{{ message }}</p>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.clu-loader-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #3d0e0e 0%, #6b1d1d 55%, #7a2021 100%);
  color: #ffffff;
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  overflow: hidden;
}

.loader-bg-svg {
  position: absolute;
  inset: 0;
  opacity: 0.14;
  pointer-events: none;
}

.loader-bg-svg svg {
  width: 100%;
  height: 100%;
}

.loader-content {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: 1.5rem;
}

.crest-spinner-wrap {
  position: relative;
  width: 92px;
  height: 92px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.35rem;
}

.spinner-ring {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 3px solid rgba(229, 184, 75, 0.22);
  border-top-color: #e5b84b;
  border-right-color: #f7f4f0;
  animation: cluSpin 0.9s linear infinite;
}

.crest-inner {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.95);
  border: 2px solid rgba(229, 184, 75, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 4px;
  animation: crestPulse 1.8s ease-in-out infinite;
}

.crest-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.loader-title {
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
  font-size: 1.45rem;
  font-weight: 800;
  margin: 0;
  letter-spacing: -0.01em;
  color: #ffffff;
}

.loader-khmer {
  margin: 0.25rem 0 1.25rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #e5b84b;
  letter-spacing: 0.04em;
}

.progress-track {
  width: 210px;
  height: 4px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.16);
  overflow: hidden;
  margin-bottom: 0.85rem;
}

.progress-bar {
  width: 45%;
  height: 100%;
  border-radius: 9999px;
  background: linear-gradient(90deg, #d4a024, #fde68a);
  animation: cluSlide 1.25s ease-in-out infinite;
}

.loader-message {
  margin: 0;
  font-size: 0.78rem;
  color: rgba(255, 228, 230, 0.82);
  letter-spacing: 0.02em;
}

/* Fade out transition */
.loader-fade-enter-active,
.loader-fade-leave-active {
  transition: opacity 0.3s ease;
}

.loader-fade-enter-from,
.loader-fade-leave-to {
  opacity: 0;
}

@keyframes cluSpin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes crestPulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

@keyframes cluSlide {
  0% {
    transform: translateX(-120%);
  }
  100% {
    transform: translateX(300%);
  }
}
</style>