<script setup lang="ts">
import { computed } from "vue";
import { useRouter } from "vue-router";
import api from "../services/api";

const router = useRouter();
const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}",
  ),
);

const logout = async () => {
  try {
    await api.post("/logout");
  } finally {
    localStorage.clear();
    sessionStorage.clear();
    router.push("/login");
  }
};
</script>

<template>
  <div class="shell">
    <nav class="topbar">
      <strong>CLU Admission (Wireframe)</strong>
      <div class="links">
        <router-link to="/dashboard">Dashboard</router-link>
        <router-link to="/apply">ដាក់ពាក្យ (Apply)</router-link>
        <router-link to="/applications">ពាក្យស្នើសុំ (Admin)</router-link>
        <router-link to="/courses">មុខវិជ្ជា (Courses)</router-link>
        <router-link to="/enrollments">ការចុះឈ្មោះរៀន</router-link>
        <router-link to="/notifications">ការជូនដំណឹង</router-link>
        <router-link to="/admin/academic">ផ្នែកសិក្សា (Admin)</router-link>
        <router-link to="/admin/resources">គ្រូ & បន្ទប់ (Admin)</router-link>
        <router-link to="/admin/settings">ការកំណត់ (Settings)</router-link>
      </div>
      <div>
        <span
          >{{ user.user_name || "Guest" }} ({{ user.user_role || "-" }})</span
        >
        <button v-if="user.user_id" @click="logout" style="margin-left: 8px">
          Logout
        </button>
      </div>
    </nav>

    <main class="content">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.shell {
  font-family: sans-serif;
}
.topbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 20px;
  border-bottom: 2px solid #333;
  background: #f5f5f5;
  gap: 12px;
  flex-wrap: wrap;
}
.links {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
}
.links a {
  color: #111;
  text-decoration: none;
  padding: 4px 8px;
  border: 1px solid #ccc;
}
.links a.router-link-active {
  background: #333;
  color: #fff;
}
.content {
  padding: 20px;
  max-width: 1100px;
  margin: 0 auto;
}
</style>
