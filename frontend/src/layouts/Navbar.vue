<script setup lang="ts">
import { computed, inject, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../services/api";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}"
  )
);

const initials = computed(() => {
  const parts = String(user.value.user_name || "Admin").trim().split(/\s+/);
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
  }
  return String(user.value.user_name || "AD").slice(0, 2).toUpperCase();
});

const toggleLang = () => {
  lang.value = lang.value === "EN" ? "KM" : "EN";
  localStorage.setItem("clu_lang", lang.value);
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
    <div class="nav-row">
      <router-link to="/admin/dashboard" class="brand">
        <div class="crest">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none">
            <path
              d="M12 3L4 6.5V11.8C4 16.5 7.4 20.6 12 22C16.6 20.6 20 16.5 20 11.8V6.5L12 3Z"
              stroke="#F0C05A"
              stroke-width="1.8"
              fill="rgba(240,192,90,0.16)"
            />
            <path d="M12 8V16M9 11H15" stroke="#F0C05A" stroke-width="1.6" stroke-linecap="round" />
          </svg>
        </div>
        <div class="brand-meta">
          <div class="brand-top">
            <span class="uni-title">
              {{ lang === "EN" ? "Chenla University" : "សាកលវិទ្យាល័យ ចេនឡា" }}
            </span>
            <span class="admin-badge">
              {{ lang === "EN" ? "ADMIN PORTAL" : "ប្រព័ន្ធរដ្ឋបាល" }}
            </span>
          </div>
          <span class="brand-sub">
            {{ lang === "EN" ? "Registrar & Admissions Console" : "ប្រព័ន្ធគ្រប់គ្រងការចុះឈ្មោះ និងសិក្សា" }}
          </span>
        </div>
      </router-link>

      <div class="spacer"></div>

      <div class="nav-actions">
        <router-link to="/student/courses" class="pill-btn portal-switch">
          {{ lang === "EN" ? "Student View" : "ទំព័រនិស្សិត" }}
        </router-link>

        <button type="button" class="pill-btn" @click="toggleLang">
          {{ lang === "EN" ? "ខ្មែរ" : "EN" }}
        </button>

        <div class="admin-chip">
          <span class="avatar">{{ initials }}</span>
          <span class="role-label">{{ user.user_name || "Admin" }}</span>
        </div>

        <button type="button" class="pill-btn logout" @click="signOut">
          {{ lang === "EN" ? "Sign out" : "ចាកចេញ" }}
        </button>
      </div>
    </div>
    <div class="gold-line"></div>
  </header>
</template>

<style scoped>
.clu-navbar {
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #4b1013 0%, #63161a 52%, #4b1013 100%);
  color: #ffffff;
  box-shadow: 0 4px 16px rgba(45, 10, 12, 0.16);
}

.nav-row {
  min-height: 68px;
  padding: 0.6rem 1.5rem;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  color: #ffffff;
  text-decoration: none;
  min-width: 0;
}

.crest {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(240, 192, 90, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.brand-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.brand-top {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.uni-title {
  font-weight: 800;
  font-size: 1rem;
  white-space: nowrap;
}

.admin-badge {
  font-size: 0.62rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #f0c05a;
  background: rgba(240, 192, 90, 0.14);
  border: 1px solid rgba(240, 192, 90, 0.35);
  border-radius: 999px;
  padding: 0.14rem 0.5rem;
  white-space: nowrap;
}

.brand-sub {
  font-size: 0.7rem;
  color: rgba(255, 255, 255, 0.68);
  margin-top: 2px;
}

.spacer {
  flex: 1;
}

.nav-actions {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;
}

.pill-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  height: 36px;
  padding: 0 0.85rem;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.22);
  background: rgba(255, 255, 255, 0.09);
  color: #ffffff;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.portal-switch {
  background: rgba(240, 192, 90, 0.2);
  border-color: rgba(240, 192, 90, 0.5);
  color: #f0c05a;
}

.pill-btn:hover {
  background: rgba(255, 255, 255, 0.18);
}

.admin-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: rgba(0, 0, 0, 0.22);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 999px;
  padding: 0.2rem 0.75rem 0.2rem 0.24rem;
}

.avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #f0c05a;
  color: #4b1013;
  font-size: 0.72rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.role-label {
  font-size: 0.78rem;
  font-weight: 700;
}

.gold-line {
  height: 3px;
  background: linear-gradient(90deg, #b88728 0%, #f0c05a 50%, #b88728 100%);
}

@media (max-width: 760px) {
  .nav-row {
    padding: 0.55rem 0.9rem;
    gap: 0.5rem;
  }
  .admin-badge,
  .brand-sub,
  .role-label {
    display: none;
  }
  .admin-chip {
    padding: 0.2rem;
  }
  .uni-title {
    font-size: 0.92rem;
  }
  .pill-btn {
    height: 34px;
    padding: 0 0.65rem;
    font-size: 0.74rem;
  }
}
</style>
