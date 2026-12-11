<script setup>
import { reactive, ref, computed, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../services/api';
import logoUrl from '../../assets/logo_clu.png';
const router = useRouter();

const isDark = ref(false);
const intakeCountdown = ref('');
let countdownTimer;

const updateCountdown = () => {
  const target = new Date('2027-01-15T23:59:59+07:00').getTime();
  const diff = Math.max(0, target - Date.now());
  const days = Math.floor(diff / (1000 * 60 * 60 * 24));
  const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
  intakeCountdown.value = `${days}d ${hours}h left`;
};

const tracks = ['Undergraduate', 'Transfer', 'International', 'Returning Student'];
const selectedTrack = ref('Undergraduate');

const departments = [
  'Computer Science',
  'Information Technology',
  'Business Administration',
  'Accounting & Finance',
  'English Literature',
  'Law & Public Administration',
];

const form = reactive({
  full_name: '',
  dob: '',
  email: '',
  phone: '',
  program: '',
  password: '',
  password_confirmation: '',
  terms: false,
});

const countryCode = ref('+855');
const currentStep = ref(1);
const showPassword = ref(false);
const loading = ref(false);
const errorMessage = ref('');
const fieldErrors = ref({});

const stepMeta = computed(() => {
  const map = {
    1: { label: 'Step 1 of 3: Account & Identity', percent: '33% Complete' },
    2: { label: 'Step 2 of 3: Choose Department', percent: '66% Complete' },
    3: { label: 'Step 3 of 3: Review & Confirm', percent: '100% Ready' },
  };
  return map[currentStep.value];
});

const pwdChecks = computed(() => ({
  len: form.password.length >= 8,
  upper: /[A-Z]/.test(form.password),
  num: /[0-9]/.test(form.password),
  sym: /[^A-Za-z0-9]/.test(form.password),
}));

const pwdScore = computed(() => {
  const c = pwdChecks.value;
  return [c.len, c.upper, c.num, c.sym].filter(Boolean).length;
});

const pwdStrengthMeta = computed(() => {
  const labels = ['Enter password', 'Weak', 'Fair', 'Strong', 'University Grade'];
  const colors = ['#ede7df', '#ef4444', '#f59e0b', '#10b981', '#7a2021'];
  return { label: labels[pwdScore.value], color: colors[pwdScore.value] };
});

const emailFormatValid = computed(() => {
  if (!form.email) return null;
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email);
});

const passwordsMatch = computed(() => {
  if (!form.password_confirmation) return null;
  return form.password === form.password_confirmation;
});

const fullPhoneDisplay = computed(() => {
  const raw = form.phone.trim();
  if (!raw) return '';
  return raw.startsWith('+') ? raw : `${countryCode.value} ${raw}`;
});

const goToStep = (step) => {
  errorMessage.value = '';

  if (step === 2) {
    if (!form.full_name.trim() || !form.dob || !emailFormatValid.value || !form.phone.trim()) {
      errorMessage.value = 'Please fill in your full name, date of birth, phone, and valid email.';
      return;
    }
    if (form.password.length < 8 || form.password !== form.password_confirmation) {
      errorMessage.value = 'Password must be at least 8 characters and match confirmation.';
      return;
    }
  }

  if (step === 3 && !form.program) {
    errorMessage.value = 'Please choose a department/program before continuing.';
    return;
  }

  currentStep.value = step;
};

