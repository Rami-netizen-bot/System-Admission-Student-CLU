<script setup>
import { reactive, ref, computed, onMounted, onUnmounted } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";
import logoUrl from "../../assets/logo_clu.png";

const router = useRouter();

const isDark = ref(false);
const intakeCountdown = ref("");
let countdownTimer;

const updateCountdown = () => {
  const target = new Date("2027-01-15T23:59:59+07:00").getTime();
  const diff = Math.max(0, target - Date.now());
  const days = Math.floor(diff / (1000 * 60 * 60 * 24));
  const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
  intakeCountdown.value = `${days}d ${hours}h left`;
};

const tracks = [
  "Undergraduate",
  "Transfer",
  "International",
  "Returning Student",
];
const selectedTrack = ref("Undergraduate");

const loginRoles = [
  {
    key: "student",
    label: "Student / Applicant",
    placeholder: "name@chenla.edu.kh",
  },
  { key: "instructor", label: "Faculty", placeholder: "faculty@chenla.edu.kh" },
  { key: "admin", label: "Admin", placeholder: "admin@chenla.edu.kh" },
];
const selectedRole = ref("student");

const currentPlaceholder = computed(() => {
  return (
    loginRoles.find((r) => r.key === selectedRole.value)?.placeholder ||
    "name@chenla.edu.kh"
  );
});

const form = reactive({
  email: "",
  password: "",
  remember: false,
});

const showPassword = ref(false);
const capsLockOn = ref(false);
const loading = ref(false);
const errorMessage = ref("");
const fieldErrors = ref({});

const detectCapsLock = (event) => {
  if (typeof event.getModifierState === "function") {
    capsLockOn.value = event.getModifierState("CapsLock");
  }
};

const handleLogin = async () => {
  loading.value = true;
  errorMessage.value = "";
  fieldErrors.value = {};

  try {
    const { data } = await api.post("/login", form);
    const storage = form.remember ? localStorage : sessionStorage;
    const otherStorage = form.remember ? sessionStorage : localStorage;

    otherStorage.removeItem("clu_token");
    otherStorage.removeItem("clu_user");

    storage.setItem("clu_token", data.token);
    storage.setItem("clu_user", JSON.stringify(data.user));

    router.push(
      data.user?.user_role === "admin" ? "/admin/applications" : "/courses",
    );
  } catch (err) {
    if (err.response?.status === 422) {
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || "Invalid login credentials.";
    } else {
      errorMessage.value = "Unable to connect to server. Please try again.";
    }
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  updateCountdown();
  countdownTimer = window.setInterval(updateCountdown, 60000);
});

onUnmounted(() => {
  if (countdownTimer) clearInterval(countdownTimer);
});
</script>

