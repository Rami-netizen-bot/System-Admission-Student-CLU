<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import api from '../../services/api';

const users = ref<any[]>([]);
const search = ref('');
const selectedRole = ref('');
const activeGroup = ref<'all' | 'normal' | 'admin'>('all');

const editingId = ref<number | null>(null);
const editingTable = ref<'admins' | 'users'>('users');
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

const form = reactive({
  user_name: '',
  email: '',
  user_role: 'student',
  max_credit: 18 as number | null,
  password: '',
});

const loadUsers = async () => {
  try {
    const res = await api.get('/users');
    users.value = res.data.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to load users from server.';
  }
};

const formatRole = (role: string) => {
  if (!role) return 'Student';
  return role.charAt(0).toUpperCase() + role.slice(1).toLowerCase();
};

const rolePillClass = (role: string) => {
  const r = (role || '').toLowerCase();
  if (r === 'student') return 'green';
  if (r === 'admin') return 'gold';
  return 'gray';
};

const adminUsersCount = computed(
  () => users.value.filter((u) => (u.user_role || '').toLowerCase() === 'admin').length
);

const normalUsersCount = computed(
  () => users.value.filter((u) => (u.user_role || '').toLowerCase() !== 'admin').length
);

const filteredUsers = computed(() =>
  users.value.filter((u) => {
    const q = search.value.trim().toLowerCase();
    const role = (u.user_role || '').toLowerCase();
    const matchText =
      !q ||
      (u.user_name || '').toLowerCase().includes(q) ||
      (u.email || '').toLowerCase().includes(q);
    const matchGroup =
      activeGroup.value === 'all' ||
      (activeGroup.value === 'admin' ? role === 'admin' : role !== 'admin');
    const matchRole =
      !selectedRole.value || role === selectedRole.value.toLowerCase();
    return matchText && matchGroup && matchRole;
  })
);

const resetForm = () => {
  editingId.value = null;
  editingTable.value = 'users';
  form.user_name = '';
  form.email = '';
  form.user_role = 'student';
  form.max_credit = 18;
  form.password = '';
};

const startEdit = (user: any) => {
  editingId.value = user.user_id;
  editingTable.value = user.account_table === 'admins' ? 'admins' : 'users';
  form.user_name = user.user_name || '';
  form.email = user.email || '';
  form.user_role = (user.user_role || 'student').toLowerCase();
  form.max_credit =
    form.user_role === 'admin' ? null : Number(user.max_credit ?? 18);
  form.password = '';
  feedback.value = '';
  isError.value = false;
};

const submitUser = async () => {
  if (!form.user_name.trim() || !form.email.trim()) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload: Record<string, any> = {
    user_name: form.user_name.trim(),
    email: form.email.trim(),
    user_role: form.user_role,
    max_credit:
      form.user_role === 'admin' ? null : Number(form.max_credit ?? 18),
  };

  if (form.password.trim()) {
    payload.password = form.password.trim();
  }

  try {
    if (editingId.value) {
      await api.put(`/users/${editingId.value}`, {
        ...payload,
        account_table: editingTable.value,
      });
      feedback.value = `Updated user ${payload.user_name}.`;
    } else {
      await api.post('/users', payload);
      feedback.value = `Created user ${payload.user_name}.`;
    }
    resetForm();
    await loadUsers();
  } catch (err: any) {
    isError.value = true;
    const errors = err.response?.data?.errors;
    const firstFieldError = errors ? Object.values(errors).flat()[0] : null;
    feedback.value =
      (firstFieldError as string) ||
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save user.';
  } finally {
    saving.value = false;
  }
};

const deleteUser = async (user: any) => {
  if (!confirm(`Delete user "${user.user_name}" (${user.email})?`)) return;
  busyId.value = user.user_id;
  feedback.value = '';
  isError.value = false;

  try {
    const table = user.account_table === 'admins' ? 'admins' : 'users';
    await api.delete(`/users/${user.user_id}`, { params: { account_table: table } });
    if (editingId.value === user.user_id && editingTable.value === table) resetForm();
    feedback.value = `Deleted user ${user.user_name}.`;
    await loadUsers();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to delete user.';
  } finally {
    busyId.value = null;
  }
};

onMounted(loadUsers);
</script>