const handleRegister = async () => {
  if (!form.terms) {
    errorMessage.value = 'Please agree to the admission terms and privacy policy.';
    return;
  }

  loading.value = true;
  errorMessage.value = '';
  fieldErrors.value = {};

  try {
    const payload = {
      ...form,
      phone: fullPhoneDisplay.value,
    };

    const { data } = await api.post('/register', payload);
    localStorage.setItem('clu_token', data.token);
    localStorage.setItem('clu_user', JSON.stringify(data.user));
    if (data.admission) {
      localStorage.setItem('clu_admission', JSON.stringify(data.admission));
    }

    router.push('/courses');
  } catch (err) {
    if (err.response?.status === 422) {
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || 'Please check the highlighted fields.';
      if (
        fieldErrors.value.email ||
        fieldErrors.value.password ||
        fieldErrors.value.full_name ||
        fieldErrors.value.phone ||
        fieldErrors.value.dob
      ) {
        currentStep.value = 1;
      } else if (fieldErrors.value.program) {
        currentStep.value = 2;
      }
    } else if (err.response) {
      errorMessage.value =
        err.response.data?.message || `Server error (${err.response.status}).`;
    } else {
      errorMessage.value =
        'Unable to create account. Please verify your connection.';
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
          <circle cx="520" cy="120" r="240" stroke="#E5B84B" stroke-width="1.5" />
          <circle cx="520" cy="120" r="180" stroke="#FFFFFF" stroke-width="1" stroke-dasharray="6 6" />
          <path d="M-40 680 L180 520 L400 680 Z" stroke="#E5B84B" stroke-width="1.5" />
          <rect x="60" y="680" width="240" height="140" stroke="#FFFFFF" stroke-width="1" />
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

        <button type="button" class="theme-btn mobile-only" @click="isDark = !isDark" title="Toggle Theme">
          {{ isDark ? '☀' : '☾' }}
        </button>
      </div>

      <div class="hero-center">
        <div class="intake-pill">
          <span class="pulse-dot"></span>
          <span class="intake-label">Spring 2027 Intake • Closes Jan 15, 2027</span>
          <span class="intake-timer">{{ intakeCountdown }}</span>
        </div>

        <h1 class="hero-title">
          Create your <span class="gold-text">applicant account</span>
        </h1>
        <p class="hero-desc">
          It takes about five minutes. Choose your department now and upload your supporting documents later.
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

    <!-- RIGHT REGISTER SURFACE -->
    <section class="auth-surface">
      <div class="surface-topbar">
        <span class="campus-tag">Phnom Penh Campus</span>
        <button type="button" class="theme-btn desktop-only" @click="isDark = !isDark" title="Toggle Dark Mode">
          {{ isDark ? '☀' : '☾' }}
        </button>
      </div>

      <div class="auth-card">
        <!-- Tab Switcher -->
        <div class="tab-switcher">
          <router-link to="/login" class="tab-item">Sign In</router-link>
          <span class="tab-item active">Create Account</span>
        </div>

        <!-- Stepper -->
        <div class="stepper">
          <div class="stepper-meta">
            <span class="step-label">{{ stepMeta.label }}</span>
            <span class="step-percent">{{ stepMeta.percent }}</span>
          </div>
          <div class="stepper-bars">
            <div
              v-for="s in [1, 2, 3]"
              :key="s"
              class="step-bar"
              :class="{ filled: s <= currentStep }"
            ></div>
          </div>
        </div>

        <div v-if="errorMessage" class="alert-error">{{ errorMessage }}</div>

        <form @submit.prevent="handleRegister">
          <!-- STEP 1 -->
          <div v-if="currentStep === 1" class="step-panel">
            <div class="grid-2">
              <div class="form-group">
                <label for="full_name">Full name *</label>
                <input id="full_name" v-model="form.full_name" type="text" placeholder="Sok Dara" required />
                <span v-if="fieldErrors.full_name" class="field-error">{{ fieldErrors.full_name[0] }}</span>
              </div>

              <div class="form-group">
                <label for="dob">Date of birth *</label>
                <input id="dob" v-model="form.dob" type="date" required />
                <span v-if="fieldErrors.dob" class="field-error">{{ fieldErrors.dob[0] }}</span>
              </div>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <div class="label-row">
                  <label for="reg_email">Email *</label>
                  <span
                    v-if="emailFormatValid !== null"
                    class="status-tag"
                    :class="emailFormatValid ? 'ok' : 'bad'"
                  >
                    {{ emailFormatValid ? '✓ Valid' : 'Invalid' }}
                  </span>
                </div>
                <input id="reg_email" v-model="form.email" type="email" placeholder="name@email.com" required />
                <span v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</span>
              </div>

              <div class="form-group">
                <label for="phone">Phone *</label>
                <div class="phone-wrap">
                  <select v-model="countryCode" class="code-select">
                    <option value="+855">KH +855</option>
                    <option value="+66">TH +66</option>
                    <option value="+84">VN +84</option>
                  </select>
                  <input id="phone" v-model="form.phone" type="tel" placeholder="12 345 678" required />
                </div>
                <span v-if="fieldErrors.phone" class="field-error">{{ fieldErrors.phone[0] }}</span>
              </div>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label for="reg_password">Password *</label>
                <div class="password-wrap">
                  <input
                    id="reg_password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="Min. 8 characters"
                    required
                  />
                  <button type="button" class="eye-btn" @click="showPassword = !showPassword">
                    {{ showPassword ? 'Hide' : 'Show' }}
                  </button>
                </div>
                <span v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password[0] }}</span>
              </div>

              <div class="form-group">
                <div class="label-row">
                  <label for="password_confirmation">Confirm password *</label>
                  <span
                    v-if="passwordsMatch !== null"
                    class="status-tag"
                    :class="passwordsMatch ? 'ok' : 'bad'"
                  >
                    {{ passwordsMatch ? '✓ Match' : '✕ Mismatch' }}
                  </span>
                </div>
                <input
                  id="password_confirmation"
                  v-model="form.password_confirmation"
                  type="password"
                  placeholder="Re-enter password"
                  required
                />
              </div>
            </div>

            <!-- Password Strength Box -->
            <div class="strength-box">
              <div class="strength-header">
                <span>Security Level:</span>
                <strong>{{ pwdStrengthMeta.label }}</strong>
              </div>
              <div class="strength-bars">
                <div
                  v-for="i in 4"
                  :key="i"
                  class="strength-seg"
                  :style="{ backgroundColor: i <= pwdScore ? pwdStrengthMeta.color : '' }"
                ></div>
              </div>
              <div class="strength-checks">
                <span :class="{ passed: pwdChecks.len }">{{ pwdChecks.len ? '✓' : '○' }} 8+ chars</span>
                <span :class="{ passed: pwdChecks.upper }">{{ pwdChecks.upper ? '✓' : '○' }} Uppercase</span>
                <span :class="{ passed: pwdChecks.num }">{{ pwdChecks.num ? '✓' : '○' }} Number</span>
                <span :class="{ passed: pwdChecks.sym }">{{ pwdChecks.sym ? '✓' : '○' }} Symbol</span>
              </div>
            </div>

            <button type="button" class="btn-primary" @click="goToStep(2)">
              <span>Continue to Department</span>
              <span>→</span>
            </button>
          </div>

          <!-- STEP 2 -->
          <div v-else-if="currentStep === 2" class="step-panel">
            <div class="form-group">
              <label for="program">Choose your department / program *</label>
              <select id="program" v-model="form.program" required>
                <option value="" disabled>Choose a department</option>
                <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
              </select>
              <span v-if="fieldErrors.program" class="field-error">{{ fieldErrors.program[0] }}</span>
            </div>

            <div class="dept-grid">
              <button
                v-for="dept in departments"
                :key="dept"
                type="button"
                class="dept-btn"
                :class="{ active: form.program === dept }"
                @click="form.program = dept"
              >
                {{ dept }}
              </button>
            </div>

            <div class="action-row">
              <button type="button" class="btn-secondary" @click="goToStep(1)">← Back</button>
              <button type="button" class="btn-primary flex-2" @click="goToStep(3)">
                <span>Review &amp; Confirm</span>
                <span>→</span>
              </button>
            </div>
          </div>

          <!-- STEP 3 -->
          <div v-else class="step-panel">
            <div class="summary-box">
              <div class="summary-top">
                <span class="summary-heading">Applicant Summary</span>
                <button type="button" class="edit-btn" @click="goToStep(1)">Edit Details</button>
              </div>
              <div class="summary-grid">
                <div>
                  <span class="sum-label">Full Name</span>
                  <span class="sum-val">{{ form.full_name }}</span>
                </div>
                <div>
                  <span class="sum-label">Date of Birth</span>
                  <span class="sum-val">{{ form.dob }}</span>
                </div>
                <div>
                  <span class="sum-label">Email</span>
                  <span class="sum-val break">{{ form.email }}</span>
                </div>
                <div>
                  <span class="sum-label">Phone</span>
                  <span class="sum-val">{{ fullPhoneDisplay }}</span>
                </div>
                <div class="span-2">
                  <span class="sum-label">Selected Department / Program</span>
                  <span class="sum-val highlight">{{ form.program }}</span>
                </div>
              </div>
            </div>

            <label class="checkbox-row">
              <input v-model="form.terms" type="checkbox" required />
              <span>I agree to the admission terms and privacy policy</span>
            </label>
            <span v-if="fieldErrors.terms" class="field-error">{{ fieldErrors.terms[0] }}</span>

            <div class="action-row">
              <button type="button" class="btn-secondary" @click="goToStep(2)">← Back</button>
              <button type="submit" class="btn-primary flex-2" :disabled="loading">
                <span>{{ loading ? 'Creating account...' : 'Create account' }}</span>
              </button>
            </div>
          </div>
        </form>

        <div class="card-footer">
          <p class="switch-text">
            Already registered?
            <router-link to="/login" class="maroon-link">Sign in</router-link>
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
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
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
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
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
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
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
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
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
  max-width: 560px;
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
  max-width: 560px;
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
  margin-bottom: 1.35rem;
}

