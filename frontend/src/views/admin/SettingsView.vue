<script setup lang="ts">
import { ref, reactive, computed, onMounted } from "vue";
import api from "../../services/api";
import defaultLogo from "../../assets/logo_clu.png";

interface SiteSettingsForm {
  university_name_en: string;
  university_name_km: string;
  contact_email: string;
  contact_phone: string;
  academic_year: string;
  default_language: "en" | "km";
  logo_url: string;
  bilingual_switcher: boolean;
  admissions_open: boolean;
}

const loading = ref(true);
const saving = ref(false);
const feedback = ref("");
const isError = ref(false);
const lastUpdated = ref<string>("");
const logoInputRef = ref<HTMLInputElement | null>(null);
const logoPreviewError = ref(false);

const defaultState: SiteSettingsForm = {
  university_name_en: "Chenla University",
  university_name_km: "សាកលវិទ្យាល័យ ចេនឡា",
  contact_email: "admissions@chenla.edu.kh",
  contact_phone: "+855 12 535 080",
  academic_year: "2026-2027",
  default_language: "en",
  logo_url: "/images/logo.png",
  bilingual_switcher: true,
  admissions_open: true,
};

const form = reactive<SiteSettingsForm>({ ...defaultState });
const snapshot = ref<SiteSettingsForm>({ ...defaultState });

const academicYearOptions = [
  "2025-2026",
  "2026-2027",
  "2027-2028",
  "2028-2029",
];

const hasChanges = computed(
  () => JSON.stringify(form) !== JSON.stringify(snapshot.value)
);

const resolvedLogo = computed(() => {
  if (logoPreviewError.value || !form.logo_url.trim()) {
    return defaultLogo;
  }
  return form.logo_url.trim();
});

