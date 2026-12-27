<script setup lang="ts">
type IconKey =
  | "dashboard"
  | "overview"
  | "applications"
  | "departments"
  | "programs"
  | "courses"
  | "semesters"
  | "requests"
  | "schedules"
  | "users"
  | "reports"
  | "settings";

interface NavItem {
  to: string;
  titleKey: string;
  icon: IconKey;
}

interface NavGroup {
  labelKey: string;
  items: NavItem[];
}

const menuGroups: NavGroup[] = [
  {
    labelKey: "adminNav.groups.main",
    items: [
      {
        to: "/admin/dashboard",
        titleKey: "adminNav.items.dashboard",
        icon: "dashboard",
      },
      {
        to: "/admin/overview",
        titleKey: "adminNav.items.overview",
        icon: "overview",
      },
      {
        to: "/admin/applications",
        titleKey: "adminNav.items.applications",
        icon: "applications",
      },
    ],
  },
  {
    labelKey: "adminNav.groups.academic",
    items: [
      {
        to: "/admin/departments",
        titleKey: "adminNav.items.departments",
        icon: "departments",
      },
      {
        to: "/admin/programs",
        titleKey: "adminNav.items.programs",
        icon: "programs",
      },
      {
        to: "/admin/courses",
        titleKey: "adminNav.items.courses",
        icon: "courses",
      },
      {
        to: "/admin/semesters",
        titleKey: "adminNav.items.semesters",
        icon: "semesters",
      },
      {
        to: "/admin/requests",
        titleKey: "adminNav.items.requests",
        icon: "requests",
      },
      {
        to: "/admin/schedules",
        titleKey: "adminNav.items.schedules",
        icon: "schedules",
      },
    ],
  },
  {
    labelKey: "adminNav.groups.system",
    items: [
      { to: "/admin/users", titleKey: "adminNav.items.users", icon: "users" },
      {
        to: "/admin/reports",
        titleKey: "adminNav.items.reports",
        icon: "reports",
      },
      {
        to: "/admin/settings",
        titleKey: "adminNav.items.settings",
        icon: "settings",
      },
    ],
  },
];
</script>

<template>
  <aside class="admin-sidebar">
    <div class="sidebar-badge">
      <span class="badge-icon" aria-hidden="true">
        <svg
          width="16"
          height="16"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
          <path d="m9 12 2 2 4-4" />
        </svg>
      </span>
      <div class="badge-copy">
        <strong>{{ $t("brand.adminPortal") }}</strong>
        <span>{{ $t("brand.university") }}</span>
      </div>
    </div>

    <nav class="sidebar-nav" aria-label="Admin Navigation">
      <div v-for="group in menuGroups" :key="group.labelKey" class="nav-group">
        <div class="group-label">
          {{ $t(group.labelKey) }}
        </div>
        <router-link
          v-for="item in group.items"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          active-class="active"
        >
          <span class="icon-box" aria-hidden="true">
            <svg
              v-if="item.icon === 'dashboard'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <rect x="3" y="3" width="7" height="9" rx="1.5" />
              <rect x="14" y="3" width="7" height="5" rx="1.5" />
              <rect x="14" y="12" width="7" height="9" rx="1.5" />
              <rect x="3" y="16" width="7" height="5" rx="1.5" />
            </svg>
            <svg
              v-else-if="item.icon === 'departments'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M3 21h18" />
              <path d="M5 21V7l8-4v18" />
              <path d="M19 21V11l-6-4" />
              <path d="M9 9v.01" />
              <path d="M9 12v.01" />
              <path d="M9 15v.01" />
              <path d="M9 18v.01" />
            </svg>
            <svg
              v-else-if="item.icon === 'programs'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
              <path d="M6 12v5c3 3 9 3 12 0v-5" />
            </svg>
            <svg
              v-else-if="item.icon === 'overview'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M21.21 15.89A10 10 0 1 1 8 2.83" />
              <path d="M22 12A10 10 0 0 0 12 2v10z" />
            </svg>
            <svg
              v-else-if="item.icon === 'applications'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path
                d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
              />
              <polyline points="14 2 14 8 20 8" />
              <path d="m9 15 2 2 4-4" />
            </svg>
            <svg
              v-else-if="item.icon === 'courses'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
              <path
                d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"
              />
            </svg>
            <svg
              v-else-if="item.icon === 'semesters'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <circle cx="12" cy="12" r="9" />
              <polyline points="12 7 12 12 15 15" />
            </svg>
            <svg
              v-else-if="item.icon === 'requests'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <rect x="8" y="2" width="8" height="4" rx="1" />
              <path
                d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"
              />
              <path d="M9 12h6" />
              <path d="M9 16h6" />
            </svg>
            <svg
              v-else-if="item.icon === 'schedules'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <rect x="3" y="4" width="18" height="18" rx="2" />
              <line x1="16" y1="2" x2="16" y2="6" />
              <line x1="8" y1="2" x2="8" y2="6" />
              <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <svg
              v-else-if="item.icon === 'users'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <svg
              v-else-if="item.icon === 'reports'"
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <line x1="18" y1="20" x2="18" y2="10" />
              <line x1="12" y1="20" x2="12" y2="4" />
              <line x1="6" y1="20" x2="6" y2="14" />
            </svg>
            <svg
              v-else
              width="17"
              height="17"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <circle cx="12" cy="12" r="3" />
              <path
                d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"
              />
            </svg>
          </span>
          <span class="nav-text">{{ $t(item.titleKey) }}</span>
          <span class="active-dot" aria-hidden="true"></span>
        </router-link>
      </div>
    </nav>

    <div class="sidebar-footer">
      <span>{{ $t("brand.academicYear") }}</span>
    </div>
  </aside>
