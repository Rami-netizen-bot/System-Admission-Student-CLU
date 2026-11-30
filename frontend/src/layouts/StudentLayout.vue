<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';

const router = useRouter();
const lang = ref<'EN' | 'KM'>('EN');

const user = computed(() =>
  JSON.parse(
    localStorage.getItem('clu_user') ||
      sessionStorage.getItem('clu_user') ||
      '{}'
  )
);

const tabs = [
  { to: '/courses', label: 'Courses' },
  { to: '/enrollments', label: 'My enrollments' },
  { to: '/schedule', label: 'My schedule' },
  { to: '/apply', label: 'Application' },
  { to: '/dashboard', label: 'Admission status' },
  { to: '/fees', label: 'Fees' },
  { to: '/notifications', label: 'Messages' },
  { to: '/profile', label: 'Profile' },
];

const signOut = async () => {
  try {
    await api.post('/logout');
  } finally {
    localStorage.clear();
    sessionStorage.clear();
    router.push('/login');
  }
};
</script>

<template>
  <div class="student-shell">
    <header class="student-header">
      <div class="header-inner">
        <div class="top-row">
          <div class="brand">
            <div class="logo-circle">CLU</div>
            <span class="uni-title">
              {{ lang === 'EN' ? 'Chenla University' : 'សាកលវិទ្យាល័យ ចេនឡា' }}
            </span>
          </div>

          <div class="top-actions">
            <router-link to="/notifications" class="bell-btn" title="Notifications">
              🔔 <span class="badge">2</span>
            </router-link>
            <button class="outline-btn" @click="lang = lang === 'EN' ? 'KM' : 'EN'">
              EN / ខ្មែរ
            </button>
            <span class="user-name">{{ user.user_name || 'Sok Dara' }}</span>
            <button class="outline-btn" @click="signOut">Sign out</button>
          </div>
        </div>

        <nav class="tab-bar">
          <router-link
            v-for="tab in tabs"
            :key="tab.to"
            :to="tab.to"
            active-class="active-tab"
          >
            {{ tab.label }}
          </router-link>
        </nav>
      </div>
    </header>

    <div class="gold-line"></div>

    <main class="page-wrap">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.student-shell {
  min-height: 100vh;
  background: #f5f2ec;
  font-family: 'Kantumruy Pro', 'Inter', system-ui, sans-serif;
}
.student-header {
  background: linear-gradient(90deg, #6d150c 0%, #8c2316 55%, #6d150c 100%);
  color: #fff;
}
.header-inner {
  max-width: 1120px;
  margin: 0 auto;
  padding: 0 24px;
}
.top-row {
  height: 76px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}
.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}
.logo-circle {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: #f5f2ec;
  color: #782714;
  border: 2px solid #d9a826;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 12px;
}
.uni-title {
  font-weight: 700;
  font-size: 18px;
}
.top-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}
.bell-btn {
  position: relative;
  color: #fff;
  text-decoration: none;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-radius: 8px;
  padding: 7px 11px;
  font-size: 14px;
}
.badge {
  position: absolute;
  top: -6px;
  right: -6px;
  background: #d9a826;
  color: #2b140c;
  font-size: 11px;
  font-weight: 700;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}
.outline-btn {
  border: 1px solid rgba(255, 255, 255, 0.4);
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  border-radius: 8px;
  padding: 8px 14px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.user-name {
  font-size: 14px;
  font-weight: 500;
}
.tab-bar {
  display: flex;
  gap: 8px;
  overflow-x: auto;
}
.tab-bar a {
  color: rgba(255, 255, 255, 0.88);
  text-decoration: none;
  padding: 10px 16px;
  font-size: 14px;
  font-weight: 600;
  border-radius: 8px 8px 0 0;
  white-space: nowrap;
}
.tab-bar a.active-tab {
  background: #ffffff;
  color: #8c2316;
}
.gold-line {
  height: 4px;
  background: #d9a826;
}
.page-wrap {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 24px 60px;
}
</style>