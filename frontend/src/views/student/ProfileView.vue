<script setup lang="ts">
import { computed, inject, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";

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
  const parts = String(user.value.user_name || "Student").trim().split(/\s+/);
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
  }
  return String(user.value.user_name || "ST").slice(0, 2).toUpperCase();
});

const emailAlerts = ref(true);
const smsAlerts = ref(false);
const savedNotice = ref("");

const savePreferences = () => {
  savedNotice.value =
    lang.value === "EN"
      ? "Notification preferences saved."
      : "បានរក្សាទុកការកំណត់ការជូនដំណឹងរួចរាល់។";
};

const signOut = async () => {
  try {
    await api.post("/logout");
  } catch {
    // Clear session regardless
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
  <div class="profile-page">
    <section class="hero-card">
      <div class="avatar-row">
        <div class="avatar-lg">{{ initials }}</div>
        <div>
          <h1 class="hero-title">{{ user.user_name || "Student" }}</h1>
          <p class="hero-sub">
            {{ user.email || "student@chenla.edu.kh" }} ·
            <span class="role-pill">{{ user.user_role || "student" }}</span>
          </p>
        </div>
      </div>

      <button type="button" class="btn-danger" @click="signOut">
        {{ lang === "EN" ? "Sign Out" : "ចាកចេញ" }}
      </button>
    </section>

    <div v-if="savedNotice" class="banner-alert">{{ savedNotice }}</div>

    <section class="profile-grid">
      <article class="panel-card">
        <h2>{{ lang === "EN" ? "Account Details" : "ព័ត៌មានគណនី" }}</h2>
        <dl class="info-grid">
          <div>
            <dt>{{ lang === "EN" ? "Full Name" : "ឈ្មោះពេញ" }}</dt>
            <dd>{{ user.user_name || "—" }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Email Address" : "អ៊ីមែល" }}</dt>
            <dd>{{ user.email || "—" }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Portal Role" : "តួនាទី" }}</dt>
            <dd>{{ user.user_role || "applicant" }}</dd>
          </div>
          <div>
            <dt>{{ lang === "EN" ? "Max Semester Credits" : "ក្រេឌីតអតិបរមាប្រចាំឆមាស" }}</dt>
            <dd>{{ user.max_credit || 18 }} {{ lang === "EN" ? "Credits" : "ក្រេឌីត" }}</dd>
          </div>
        </dl>
      </article>

      <article class="panel-card">
        <h2>{{ lang === "EN" ? "Preferences" : "ការកំណត់" }}</h2>
        <div class="pref-list">
          <label class="toggle-row">
            <span>{{ lang === "EN" ? "Email notifications for admission updates" : "ទទួលសារអ៊ីមែលពេលមានការអាប់ដេត" }}</span>
            <input v-model="emailAlerts" type="checkbox" />
          </label>
          <label class="toggle-row">
            <span>{{ lang === "EN" ? "SMS alerts for exam & fee deadlines" : "ទទួលសារ SMS សម្រាប់ថ្ងៃប្រឡង និងថ្លៃសិក្សា" }}</span>
            <input v-model="smsAlerts" type="checkbox" />
          </label>
        </div>
        <button type="button" class="btn-maroon" @click="savePreferences">
          {{ lang === "EN" ? "Save Preferences" : "រក្សាទុកការកំណត់" }}
        </button>
      </article>
    </section>
  </div>
</template>

<style scoped>
.profile-page {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}
.hero-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.35rem 1.6rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}
.avatar-row {
  display: flex;
  align-items: center;
  gap: 1rem;
}
.avatar-lg {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: linear-gradient(135deg, #651619 0%, #8b2025 100%);
  color: #f0c05a;
  font-size: 1.2rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.hero-title {
  margin: 0 0 0.2rem;
  font-size: 1.4rem;
  font-weight: 800;
}
.hero-sub {
  margin: 0;
  font-size: 0.84rem;
  color: #6b635b;
}
.role-pill {
  display: inline-block;
  background: #fdf2f2;
  color: #7b1e22;
  border-radius: 999px;
  padding: 0.1rem 0.55rem;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: capitalize;
}
.banner-alert {
  padding: 0.75rem 1rem;
  border-radius: 11px;
  font-size: 0.82rem;
  font-weight: 600;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  color: #15803d;
}
.profile-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 1.15rem;
}
.panel-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.35rem 1.5rem;
}
.panel-card h2 {
  margin: 0 0 1rem;
  font-size: 1rem;
  font-weight: 800;
}
.info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.9rem 1.1rem;
  margin: 0;
}
.info-grid dt {
  font-size: 0.72rem;
  font-weight: 700;
  color: #8c837a;
}
.info-grid dd {
  margin: 3px 0 0;
  font-size: 0.86rem;
  font-weight: 600;
  color: #1f1a17;
  word-break: break-word;
}
.pref-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 1.1rem;
}
.toggle-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 0.9rem;
  background: #faf9f6;
  border: 1px solid #ece6dc;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}
.toggle-row input {
  width: 17px;
  height: 17px;
  accent-color: #7b1e22;
}
.btn-maroon {
  height: 40px;
  padding: 0 1.2rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #831f23 100%);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
}
.btn-danger {
  height: 38px;
  padding: 0 1rem;
  border-radius: 10px;
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
}
@media (max-width: 820px) {
  .profile-grid,
  .info-grid {
    grid-template-columns: 1fr;
  }
}
</style>
