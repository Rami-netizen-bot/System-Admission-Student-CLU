<script setup lang="ts">
import { inject, ref, type Ref } from "vue";

const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

const menuItems = [
  { to: "/admin/dashboard", en: "Dashboard", km: "ផ្ទាំងគ្រប់គ្រង" },
  { to: "/admin/overview", en: "Overview", km: "ទិដ្ឋភាពទូទៅ" },
  { to: "/admin/applications", en: "Applications", km: "ពាក្យស្នើសុំ" },
  { to: "/admin/courses", en: "Courses", km: "មុខវិជ្ជា" },
  { to: "/admin/programs", en: "Programs", km: "កម្មវិធីសិក្សា" },
  { to: '/admin/departments', en: 'Departments', km: 'មហាវិទ្យាល័យ / ដេប៉ាតឺម៉ង់' },
  { to: "/admin/semesters", en: "Semesters", km: "ឆមាសសិក្សា" },
  { to: "/admin/requests", en: "Requests", km: "សំណើរដ្ឋបាល" },
  { to: "/admin/schedules", en: "Schedules", km: "កាលវិភាគ" },
  { to: "/admin/reports", en: "Reports", km: "របាយការណ៍" },
  { to: "/admin/settings", en: "Settings", km: "ការកំណត់" },
];
</script>

<template>
  <aside class="admin-sidebar">
    <router-link
      v-for="item in menuItems"
      :key="item.to"
      :to="item.to"
      active-class="active"
    >
      {{ lang === "EN" ? item.en : item.km }}
    </router-link>
  </aside>
</template>

<style scoped>
.admin-sidebar {
  background: #ffffff;
  border-right: 1px solid #e3d9d4;
  padding: 16px 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.admin-sidebar a {
  position: relative;
  display: block;
  padding: 11px 16px;
  font-size: 14.5px;
  font-weight: 600;
  color: #4a3a36;
  text-decoration: none;
  border-radius: 10px;
  transition:
    background-color 0.15s,
    color 0.15s;
}
.admin-sidebar a:hover {
  background: #faf7f5;
}
.admin-sidebar a.active {
  background: #f3dcd6;
  color: #8f2214;
}
.admin-sidebar a.active::before {
  content: "";
  position: absolute;
  left: 0;
  top: 4px;
  bottom: 4px;
  width: 4px;
  background: #9e3322;
  border-radius: 2px;
}
@media (max-width: 900px) {
  .admin-sidebar {
    flex-direction: row;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
    border-right: 0;
    border-bottom: 1px solid #e3d9d4;
    padding: 10px 12px;
    gap: 6px;
  }
  .admin-sidebar::-webkit-scrollbar {
    display: none;
  }
  .admin-sidebar a {
    white-space: nowrap;
    padding: 8px 14px;
    font-size: 13.5px;
  }
  .admin-sidebar a.active::before {
    display: none;
  }
}
</style>
