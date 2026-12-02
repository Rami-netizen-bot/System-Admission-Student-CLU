<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import api from '../../services/api';

const saving = ref(false);
const feedback = ref('');
const isError = ref(false);

const logoInput = ref<HTMLInputElement | null>(null);
const bannerInput = ref<HTMLInputElement | null>(null);

const form = reactive({
  name_en: 'Chenla University',
  name_km: 'សាកលវិទ្យាល័យ ចេនឡា',
  contact_email: 'admissions@chenla.edu.kh',
  phone: '+855 ',
  academic_year: '2026-27',
  default_language: 'en' as 'en' | 'km',
  logo_url: '',
  login_banner_url: '',
});

const loadSettings = async () => {
  try {
    const res = await api.get('/site-settings');
    const data = res.data?.data || {};

    form.name_en = data.name_en ?? 'Chenla University';
    form.name_km = data.name_km ?? '';
    form.contact_email = data.contact_email ?? 'admissions@chenla.edu.kh';
    form.phone = data.phone ?? '+855 ';
    form.academic_year = data.academic_year ?? '2026-27';
    form.default_language = data.default_language === 'km' ? 'km' : 'en';
    form.logo_url = data.logo_url ?? '';
    form.login_banner_url = data.login_banner_url ?? '';
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load site settings.';
  }
};

const readImageAsDataUrl = (
  file: File,
  targetKey: 'logo_url' | 'login_banner_url'
) => {
  if (!file.type.startsWith('image/')) {
    isError.value = true;
    feedback.value = 'Please choose a valid image file.';
    return;
  }
  if (file.size > 2 * 1024 * 1024) {
    isError.value = true;
    feedback.value = 'Image file must be under 2 MB.';
    return;
  }

  const reader = new FileReader();
  reader.onload = () => {
    form[targetKey] = String(reader.result || '');
    isError.value = false;
    feedback.value =
      targetKey === 'logo_url'
        ? 'Logo preview updated. Click "Save changes" to persist.'
        : 'Login banner preview updated. Click "Save changes" to persist.';
  };
  reader.readAsDataURL(file);
};

const onLogoSelected = (e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (file) readImageAsDataUrl(file, 'logo_url');
  input.value = '';
};

const onBannerSelected = (e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (file) readImageAsDataUrl(file, 'login_banner_url');
  input.value = '';
};

const saveChanges = async () => {
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    name_en: form.name_en.trim() || 'Chenla University',
    name_km: form.name_km.trim(),
    contact_email: form.contact_email.trim() || null,
    phone: form.phone.trim() || null,
    academic_year: form.academic_year.trim() || '2026-27',
    default_language: form.default_language,
    logo_url: form.logo_url || null,
    login_banner_url: form.login_banner_url || null,
  };

  try {
    await api.put('/site-settings', payload);
    feedback.value = 'Settings and branding saved.';
    await loadSettings();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to save site settings.';
  } finally {
    saving.value = false;
  }
};

onMounted(loadSettings);
</script>

