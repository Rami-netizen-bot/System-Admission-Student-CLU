<script setup lang="ts">
import { reactive, ref } from "vue";
import { useRouter } from "vue-router";
import AuthLayout, { type TrackKey } from "../../layouts/AuthLayout.vue";
import api from "../../services/api";

type PortalRole = "student" | "faculty" | "admin";

const router = useRouter();

const selectedRole = ref<PortalRole>("student");
const selectedTrack = ref<TrackKey>("undergraduate");
const showPassword = ref(false);
const requireOtp = ref(false);

const form = reactive({
  email: "",
  password: "",
  remember: true,
});

const loading = ref(false);
const errorMessage = ref("");
const infoMessage = ref("");
const fieldErrors = ref<Record<string, string[]>>({});

const roles: { key: PortalRole; en: string; km: string }[] = [
  { key: "student", en: "Student / Applicant", km: "និស្សិត / បេក្ខជន" },
  { key: "faculty", en: "Faculty", km: "សាស្ត្រាចារ្យ" },
  { key: "admin", en: "Admin", km: "អ្នកគ្រប់គ្រង" },
];

const handleDemoFill = () => {
  errorMessage.value = "";
  infoMessage.value = "";
  if (selectedRole.value === "admin") {
    form.email = "admin@chenla.edu.kh";
    form.password = "password123";
  } else if (selectedRole.value === "faculty") {
    form.email = "faculty@chenla.edu.kh";
    form.password = "password123";
  } else {
    form.email = "sokha.phan@chenla.edu.kh";
    form.password = "password123";
  }
  infoMessage.value = "Demo credentials filled.";
};

const handleSsoNotice = (provider: string) => {
  errorMessage.value = "";
  infoMessage.value = `${provider} is not configured yet. Please sign in with your email and password.`;
};

