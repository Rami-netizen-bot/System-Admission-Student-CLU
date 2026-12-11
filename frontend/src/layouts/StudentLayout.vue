<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import api from '../services/api';
import logoUrl from '../assets/logo_clu.png';
const router = useRouter();
const route = useRoute();

// --- User Session ---
const getStoredUser = () => {
  const raw =
    localStorage.getItem('clu_user') || sessionStorage.getItem('clu_user');
  try {
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
};

const user = ref(getStoredUser());

const displayName = computed(
  () => user.value?.user_name || user.value?.name || 'Student'
);

const userSubtitle = computed(
  () => user.value?.student?.student_no || user.value?.email || 'Student Account'
);

const userInitials = computed(() => {
  const parts = displayName.value.trim().split(/\s+/);
  return parts
    .map((p) => p[0])
    .join('')
    .slice(0, 2)
    .toUpperCase() || 'CU';
});

const roleBadge = computed(() => {
  const role = user.value?.user_role;
  if (role === 'applicant') return 'Applicant Portal';
  if (role === 'instructor') return 'Faculty Portal';
  return 'Student Portal';
});

// --- Navigation Tabs (matching router/index.ts) ---
const navItems = [
  { to: '/student/courses', label: 'Courses', hint: 'Browse & register' },
  { to: '/student/enrollments', label: 'My Enrollments', hint: 'Registered subjects' },
  { to: '/student/schedule', label: 'My Schedule', hint: 'Weekly timetable' },
  { to: '/student/application', label: 'Application', hint: 'Documents & submit' },
  { to: '/student/admission', label: 'Admission Status', hint: 'Track review' },
  { to: '/student/fees', label: 'Fees', hint: 'Tuition & receipts' },
  { to: '/student/messages', label: 'Messages', hint: 'Inbox & alerts' },
  { to: '/student/profile', label: 'Profile', hint: 'Account & password' },
];

// --- UI State ---
const isDark = ref(document.documentElement.classList.contains('dark'));
const showProfileMenu = ref(false);
const showNotifications = ref(false);
const showCommandPalette = ref(false);
const commandQuery = ref('');
const commandInput = ref(null);

const notifications = ref([]);
const unreadCount = computed(
  () => notifications.value.filter((n) => !n.read_at && n.status !== 'read').length
);

const toggleDarkMode = () => {
  isDark.value = !isDark.value;
  document.documentElement.classList.toggle('dark', isDark.value);
};

// --- Command Palette (Cmd/Ctrl + K) ---
const filteredCommands = computed(() => {
  const q = commandQuery.value.trim().toLowerCase();
  if (!q) return navItems;
  return navItems.filter(
    (item) =>
      item.label.toLowerCase().includes(q) ||
      item.hint.toLowerCase().includes(q)
  );
});

const openCommandPalette = () => {
  showCommandPalette.value = true;
  commandQuery.value = '';
  setTimeout(() => {
    commandInput.value?.focus();
  }, 40);
};

const closeCommandPalette = () => {
  showCommandPalette.value = false;
};

const jumpToRoute = (path) => {
  closeCommandPalette();
  showProfileMenu.value = false;
  router.push(path);
};

const handleKeydown = (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    if (showCommandPalette.value) closeCommandPalette();
    else openCommandPalette();
  } else if (e.key === 'Escape') {
    closeCommandPalette();
    showProfileMenu.value = false;
    showNotifications.value = false;
  }
};

// --- Notifications API ---
const fetchNotifications = async () => {
  try {
    const { data } = await api.get('/notifications');
    notifications.value = data.data || data || [];
  } catch {
    notifications.value = [];
  }
};

const markAsRead = async (notif) => {
  if (notif.read_at || notif.status === 'read') return;
  try {
    await api.patch(`/notifications/${notif.id}/read`);
    notif.status = 'read';
    notif.read_at = new Date().toISOString();
  } catch {
    // Ignore silently if offline
  }
};

// --- Sign Out ---
const handleSignOut = async () => {
  showProfileMenu.value = false;
  try {
    await api.post('/logout');
  } catch {
    // Proceed with local cleanup even if token already expired
  } finally {
    localStorage.removeItem('clu_token');
    localStorage.removeItem('clu_user');
    localStorage.removeItem('clu_admission');
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    sessionStorage.removeItem('clu_token');
    sessionStorage.removeItem('clu_user');
    router.push('/login');
  }
};