<template>
  <div class="auth-shell" :class="{ 'is-dark': isDark }">
    <!-- LEFT HERO PANEL -->
    <aside class="hero-panel">
      <div class="hero-bg-svg" aria-hidden="true">
        <svg viewBox="0 0 600 800" fill="none">
          <circle
            cx="520"
            cy="120"
            r="240"
            stroke="#E5B84B"
            stroke-width="1.5"
          />
          <circle
            cx="520"
            cy="120"
            r="180"
            stroke="#FFFFFF"
            stroke-width="1"
            stroke-dasharray="6 6"
          />
          <path
            d="M-40 680 L180 520 L400 680 Z"
            stroke="#E5B84B"
            stroke-width="1.5"
          />
          <rect
            x="60"
            y="680"
            width="240"
            height="140"
            stroke="#FFFFFF"
            stroke-width="1"
          />
        </svg>
      </div>

      <div class="hero-top">
        <div class="brand-row">
          <div class="crest-box">
            <img
              :src="logoUrl"
              alt="Chenla University Logo"
              class="crest-logo"
            />
          </div>
          <div>
            <span class="brand-name">Chenla University</span>
            <span class="brand-sub">Admissions &amp; Student Portal</span>
          </div>
        </div>

        <button
          type="button"
          class="theme-btn mobile-only"
          @click="isDark = !isDark"
          title="Toggle Theme"
        >
          {{ isDark ? "☀" : "☾" }}
        </button>
      </div>

      <div class="hero-center">
        <div class="intake-pill">
          <span class="pulse-dot"></span>
          <span class="intake-label"
            >Spring 2027 Intake • Closes Jan 15, 2027</span
          >
          <span class="intake-timer">{{ intakeCountdown }}</span>
        </div>

        <h1 class="hero-title">
          Begin your journey at <span class="gold-text">Chenla University</span>
        </h1>
        <p class="hero-desc">
          Apply, track your admission, manage your enrollments, and register for
          classes in one place.
        </p>

        <div class="track-block">
          <p class="track-heading">Select Track</p>
          <div class="track-pills">
            <button
              v-for="track in tracks"
              :key="track"
              type="button"
              class="track-pill"
              :class="{ active: selectedTrack === track }"
              @click="selectedTrack = track"
            >
              {{ track }}
            </button>
          </div>
        </div>
      </div>

      <div class="hero-stats">
        <div>
          <p class="stat-value gold-text">14,500+</p>
          <p class="stat-label">Active Scholars</p>
        </div>
        <div>
          <p class="stat-value">96.8%</p>
          <p class="stat-label">Graduate Placement</p>
        </div>
        <div>
          <p class="stat-value">38 Majors</p>
          <p class="stat-label">Accredited Programs</p>
        </div>
      </div>
    </aside>

    <!-- RIGHT AUTH SURFACE -->
    <section class="auth-surface">
      <div class="surface-topbar">
        <span class="campus-tag">Phnom Penh Campus</span>
        <button
          type="button"
          class="theme-btn desktop-only"
          @click="isDark = !isDark"
          title="Toggle Dark Mode"
        >
          {{ isDark ? "☀" : "☾" }}
        </button>
      </div>

      <div class="auth-card">
        <!-- Tab Switcher -->
        <div class="tab-switcher">
          <span class="tab-item active">Sign In</span>
          <router-link to="/register" class="tab-item"
            >Create Account</router-link
          >
        </div>

        <div class="card-header">
          <h2 class="card-title">Welcome back</h2>
          <p class="card-subtitle">
            Use your student or staff account to sign in.
          </p>
        </div>

        <!-- Portal Role Selector -->
        <div class="role-section">
          <label class="upper-label">Portal Role</label>
          <div class="role-grid">
            <button
              v-for="r in loginRoles"
              :key="r.key"
              type="button"
              class="role-btn"
              :class="{ active: selectedRole === r.key }"
              @click="selectedRole = r.key"
            >
              {{ r.label }}
            </button>
          </div>
        </div>

        <div v-if="errorMessage" class="alert-error">{{ errorMessage }}</div>

        <form @submit.prevent="handleLogin" class="auth-form">
          <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-wrap">
              <svg
                class="input-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <polyline points="16 11 18 13 22 9" />
              </svg>
              <input
                id="email"
                v-model="form.email"
                type="email"
                :placeholder="currentPlaceholder"
                required
              />
            </div>
            <span v-if="fieldErrors.email" class="field-error">{{
              fieldErrors.email[0]
            }}</span>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrap">
              <svg
                class="input-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                placeholder="Enter your password"
                required
                @keyup="detectCapsLock"
              />
              <button
                type="button"
                class="eye-btn"
                @click="showPassword = !showPassword"
                title="Show/Hide Password"
              >
                {{ showPassword ? "Hide" : "Show" }}
              </button>
            </div>
            <span v-if="capsLockOn" class="capslock-warn"
              >⚠ Caps Lock is ON</span
            >
            <span v-if="fieldErrors.password" class="field-error">{{
              fieldErrors.password[0]
            }}</span>
          </div>

          <label class="checkbox-row">
            <input v-model="form.remember" type="checkbox" />
            <span>Keep me signed in</span>
          </label>

          <button type="submit" class="btn-primary" :disabled="loading">
            <span>{{ loading ? "Signing in..." : "Sign In to Portal" }}</span>
            <span class="arrow">→</span>
          </button>
        </form>

        <div class="card-footer">
          <p class="switch-text">
            New applicant?
            <router-link to="/register" class="maroon-link"
              >Create an account</router-link
            >
          </p>
        </div>
      </div>

      <div class="surface-footer">
        <span>© 2026 Chenla University Registrar &amp; Admissions</span>
        <span>Helpdesk: +855 23 880 900</span>
      </div>
    </section>
  </div>
</template>

<style scoped>
.auth-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: row;
  background-color: #f7f4f0;
  color: #292524;
  font-family:
    "Inter",
    system-ui,
    -apple-system,
    sans-serif;
}

