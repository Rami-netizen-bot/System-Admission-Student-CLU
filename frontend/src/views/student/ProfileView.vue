<template>
  <div class="profile-page">
    <div class="container">
      <div class="page-header">
        <h1>Profile and settings</h1>
        <p>Keep your details and notifications up to date.</p>
      </div>

      <!-- Status Alert -->
      <div v-if="alert.message" :class="['alert', alert.type]">
        {{ alert.message }}
      </div>

      <div v-if="loading" class="loading-state">Loading profile...</div>

      <div v-else class="profile-grid">
        <!-- Left Column: Personal Details & Change Password -->
        <div class="left-column">
          <!-- Card 1: Personal Details -->
          <form @submit.prevent="saveDetails" class="card">
            <div class="avatar-banner">
              <h2>Personal details</h2>
              <div class="avatar-wrapper" @click="triggerFileInput" title="Click to change photo">
                <img
                  :src="photoPreview || form.photo_url || defaultAvatar"
                  alt="Student Photo"
                  class="avatar-img"
                />
                <span class="avatar-overlay">Change</span>
              </div>
              <input
                ref="fileInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="hidden-input"
                @change="onFileSelected"
              />
            </div>

            <div class="form-grid">
              <div class="form-group">
                <label for="full_name">Full name</label>
                <input
                  id="full_name"
                  v-model="form.full_name"
                  type="text"
                  required
                />
              </div>

              <div class="form-group">
                <label for="email">Email</label>
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  required
                />
              </div>

              <div class="form-group">
                <label for="phone">Phone</label>
                <input
                  id="phone"
                  v-model="form.phone"
                  type="text"
                />
              </div>

              <div class="form-group">
                <label for="address">Address</label>
                <input
                  id="address"
                  v-model="form.address"
                  type="text"
                />
              </div>
            </div>

            <button type="submit" class="btn-primary" :disabled="savingDetails">
              {{ savingDetails ? 'Saving...' : 'Save changes' }}
            </button>
          </form>

          <!-- Card 2: Change Password -->
          <form @submit.prevent="updatePassword" class="card">
            <h2 class="card-title">Change password</h2>

            <div class="form-grid">
              <div class="form-group">
                <label for="current_password">Current password</label>
                <input
                  id="current_password"
                  v-model="passwordForm.current_password"
                  type="password"
                  required
                />
              </div>

              <div class="form-group">
                <label for="new_password">New password</label>
                <input
                  id="new_password"
                  v-model="passwordForm.new_password"
                  type="password"
                  minlength="8"
                  required
                />
              </div>
            </div>

            <button type="submit" class="btn-secondary" :disabled="savingPassword">
              {{ savingPassword ? 'Updating...' : 'Update password' }}
            </button>
          </form>
        </div>

        <!-- Right Column: Notifications -->
        <div class="right-column">
          <div class="card">
            <h2 class="card-title">Notifications</h2>

            <div class="notification-list">
              <label class="notification-item">
                <input
                  type="checkbox"
                  v-model="notifications.application_updates"
                  @change="saveNotifications"
                />
                <span>Application updates</span>
              </label>

              <label class="notification-item">
                <input
                  type="checkbox"
                  v-model="notifications.course_seat_available"
                  @change="saveNotifications"
                />
                <span>Course seat available</span>
              </label>

              <label class="notification-item">
                <input
                  type="checkbox"
                  v-model="notifications.announcements"
                  @change="saveNotifications"
                />
                <span>Announcements</span>
              </label>

              <label class="notification-item">
                <input
                  type="checkbox"
                  v-model="notifications.sms_reminders"
                  @change="saveNotifications"
                />
                <span>SMS reminders</span>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import axios from 'axios';

// Adjust baseURL or axios instance import to match your project setup (e.g., import api from '@/services/api')
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const defaultAvatar = 'https://ui-avatars.com/api/?name=Student&background=cbd5e1&color=1e293b&size=128';
const fileInput = ref(null);
const photoFile = ref(null);
const photoPreview = ref(null);

const loading = ref(true);
const savingDetails = ref(false);
const savingPassword = ref(false);
const alert = reactive({ type: '', message: '' });

const form = reactive({
  full_name: '',
  email: '',
  phone: '',
  address: '',
  photo_url: '',
});

const passwordForm = reactive({
  current_password: '',
  new_password: '',
});

const notifications = reactive({
  application_updates: true,
  course_seat_available: true,
  announcements: true,
  sms_reminders: false,
});

function showAlert(type, message) {
  alert.type = type;
  alert.message = message;
  setTimeout(() => {
    alert.message = '';
  }, 4000);
}

