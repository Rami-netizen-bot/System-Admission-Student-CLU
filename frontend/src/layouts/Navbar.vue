<script setup lang="ts">
import { computed, inject, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../services/api";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));
// Where "View site" should open. Change '/' to '/courses' if you want the student area.
const siteHref = computed(() => router.resolve('/').href);
const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}",
  ),
);

const toggleLang = () => {
  lang.value = lang.value === "EN" ? "KM" : "EN";
};

const signOut = async () => {
  try {
    await api.post("/logout");
  } catch {
    // Ignore if token already expired
  } finally {
    localStorage.removeItem("clu_token");
    localStorage.removeItem("clu_user");
    localStorage.removeItem("clu_admission");
    sessionStorage.removeItem("clu_token");
    sessionStorage.removeItem("clu_user");
    router.push("/login");
  }
};
</script>

<template>
  <header class="clu-navbar">
    <!-- <div class="watermark" aria-hidden="true">ចេនឡា</div> -->
    <div class="nav-row">
     
      <div class="brand">
        <div class="crest">CLU</div>
        <span class="uni-title">
          {{ lang === "EN" ? "Chenla University" : "សាកលវិទ្យាល័យ ចេនឡា" }}
        </span>
         <a
        :href="siteHref"
        target="_blank"
        rel="noopener"
        class="outline-btn view-site"
      >
        {{ lang === "EN" ? "View site" : "មើលគេហទំព័រ" }} ↗
      </a>
      </div>

      <div class="spacer"></div>

      <button type="button" class="outline-btn" @click="toggleLang">
        EN / ខ្មែរ
      </button>
      <span class="role-label">{{ user.user_name || "Admin" }}</span>
      <button type="button" class="outline-btn" @click="signOut">
        {{ lang === "EN" ? "Sign out" : "ចាកចេញ" }}
      </button>
    </div>
  </header>
</template>

<style scoped>
.clu-navbar {
  position: relative;
  height: 78px;
  background: linear-gradient(90deg, #6d150c 0%, #942314 55%, #6d150c 100%);
  border-bottom: 6px solid #d9a826;
  color: #ffffff;
  overflow: hidden;
}
.watermark {
  position: absolute;
  left: 52%;
  top: 8px;
  transform: translateX(-50%);
  font-size: 44px;
  font-weight: 800;
  color: rgba(255, 255, 255, 0.08);
  pointer-events: none;
  user-select: none;
}
.nav-row {
  position: relative;
  z-index: 1;
  height: 72px;
  padding: 0 24px;
  display: flex;
  align-items: center;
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
.uni-title {
  font-weight: 700;
  font-size: 18px;
}
.spacer {
  flex: 1;
}
.outline-btn {
  border: 1px solid rgba(255, 255, 255, 0.42);
  border-radius: 9px;
  background: rgba(255, 255, 255, 0.06);
  color: #ffffff;
  padding: 9px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}
.outline-btn:hover {
  background: rgba(255, 255, 255, 0.16);
}
.role-label {
  font-size: 14px;
  font-weight: 500;
}
</style>
