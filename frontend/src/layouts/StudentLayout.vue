<script setup lang="ts">
import { ref, computed, provide } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';

const router = useRouter();
const lang = ref<'EN' | 'KM'>('EN');
provide('lang', lang);

const user = computed(() =>
  JSON.parse(
    localStorage.getItem('clu_user') ||
      sessionStorage.getItem('clu_user') ||
      '{}'
  )
);

const tabs = [
  { to: '/courses', en: 'Courses', km: 'មុខវិជ្ជា' },
  { to: '/enrollments', en: 'My enrollments', km: 'ការចុះឈ្មោះរបស់ខ្ញុំ' },
  { to: '/schedule', en: 'My schedule', km: 'កាលវិភាគ' },
  { to: '/apply', en: 'Application', km: 'ពាក្យស្នើសុំ' },
  { to: '/dashboard', en: 'Admission status', km: 'ស្ថានភាពពាក្យសុំ' },
  { to: '/fees', en: 'Fees', km: 'ថ្លៃសិក្សា' },
  { to: '/notifications', en: 'Messages', km: 'សារជូនដំណឹង' },
  { to: '/profile', en: 'Profile', km: 'ប្រវត្តិរូប' },
];

const signOut = async () => {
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
  <div class="clu-shell">
    <header class="clu-header">
      <div class="watermark" aria-hidden="true">ចេនឡា</div>

      <div class="header-inner">
        <div class="top-bar">
          <div class="brand">
            <div class="crest">CLU</div>
            <span class="uni-name">
              {{ lang === 'EN' ? 'Chenla University' : 'សាកលវិទ្យាល័យ ចេនឡា' }}
            </span>
          </div>

          <div class="actions">
            <router-link to="/notifications" class="bell-btn" title="Notifications">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
              <span class="badge">3</span>
            </router-link>

            <button
              type="button"
              class="outline-btn"
              @click="lang = lang === 'EN' ? 'KM' : 'EN'"
            >
              EN / ខ្មែរ
            </button>

            <span class="user-name">{{ user.user_name || 'Student' }}</span>

            <button type="button" class="outline-btn" @click="signOut">
              {{ lang === 'EN' ? 'Sign out' : 'ចាកចេញ' }}
            </button>
          </div>
        </div>

        <nav class="nav-tabs">
          <router-link
            v-for="tab in tabs"
            :key="tab.to"
            :to="tab.to"
            active-class="active"
          >
            {{ lang === 'EN' ? tab.en : tab.km }}
          </router-link>
        </nav>
      </div>
    </header>

    <div class="gold-divider"></div>

    <main class="main-wrap">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.clu-shell {
  min-height: 100vh;
  background-color: #f5f2ed;
  font-family: 'Kantumruy Pro', 'Inter', system-ui, sans-serif;
}
.clu-header {
  position: relative;
  background: linear-gradient(90deg, #6d150c 0%, #8f2214 55%, #6d150c 100%);
  color: #ffffff;
  overflow: hidden;
}
.watermark {
  position: absolute;
  left: 52%;
  top: 10px;
  transform: translateX(-50%);
  font-size: 46px;
  font-weight: 800;
  color: rgba(255, 255, 255, 0.08);
  pointer-events: none;
  user-select: none;
}
.header-inner {
  position: relative;
  z-index: 1;
  max-width: 1120px;
  margin: 0 auto;
  padding: 0 24px;
}
.top-bar {
  height: 82px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
}
.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}
.crest {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #f5f2ed;
  color: #7a2414;
  border: 2.5px solid #d9a826;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 13px;
}
.uni-name {
  font-weight: 700;
  font-size: 18px;
}
.actions {
  display: flex;
  align-items: center;
  gap: 12px;
}
.bell-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-radius: 9px;
  color: #ffffff;
  text-decoration: none;
}
.badge {
  position: absolute;
  top: -6px;
  right: -6px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #d9a826;
  color: #2b140c;
  font-size: 11px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}
.outline-btn {
  border: 1px solid rgba(255, 255, 255, 0.38);
  border-radius: 9px;
  background: rgba(255, 255, 255, 0.06);
  color: #ffffff;
  padding: 9px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.outline-btn:hover {
  background: rgba(255, 255, 255, 0.16);
}
.user-name {
  font-size: 14px;
  font-weight: 500;
}
.nav-tabs {
  display: flex;
  gap: 10px;
  overflow-x: auto;
}
.nav-tabs a {
  padding: 12px 16px;
  font-size: 14.5px;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.88);
  text-decoration: none;
  border-radius: 10px 10px 0 0;
  white-space: nowrap;
}
.nav-tabs a.active {
  background: #f5f2ed;
  color: #9e3321;
}
.gold-divider {
  height: 6px;
  background: #d9a826;
}
.main-wrap {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 24px 60px;
}
</style>