const handleLogin = async () => {
  loading.value = true;
  errorMessage.value = "";
  infoMessage.value = "";
  fieldErrors.value = {};

  try {
    const { data } = await api.post("/login", {
      email: form.email.trim(),
      password: form.password,
      remember: form.remember,
    });

    const storage = form.remember ? localStorage : sessionStorage;
    storage.setItem("clu_token", data.token);
    storage.setItem("clu_user", JSON.stringify(data.user));

    router.push(
      data.user?.user_role === "admin" ? "/admin/dashboard" : "/student/courses"
    );
  } catch (err: any) {
    if (err.response?.status === 422) {
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || "Invalid login credentials.";
    } else if (err.response) {
      errorMessage.value =
        err.response.data?.message || `Server error (${err.response.status}).`;
    } else {
      errorMessage.value = "Unable to connect to server. Please try again.";
    }
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <AuthLayout
    v-model:selected-track="selectedTrack"
    @demo-fill="handleDemoFill"
    v-slot="{ lang }"
  >
    <div class="auth-card">
      <!-- Segmented Switcher -->
      <div class="auth-tabs" role="tablist">
        <button type="button" class="auth-tab active" role="tab" aria-selected="true">
          {{ lang === "EN" ? "Sign In" : "ចូលប្រព័ន្ធ" }}
        </button>
        <router-link to="/register" class="auth-tab" role="tab" aria-selected="false">
          {{ lang === "EN" ? "Create Account" : "បង្កើតគណនី" }}
        </router-link>
      </div>

      <h2 class="card-title">
        {{ lang === "EN" ? "Welcome back to Chenla" : "សូមស្វាគមន៍មកកាន់ ចេនឡា" }}
      </h2>
      <p class="card-subtitle">
        {{
          lang === "EN"
            ? "Sign in with your university ID, institutional email, or passkey."
            : "ចូលប្រព័ន្ធដោយប្រើអ៊ីមែលសាកលវិទ្យាល័យ ឬលេខសម្គាល់របស់អ្នក។"
        }}
      </p>

      <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
      <div v-if="infoMessage" class="alert alert-info">{{ infoMessage }}</div>

      <form class="auth-form" autocomplete="off" @submit.prevent="handleLogin">
        <!-- Portal Role -->
        <div class="form-group">
          <span class="micro-label">
            {{ lang === "EN" ? "PORTAL ROLE" : "តួនាទីក្នុងប្រព័ន្ធ" }}
          </span>
          <div class="role-grid">
            <button
              v-for="r in roles"
              :key="r.key"
              type="button"
              class="role-btn"
              :class="{ active: selectedRole === r.key }"
              @click="selectedRole = r.key"
            >
              {{ lang === "EN" ? r.en : r.km }}
            </button>
          </div>
        </div>

        <!-- Email / University ID -->
        <div class="form-group">
          <label for="email">
            {{ lang === "EN" ? "University ID or Email Address" : "អ៊ីមែល ឬ លេខសម្គាល់និស្សិត" }}
          </label>
          <div class="input-wrap">
            <span class="input-icon" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7" />
                <path
                  d="M4.5 20C5.8 16.8 8.6 15 12 15C15.4 15 18.2 16.8 19.5 20"
                  stroke="currentColor"
                  stroke-width="1.7"
                  stroke-linecap="round"
                />
              </svg>
            </span>
            <input
              id="email"
              v-model="form.email"
              type="email"
              autocomplete="username"
              placeholder="CU-2026-8841 or sokha.phan@chenla.edu.kh"
              required
            />
          </div>
          <span v-if="fieldErrors.email" class="field-error">
            {{ fieldErrors.email[0] }}
          </span>
        </div>

        <!-- Password -->
        <div class="form-group">
          <div class="label-row">
            <label for="password">{{ lang === "EN" ? "Password" : "ពាក្យសម្ងាត់" }}</label>
            <a href="#" class="forgot-link" @click.prevent="handleSsoNotice('Password reset')">
              {{ lang === "EN" ? "Forgot password?" : "ភ្លេចពាក្យសម្ងាត់?" }}
            </a>
          </div>
          <div class="input-wrap">
            <span class="input-icon" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <rect
                  x="5"
                  y="11"
                  width="14"
                  height="9"
                  rx="2"
                  stroke="currentColor"
                  stroke-width="1.7"
                />
                <path
                  d="M8 11V8C8 5.8 9.8 4 12 4C14.2 4 16 5.8 16 8V11"
                  stroke="currentColor"
                  stroke-width="1.7"
                />
              </svg>
            </span>
            <input
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="new-password"
              placeholder="••••••••••••"
              required
            />
            <button
              type="button"
              class="eye-btn"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
              @click="showPassword = !showPassword"
            >
              <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 24 24" fill="none">
                <path
                  d="M2 12C4.2 7.8 7.8 5.5 12 5.5C16.2 5.5 19.8 7.8 22 12C19.8 16.2 16.2 18.5 12 18.5C7.8 18.5 4.2 16.2 2 12Z"
                  stroke="currentColor"
                  stroke-width="1.7"
                />
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7" />
              </svg>
              <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none">
                <path
                  d="M3 3L21 21M10.6 10.6A2 2 0 0 0 13.4 13.4M9.9 5.8A10.7 10.7 0 0 1 12 5.5C16.2 5.5 19.8 7.8 22 12C21.2 13.5 20.2 14.8 18.9 15.8M6.2 8.2C4.5 9.3 3.1 10.5 2 12C4.2 16.2 7.8 18.5 12 18.5C13.5 18.5 14.9 18.2 16.2 17.6"
                  stroke="currentColor"
                  stroke-width="1.7"
                  stroke-linecap="round"
                />
              </svg>
            </button>
          </div>
          <span v-if="fieldErrors.password" class="field-error">
            {{ fieldErrors.password[0] }}
          </span>
        </div>

        <!-- Options Row -->
        <div class="options-row">
          <label class="checkbox-row">
            <input v-model="form.remember" type="checkbox" />
            <span>
              {{ lang === "EN" ? "Remember this device for 30 days" : "ចងចាំឧបករណ៍នេះ 30 ថ្ងៃ" }}
            </span>
          </label>
          <label class="checkbox-row">
            <input v-model="requireOtp" type="checkbox" />
            <span>{{ lang === "EN" ? "Require 2FA / Email OTP" : "ប្រើ OTP តាមអ៊ីមែល" }}</span>
          </label>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-primary" :disabled="loading">
          <span>
            {{
              loading
                ? lang === "EN"
                  ? "Signing in..."
                  : "កំពុងចូលប្រព័ន្ធ..."
                : lang === "EN"
                  ? "Sign In to Portal"
                  : "ចូលទៅកាន់ប្រព័ន្ធ"
            }}
          </span>
          <span aria-hidden="true">→</span>
        </button>
      </form>

      <!-- Divider -->
      <div class="divider">
        <span>{{ lang === "EN" ? "OR CONTINUE WITH" : "ឬ បន្តជាមួយ" }}</span>
      </div>

      <!-- Social / Passkey Buttons -->
      <div class="sso-grid">
        <button
          type="button"
          class="sso-btn"
          @click="handleSsoNotice('Campus SSO / Google')"
        >
          <span class="google-g">G</span>
          <span>Campus SSO / Google</span>
        </button>
        <button
          type="button"
          class="sso-btn"
          @click="handleSsoNotice('Passkey / Biometric')"
        >
          <span class="passkey-ic">🔐</span>
          <span>Passkey / Biometric</span>
        </button>
      </div>
    </div>
  </AuthLayout>
</template>

<style scoped>
.auth-card {
  width: 100%;
  max-width: 470px;
  background: #ffffff;
  border-radius: 20px;
  padding: 1.75rem 2rem 2rem;
  box-shadow: 0 14px 36px rgba(42, 24, 18, 0.06);
  border: 1px solid #ece6dc;
}

.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: #f4f0e8;
  border-radius: 12px;
  padding: 4px;
  margin-bottom: 1.5rem;
}

.auth-tab {
  height: 38px;
  border: none;
  border-radius: 9px;
  background: transparent;
  color: #6b635b;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.16s ease;
}

.auth-tab.active {
  background: #ffffff;
  color: #5a1518;
  box-shadow: 0 2px 6px rgba(34, 24, 20, 0.07);
}

.card-title {
  font-size: 1.45rem;
  font-weight: 800;
  color: #1f1a17;
  letter-spacing: -0.02em;
  margin: 0 0 0.3rem;
}

.card-subtitle {
  font-size: 0.82rem;
  color: #78716c;
  margin: 0 0 1.25rem;
}

.alert {
  padding: 0.65rem 0.85rem;
  border-radius: 10px;
  font-size: 0.8rem;
  margin-bottom: 1rem;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.alert-info {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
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

.micro-label {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #78716c;
  text-transform: uppercase;
}

.role-grid {
  display: grid;
  grid-template-columns: 1.3fr 1fr 1fr;
  gap: 0.5rem;
}

.role-btn {
  height: 36px;
  border-radius: 10px;
  border: 1px solid #e5dfd5;
  background: #faf8f5;
  color: #57534e;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.role-btn:hover {
  border-color: #c7b8ab;
}

.role-btn.active {
  background: #fdf6f5;
  border-color: #7b1e22;
  color: #7b1e22;
}

.label-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.form-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #292524;
}

.forgot-link {
  font-size: 0.76rem;
  font-weight: 600;
  color: #7b1e22;
  text-decoration: none;
}

.forgot-link:hover {
  text-decoration: underline;
}

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 0.85rem;
  color: #a8a29e;
  display: inline-flex;
  pointer-events: none;
}

.input-wrap input {
  width: 100%;
  height: 44px;
  padding: 0 2.5rem 0 2.45rem;
  border: 1px solid #e2dbd0;
  border-radius: 10px;
  background: #f9f7f4;
  font-size: 0.86rem;
  color: #1f1a17;
  outline: none;
  transition: border-color 0.16s, background-color 0.16s;
}

.input-wrap input:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.eye-btn {
  position: absolute;
  right: 0.75rem;
  background: transparent;
  border: none;
  color: #8c837a;
  cursor: pointer;
  display: inline-flex;
  padding: 4px;
}

.eye-btn:hover {
  color: #292524;
}

.field-error {
  font-size: 0.74rem;
  color: #b91c1c;
}

.options-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.checkbox-row {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.76rem;
  color: #57534e;
  cursor: pointer;
}

.checkbox-row input[type="checkbox"] {
  accent-color: #2563eb;
  width: 15px;
  height: 15px;
}

.btn-primary {
  margin-top: 0.2rem;
  height: 46px;
  background: linear-gradient(90deg, #6e181b 0%, #831f23 100%);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  box-shadow: 0 6px 16px rgba(110, 24, 27, 0.22);
  transition: transform 0.12s, filter 0.15s;
}

.btn-primary:hover:not(:disabled) {
  filter: brightness(1.07);
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.divider {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin: 1.25rem 0 0.95rem;
  font-size: 0.68rem;
  font-weight: 600;
  letter-spacing: 0.08em;
  color: #a8a29e;
}

.divider::before,
.divider::after {
  content: "";
  flex: 1;
  height: 1px;
  background: #ece6dc;
}

.sso-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.65rem;
}

.sso-btn {
  height: 40px;
  border-radius: 10px;
  border: 1px solid #e5dfd5;
  background: #ffffff;
  color: #292524;
  font-size: 0.78rem;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  cursor: pointer;
  transition: background-color 0.15s, border-color 0.15s;
}

.sso-btn:hover {
  background: #faf8f5;
  border-color: #d4cbc0;
}

.google-g {
  font-weight: 800;
  color: #ea4335;
}

@media (max-width: 520px) {
  .auth-card {
    padding: 1.5rem 1.25rem;
  }
  .role-grid,
  .sso-grid {
    grid-template-columns: 1fr;
  }
}
</style>