async function fetchProfile() {
  loading.value = true;
  try {
    const { data } = await api.get('/profile');
    form.full_name = data.full_name || '';
    form.email = data.email || '';
    form.phone = data.phone || '';
    form.address = data.address || '';
    form.photo_url = data.photo_url || '';

    if (data.notifications) {
      notifications.application_updates = Boolean(data.notifications.app);
      notifications.course_seat_available = Boolean(data.notifications.app);
      notifications.announcements = Boolean(data.notifications.email);
      notifications.sms_reminders = Boolean(data.notifications.sms);
    }
  } catch (err) {
    showAlert('error', err.response?.data?.message || 'Failed to load profile.');
  } finally {
    loading.value = false;
  }
}

function triggerFileInput() {
  fileInput.value?.click();
}

function onFileSelected(event) {
  const file = event.target.files[0];
  if (!file) return;
  photoFile.value = file;
  photoPreview.value = URL.createObjectURL(file);
}

async function saveDetails() {
  savingDetails.value = true;
  try {
    const payload = new FormData();
    payload.append('full_name', form.full_name);
    payload.append('email', form.email);
    payload.append('phone', form.phone || '');
    payload.append('address', form.address || '');
    if (photoFile.value) {
      payload.append('photo', photoFile.value);
    }

    const { data } = await api.post('/profile/details', payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    showAlert('success', data.message || 'Personal details updated.');
  } catch (err) {
    showAlert('error', err.response?.data?.message || 'Could not update personal details.');
  } finally {
    savingDetails.value = false;
  }
}

async function updatePassword() {
  savingPassword.value = true;
  try {
    const { data } = await api.put('/profile/password', {
      current_password: passwordForm.current_password,
      new_password: passwordForm.new_password,
    });
    passwordForm.current_password = '';
    passwordForm.new_password = '';
    showAlert('success', data.message || 'Password updated.');
  } catch (err) {
    showAlert('error', err.response?.data?.message || 'Failed to update password.');
  } finally {
    savingPassword.value = false;
  }
}

async function saveNotifications() {
  try {
    await api.patch('/profile/notifications', {
      app: notifications.application_updates || notifications.course_seat_available,
      email: notifications.announcements,
      sms: notifications.sms_reminders,
    });
    showAlert('success', 'Notification preferences saved.');
  } catch (err) {
    showAlert('error', 'Failed to save notification preferences.');
  }
}

onMounted(fetchProfile);
</script>

<style scoped>
.profile-page {
  background-color: #f5f2eb;
  min-height: 100vh;
  padding: 2rem 1.5rem;
  color: #1c1917;
  font-family: system-ui, -apple-system, sans-serif;
}

.container {
  max-width: 1120px;
  margin: 0 auto;
}

.page-header h1 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  color: #1c1917;
}

.page-header p {
  font-size: 0.875rem;
  color: #78716c;
  margin: 0.25rem 0 1.5rem;
}

.alert {
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.alert.success {
  background-color: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.alert.error {
  background-color: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.profile-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 1.5rem;
  align-items: start;
}

@media (max-width: 860px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.card {
  background: #ffffff;
  border-radius: 1rem;
  padding: 1.5rem;
  border: 1px solid #e7e5e4;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}

.card-title {
  font-size: 1rem;
  font-weight: 700;
  margin: 0 0 1rem;
  color: #1c1917;
}

.avatar-banner {
  background-color: #5b6b70;
  border-radius: 0.75rem;
  padding: 1rem 1.25rem;
  margin-bottom: 1.5rem;
}

.avatar-banner h2 {
  font-size: 0.9rem;
  font-weight: 700;
  margin: 0 0 0.75rem;
  color: #1c1917;
}

.avatar-wrapper {
  position: relative;
  width: 96px;
  height: 96px;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid rgba(255, 255, 255, 0.8);
  cursor: pointer;
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  color: #fff;
  font-size: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.2s;
}

.avatar-wrapper:hover .avatar-overlay {
  opacity: 1;
}

.hidden-input {
  display: none;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

@media (max-width: 600px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #44403c;
  margin-bottom: 0.4rem;
}

.form-group input {
  padding: 0.55rem 0.75rem;
  border: 1px solid #d6d3d1;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  color: #1c1917;
  outline: none;
}

.form-group input:focus {
  border-color: #9e2a22;
}

.btn-primary {
  margin-top: 1.25rem;
  background-color: #9e2a22;
  color: #ffffff;
  border: none;
  border-radius: 0.5rem;
  padding: 0.6rem 1.25rem;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary:hover:not(:disabled) {
  background-color: #822019;
}

.btn-secondary {
  margin-top: 1.25rem;
  background-color: #ffffff;
  color: #292524;
  border: 1px solid #d6d3d1;
  border-radius: 0.5rem;
  padding: 0.6rem 1.25rem;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-secondary:hover:not(:disabled) {
  background-color: #fafaf9;
}

.notification-list {
  display: flex;
  flex-direction: column;
}

.notification-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 0;
  border-bottom: 1px solid #f5f5f4;
  font-size: 0.875rem;
  color: #44403c;
  cursor: pointer;
}

.notification-item:last-child {
  border-bottom: none;
}

.notification-item input[type='checkbox'] {
  width: 16px;
  height: 16px;
  accent-color: #9e2a22;
}
</style>