<template>
  <div class="settings-admin">
    <div class="page-head">
      <h1>Settings and branding</h1>
      <p>Logo and pictures used across the portal.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div class="workspace-grid">
      <!-- Left Card: University details -->
      <section class="gray-card details-card">
        <h2>University details</h2>

        <form @submit.prevent="saveChanges" class="details-form">
          <div class="grid-2">
            <div class="field">
              <label for="set-name-en">Name, English</label>
              <input
                id="set-name-en"
                v-model="form.name_en"
                type="text"
                placeholder="Chenla University"
                required
              />
            </div>

            <div class="field">
              <label for="set-name-km">Name, Khmer</label>
              <input
                id="set-name-km"
                v-model="form.name_km"
                type="text"
                placeholder="សាកលវិទ្យាល័យ ចេនឡា"
              />
            </div>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="set-email">Contact email</label>
              <input
                id="set-email"
                v-model="form.contact_email"
                type="email"
                placeholder="admissions@chenla.edu.kh"
              />
            </div>

            <div class="field">
              <label for="set-phone">Phone</label>
              <input
                id="set-phone"
                v-model="form.phone"
                type="text"
                placeholder="+855 ..."
              />
            </div>
          </div>

          <div class="grid-2">
            <div class="field">
              <label for="set-year">Academic year</label>
              <input
                id="set-year"
                v-model="form.academic_year"
                type="text"
                placeholder="2026-27"
                required
              />
            </div>

            <div class="field">
              <label for="set-lang">Default language</label>
              <select id="set-lang" v-model="form.default_language">
                <option value="en">English (EN)</option>
                <option value="km">ខ្មែរ (KM)</option>
              </select>
            </div>
          </div>

          <div class="actions-row">
            <button type="submit" class="btn-save" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save changes' }}
            </button>
          </div>
        </form>
      </section>

      <!-- Right Column: Logo + Login banner -->
      <aside class="right-stack">
        <!-- Logo Card -->
        <section class="gray-card">
          <h2>Logo</h2>

          <div class="logo-row">
            <div class="logo-circle">
              <img
                v-if="form.logo_url"
                :src="form.logo_url"
                alt="University logo"
              />
            </div>

            <div class="logo-meta">
              <input
                ref="logoInput"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                class="hidden-input"
                @change="onLogoSelected"
              />
              <button
                type="button"
                class="btn-light"
                @click="logoInput?.click()"
              >
                Replace logo
              </button>
              <span>PNG, square, 512×512</span>
            </div>
          </div>
        </section>

        <!-- Login Banner Card -->
        <section class="gray-card">
          <h2>Login banner</h2>

          <div class="banner-box">
            <img
              v-if="form.login_banner_url"
              :src="form.login_banner_url"
              alt="Login banner preview"
            />
            <span v-else class="banner-placeholder">
              Campus photo, 1280×720
            </span>
          </div>

          <input
            ref="bannerInput"
            type="file"
            accept="image/png,image/jpeg,image/webp"
            class="hidden-input"
            @change="onBannerSelected"
          />
          <button
            type="button"
            class="btn-light mt-12"
            @click="bannerInput?.click()"
          >
            Upload
          </button>
        </section>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.page-head {
  margin-bottom: 18px;
}
.page-head h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #2b1a17;
}
.page-head p {
  margin: 6px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}
.feedback {
  margin: 0 0 14px;
  font-size: 13.5px;
  font-weight: 600;
  color: #1f8a4d;
}
.feedback.error {
  color: #b2261f;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 1.85fr 1fr;
  gap: 20px;
  align-items: start;
}
.right-stack {
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.gray-card {
  background: #d3d3d3;
  border-radius: 16px;
  padding: 22px;
}
.gray-card h2 {
  margin: 0 0 16px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.details-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.field label {
  font-size: 13px;
  font-weight: 700;
  color: #2b1a17;
}
.field input,
.field select {
  height: 44px;
  padding: 0 14px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.field input:focus,
.field select:focus {
  border-color: #9e3321;
}
.actions-row {
  margin-top: 4px;
}
.btn-save {
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}
.btn-save:hover:not(:disabled) {
  background: #7a2414;
}
.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.logo-row {
  display: flex;
  align-items: center;
  gap: 16px;
}
.logo-circle {
  width: 72px;
  height: 72px;
  border-radius: 999px;
  background: #d4a72c;
  overflow: hidden;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.logo-circle img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.logo-meta {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
}
.logo-meta span {
  font-size: 11.5px;
  color: #5c504b;
}
.banner-box {
  height: 148px;
  background: #ffffff;
  border: 2px solid #2b9df4;
  border-radius: 8px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}
.banner-box img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.banner-placeholder {
  font-size: 12.5px;
  color: #6e5e59;
}
.btn-light {
  background: #ffffff;
  color: #2b1a17;
  border: 1px solid #c8c0ba;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
}
.btn-light:hover {
  background: #faf7f5;
}
.mt-12 {
  margin-top: 12px;
}
.hidden-input {
  display: none;
}
@media (max-width: 1024px) {
  .workspace-grid,
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>