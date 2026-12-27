<script setup lang="ts">
import { provide } from "vue";
import Navbar from "./Navbar.vue";
import AdminSlidebar from "./AdminSlidebar.vue";
import { useAppLang } from "../i18n";

const { lang } = useAppLang();
provide("lang", lang);
</script>

<template>
  <div class="admin-shell">
    <Navbar />

    <div class="admin-body">
      <AdminSlidebar />
      <main class="admin-main">
        <router-view />
      </main>
    </div>
  </div>
</template>

<style scoped>
.admin-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: #f5f2ed;
  font-family: "Inter", "Kantumruy Pro", system-ui, sans-serif;
  color: #2b1a17;
}
.admin-body {
  flex: 1;
  display: grid;
  grid-template-columns: 232px 1fr;
}
.admin-main {
  padding: 26px 32px 48px;
  min-width: 0;
}
@media (max-width: 900px) {
  .admin-body {
    grid-template-columns: 1fr;
  }
  .admin-main {
    padding: 20px 16px 40px;
  }
}
</style>