const formattedUpdated = computed(() => {
  if (!lastUpdated.value) return "—";
  const d = new Date(lastUpdated.value);
  if (Number.isNaN(d.getTime())) return lastUpdated.value;
  return d.toLocaleString("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
});

const parseBoolean = (val: unknown, fallback = true): boolean => {
  if (typeof val === "boolean") return val;
  if (val === 1 || val === "1" || val === "true") return true;
  if (val === 0 || val === "0" || val === "false") return false;
  return fallback;
};

const applyLoadedSettings = (raw: Record<string, any>) => {
  const next: SiteSettingsForm = {
    university_name_en:
      raw.university_name_en ??
      raw.site_name_en ??
      raw.name_en ??
      defaultState.university_name_en,
    university_name_km:
      raw.university_name_km ??
      raw.site_name_km ??
      raw.name_km ??
      defaultState.university_name_km,
    contact_email:
      raw.contact_email ?? raw.email ?? defaultState.contact_email,
    contact_phone:
      raw.contact_phone ?? raw.phone ?? defaultState.contact_phone,
    academic_year: raw.academic_year ?? defaultState.academic_year,
    default_language:
      String(raw.default_language || "en").toLowerCase() === "km" ? "km" : "en",
    logo_url: raw.logo_url ?? defaultState.logo_url,
    bilingual_switcher: parseBoolean(raw.bilingual_switcher, true),
    admissions_open: parseBoolean(raw.admissions_open, true),
  };

  Object.assign(form, next);
  snapshot.value = { ...next };
  logoPreviewError.value = false;
  lastUpdated.value = raw.updated_at || new Date().toISOString();
};

const loadSettings = async () => {
  loading.value = true;
  feedback.value = "";
  isError.value = false;
  try {
    const res = await api.get("/site-settings");
    const payload = res.data?.data ?? res.data ?? {};

    // Supports both flat object and [{ key, value }] array responses
    if (Array.isArray(payload)) {
      const mapped: Record<string, any> = {};
      for (const item of payload) {
        if (item?.key) mapped[item.key] = item.value;
        if (item?.updated_at) mapped.updated_at = item.updated_at;
      }
      applyLoadedSettings(mapped);
    } else {
      applyLoadedSettings(payload);
    }
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || "Unable to load site settings from server.";
  } finally {
    loading.value = false;
  }
};

const discardChanges = () => {
  Object.assign(form, snapshot.value);
  logoPreviewError.value = false;
  feedback.value = "";
  isError.value = false;
};

const triggerLogoPicker = () => {
  logoInputRef.value?.click();
};

const handleLogoFile = (e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = () => {
    if (typeof reader.result === "string") {
      form.logo_url = reader.result;
      logoPreviewError.value = false;
    }
  };
  reader.readAsDataURL(file);
  input.value = "";
};

const saveSettings = async () => {
  saving.value = true;
  feedback.value = "";
  isError.value = false;

  const payload = {
    university_name_en: form.university_name_en.trim(),
    university_name_km: form.university_name_km.trim(),
    contact_email: form.contact_email.trim(),
    contact_phone: form.contact_phone.trim(),
    academic_year: form.academic_year.trim(),
    default_language: form.default_language,
    logo_url: form.logo_url.trim(),
    bilingual_switcher: form.bilingual_switcher,
    admissions_open: form.admissions_open,
  };

  try {
    await api.put("/site-settings", payload);
    snapshot.value = { ...payload };
    lastUpdated.value = new Date().toISOString();
    feedback.value = "System settings saved successfully.";
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      "Could not save settings.";
  } finally {
    saving.value = false;
  }
};

onMounted(loadSettings);
</script>

<template>
  <div class="settings-admin">
    <!-- Top Header Row -->
    <div class="page-head">
      <div>
        <span class="eyebrow">
          <svg
            width="13"
            height="13"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <circle cx="12" cy="12" r="3" />
            <path
              d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"
            />
          </svg>
          {{ $t("settings.eyebrow") }}
        </span>
        <h1>{{ $t("settings.title") }}</h1>
        <p>{{ $t("settings.subtitle") }}</p>
      </div>

      <div class="head-actions">
        <button
          type="button"
          class="btn-discard"
          :disabled="!hasChanges || saving"
          @click="discardChanges"
        >
          {{ $t("settings.actions.discard") }}
        </button>
        <button
          type="button"
          class="btn-save-top"
          :disabled="saving || loading"
          @click="saveSettings"
        >
          <svg
            width="15"
            height="15"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path
              d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"
            />
            <polyline points="17 21 17 13 7 13 7 21" />
            <polyline points="7 3 7 8 15 8" />
          </svg>
          <span>
            {{
              saving
                ? $t("settings.actions.saving")
                : $t("settings.actions.saveTop")
            }}
          </span>
        </button>
      </div>
    </div>

    <!-- Status Banner -->
    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- 2-Column Workspace -->
    <form class="settings-grid" @submit.prevent="saveSettings">
      <!-- Left Column: Form Cards -->
      <div class="left-stack">
        <!-- Card 1: University Identity & Contact -->
        <section class="panel-card">
          <div class="card-intro">
            <h2>{{ $t("settings.identity.title") }}</h2>
            <p>{{ $t("settings.identity.subtitle") }}</p>
          </div>

          <div class="field-grid-2">
            <div class="field">
              <label for="uni-en">{{ $t("settings.identity.nameEn") }}</label>
              <input
                id="uni-en"
                v-model="form.university_name_en"
                type="text"
                placeholder="Chenla University"
                required
              />
            </div>

            <div class="field">
              <label for="uni-km">{{ $t("settings.identity.nameKm") }}</label>
              <input
                id="uni-km"
                v-model="form.university_name_km"
                type="text"
                placeholder="សាកលវិទ្យាល័យ ចេនឡា"
                required
              />
            </div>

            <div class="field">
              <label for="contact-email">{{
                $t("settings.identity.email")
              }}</label>
              <input
                id="contact-email"
                v-model="form.contact_email"
                type="email"
                placeholder="admissions@chenla.edu.kh"
                required
              />
            </div>

            <div class="field">
              <label for="contact-phone">{{
                $t("settings.identity.phone")
              }}</label>
              <input
                id="contact-phone"
                v-model="form.contact_phone"
                type="text"
                placeholder="+855 12 535 080"
              />
            </div>
          </div>

          <div class="field logo-field">
            <label for="logo-url">{{ $t("settings.identity.logoUrl") }}</label>
            <div class="logo-input-row">
              <div class="logo-input-wrap">
                <input
                  id="logo-url"
                  v-model="form.logo_url"
                  type="text"
                  placeholder="/images/logo.png"
                  @input="logoPreviewError = false"
                />
                <button
                  type="button"
                  class="btn-upload"
                  @click="triggerLogoPicker"
                >
                  <svg
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                  >
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="17 8 12 3 7 8" />
                    <line x1="12" y1="3" x2="12" y2="15" />
                  </svg>
                  <span>{{ $t("settings.identity.uploadLogo") }}</span>
                </button>
                <input
                  ref="logoInputRef"
                  type="file"
                  accept="image/*"
                  class="hidden-file"
                  @change="handleLogoFile"
                />
              </div>

              <div class="logo-thumb">
                <img
                  :src="resolvedLogo"
                  alt="Logo Thumbnail"
                  @error="logoPreviewError = true"
                />
              </div>
            </div>
          </div>
        </section>

        <!-- Card 2: Academic & Localization -->
        <section class="panel-card">
          <div class="card-intro">
            <h2>{{ $t("settings.academic.title") }}</h2>
            <p>{{ $t("settings.academic.subtitle") }}</p>
          </div>

          <div class="field-grid-2">
            <div class="field">
              <label for="academic-year">{{
                $t("settings.academic.year")
              }}</label>
              <select id="academic-year" v-model="form.academic_year">
                <option
                  v-for="yr in academicYearOptions"
                  :key="yr"
                  :value="yr"
                >
                  {{ yr }}
                </option>
                <option
                  v-if="!academicYearOptions.includes(form.academic_year)"
                  :value="form.academic_year"
                >
                  {{ form.academic_year }}
                </option>
              </select>
            </div>

            <div class="field">
              <label for="default-lang">{{
                $t("settings.academic.defaultLang")
              }}</label>
              <select id="default-lang" v-model="form.default_language">
                <option value="en">English (en)</option>
                <option value="km">ភាសាខ្មែរ (km)</option>
              </select>
            </div>
          </div>

          <div class="toggle-list">
            <div class="toggle-row">
              <div>
                <strong>{{ $t("settings.academic.bilingualTitle") }}</strong>
                <p>{{ $t("settings.academic.bilingualSub") }}</p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="form.bilingual_switcher"
                class="switch maroon"
                :class="{ on: form.bilingual_switcher }"
                @click="form.bilingual_switcher = !form.bilingual_switcher"
              >
                <span class="thumb"></span>
              </button>
            </div>

            <div class="toggle-row">
              <div>
                <strong>{{ $t("settings.academic.admissionsTitle") }}</strong>
                <p>{{ $t("settings.academic.admissionsSub") }}</p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="form.admissions_open"
                class="switch green"
                :class="{ on: form.admissions_open }"
                @click="form.admissions_open = !form.admissions_open"
              >
                <span class="thumb"></span>
              </button>
            </div>
          </div>
        </section>
      </div>

      <!-- Right Column: Live Portal Preview Card -->
      <aside class="panel-card preview-card">
        <div class="preview-head">
          <h2>{{ $t("settings.preview.title") }}</h2>
          <span class="preview-pill">{{ $t("settings.preview.badge") }}</span>
        </div>

        <!-- Mini Navbar Banner -->
        <div class="mini-navbar">
          <div class="mini-crest">
            <img
              :src="resolvedLogo"
              alt="Portal Logo"
              @error="logoPreviewError = true"
            />
          </div>
          <div class="mini-copy">
            <div class="mini-title-row">
              <strong>{{
                form.university_name_en || "Chenla University"
              }}</strong>
              <span class="mini-badge">ADMIN PORTAL</span>
            </div>
            <span class="mini-sub">
              Academic Year {{ form.academic_year }} · Phnom Penh Campus
            </span>
          </div>
        </div>

        <!-- Center Crest Showcase -->
        <div class="crest-showcase">
          <div class="showcase-logo">
            <img
              :src="resolvedLogo"
              alt="University Crest"
              @error="logoPreviewError = true"
            />
          </div>
          <div class="showcase-en">
            {{ form.university_name_en || "Chenla University" }}
          </div>
          <div class="showcase-km">
            {{ form.university_name_km || "សាកលវិទ្យាល័យ ចេនឡា" }}
          </div>
        </div>

        <!-- System Metadata Summary -->
        <div class="meta-rows">
          <div class="meta-row">
            <span>{{ $t("settings.preview.academicYear") }}</span>
            <span class="meta-pill amber">{{ form.academic_year }}</span>
          </div>
          <div class="meta-row">
            <span>{{ $t("settings.preview.defaultLocale") }}</span>
            <span class="meta-pill neutral">
              {{
                form.default_language === "km"
                  ? "KM (ភាសាខ្មែរ)"
                  : "EN (English)"
              }}
            </span>
          </div>
          <div class="meta-row">
            <span>{{ $t("settings.preview.admissionsStatus") }}</span>
            <span
              class="meta-pill"
              :class="form.admissions_open ? 'green' : 'red'"
            >
              {{
                form.admissions_open
                  ? $t("settings.preview.open")
                  : $t("settings.preview.closed")
              }}
            </span>
          </div>
          <div class="meta-row">
            <span>{{ $t("settings.preview.lastUpdated") }}</span>
            <strong class="meta-date">{{ formattedUpdated }}</strong>
          </div>
        </div>

        <button
          type="submit"
          class="btn-save-full"
          :disabled="saving || loading"
        >
          <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
            <polyline points="22 4 12 14.01 9 11.01" />
          </svg>
          <span>
            {{
              saving
                ? $t("settings.actions.saving")
                : $t("settings.actions.saveAll")
            }}
          </span>
        </button>

        <p class="sync-note">{{ $t("settings.preview.syncNote") }}</p>
      </aside>
    </form>
  </div>
</template>

<style scoped>
.settings-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

/* Header */
.page-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 16px;
  flex-wrap: wrap;
}

.eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #9e6b24;
  text-transform: uppercase;
  margin-bottom: 5px;
}

.page-head h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}

.page-head p {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

.head-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn-discard {
  height: 40px;
  padding: 0 16px;
  border-radius: 10px;
  border: 1px solid #d9cec6;
  background: #ffffff;
  color: #3a2a26;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
}

.btn-discard:hover:not(:disabled) {
  background: #f8f4f0;
}

.btn-discard:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-save-top {
  height: 40px;
  padding: 0 18px;
  border-radius: 10px;
  border: none;
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  font-size: 13.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(107, 29, 29, 0.22);
}

.btn-save-top:hover:not(:disabled) {
  opacity: 0.92;
}

.btn-save-top:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Feedback */
.feedback {
  margin: 0;
  padding: 10px 14px;
  border-radius: 10px;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  font-size: 13px;
  font-weight: 600;
  color: #15803d;
}

.feedback.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b2261f;
}

/* Grid */
.settings-grid {
  display: grid;
  grid-template-columns: 1.75fr 1fr;
  gap: 20px;
  align-items: start;
}

.left-stack {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.panel-card {
  background: #ffffff;
  border: 1px solid #e7dfd8;
  border-radius: 16px;
  padding: 22px;
  box-shadow: 0 4px 14px rgba(43, 26, 23, 0.03);
}

.card-intro {
  margin-bottom: 18px;
}

.card-intro h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #2b1a17;
}