/* LEFT MAROON HERO */
.hero-panel {
  width: 45%;
  min-width: 360px;
  background: linear-gradient(135deg, #3d0e0e 0%, #6b1d1d 55%, #7a2021 100%);
  color: #ffffff;
  padding: 2.75rem 3rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  position: relative;
  overflow: hidden;
  flex-shrink: 0;
}

.hero-bg-svg {
  position: absolute;
  inset: 0;
  opacity: 0.15;
  pointer-events: none;
}

.hero-bg-svg svg {
  width: 100%;
  height: 100%;
}

.hero-top,
.hero-center,
.hero-stats {
  position: relative;
  z-index: 1;
}

.hero-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.brand-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.crest-box {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.95);
  border: 2px solid rgba(229, 184, 75, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 3px;
  flex-shrink: 0;
}

.crest-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.brand-name {
  display: block;
  font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  font-size: 1.15rem;
  font-weight: 700;
  line-height: 1.1;
}

.brand-sub {
  display: block;
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: #e5b84b;
  font-weight: 600;
  margin-top: 0.25rem;
}

.hero-center {
  margin: 2rem 0;
}

.intake-pill {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  padding: 0.4rem 0.9rem;
  border-radius: 9999px;
  background: rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(229, 184, 75, 0.35);
  font-size: 0.75rem;
  margin-bottom: 1.4rem;
}

.pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #34d399;
}

.intake-label {
  font-weight: 600;
  color: #e5b84b;
}

.intake-timer {
  font-family: monospace;
  font-size: 0.7rem;
  background: rgba(255, 255, 255, 0.12);
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
  color: #ffe4e6;
}

.hero-title {
  font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  font-size: 2.45rem;
  font-weight: 800;
  line-height: 1.15;
  margin: 0 0 0.85rem;
  color: #ffffff;
}

.gold-text {
  color: #e5b84b;
}

.hero-desc {
  font-size: 0.95rem;
  line-height: 1.6;
  color: rgba(255, 228, 230, 0.85);
  max-width: 420px;
  margin: 0 0 1.6rem;
}

.track-heading {
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: rgba(254, 205, 211, 0.8);
  font-weight: 600;
  margin: 0 0 0.6rem;
}

.track-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.track-pill {
  padding: 0.45rem 0.8rem;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 500;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: #ffffff;
  cursor: pointer;
  transition: all 0.2s;
}

.track-pill:hover {
  background: rgba(255, 255, 255, 0.2);
}

.track-pill.active {
  background: #ffffff;
  color: #581515;
  font-weight: 700;
  border-color: #ffffff;
}