// Close profile dropdown on outside click
const handleWindowClick = (e) => {
  if (!e.target.closest('.profile-menu-wrap')) {
    showProfileMenu.value = false;
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
  window.addEventListener('click', handleWindowClick);
  fetchNotifications();
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
  window.removeEventListener('click', handleWindowClick);
});
</script>

<template>
  <div class="portal-shell" :class="{ 'is-dark': isDark }">
    <!-- TOP MAROON UNIVERSITY HEADER -->
    <header class="portal-header">
      <div class="header-inner">
        <!-- Upper Bar -->
        <div class="upper-bar">
          <!-- Brand -->
          <div class="brand-box" @click="router.push('/student/courses')">
            <div class="crest-icon">
             <div class="crest-icon">
  <img :src="logoUrl" alt="Chenla University Logo" class="crest-logo" />
</div>
            </div>
            <div class="brand-text">
              <div class="brand-title-row">
                <span class="brand-name">Chenla University</span>
                <span class="role-badge">{{ roleBadge }}</span>
              </div>
              <p class="brand-sub">Academic Year 2026–2027 • Phnom Penh Campus</p>
            </div>
          </div>

          <!-- Command Palette Search Trigger -->
          <button
            type="button"
            class="search-trigger"
            @click="openCommandPalette"
          >
            <span class="search-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
              </svg>
              <span>Search courses, schedule, fees...</span>
            </span>
            <kbd class="kbd-badge">Ctrl K</kbd>
          </button>

          <!-- Right Controls -->
          <div class="header-controls">
            <button
              type="button"
              class="icon-btn mobile-search-btn"
              title="Quick Search"
              @click="openCommandPalette"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
              </svg>
            </button>

            <button
              type="button"
              class="icon-btn"
              title="Toggle Dark Mode"
              @click="toggleDarkMode"
            >
              <span>{{ isDark ? '☀' : '☾' }}</span>
            </button>

            <button
              type="button"
              class="icon-btn notif-btn"
              title="Notifications"
              @click="showNotifications = true"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
              </svg>
              <span v-if="unreadCount > 0" class="notif-badge">
                {{ unreadCount > 9 ? '9+' : unreadCount }}
              </span>
            </button>

            <!-- Profile Pill & Dropdown -->
            <div class="profile-menu-wrap">
              <button
                type="button"
                class="profile-pill"
                @click.stop="showProfileMenu = !showProfileMenu"
              >
                <span class="avatar-circle">{{ userInitials }}</span>
                <span class="profile-meta">
                  <span class="profile-name">{{ displayName }}</span>
                  <span class="profile-sub">{{ userSubtitle }}</span>
                </span>
                <span class="chevron">▾</span>
              </button>

              <div v-if="showProfileMenu" class="profile-dropdown">
                <div class="dropdown-header">
                  <p class="dd-name">{{ displayName }}</p>
                  <p class="dd-sub">{{ userSubtitle }}</p>
                </div>
                <button type="button" class="dd-item" @click="jumpToRoute('/student/profile')">
                  Profile &amp; Settings
                </button>
                <button type="button" class="dd-item" @click="jumpToRoute('/student/admission')">
                  Admission Status
                </button>
                <button type="button" class="dd-item" @click="jumpToRoute('/student/schedule')">
                  My Schedule
                </button>
                <button type="button" class="dd-item dd-logout" @click="handleSignOut">
                  Sign Out
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Horizontal Navigation Tabs -->
        <nav class="nav-tabs" aria-label="Student Portal Navigation">
          <router-link
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="nav-tab"
            :class="{ active: route.path.startsWith(item.to) }"
          >
            {{ item.label }}
          </router-link>
        </nav>
      </div>
    </header>

    <!-- MAIN ROUTER VIEW -->
    <main class="portal-main">
      <div class="main-inner">
        <router-view />
      </div>
    </main>

    <!-- FOOTER -->
    <footer class="portal-footer">
      <div class="footer-inner">
        <span>© 2026 Chenla University — Student &amp; Admissions Portal</span>
        <span>Helpdesk: +855 23 880 900</span>
      </div>
    </footer>

    <!-- COMMAND PALETTE MODAL (Ctrl/Cmd + K) -->
    <div
      v-if="showCommandPalette"
      class="modal-overlay"
      @click.self="closeCommandPalette"
    >
      <div class="cmd-modal">
        <div class="cmd-input-row">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <path d="m21 21-4.3-4.3" />
          </svg>
          <input
            ref="commandInput"
            v-model="commandQuery"
            type="text"
            placeholder="Jump to Courses, Schedule, Application, Fees, Profile..."
          />
          <button type="button" class="esc-btn" @click="closeCommandPalette">ESC</button>
        </div>
        <div class="cmd-list">
          <button
            v-for="item in filteredCommands"
            :key="item.to"
            type="button"
            class="cmd-item"
            @click="jumpToRoute(item.to)"
          >
            <span class="cmd-label">{{ item.label }}</span>
            <span class="cmd-hint">{{ item.hint }}</span>
          </button>
          <p v-if="filteredCommands.length === 0" class="cmd-empty">
            No matching pages found.
          </p>
        </div>
      </div>
    </div>

    <!-- NOTIFICATION SLIDE-OVER DRAWER -->
    <div
      v-if="showNotifications"
      class="drawer-overlay"
      @click.self="showNotifications = false"
    >
      <aside class="notif-drawer">
        <div class="drawer-header">
          <h3>University Notifications</h3>
          <button type="button" class="close-btn" @click="showNotifications = false">
            Close ✕
          </button>
        </div>

        <div class="drawer-body">
          <div v-if="notifications.length === 0" class="notif-empty">
            No notifications yet.
          </div>

          <div
            v-for="n in notifications"
            :key="n.id"
            class="notif-card"
            :class="{ unread: !n.read_at && n.status !== 'read' }"
            @click="markAsRead(n)"
          >
            <p class="notif-title">{{ n.title }}</p>
            <p class="notif-text">{{ n.body_text || n.message }}</p>
          </div>
        </div>

        <div class="drawer-footer">
          <button
            type="button"
            class="view-all-btn"
            @click="showNotifications = false; router.push('/student/messages')"
          >
            View All Messages →
          </button>
        </div>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.portal-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: #f7f4f0;
  color: #292524;
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  transition: background-color 0.2s, color 0.2s;
}