.tab-item {
  text-align: center;
  padding: 0.65rem 1rem;
  border-radius: 12px;
  font-size: 0.875rem;
  font-weight: 700;
  text-decoration: none;
  color: #57534e;
}

.tab-item.active {
  background: #ffffff;
  color: #6b1d1d;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}

/* STEPPER */
.stepper {
  margin-bottom: 1.25rem;
}

.stepper-meta {
  display: flex;
  justify-content: space-between;
  font-size: 0.76rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
}

.step-label {
  color: #6b1d1d;
}

.step-percent {
  color: #a8a29e;
}

.stepper-bars {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
}

.step-bar {
  height: 6px;
  border-radius: 9999px;
  background: #ede7df;
  transition: background-color 0.2s;
}

.step-bar.filled {
  background: #7a2021;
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

.step-panel {
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
  animation: fadeSlideIn 0.2s ease-out;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.85rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.form-group label {
  font-size: 0.76rem;
  font-weight: 600;
  color: #44403c;
}

.status-tag {
  font-size: 0.7rem;
  font-weight: 700;
}

.status-tag.ok {
  color: #059669;
}

.status-tag.bad {
  color: #e11d48;
}

.form-group input,
.form-group select {
  height: 41px;
  padding: 0 0.85rem;
  border-radius: 12px;
  border: 1px solid #dfd6ca;
  background: #faf8f5;
  font-size: 0.86rem;
  color: #1c1917;
  outline: none;
  width: 100%;
  box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus {
  border-color: #7a2021;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.12);
}

.phone-wrap {
  display: flex;
  border-radius: 12px;
  border: 1px solid #dfd6ca;
  background: #faf8f5;
  overflow: hidden;
}

.phone-wrap:focus-within {
  border-color: #7a2021;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.12);
}

.phone-wrap .code-select {
  width: auto;
  border: none;
  border-right: 1px solid #dfd6ca;
  border-radius: 0;
  background: #f7f4f0;
  font-size: 0.75rem;
  font-weight: 700;
  padding: 0 0.5rem;
}

.phone-wrap input {
  border: none;
  border-radius: 0;
  background: transparent;
  box-shadow: none !important;
}

.password-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.password-wrap input {
  padding-right: 3.4rem;
}

.eye-btn {
  position: absolute;
  right: 8px;
  background: transparent;
  border: none;
  font-size: 0.72rem;
  font-weight: 600;
  color: #78716c;
  cursor: pointer;
}

.strength-box {
  background: #faf8f5;
  border: 1px solid #ede7df;
  border-radius: 12px;
  padding: 0.75rem 0.9rem;
}

.strength-header {
  display: flex;
  justify-content: space-between;
  font-size: 0.74rem;
  color: #78716c;
  margin-bottom: 0.45rem;
}

.strength-header strong {
  color: #292524;
}

.strength-bars {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.35rem;
  margin-bottom: 0.5rem;
}

.strength-seg {
  height: 5px;
  border-radius: 9999px;
  background: #ede7df;
  transition: background-color 0.2s;
}

.strength-checks {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.25rem;
  font-size: 0.7rem;
  color: #78716c;
}

.strength-checks span.passed {
  color: #059669;
  font-weight: 600;
}

/* STEP 2 DEPARTMENT GRID */
.dept-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.6rem;
}

.dept-btn {
  text-align: left;
  padding: 0.7rem 0.9rem;
  border-radius: 12px;
  border: 1px solid #dfd6ca;
  background: #faf8f5;
  color: #44403c;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}

.dept-btn.active {
  border-color: #7a2021;
  background: #fdf6f6;
  color: #6b1d1d;
  font-weight: 700;
}

/* STEP 3 SUMMARY */
.summary-box {
  background: #faf8f5;
  border: 1px solid #ede7df;
  border-radius: 16px;
  padding: 1rem 1.15rem;
}

.summary-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 0.65rem;
  margin-bottom: 0.75rem;
  border-bottom: 1px solid #ede7df;
}

.summary-heading {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #6b1d1d;
}

.edit-btn {
  background: transparent;
  border: none;
  font-size: 0.75rem;
  font-weight: 600;
  color: #7a2021;
  cursor: pointer;
}

.summary-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem 1rem;
}

.span-2 {
  grid-column: span 2;
}

.sum-label {
  display: block;
  font-size: 0.7rem;
  color: #78716c;
}

.sum-val {
  display: block;
  font-size: 0.82rem;
  font-weight: 700;
  color: #1c1917;
  margin-top: 0.15rem;
}

.sum-val.break {
  word-break: break-all;
}

.sum-val.highlight {
  color: #6b1d1d;
}

.field-error {
  font-size: 0.72rem;
  color: #dc2626;
  font-weight: 500;
}

.checkbox-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
  color: #57534e;
  cursor: pointer;
}

.checkbox-row input[type='checkbox'] {
  width: 16px;
  height: 16px;
  accent-color: #6b1d1d;
}

.action-row {
  display: flex;
  gap: 0.75rem;
}

.btn-primary {
  width: 100%;
  height: 45px;
  border: none;
  border-radius: 12px;
  background: linear-gradient(90deg, #6b1d1d, #7a2021);
  color: #ffffff;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  box-shadow: 0 6px 16px rgba(107, 29, 29, 0.2);
}

.btn-primary:hover:not(:disabled) {
  background: linear-gradient(90deg, #7a2021, #93292a);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  flex: 1;
  height: 45px;
  border: 1px solid #dfd6ca;
  border-radius: 12px;
  background: #f7f4f0;
  color: #44403c;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
}

.flex-2 {
  flex: 2;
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
  max-width: 560px;
  width: 100%;
  margin: 1.5rem auto 0;
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  font-size: 0.72rem;
  color: #78716c;
}

/* DARK MODE */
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

.auth-shell.is-dark .step-label,
.auth-shell.is-dark .summary-heading,
.auth-shell.is-dark .sum-val.highlight {
  color: #e5b84b;
}

.auth-shell.is-dark .form-group label,
.auth-shell.is-dark .checkbox-row,
.auth-shell.is-dark .sum-val,
.auth-shell.is-dark .strength-header strong {
  color: #f5f5f4;
}

.auth-shell.is-dark .form-group input,
.auth-shell.is-dark .form-group select,
.auth-shell.is-dark .phone-wrap,
.auth-shell.is-dark .strength-box,
.auth-shell.is-dark .summary-box,
.auth-shell.is-dark .dept-btn,
.auth-shell.is-dark .btn-secondary,
.auth-shell.is-dark .theme-btn {
  background: #292524;
  border-color: #44403c;
  color: #f5f5f4;
}

.auth-shell.is-dark .dept-btn.active {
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

@media (max-width: 560px) {
  .grid-2,
  .dept-grid,
  .strength-checks {
    grid-template-columns: 1fr;
  }
}
</style>