.hero-stats {
  padding-top: 1.5rem;
  border-top: 1px solid rgba(255, 255, 255, 0.16);
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

.stat-value {
  font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0;
}

.stat-label {
  font-size: 0.72rem;
  color: rgba(255, 228, 230, 0.75);
  margin: 0.2rem 0 0;
}

/* RIGHT SURFACE */
.auth-surface {
  flex: 1;
  padding: 1.75rem 2.25rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  overflow-y: auto;
}

.surface-topbar {
  max-width: 520px;
  width: 100%;
  margin: 0 auto 1rem;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem;
}

.campus-tag {
  font-size: 0.75rem;
  color: #78716c;
}

.theme-btn {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid #dfd6ca;
  background: #ffffff;
  color: #44403c;
  cursor: pointer;
  font-size: 0.95rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mobile-only {
  display: none;
  background: rgba(255, 255, 255, 0.14);
  border-color: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

.auth-card {
  max-width: 520px;
  width: 100%;
  margin: auto;
  background: #ffffff;
  border-radius: 24px;
  border: 1px solid #ede7df;
  box-shadow: 0 18px 40px rgba(28, 25, 23, 0.06);
  padding: 2rem;
  animation: fadeSlideIn 0.25s ease-out;
}

.tab-switcher {
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding: 4px;
  border-radius: 16px;
  background: #f7f4f0;
  border: 1px solid #ede7df;
  margin-bottom: 1.5rem;
}

.tab-item {
  text-align: center;
  padding: 0.65rem 1rem;
  border-radius: 12px;
  font-size: 0.875rem;
  font-weight: 700;
  text-decoration: none;
  color: #57534e;
  transition: all 0.2s;
}

.tab-item.active {
  background: #ffffff;
  color: #6b1d1d;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}

.card-header {
  margin-bottom: 1.25rem;
}

.card-title {
  font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  font-size: 1.45rem;
  font-weight: 700;
  margin: 0;
  color: #1c1917;
}

.card-subtitle {
  font-size: 0.84rem;
  color: #78716c;
  margin: 0.3rem 0 0;
}

.role-section {
  margin-bottom: 1.15rem;
}

.upper-label {
  display: block;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #78716c;
  margin-bottom: 0.45rem;
}

.role-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
}

.role-btn {
  padding: 0.55rem 0.6rem;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
  border: 1px solid #dfd6ca;
  background: #faf8f5;
  color: #57534e;
  cursor: pointer;
  transition: all 0.15s;
}

.role-btn.active {
  border-color: #7a2021;
  background: #fdf6f6;
  color: #6b1d1d;
  font-weight: 700;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.7rem 0.9rem;
  border-radius: 12px;
  font-size: 0.8rem;
  margin-bottom: 1rem;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.form-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #44403c;
}

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 12px;
  width: 16px;
  height: 16px;
  color: #a8a29e;
  pointer-events: none;
}

.input-wrap input {
  width: 100%;
  height: 44px;
  padding: 0 3.75rem 0 2.5rem;
  border-radius: 12px;
  border: 1px solid #dfd6ca;
  background: #faf8f5;
  font-size: 0.88rem;
  color: #1c1917;
  outline: none;
  box-sizing: border-box;
  transition:
    border-color 0.2s,
    background-color 0.2s,
    box-shadow 0.2s;
}

.input-wrap input:focus {
  border-color: #7a2021;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.12);
}

.eye-btn {
  position: absolute;
  right: 10px;
  background: transparent;
  border: none;
  font-size: 0.72rem;
  font-weight: 600;
  color: #78716c;
  cursor: pointer;
  padding: 0.25rem 0.4rem;
}

.capslock-warn {
  font-size: 0.72rem;
  font-weight: 600;
  color: #d97706;
}

.field-error {
  font-size: 0.74rem;
  color: #dc2626;
  font-weight: 500;
}

.checkbox-row {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
  color: #57534e;
  cursor: pointer;
}

.checkbox-row input[type="checkbox"] {
  width: 16px;
  height: 16px;
  accent-color: #6b1d1d;
}

.btn-primary {
  margin-top: 0.25rem;
  height: 46px;
  border: none;
  border-radius: 12px;
  background: linear-gradient(90deg, #6b1d1d, #7a2021);
  color: #ffffff;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  box-shadow: 0 6px 16px rgba(107, 29, 29, 0.2);
  transition:
    opacity 0.2s,
    transform 0.15s;
}

.btn-primary:hover:not(:disabled) {
  background: linear-gradient(90deg, #7a2021, #93292a);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.card-footer {
  margin-top: 1.25rem;
  text-align: center;
}

.switch-text {
  font-size: 0.8rem;
  color: #78716c;
  margin: 0;
}

.maroon-link {
  color: #7a2021;
  font-weight: 700;
  text-decoration: none;
}

.maroon-link:hover {
  text-decoration: underline;
}

.surface-footer {
  max-width: 520px;
  width: 100%;
  margin: 1.5rem auto 0;
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  font-size: 0.72rem;
  color: #78716c;
}

/* DARK MODE SUPPORT */
.auth-shell.is-dark {
  background-color: #0c0a09;
  color: #f5f5f4;
}

.auth-shell.is-dark .auth-card {
  background: #1c1917;
  border-color: #292524;
}

.auth-shell.is-dark .tab-switcher {
  background: #292524;
  border-color: #44403c;
}

.auth-shell.is-dark .tab-item {
  color: #a8a29e;
}

.auth-shell.is-dark .tab-item.active {
  background: #1c1917;
  color: #ffffff;
}

.auth-shell.is-dark .card-title {
  color: #ffffff;
}

.auth-shell.is-dark .form-group label,
.auth-shell.is-dark .checkbox-row {
  color: #d6d3d1;
}

.auth-shell.is-dark .role-btn,
.auth-shell.is-dark .input-wrap input,
.auth-shell.is-dark .theme-btn {
  background: #292524;
  border-color: #44403c;
  color: #f5f5f4;
}

.auth-shell.is-dark .role-btn.active {
  background: rgba(107, 29, 29, 0.45);
  border-color: #e5b84b;
  color: #fde68a;
}

@keyframes fadeSlideIn {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* RESPONSIVE */
@media (max-width: 960px) {
  .auth-shell {
    flex-direction: column;
  }
  .hero-panel {
    width: 100%;
    min-width: 0;
    padding: 1.75rem 1.5rem;
  }
  .hero-title {
    font-size: 1.85rem;
  }
  .mobile-only {
    display: flex;
  }
  .desktop-only {
    display: none;
  }
  .auth-surface {
    padding: 1.5rem 1rem;
  }
  .auth-card {
    padding: 1.5rem;
  }
}
</style>
