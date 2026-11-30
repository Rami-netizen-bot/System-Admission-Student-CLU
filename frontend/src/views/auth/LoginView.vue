<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AuthLayout from '../../layouts/AuthLayout.vue';
import api from '../../services/api';

const router = useRouter();

const form = reactive({
  email: '',
  password: '',
  remember: false,
});

const loading = ref(false);
const errorMessage = ref('');
const fieldErrors = ref({});

const handleLogin = async () => {
  loading.value = true;
  errorMessage.value = '';
  fieldErrors.value = {};

  try {
   const { data } = await api.post('/login', form);
    const storage = form.remember ? localStorage : sessionStorage;
    storage.setItem('clu_token', data.token);
    storage.setItem('clu_user', JSON.stringify(data.user));

    router.push(
      data.user?.user_role === 'admin' ? '/admin/applications' : '/courses'
    );
  } catch (err) {
    if (err.response?.status === 422) {
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || 'Invalid login credentials.';
    } else {
      errorMessage.value = 'Unable to connect to server. Please try again.';
    }
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <AuthLayout
    title="Begin your journey at Chenla University"
    subtitle="Apply, track your admission and register for classes in one place."
    :bullets="[
      'Apply online in minutes',
      'Follow your application status',
      'Enroll in courses once admitted',
    ]"
  >
    <div class="auth-card">
      <h2 class="card-title">Sign in</h2>
      <p class="card-subtitle">
        Welcome back. Use your student or staff account.
      </p>

      <div v-if="errorMessage" class="alert-error">{{ errorMessage }}</div>

      <form @submit.prevent="handleLogin" class="auth-form">
        <div class="form-group">
          <label for="email">Email</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            placeholder="name@chenla.edu.kh"
            required
          />
          <span v-if="fieldErrors.email" class="field-error">{{
            fieldErrors.email[0]
          }}</span>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            placeholder="Enter your password"
            required
          />
          <span v-if="fieldErrors.password" class="field-error">{{
            fieldErrors.password[0]
          }}</span>
        </div>

        <label class="checkbox-row">
          <input v-model="form.remember" type="checkbox" />
          <span>Keep me signed in</span>
        </label>

        <button type="submit" class="btn-primary" :disabled="loading">
          {{ loading ? 'Signing in...' : 'Sign in' }}
        </button>
      </form>

      <div class="card-footer">
        <a href="#" class="forgot-link" @click.prevent>Forgot password?</a>
        <p class="switch-text">
          New applicant?
          <router-link to="/register" class="rust-link"
            >Create an account</router-link
          >
        </p>
      </div>
    </div>
  </AuthLayout>
</template>

<style scoped>
.auth-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border-radius: 16px;
  padding: 2.25rem 2rem;
  box-shadow: 0 8px 24px rgba(34, 24, 20, 0.06);
  border: 1px solid #ebe6dc;
}

.card-title {
  font-family: Georgia, 'Times New Roman', serif;
  font-size: 1.55rem;
  color: #1f1a17;
  margin: 0 0 0.35rem 0;
}

.card-subtitle {
  font-size: 0.84rem;
  color: #6b635b;
  margin: 0 0 1.5rem 0;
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

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.form-group label {
  font-size: 0.8rem;
  font-weight: 600;
  color: #2d2622;
}

.form-group input {
  height: 42px;
  padding: 0 0.85rem;
  border: 1px solid #dcd5c9;
  border-radius: 8px;
  background-color: #faf8f5;
  font-size: 0.88rem;
  color: #1f1a17;
  outline: none;
  transition: border-color 0.2s, background-color 0.2s;
}

.form-group input:focus {
  border-color: #93331a;
  background-color: #ffffff;
}

.field-error {
  font-size: 0.76rem;
  color: #b91c1c;
}

.checkbox-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.82rem;
  color: #4b443e;
  cursor: pointer;
}

.checkbox-row input[type='checkbox'] {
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

.card-footer {
  margin-top: 1.25rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.forgot-link {
  color: #93331a;
  font-size: 0.82rem;
  font-weight: 600;
  text-decoration: none;
}

.switch-text {
  font-size: 0.82rem;
  color: #6b635b;
  margin: 0;
}

.rust-link {
  color: #93331a;
  font-weight: 600;
  text-decoration: underline;
}
</style>
