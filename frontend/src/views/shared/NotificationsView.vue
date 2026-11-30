<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../services/api';

const items = ref<any[]>([]);
const settings = ref({ app: true, email: true, sms: true });
const message = ref('');

const loadNotifications = async () => {
  const res = await api.get('/notifications');
  items.value = res.data.data || [];
};

const markRead = async (id: number) => {
  await api.patch(`/notifications/${id}/read`);
  await loadNotifications();
};

const saveSettings = async () => {
  await api.put('/notification-settings', settings.value);
  message.value = 'បានរក្សាទុកការកំណត់ការជូនដំណឹង';
};

onMounted(loadNotifications);
</script>

<template>
  <div>
    <h2>៥. ការជូនដំណឹង (Notifications)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <ul>
      <li v-for="n in items" :key="n.id" style="margin-bottom: 8px">
        <strong>{{ n.title }}</strong> — {{ n.body_text }}
        <span>[{{ n.is_read ? 'បានអាន' : 'ថ្មី' }}]</span>
        <button v-if="!n.is_read" @click="markRead(n.id)" style="margin-left: 8px">Mark Read</button>
      </li>
    </ul>

    <hr />
    <h3>ការកំណត់ការជូនដំណឹង (notification_settings)</h3>
    <label><input type="checkbox" v-model="settings.app" /> App</label>
    <label style="margin-left: 12px"><input type="checkbox" v-model="settings.email" /> Email</label>
    <label style="margin-left: 12px"><input type="checkbox" v-model="settings.sms" /> SMS</label>
    <button @click="saveSettings" style="margin-left: 12px">រក្សាទុក</button>
  </div>
</template>