</template>

<style scoped>
.admin-sidebar {
  background: linear-gradient(180deg, #ffffff 0%, #fcfaf8 100%);
  border-right: 1px solid #e7dfd8;
  padding: 18px 14px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sidebar-badge {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  background: linear-gradient(135deg, #fdf6ef 0%, #f9ece4 100%);
  border: 1px solid #edd9cd;
  border-radius: 13px;
}

.badge-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: #963424;
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(150, 52, 36, 0.22);
}

.badge-copy {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.badge-copy strong {
  font-size: 13px;
  font-weight: 800;
  color: #2b1a17;
  line-height: 1.25;
}

.badge-copy span {
  font-size: 11px;
  font-weight: 600;
  color: #8c6d63;
}

.sidebar-nav {
  display: flex;
  flex-direction: column;
  gap: 16px;
  flex: 1;
}

.nav-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.group-label {
  padding: 0 10px 4px;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #a18f87;
  text-transform: uppercase;
}

.nav-link {
  position: relative;
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 9px 11px;
  font-size: 14px;
  font-weight: 600;
  color: #4a3a36;
  text-decoration: none;
  border-radius: 12px;
  transition:
    background-color 0.16s ease,
    color 0.16s ease,
    transform 0.14s ease,
    box-shadow 0.16s ease;
}

.icon-box {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: #f5f0ec;
  color: #7c5c53;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition:
    background-color 0.16s ease,
    color 0.16s ease;
}

.nav-text {
  flex: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.active-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: transparent;
  transition: background-color 0.16s ease;
}

.nav-link:hover {
  background: #f8f2ed;
  color: #2b1a17;
  transform: translateX(2px);
}

.nav-link:hover .icon-box {
  background: #efe3dc;
  color: #963424;
}

.nav-link.active {
  background: linear-gradient(135deg, #963424 0%, #7b1e22 100%);
  color: #ffffff;
  font-weight: 700;
  box-shadow: 0 6px 16px rgba(150, 52, 36, 0.25);
  transform: none;
}

.nav-link.active .icon-box {
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
}

.nav-link.active .active-dot {
  background: #f3c46b;
}

.sidebar-footer {
  margin-top: auto;
  padding: 10px 12px;
  border-top: 1px dashed #e6dbd3;
  font-size: 11.5px;
  font-weight: 600;
  color: #9b8880;
  text-align: center;
}

@media (max-width: 900px) {
  .admin-sidebar {
    flex-direction: row;
    align-items: center;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
    border-right: 0;
    border-bottom: 1px solid #e3d9d4;
    padding: 10px 12px;
    gap: 8px;
  }
  .admin-sidebar::-webkit-scrollbar {
    display: none;
  }
  .sidebar-badge,
  .sidebar-footer,
  .group-label,
  .active-dot {
    display: none;
  }
  .sidebar-nav,
  .nav-group {
    flex-direction: row;
    gap: 6px;
  }
  .nav-link {
    white-space: nowrap;
    padding: 7px 12px;
    font-size: 13px;
    gap: 7px;
  }
  .nav-link:hover {
    transform: none;
  }
  .icon-box {
    width: 26px;
    height: 26px;
    border-radius: 7px;
  }
}
</style>
