<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../services/api';

const settings = ref({
  name_en: 'Chenla University',
  academic_year: '2026–2027',
  contact_email: 'admissions@chenla.edu.kh',
});

onMounted(async () => {
  try {
    const res = await api.get('/site-settings');
    if (res.data?.data) {
      Object.assign(settings.value, res.data.data);
    }
  } catch {
    // Keep fallback footer values if site_settings is empty
  }
});
</script>

<template>
  <footer class="clu-footer">
    <span>© {{ new Date().getFullYear() }} {{ settings.name_en }} · Academic Year {{ settings.academic_year }}</span>
    <span>{{ settings.contact_email }}</span>
  </footer>
</template>

<style scoped>
.clu-footer {
  background: #ffffff;
  border-top: 1px solid #e3d9d4;
  padding: 14px 28px;
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
  font-size: 13px;
  color: #6e5e59;
}
</style>