.card-intro p {
  margin: 4px 0 0;
  font-size: 12.5px;
  color: #7c6a63;
}

/* Form Fields */
.field-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field label {
  font-size: 12.5px;
  font-weight: 700;
  color: #4a3a36;
}

.field input,
.field select {
  height: 42px;
  padding: 0 13px;
  background: #fcfaf8;
  border: 1px solid #dfd6ce;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.field input:focus,
.field select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

/* Logo URL + Upload Row */
.logo-field {
  margin-top: 14px;
}

.logo-input-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-input-wrap {
  flex: 1;
  position: relative;
  display: flex;
  align-items: center;
}

.logo-input-wrap input {
  width: 100%;
  padding-right: 126px;
}

.btn-upload {
  position: absolute;
  right: 5px;
  height: 32px;
  padding: 0 12px;
  border-radius: 8px;
  border: none;
  background: #6b1d1d;
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.btn-upload:hover {
  background: #541414;
}

.hidden-file {
  display: none;
}

.logo-thumb {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  border: 2px solid #e6c67c;
  background: #ffffff;
  padding: 2px;
  flex-shrink: 0;
  overflow: hidden;
}

.logo-thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

/* Toggles */
.toggle-list {
  margin-top: 18px;
  padding-top: 14px;
  border-top: 1px solid #f0e8e2;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.toggle-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.toggle-row strong {
  display: block;
  font-size: 13.5px;
  font-weight: 700;
  color: #2b1a17;
}

.toggle-row p {
  margin: 2px 0 0;
  font-size: 12px;
  color: #7c6a63;
}

.switch {
  width: 46px;
  height: 26px;
  border-radius: 999px;
  border: none;
  background: #d8cfc8;
  padding: 3px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  transition: background-color 0.18s ease;
  flex-shrink: 0;
}

.switch .thumb {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #ffffff;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
  transition: transform 0.18s ease;
}

.switch.on .thumb {
  transform: translateX(20px);
}

.switch.maroon.on {
  background: #6b1d1d;
}

.switch.green.on {
  background: #16a34a;
}

/* Right Preview Card */
.preview-card {
  position: sticky;
  top: 86px;
}

.preview-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}

.preview-head h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #2b1a17;
}

