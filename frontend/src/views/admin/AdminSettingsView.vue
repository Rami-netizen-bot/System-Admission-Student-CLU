<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../services/api';

const form = ref({
  name_en: '',
  name_km: '',
  contact_email: '',
  phone: '',
  academic_year: '2026-2027',
  default_language: 'en',
  logo_url: '',
});
const message = ref('');

onMounted(async () => {
  const res = await api.get('/site-settings');
  if (res.data.data) {
    Object.assign(form.value, res.data.data);
  }
});

const saveSettings = async () => {
  try {
    const res = await api.put('/site-settings', form.value);
    message.value = res.data.message || 'រក្សាទុកជោគជ័យ';
  } catch (e: any) {
    message.value = e.response?.data?.error || 'មិនអាចរក្សាទុកបានទេ (ត្រូវការគណនី Admin)';
  }
};
</script>

<template>
  <div>
    <h2>ការកំណត់ប្រព័ន្ធ (site_settings)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <form @submit.prevent="saveSettings" class="form-col">
      <label>ឈ្មោះសាកលវិទ្យាល័យ (EN) <input v-model="form.name_en" required /></label>
      <label>ឈ្មោះសាកលវិទ្យាល័យ (KM) <input v-model="form.name_km" required /></label>
      <label>អ៊ីមែលទំនាក់ទំនង <input v-model="form.contact_email" type="email" /></label>
      <label>លេខទូរសព្ទ <input v-model="form.phone" /></label>
      <label>ឆ្នាំសិក្សា (academic_year) <input v-model="form.academic_year" required /></label>
      <label>
        ភាសាលំនាំដើម (default_language)
        <select v-model="form.default_language">
          <option value="en">English (en)</option>
          <option value="km">ខ្មែរ (km)</option>
        </select>
      </label>
      <label>Logo URL <input v-model="form.logo_url" placeholder="/images/logo.png" /></label>
      <button type="submit">រក្សាទុកការកំណត់</button>
    </form>
  </div>
</template>

<style scoped>
.form-col { display: flex; flex-direction: column; gap: 10px; max-width: 480px; }
label { display: flex; flex-direction: column; gap: 4px; font-size: 14px; }
input, select, button { padding: 8px; border: 1px solid #999; }
</style>