<template>
  <div class="users-admin">
    <div class="page-header">
      <h1>Users</h1>
      <p>Accounts, roles and credit limits.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- Separate Normal Users vs Admin Users Tabs -->
    <div class="group-tabs">
      <button
        type="button"
        class="group-tab"
        :class="{ active: activeGroup === 'all' }"
        @click="activeGroup = 'all'"
      >
        All Users ({{ users.length }})
      </button>
      <button
        type="button"
        class="group-tab"
        :class="{ active: activeGroup === 'normal' }"
        @click="activeGroup = 'normal'"
      >
        Normal Users / និស្សិត ({{ normalUsersCount }})
      </button>
      <button
        type="button"
        class="group-tab"
        :class="{ active: activeGroup === 'admin' }"
        @click="activeGroup = 'admin'"
      >
        Admin Users / អ្នកគ្រប់គ្រង ({{ adminUsersCount }})
      </button>
    </div>

    <!-- Top Search & Role Filter Row -->
    <div class="filters-bar">
      <input
        v-model="search"
        type="text"
        placeholder="Search username or email"
      />
      <select v-model="selectedRole">
        <option value="">All roles</option>
        <option value="student">Student</option>
        <option value="admin">Admin</option>
        <option value="instructor">Instructor</option>
        <option value="applicant">Applicant</option>
      </select>
    </div>

    <!-- Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left Card: Users Table -->
      <section class="panel-card">
        <h2>
          {{
            activeGroup === 'admin'
              ? 'Admin users (អ្នកគ្រប់គ្រង)'
              : activeGroup === 'normal'
                ? 'Normal users (និស្សិត / បេក្ខជន)'
                : 'All users'
          }}
        </h2>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Max credit</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in filteredUsers" :key="`${user.account_table || 'users'}-${user.user_id}`">
                <td>{{ user.user_id }}</td>
                <td class="username-col">{{ user.user_name }}</td>
                <td>{{ user.email }}</td>
                <td>
                  <span class="pill" :class="rolePillClass(user.user_role)">
                    {{ formatRole(user.user_role) }}
                  </span>
                </td>
                <td>
                  {{
                    user.user_role === 'admin'
                      ? '—'
                      : (user.max_credit ?? 18)
                  }}
                </td>
                <td>
                  <div class="action-stack">
                    <button
                      type="button"
                      class="btn-sm gray"
                      @click="startEdit(user)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="btn-sm red"
                      :disabled="busyId === user.user_id"
                      @click="deleteUser(user)"
                    >
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!filteredUsers.length">
                <td colspan="6" class="empty-row">No users found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Create / Edit User Form -->
      <aside class="panel-card form-card">
        <div class="form-head">
          <h2>{{ editingId ? 'Edit user' : 'Create user' }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="submitUser" class="user-form">
          <div class="field">
            <label for="user-name">Username</label>
            <input
              id="user-name"
              v-model="form.user_name"
              type="text"
              placeholder="sok.dara"
              required
            />
          </div>

          <div class="field">
            <label for="user-email">Email</label>
            <input
              id="user-email"
              v-model="form.email"
              type="email"
              placeholder="sok.dara@example.com"
              required
            />
          </div>

          <div class="field">
            <label for="user-role">Role</label>
            <select id="user-role" v-model="form.user_role" required>
              <option value="student">Student</option>
              <option value="admin">Admin</option>
              <option value="instructor">Instructor</option>
              <option value="applicant">Applicant</option>
            </select>
          </div>

          <div class="field">
            <label for="user-credit">Max credit</label>
            <input
              id="user-credit"
              v-model.number="form.max_credit"
              type="number"
              min="0"
              max="36"
              :disabled="form.user_role === 'admin'"
              :placeholder="form.user_role === 'admin' ? '—' : '18'"
            />
          </div>

          <div class="field">
            <label for="user-pass">
              {{ editingId ? 'New password (optional)' : 'Password' }}
            </label>
            <input
              id="user-pass"
              v-model="form.password"
              type="password"
              minlength="6"
              :placeholder="
                editingId ? 'Leave blank to keep current' : 'Default: password123'
              "
            />
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? 'Saving...'
                : editingId
                  ? 'Save changes'
                  : 'Create user'
            }}
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.page-header {
  margin-bottom: 18px;
}
.page-header h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #2b1a17;
}
.page-header p {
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
.group-tabs {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.group-tab {
  padding: 9px 16px;
  border-radius: 10px;
  border: 1px solid #d8cdc6;
  background: #ffffff;
  color: #4a3a36;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
}
.group-tab:hover {
  background: #faf7f5;
  border-color: #9e3321;
}
.group-tab.active {
  background: #963424;
  border-color: #963424;
  color: #ffffff;
}
.filters-bar {
  display: grid;
  grid-template-columns: 2.15fr 1fr;
  gap: 20px;
  margin-bottom: 18px;
}
.filters-bar input,
.filters-bar select {
  height: 44px;
  padding: 0 14px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}
.filters-bar input:focus,
.filters-bar select:focus,
.field input:focus,
.field select:focus {
  border-color: #9e3321;
  background: #ffffff;
}
.workspace-grid {
  display: grid;
  grid-template-columns: 2.15fr 1fr;
  gap: 20px;
  align-items: start;
}
.panel-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 16px;
  padding: 22px;
}
.panel-card h2 {
  margin: 0 0 16px;
  font-size: 18px;
  font-weight: 700;
  color: #2b1a17;
}
.table-wrap {
  border: 1px solid #eee5df;
  border-radius: 10px;
  overflow-x: auto;
}
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
thead th {
  background: #f5c38a;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  white-space: nowrap;
}
tbody td {
  padding: 14px;
  border-bottom: 1px solid #eee5df;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
.username-col {
  font-weight: 600;
}
.pill {
  display: inline-block;
  border: 1px solid;
  border-radius: 999px;
  padding: 2px 12px;
  font-size: 12px;
  font-weight: 600;
}
.pill.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.pill.gold {
  color: #6b5200;
  border-color: #8a6b00;
}
.pill.gray {
  color: #6e5e59;
  border-color: #ccbfb8;
}
.action-stack {
  display: flex;
  flex-direction: column;
  gap: 6px;
  width: 74px;
}
.btn-sm {
  width: 100%;
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 6px 10px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
}
.btn-sm.gray {
  color: #2b1a17;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.form-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.form-head h2 {
  margin: 0;
}
.cancel-link {
  background: none;
  border: none;
  color: #9e3321;
  font-size: 13px;
  font-weight: 600;
  text-decoration: underline;
  cursor: pointer;
}
.user-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.field label {
  font-size: 13px;
  font-weight: 600;
  color: #2b1a17;
}
.field input,
.field select {
  height: 44px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 14px;
  color: #2b1a17;
  outline: none;
}
.field input:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-submit {
  margin-top: 4px;
  height: 46px;
  width: 100%;
  background: #9e3321;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-submit:hover:not(:disabled) {
  background: #7a2414;
}
.btn-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}
.empty-row {
  text-align: center;
  color: #6e5e59;
  padding: 22px;
}
@media (max-width: 1024px) {
  .filters-bar,
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>