.preview-pill {
  background: #fbf3df;
  color: #9e6b24;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.06em;
  padding: 4px 10px;
  border-radius: 999px;
}

.mini-navbar {
  background: linear-gradient(90deg, #521215 0%, #731d21 100%);
  border-radius: 12px;
  padding: 12px 14px;
  display: flex;
  align-items: center;
  gap: 10px;
  color: #ffffff;
  margin-bottom: 12px;
}

.mini-crest {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #ffffff;
  border: 2px solid #f0c05a;
  padding: 2px;
  flex-shrink: 0;
  overflow: hidden;
}

.mini-crest img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.mini-copy {
  min-width: 0;
}

.mini-title-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.mini-title-row strong {
  font-size: 12.5px;
  font-weight: 800;
}

.mini-badge {
  font-size: 9px;
  font-weight: 800;
  background: #f0c05a;
  color: #4b1013;
  padding: 2px 6px;
  border-radius: 999px;
}

.mini-sub {
  display: block;
  font-size: 10.5px;
  color: rgba(255, 255, 255, 0.78);
  margin-top: 2px;
}

.crest-showcase {
  background: #fcfaf7;
  border: 1px solid #efe7df;
  border-radius: 12px;
  padding: 20px 14px;
  text-align: center;
  margin-bottom: 16px;
}

.showcase-logo {
  width: 68px;
  height: 68px;
  margin: 0 auto 10px;
  border-radius: 50%;
  background: #ffffff;
  border: 2px solid #e6c67c;
  padding: 4px;
  overflow: hidden;
}

.showcase-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.showcase-en {
  font-size: 15px;
  font-weight: 800;
  color: #2b1a17;
}

.showcase-km {
  font-size: 12.5px;
  color: #6e5e59;
  margin-top: 2px;
}

/* Metadata Rows */
.meta-rows {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 18px;
  font-size: 12.5px;
  color: #6e5e59;
}

.meta-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.meta-pill {
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
}

.meta-pill.amber {
  background: #fbf3df;
  color: #9e6b24;
}

.meta-pill.neutral {
  background: #f3efeb;
  color: #3a2a26;
}

.meta-pill.green {
  background: #dcfce7;
  color: #15803d;
}

.meta-pill.red {
  background: #fee2e2;
  color: #b91c1c;
}

.meta-date {
  font-size: 12px;
  color: #2b1a17;
}

.btn-save-full {
  width: 100%;
  height: 44px;
  border-radius: 10px;
  border: none;
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  font-size: 13.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(107, 29, 29, 0.22);
}

.btn-save-full:hover:not(:disabled) {
  opacity: 0.92;
}

.btn-save-full:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.sync-note {
  margin: 10px 0 0;
  text-align: center;
  font-size: 11.5px;
  color: #8c7a72;
}

@media (max-width: 1080px) {
  .settings-grid {
    grid-template-columns: 1fr;
  }
  .preview-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .field-grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>