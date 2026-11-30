<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';

const router = useRouter();

const user = ref(
  JSON.parse(
    localStorage.getItem('clu_user') ||
      sessionStorage.getItem('clu_user') ||
      '{}'
  )
);

const admission = ref(
  JSON.parse(localStorage.getItem('clu_admission') || 'null')
);

const logout = async () => {
  try {
    await api.post('/logout');
  } finally {
    localStorage.removeItem('clu_token');
    localStorage.removeItem('clu_user');
    localStorage.removeItem('clu_admission');
    sessionStorage.removeItem('clu_token');
    sessionStorage.removeItem('clu_user');
    router.push('/login');
  }
};
</script>

<template>
  <div class="dashboard-wrapper">
    <div class="welcome-card">
      <h1>Welcome, {{ user.user_name }}</h1>
      <p>
        Email: <strong>{{ user.email }}</strong> | Role:
        <strong>{{ user.user_role }}</strong> | Max Credits:
        <strong>{{ user.max_credit }}</strong>
      </p>
      <p v-if="admission">
        Application No: <strong>{{ admission.application_no }}</strong> ({{
          admission.program
        }}
        — Status: <strong>{{ admission.status }}</strong
        >)
      </p>
      <button type="button" class="btn-logout" @click="logout">Sign out</button>
    </div>
  </div>
</template>

<style scoped>
.dashboard-wrapper {
  min-height: 100vh;
  background-color: #f6f3ec;
  padding: 2.5rem;
  font-family: 'Inter', system-ui, sans-serif;
}

.welcome-card {
  max-width: 640px;
  background: #ffffff;
  border-radius: 14px;
  padding: 2rem;
  border: 1px solid #ebe6dc;
  box-shadow: 0 6px 20px rgba(34, 24, 20, 0.05);
}

.welcome-card h1 {
  font-family: Georgia, 'Times New Roman', serif;
  margin: 0 0 0.75rem 0;
  color: #1f1a17;
}

.welcome-card p {
  color: #4b443e;
  font-size: 0.92rem;
  margin: 0 0 0.75rem 0;
}

.btn-logout {
  margin-top: 0.75rem;
  padding: 0.65rem 1.25rem;
  background-color: #93331a;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
}

.btn-logout:hover {
  background-color: #782714;
}
</style>