/* TOP MAROON HEADER */
.portal-header {
  background: linear-gradient(90deg, #581515 0%, #6b1d1d 50%, #7a2021 100%);
  color: #ffffff;
  position: sticky;
  top: 0;
  z-index: 40;
  border-bottom: 3px solid #d4a024;
  box-shadow: 0 4px 16px rgba(61, 14, 14, 0.22);
}

.header-inner {
  max-width: 1240px;
  margin: 0 auto;
  padding: 0 1.5rem;
}

.upper-bar {
  height: 68px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

/* BRAND */
.brand-box {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
}

.crest-icon {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.95);
  border: 2px solid rgba(229, 184, 75, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 2px;
  flex-shrink: 0;
}

.crest-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.brand-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.brand-name {
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
  font-size: 1.08rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.role-badge {
  font-size: 0.62rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-weight: 700;
  padding: 0.16rem 0.5rem;
  border-radius: 9999px;
  background: rgba(229, 184, 75, 0.2);
  color: #fde68a;
  border: 1px solid rgba(229, 184, 75, 0.35);
}

.brand-sub {
  font-size: 0.7rem;
  color: rgba(254, 205, 211, 0.8);
  margin: 0.15rem 0 0;
}

/* COMMAND PALETTE TRIGGER */
.search-trigger {
  width: 300px;
  padding: 0.5rem 0.85rem;
  border-radius: 12px;
  background: rgba(61, 14, 14, 0.45);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: rgba(255, 228, 230, 0.85);
  font-size: 0.8rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
  transition: background-color 0.2s;
}

.search-trigger:hover {
  background: rgba(61, 14, 14, 0.7);
}

.search-left {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.search-left svg {
  width: 15px;
  height: 15px;
  color: #e5b84b;
}

.kbd-badge {
  font-family: monospace;
  font-size: 0.68rem;
  padding: 0.12rem 0.45rem;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #ffe4e6;
}

/* RIGHT CONTROLS */
.header-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.icon-btn {
  width: 36px;
  height: 36px;
  border-radius: 11px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  position: relative;
  transition: background-color 0.15s;
}

.icon-btn:hover {
  background: rgba(255, 255, 255, 0.2);
}

.icon-btn svg {
  width: 17px;
  height: 17px;
}

.mobile-search-btn {
  display: none;
}

.notif-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 17px;
  height: 17px;
  padding: 0 4px;
  border-radius: 9999px;
  background: #e5b84b;
  color: #3d0e0e;
  font-size: 0.64rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* PROFILE PILL & DROPDOWN */
.profile-menu-wrap {
  position: relative;
}

.profile-pill {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.25rem 0.7rem 0.25rem 0.3rem;
  border-radius: 9999px;
  background: rgba(61, 14, 14, 0.5);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: #ffffff;
  cursor: pointer;
  transition: background-color 0.15s;
}

.profile-pill:hover {
  background: rgba(61, 14, 14, 0.75);
}

.avatar-circle {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: linear-gradient(135deg, #e5b84b, #fda4af);
  color: #3d0e0e;
  font-size: 0.72rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.profile-meta {
  display: flex;
  flex-direction: column;
  text-align: left;
  line-height: 1.15;
}

.profile-name {
  font-size: 0.76rem;
  font-weight: 700;
}

.profile-sub {
  font-size: 0.64rem;
  color: rgba(254, 205, 211, 0.8);
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.chevron {
  font-size: 0.72rem;
  color: #fecdd3;
}

.profile-dropdown {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  width: 225px;
  background: #ffffff;
  color: #292524;
  border-radius: 16px;
  border: 1px solid #ede7df;
  box-shadow: 0 16px 36px rgba(0, 0, 0, 0.15);
  padding: 0.5rem;
  z-index: 50;
}

.dropdown-header {
  padding: 0.5rem 0.75rem 0.65rem;
  border-bottom: 1px solid #ede7df;
  margin-bottom: 0.35rem;
}

.dd-name {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 700;
}

.dd-sub {
  margin: 0.15rem 0 0;
  font-size: 0.7rem;
  color: #78716c;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dd-item {
  width: 100%;
  text-align: left;
  padding: 0.55rem 0.75rem;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: #44403c;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.dd-item:hover {
  background: #f7f4f0;
  color: #6b1d1d;
}

.dd-logout {
  margin-top: 0.3rem;
  padding-top: 0.65rem;
  border-top: 1px solid #ede7df;
  border-radius: 0 0 10px 10px;
  color: #dc2626;
}

.dd-logout:hover {
  background: #fef2f2;
  color: #b91c1c;
}

/* HORIZONTAL NAV TABS */
.nav-tabs {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  overflow-x: auto;
  padding: 0.5rem 0 0.65rem;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  scrollbar-width: none;
}

.nav-tabs::-webkit-scrollbar {
  display: none;
}

.nav-tab {
  padding: 0.48rem 0.95rem;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 600;
  white-space: nowrap;
  text-decoration: none;
  color: rgba(255, 228, 230, 0.9);
  transition: background-color 0.15s, color 0.15s;
}

.nav-tab:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

.nav-tab.active {
  background: #f7f4f0;
  color: #581515;
  font-weight: 700;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
}

/* MAIN AREA */
.portal-main {
  flex: 1;
  padding: 1.75rem 1.5rem;
}

.main-inner {
  max-width: 1240px;
  margin: 0 auto;
}

/* FOOTER */
.portal-footer {
  border-top: 1px solid #ede7df;
  background: #faf8f5;
  padding: 1rem 1.5rem;
}

.footer-inner {
  max-width: 1240px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  font-size: 0.74rem;
  color: #78716c;
}

/* COMMAND PALETTE MODAL */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: rgba(12, 10, 9, 0.58);
  backdrop-filter: blur(3px);
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 5rem 1rem 1rem;
}

.cmd-modal {
  width: 100%;
  max-width: 520px;
  background: #ffffff;
  border-radius: 18px;
  border: 1px solid #dfd6ca;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.cmd-input-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #ede7df;
}

.cmd-input-row svg {
  width: 18px;
  height: 18px;
  color: #7a2021;
  flex-shrink: 0;
}

.cmd-input-row input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 0.9rem;
  color: #1c1917;
  outline: none;
}

.esc-btn {
  border: none;
  border-radius: 6px;
  background: #f7f4f0;
  color: #78716c;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.25rem 0.5rem;
  cursor: pointer;
}

.cmd-list {
  max-height: 300px;
  overflow-y: auto;
  padding: 0.5rem;
}

.cmd-item {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.68rem 0.9rem;
  border: none;
  border-radius: 12px;
  background: transparent;
  cursor: pointer;
  text-align: left;
}

.cmd-item:hover {
  background: #fdf6f6;
}

.cmd-label {
  font-size: 0.84rem;
  font-weight: 600;
  color: #1c1917;
}

.cmd-hint {
  font-size: 0.72rem;
  color: #78716c;
}

.cmd-empty {
  text-align: center;
  font-size: 0.8rem;
  color: #78716c;
  padding: 1.25rem;
}

/* NOTIFICATION DRAWER */
.drawer-overlay {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: rgba(12, 10, 9, 0.5);
  backdrop-filter: blur(2px);
  display: flex;
  justify-content: flex-end;
}

.notif-drawer {
  width: 100%;
  max-width: 360px;
  height: 100%;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  box-shadow: -8px 0 30px rgba(0, 0, 0, 0.2);
}

.drawer-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.15rem 1.25rem;
  border-bottom: 1px solid #ede7df;
}

.drawer-header h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
  color: #1c1917;
}

.close-btn {
  background: transparent;
  border: none;
  font-size: 0.78rem;
  font-weight: 600;
  color: #78716c;
  cursor: pointer;
}

.drawer-body {
  flex: 1;
  overflow-y: auto;
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.notif-empty {
  text-align: center;
  font-size: 0.84rem;
  color: #78716c;
  padding: 2rem 0;
}

.notif-card {
  padding: 0.85rem 1rem;
  border-radius: 12px;
  background: #faf8f5;
  border: 1px solid #ede7df;
  cursor: pointer;
}

.notif-card.unread {
  background: #fdf6f6;
  border-color: #f9ebeb;
  border-left: 3px solid #7a2021;
}

.notif-title {
  margin: 0;
  font-size: 0.82rem;
  font-weight: 700;
  color: #6b1d1d;
}

.notif-text {
  margin: 0.25rem 0 0;
  font-size: 0.76rem;
  color: #57534e;
  line-height: 1.45;
}

.drawer-footer {
  padding: 1rem 1.25rem;
  border-top: 1px solid #ede7df;
}

.view-all-btn {
  width: 100%;
  padding: 0.7rem;
  border-radius: 10px;
  border: none;
  background: #6b1d1d;
  color: #ffffff;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}

/* DARK MODE */
.portal-shell.is-dark {
  background-color: #0c0a09;
  color: #f5f5f4;
}

.portal-shell.is-dark .portal-footer {
  background: #1c1917;
  border-color: #292524;
}

.portal-shell.is-dark .profile-dropdown,
.portal-shell.is-dark .cmd-modal,
.portal-shell.is-dark .notif-drawer {
  background: #1c1917;
  border-color: #292524;
  color: #f5f5f4;
}

.portal-shell.is-dark .dropdown-header,
.portal-shell.is-dark .cmd-input-row,
.portal-shell.is-dark .drawer-header,
.portal-shell.is-dark .drawer-footer {
  border-color: #292524;
}

.portal-shell.is-dark .dd-item,
.portal-shell.is-dark .cmd-label,
.portal-shell.is-dark .cmd-input-row input,
.portal-shell.is-dark .drawer-header h3 {
  color: #f5f5f4;
}

.portal-shell.is-dark .dd-item:hover,
.portal-shell.is-dark .cmd-item:hover {
  background: #292524;
}

.portal-shell.is-dark .notif-card {
  background: #292524;
  border-color: #44403c;
}

.portal-shell.is-dark .notif-title {
  color: #e5b84b;
}

.portal-shell.is-dark .notif-text {
  color: #d6d3d1;
}

/* RESPONSIVE */
@media (max-width: 900px) {
  .search-trigger {
    display: none;
  }
  .mobile-search-btn {
    display: flex;
  }
  .role-badge,
  .brand-sub {
    display: none;
  }
}

@media (max-width: 600px) {
  .header-inner {
    padding: 0 1rem;
  }
  .profile-meta {
    display: none;
  }
  .portal-main {
    padding: 1.25rem 1rem;
  }
}
</style>