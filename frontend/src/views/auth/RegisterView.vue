<script setup>
import { reactive, ref } from "vue";
import { useRouter } from "vue-router";
import AuthLayout from '../../layouts/AuthLayout.vue';
import api from '../../services/api';

const router = useRouter();

const departments = [
  "Computer Science",
  "Information Technology",
  "Business Administration",
  "Accounting & Finance",
  "English Literature",
  "Law & Public Administration",
];

const form = reactive({
  full_name: "",
  dob: "",
  email: "",
  phone: "",
  program: "",
  password: "",
  password_confirmation: "",
  terms: false,
});

const loading = ref(false);
const errorMessage = ref("");
const fieldErrors = ref({});
const handleRegister = async () => {
  loading.value = true;
  errorMessage.value = "";
  fieldErrors.value = {};

  try {
    const { data } = await api.post("/register", form);
    localStorage.setItem("clu_token", data.token);
    localStorage.setItem("clu_user", JSON.stringify(data.user));
    if (data.admission) {
      localStorage.setItem("clu_admission", JSON.stringify(data.admission));
    }

    router.push("/courses");
  } catch (err) {
    if (err.response?.status === 422) {
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || "Please check the highlighted fields.";
    } else if (err.response) {
      errorMessage.value =
        err.response.data?.message || `Server error (${err.response.status}).`;
    } else {
      errorMessage.value =
        "Unable to create account. Please verify your connection.";
    }
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <AuthLayout
    title="Create your applicant account"
    subtitle="It takes about five minutes. You can finish your application later."
    :bullets="[
      'Step 1: Create your account',
      'Step 2: Choose your department',
      'Step 3: Upload your documents',
    ]"
  >
    <div class="register-card">
      <h2 class="card-title">Register</h2>
      <p class="card-subtitle">Tell us a little about yourself.</p>

      <div v-if="errorMessage" class="alert-error">{{ errorMessage }}</div>

      <form @submit.prevent="handleRegister" class="register-form">
        <div class="grid-2">
          <div class="form-group">
            <label for="full_name">Full name</label>
            <input
              id="full_name"
              v-model="form.full_name"
              type="text"
              placeholder="Sok Dara"
              required
            />
            <span v-if="fieldErrors.full_name" class="field-error">{{
              fieldErrors.full_name[0]
            }}</span>
          </div>

          <div class="form-group">
            <label for="dob">Date of birth</label>
            <input id="dob" v-model="form.dob" type="date" required />
            <span v-if="fieldErrors.dob" class="field-error">{{
              fieldErrors.dob[0]
            }}</span>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label for="reg_email">Email</label>
            <input
              id="reg_email"
              v-model="form.email"
              type="email"
              placeholder="name@email.com"
              required
            />
            <span v-if="fieldErrors.email" class="field-error">{{
              fieldErrors.email[0]
            }}</span>
          </div>

          <div class="form-group">
            <label for="phone">Phone</label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              placeholder="+855 12 345 678"
              required
            />
            <span v-if="fieldErrors.phone" class="field-error">{{
              fieldErrors.phone[0]
            }}</span>
          </div>
        </div>

        <div class="form-group">
          <label for="program">Program</label>
          <select id="program" v-model="form.program" required>
            <option value="" disabled>Choose a department</option>
            <option v-for="dept in departments" :key="dept" :value="dept">
              {{ dept }}
            </option>
          </select>
          <span v-if="fieldErrors.program" class="field-error">{{
            fieldErrors.program[0]
          }}</span>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label for="reg_password">Password</label>
            <input
              id="reg_password"
              v-model="form.password"
              type="password"
              placeholder="Min. 8 characters"
              required
            />
            <span v-if="fieldErrors.password" class="field-error">{{
              fieldErrors.password[0]
            }}</span>
          </div>

          <div class="form-group">
            <label for="password_confirmation">Confirm password</label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              placeholder="Re-enter password"
              required
            />
          </div>
        </div>

        <label class="checkbox-row">
          <input v-model="form.terms" type="checkbox" required />
          <span>I agree to the admission terms and privacy policy</span>
        </label>
        <span v-if="fieldErrors.terms" class="field-error">{{
          fieldErrors.terms[0]
        }}</span>

        <button type="submit" class="btn-primary" :disabled="loading">
          {{ loading ? "Creating account..." : "Create account" }}
        </button>
      </form>

      <p class="switch-text">
        Already registered?
        <router-link to="/login" class="rust-link">Sign in</router-link>
      </p>
    </div>
  </AuthLayout>
</template>

<style scoped>
.register-card {
  width: 100%;
  max-width: 500px;
  background: #ffffff;
  border-radius: 16px;
  padding: 2rem 2rem;
  box-shadow: 0 8px 24px rgba(34, 24, 20, 0.06);
  border: 1px solid #ebe6dc;
}

.card-title {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 1.55rem;
  color: #1f1a17;
  margin: 0 0 0.25rem 0;
}

.card-subtitle {
  font-size: 0.84rem;
  color: #6b635b;
  margin: 0 0 1.25rem 0;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.65rem 0.85rem;
  border-radius: 8px;
  font-size: 0.82rem;
  margin-bottom: 1rem;
}

.register-form {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.85rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.form-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #2d2622;
}

.form-group input,
.form-group select {
  height: 40px;
  padding: 0 0.8rem;
  border: 1px solid #dcd5c9;
  border-radius: 8px;
  background-color: #faf8f5;
  font-size: 0.86rem;
  color: #1f1a17;
  outline: none;
  transition:
    border-color 0.2s,
    background-color 0.2s;
}

.form-group input:focus,
.form-group select:focus {
  border-color: #93331a;
  background-color: #ffffff;
}

.field-error {
  font-size: 0.74rem;
  color: #b91c1c;
}

.checkbox-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
  color: #4b443e;
  cursor: pointer;
}

.checkbox-row input[type="checkbox"] {
  accent-color: #93331a;
  width: 15px;
  height: 15px;
}

.btn-primary {
  margin-top: 0.25rem;
  height: 44px;
  background-color: #93331a;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-size: 0.92rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s;
}

.btn-primary:hover:not(:disabled) {
  background-color: #782714;
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.switch-text {
  margin: 1.1rem 0 0 0;
  text-align: center;
  font-size: 0.82rem;
  color: #6b635b;
}

.rust-link {
  color: #93331a;
  font-weight: 600;
  text-decoration: underline;
}

@media (max-width: 560px) {
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>
