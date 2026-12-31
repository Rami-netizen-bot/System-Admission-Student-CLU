<script setup lang="ts">
import { computed, inject, onMounted, reactive, ref, type Ref } from "vue";
import api from "../../services/api";

const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

type AccountTab = "all" | "users" | "admins";

interface UserRecord {
  user_id: number;
  user_name: string;
  email: string;
  user_role: "admin" | "student" | "instructor" | "applicant" | string;
  max_credit: number | null;
  account_table: "admins" | "users";
  created_at?: string;
}

const users = ref<UserRecord[]>([]);
const loading = ref(false);
const saving = ref(false);
const busyKey = ref<string | null>(null);

const activeTab = ref<AccountTab>("all");
const search = ref("");
const filterRole = ref("");

const feedback = ref("");
const isError = ref(false);

const editingUser = ref<UserRecord | null>(null);

const form = reactive({
  user_name: "",
  email: "",
  user_role: "student",
  max_credit: 18 as number | null,
  password: "",
});

const isKm = computed(() => lang.value === "KM");

const extractError = (err: any, fallback: string): string => {
  const errors = err?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
    if (first) return String(first);
  }
  return err?.response?.data?.error || err?.response?.data?.message || fallback;
};

const loadUsers = async () => {
  loading.value = true;
  try {
    const { data } = await api.get("/users");
    users.value = data?.data || data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractError(
      err,
      isKm.value ? "មិនអាចទាញយកបញ្ជីអ្នកប្រើប្រាស់បានទេ។" : "Failed to load users."
    );
  } finally {
    loading.value = false;
  }
};

const stats = computed(() => {
  const all = users.value.length;
  const admins = users.value.filter((u) => u.account_table === "admins" || u.user_role === "admin").length;
  const normal = all - admins;
  const students = users.value.filter((u) => u.user_role === "student").length;
  return { all, admins, normal, students };
});

const filteredUsers = computed(() => {
  const q = search.value.trim().toLowerCase();
  return users.value.filter((u) => {
    if (activeTab.value === "admins" && u.account_table !== "admins") return false;
    if (activeTab.value === "users" && u.account_table !== "users") return false;
    if (filterRole.value && u.user_role !== filterRole.value) return false;
    if (!q) return true;
    return (
      (u.user_name || "").toLowerCase().includes(q) ||
      (u.email || "").toLowerCase().includes(q) ||
      String(u.user_id).includes(q)
    );
  });
});

const rowKey = (u: UserRecord) => `${u.account_table}-${u.user_id}`;

const getInitials = (name?: string) => {
  const parts = String(name || "U").trim().split(/\s+/);
  if (parts.length >= 2) return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
  return String(name || "U").slice(0, 2).toUpperCase();
};

const roleLabel = (role: string) => {
  const mapEn: Record<string, string> = {
    admin: "Admin",
    student: "Student",
    instructor: "Instructor",
    applicant: "Applicant",
  };
  const mapKm: Record<string, string> = {
    admin: "អ្នកគ្រប់គ្រង",
    student: "និស្សិត",
    instructor: "សាស្ត្រាចារ្យ",
    applicant: "បេក្ខជន",
  };
  return isKm.value ? mapKm[role] || role : mapEn[role] || role;
};

const resetForm = () => {
  editingUser.value = null;
  form.user_name = "";
  form.email = "";
  form.user_role = "student";
  form.max_credit = 18;
  form.password = "";
};

const startEdit = (u: UserRecord) => {
  editingUser.value = u;
  form.user_name = u.user_name || "";
  form.email = u.email || "";
  form.user_role = u.user_role || "student";
  form.max_credit = u.max_credit ?? 18;
  form.password = "";
  isError.value = false;
  feedback.value = isKm.value
    ? `កំពុងកែប្រែគណនី៖ ${u.user_name}`
    : `Editing account: ${u.user_name}`;
};

const submitUser = async () => {
  if (!form.user_name.trim() || !form.email.trim()) {
    isError.value = true;
    feedback.value = isKm.value
      ? "សូមបំពេញឈ្មោះ និងអ៊ីមែលឱ្យបានត្រឹមត្រូវ។"
      : "Username and email are required.";
    return;
  }

  saving.value = true;
  feedback.value = "";
  isError.value = false;

  try {
    if (editingUser.value) {
      const payload: Record<string, any> = {
        account_table: editingUser.value.account_table,
        user_name: form.user_name.trim(),
        email: form.email.trim(),
      };
      if (editingUser.value.account_table !== "admins") {
        payload.user_role = form.user_role;
        payload.max_credit = Number(form.max_credit ?? 18);
      }
      if (form.password.trim()) {
        payload.password = form.password.trim();
      }

      const { data } = await api.put(`/users/${editingUser.value.user_id}`, payload);
      feedback.value =
        data?.message || (isKm.value ? "កែប្រែគណនីជោគជ័យ។" : "User updated successfully.");
    } else {
      const payload: Record<string, any> = {
        user_name: form.user_name.trim(),
        email: form.email.trim(),
        user_role: form.user_role,
        max_credit: form.user_role === "admin" ? null : Number(form.max_credit ?? 18),
      };
      if (form.password.trim()) {
        payload.password = form.password.trim();
      }

      const { data } = await api.post("/users", payload);
      feedback.value =
        data?.message || (isKm.value ? "បង្កើតគណនីជោគជ័យ។" : "User created successfully.");
    }

    resetForm();
    await loadUsers();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractError(
      err,
      isKm.value ? "មិនអាចរក្សាទុកទិន្នន័យបានទេ។" : "Failed to save user."
    );
  } finally {
    saving.value = false;
  }
};

const deleteUser = async (u: UserRecord) => {
  const msg = isKm.value
    ? `តើអ្នកពិតជាចង់លុបគណនី "${u.user_name}" មែនទេ?`
    : `Delete account "${u.user_name}"?`;
  if (!confirm(msg)) return;

  const key = rowKey(u);
  busyKey.value = key;
  feedback.value = "";
  isError.value = false;

  try {
    const { data } = await api.delete(`/users/${u.user_id}`, {
      params: { account_table: u.account_table },
    });
    if (editingUser.value && rowKey(editingUser.value) === key) {
      resetForm();
    }
    feedback.value =
      data?.message || (isKm.value ? "លុបគណនីជោគជ័យ។" : "User deleted successfully.");
    await loadUsers();
  } catch (err: any) {
    isError.value = true;
    feedback.value = extractError(
      err,
      isKm.value ? "មិនអាចលុបគណនីនេះបានទេ។" : "Failed to delete user."
    );
  } finally {
    busyKey.value = null;
  }
};

onMounted(loadUsers);
</script>

<template>
  <div class="users-admin">
    <!-- Hero Header -->
    <header class="hero-header">
      <div class="hero-copy">
        <span class="hero-kicker">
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
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          {{ isKm ? "ការគ្រប់គ្រងប្រព័ន្ធ · ២០២៦–២០២៧" : "SYSTEM ADMINISTRATION · 2026–2027" }}
        </span>
        <h1>{{ isKm ? "គ្រប់គ្រងអ្នកប្រើប្រាស់" : "Users & access control" }}</h1>
        <p>
          {{
            isKm
              ? "គ្រប់គ្រងគណនីអ្នកប្រើប្រាស់ តួនាទី សិទ្ធិប្រើប្រាស់ និងកម្រិតក្រេឌីតសិក្សា។"
              : "Manage portal accounts, roles, admin access, and student credit limits."
          }}
        </p>
      </div>
    </header>

    <!-- KPI Summary Strip -->
    <section class="stats-strip">
      <div class="stat-tile">
        <span class="stat-label">{{ isKm ? "គណនីសរុប" : "TOTAL ACCOUNTS" }}</span>
        <strong class="stat-value">{{ stats.all }}</strong>
        <span class="stat-foot">{{ isKm ? "អ្នកប្រើប្រាស់ទាំងអស់" : "All registered accounts" }}</span>
      </div>

      <div class="stat-tile accent-green">
        <span class="stat-label">{{ isKm ? "អ្នកប្រើប្រាស់ធម្មតា" : "NORMAL USERS" }}</span>
        <strong class="stat-value">{{ stats.normal }}</strong>
        <span class="stat-foot">{{ isKm ? "និស្សិត បេក្ខជន និងសាស្ត្រាចារ្យ" : "Students, applicants & faculty" }}</span>
      </div>

      <div class="stat-tile accent-gold">
        <span class="stat-label">{{ isKm ? "និស្សិតសកម្ម" : "STUDENTS" }}</span>
        <strong class="stat-value">{{ stats.students }}</strong>
        <span class="stat-foot">{{ isKm ? "គណនីតួនាទីជានិស្សិត" : "Assigned student role" }}</span>
      </div>

      <div class="stat-tile accent-maroon">
        <span class="stat-label">{{ isKm ? "អ្នកគ្រប់គ្រង (ADMIN)" : "ADMIN USERS" }}</span>
        <strong class="stat-value">{{ stats.admins }}</strong>
        <span class="stat-foot">{{ isKm ? "សិទ្ធិគ្រប់គ្រងប្រព័ន្ធពេញលេញ" : "Full console access" }}</span>
      </div>
    </section>

    <!-- Feedback Banner -->
    <div v-if="feedback" class="alert-banner" :class="{ error: isError }">
      <span class="alert-dot"></span>
      <span>{{ feedback }}</span>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="workspace-grid">
      <!-- LEFT COLUMN: 3-Tab Pill Switcher + Users Table -->
      <div class="left-column">
        <div class="tab-bar" role="tablist">
          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'all' }"
            @click="activeTab = 'all'"
          >
            <span>{{ isKm ? "ទាំងអស់" : "All Users" }}</span>
            <span class="tab-count">{{ stats.all }}</span>
          </button>

          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'users' }"
            @click="activeTab = 'users'"
          >
            <span>{{ isKm ? "អ្នកប្រើប្រាស់ / និស្សិត" : "Normal Users" }}</span>
            <span class="tab-count">{{ stats.normal }}</span>
          </button>

          <button
            type="button"
            role="tab"
            class="tab-pill"
            :class="{ active: activeTab === 'admins' }"
            @click="activeTab = 'admins'"
          >
            <span>{{ isKm ? "អ្នកគ្រប់គ្រង (Admin)" : "Admin Users" }}</span>
            <span class="tab-count">{{ stats.admins }}</span>
          </button>
        </div>

        <section class="panel-card list-card">
          <div class="card-head">
            <div>
              <h2>{{ isKm ? "បញ្ជីអ្នកប្រើប្រាស់" : "All users" }}</h2>
              <p class="card-sub">
                {{
                  isKm
                    ? "ស្វែងរកតាមឈ្មោះ អ៊ីមែល ឬត្រងតាមតួនាទី។"
                    : "Search by username or email, or filter by portal role."
                }}
              </p>
            </div>
            <span class="count-badge">
              {{ filteredUsers.length }} {{ isKm ? "គណនី" : "accounts" }}
            </span>
          </div>

          <!-- Search + Role Filter Toolbar -->
          <div class="filters-row">
            <div class="search-box">
              <svg
                class="search-ic"
                width="16"
                height="16"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <circle cx="11" cy="11" r="7" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
              </svg>
              <input
                v-model="search"
                type="text"
                :placeholder="isKm ? 'ស្វែងរកឈ្មោះ ឬអ៊ីមែល...' : 'Search username or email...'"
              />
            </div>

            <select v-model="filterRole">
              <option value="">{{ isKm ? "គ្រប់តួនាទី" : "All roles" }}</option>
              <option value="admin">{{ isKm ? "អ្នកគ្រប់គ្រង (Admin)" : "Admin" }}</option>
              <option value="student">{{ isKm ? "និស្សិត (Student)" : "Student" }}</option>
              <option value="instructor">{{ isKm ? "សាស្ត្រាចារ្យ (Instructor)" : "Instructor" }}</option>
              <option value="applicant">{{ isKm ? "បេក្ខជន (Applicant)" : "Applicant" }}</option>
            </select>
          </div>

          <!-- Users Table -->
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>{{ isKm ? "អ្នកប្រើប្រាស់" : "User" }}</th>
                  <th>{{ isKm ? "តួនាទី" : "Role" }}</th>
                  <th>{{ isKm ? "ក្រេឌីតអតិបរមា" : "Max credit" }}</th>
                  <th>{{ isKm ? "សកម្មភាព" : "Action" }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loading">
                  <td colspan="5" class="empty-row">
                    {{ isKm ? "កំពុងទាញយកទិន្នន័យ..." : "Loading users..." }}
                  </td>
                </tr>

                <tr v-else v-for="u in filteredUsers" :key="rowKey(u)">
                  <td class="id-cell">#{{ u.user_id }}</td>
                  <td>
                    <div class="user-cell">
                      <span
                        class="avatar-badge"
                        :class="u.account_table === 'admins' ? 'is-admin' : ''"
                      >
                        {{ getInitials(u.user_name) }}
                      </span>
                      <div class="user-meta">
                        <strong class="primary-txt">{{ u.user_name }}</strong>
                        <span class="sub-txt">{{ u.email }}</span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="role-pill" :class="`role-${u.user_role}`">
                      {{ roleLabel(u.user_role) }}
                    </span>
                  </td>
                  <td>
                    <span v-if="u.max_credit !== null" class="credit-pill">
                      {{ u.max_credit }} {{ isKm ? "ក្រេឌីត" : "cr" }}
                    </span>
                    <span v-else class="muted-dash">—</span>
                  </td>
                  <td class="actions-cell">
                    <button type="button" class="btn-sm edit" @click="startEdit(u)">
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                      </svg>
                      <span>{{ isKm ? "កែប្រែ" : "Edit" }}</span>
                    </button>

                    <button
                      type="button"
                      class="btn-sm delete"
                      :disabled="busyKey === rowKey(u)"
                      @click="deleteUser(u)"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      >
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                      </svg>
                      <span>{{ isKm ? "លុប" : "Delete" }}</span>
                    </button>
                  </td>
                </tr>

                <tr v-if="!loading && !filteredUsers.length">
                  <td colspan="5" class="empty-row">
                    {{ isKm ? "រកមិនឃើញអ្នកប្រើប្រាស់ទេ។" : "No users match your filter." }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <!-- RIGHT COLUMN: Sticky Create / Edit User Card -->
      <aside class="panel-card form-card">
        <div class="form-banner">
          <div class="form-banner-left">
            <span class="form-badge-ic">{{ editingUser ? "✎" : "+" }}</span>
            <div>
              <h2>
                {{
                  editingUser
                    ? isKm
                      ? "កែប្រែអ្នកប្រើប្រាស់"
                      : "Edit user"
                    : isKm
                      ? "បង្កើតអ្នកប្រើប្រាស់ថ្មី"
                      : "Create user"
                }}
              </h2>
              <p>
                {{
                  editingUser
                    ? isKm
                      ? "ធ្វើបច្ចុប្បន្នភាពព័ត៌មាន និងសិទ្ធិគណនី"
                      : "Update account profile & permissions"
                    : isKm
                      ? "បន្ថែមគណនីនិស្សិត សាស្ត្រាចារ្យ ឬ Admin"
                      : "Add a student, faculty, or admin account"
                }}
              </p>
            </div>
          </div>

          <button
            v-if="editingUser"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            {{ isKm ? "បោះបង់" : "Cancel" }}
          </button>
        </div>

        <form @submit.prevent="submitUser" class="side-form" autocomplete="off">
          <div class="field">
            <label>{{ isKm ? "ឈ្មោះអ្នកប្រើប្រាស់" : "Username" }}</label>
            <input
              v-model="form.user_name"
              type="text"
              autocomplete="off"
              :placeholder="isKm ? 'ឧ. Sok Dara' : 'e.g. Sok Dara'"
              required
            />
          </div>

          <div class="field">
            <label>{{ isKm ? "អ៊ីមែល" : "Email" }}</label>
            <input
              v-model="form.email"
              type="email"
              autocomplete="off"
              placeholder="sok.dara@chenla.edu.kh"
              required
            />
          </div>

          <div class="grid-2">
            <div class="field">
              <label>{{ isKm ? "តួនាទី" : "Role" }}</label>
              <select
                v-model="form.user_role"
                :disabled="editingUser?.account_table === 'admins'"
              >
                <option value="student">{{ isKm ? "និស្សិត" : "Student" }}</option>
                <option value="applicant">{{ isKm ? "បេក្ខជន" : "Applicant" }}</option>
                <option value="instructor">{{ isKm ? "សាស្ត្រាចារ្យ" : "Instructor" }}</option>
                <option v-if="!editingUser || editingUser.account_table === 'admins'" value="admin">
                  {{ isKm ? "អ្នកគ្រប់គ្រង (Admin)" : "Admin" }}
                </option>
              </select>
            </div>

            <div class="field">
              <label>{{ isKm ? "ក្រេឌីតអតិបរមា" : "Max credit" }}</label>
              <input
                v-model.number="form.max_credit"
                type="number"
                min="0"
                max="36"
                :disabled="form.user_role === 'admin'"
                placeholder="18"
              />
            </div>
          </div>

          <div class="field">
            <label>
              {{ isKm ? "ពាក្យសម្ងាត់" : "Password" }}
              <span class="optional-hint">
                {{
                  editingUser
                    ? isKm
                      ? "(ទុកទំនេរបើមិនប្ដូរ)"
                      : "(leave blank to keep)"
                    : isKm
                      ? "(លំនាំដើម: password123)"
                      : "(default: password123)"
                }}
              </span>
            </label>
            <input
              v-model="form.password"
              type="password"
              autocomplete="new-password"
              minlength="6"
              placeholder="••••••••"
            />
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <span>
              {{
                saving
                  ? isKm
                    ? "កំពុងរក្សាទុក..."
                    : "Saving..."
                  : editingUser
                    ? isKm
                      ? "រក្សាទុកការកែប្រែ"
                      : "Save changes"
                    : isKm
                      ? "បង្កើតអ្នកប្រើប្រាស់"
                      : "Create user"
              }}
            </span>
          </button>
        </form>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.users-admin {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.hero-kicker {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #9e6b24;
  background: #fbf3df;
  padding: 5px 11px;
  border-radius: 999px;
  margin-bottom: 6px;
}

.hero-copy h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: #2b1a17;
}

.hero-copy p {
  margin: 5px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

/* KPI Strip */
.stats-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.stat-tile {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-top: 3px solid #cbbcb4;
  border-radius: 14px;
  padding: 15px 17px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}

.stat-tile.accent-green {
  border-top-color: #16a34a;
}
.stat-tile.accent-gold {
  border-top-color: #d97706;
}
.stat-tile.accent-maroon {
  border-top-color: #7b1e22;
}

.stat-label {
  font-size: 11px;
  font-weight: 700;
  color: #7c6a63;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.stat-value {
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
}
.stat-foot {
  font-size: 12px;
  color: #94847d;
}

/* Alert */
.alert-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}
.alert-banner.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}
.alert-dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: currentColor;
}

/* Workspace */
.workspace-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 20px;
  align-items: start;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}

/* Pill Tab Bar */
.tab-bar {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 14px;
  padding: 6px;
  box-shadow: 0 3px 12px rgba(43, 26, 23, 0.03);
}

.tab-pill {
  height: 42px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: #5c4b45;
  font-size: 13px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.tab-pill:hover {
  background: #f7f3ef;
}

.tab-pill.active {
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  box-shadow: 0 4px 10px rgba(107, 29, 29, 0.22);
}

.tab-count {
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 999px;
  background: rgba(0, 0, 0, 0.08);
}

.tab-pill.active .tab-count {
  background: rgba(255, 255, 255, 0.2);
}

.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(43, 26, 23, 0.04);
}

.list-card {
  padding: 20px 22px;
}

.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}

.card-head h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #2b1a17;
}
.card-sub {
  margin: 3px 0 0;
  font-size: 12.5px;
  color: #82726b;
}

.count-badge {
  background: #fbf3df;
  border: 1px solid #edd9b0;
  color: #9e6b24;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
}

/* Filters */
.filters-row {
  display: grid;
  grid-template-columns: 1.7fr 0.85fr;
  gap: 10px;
  margin-bottom: 16px;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
}

.search-ic {
  position: absolute;
  left: 13px;
  color: #9a8a82;
  pointer-events: none;
}

.search-box input,
.filters-row select {
  width: 100%;
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}

.search-box input {
  padding-left: 38px;
}

.search-box input:focus,
.filters-row select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

/* Table */
.table-wrap {
  border: 1px solid #eee5df;
  border-radius: 12px;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}

thead th {
  background: #f2c47d;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  white-space: nowrap;
}

tbody td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1e9e4;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
tbody tr:hover {
  background: #fdfaf7;
}

.id-cell {
  font-weight: 700;
  color: #7c6a63;
  font-size: 12.5px;
  white-space: nowrap;
}

.user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.avatar-badge {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: #f5efe9;
  color: #5c4b45;
  font-size: 12px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.avatar-badge.is-admin {
  background: #7b1e22;
  color: #f0c05a;
}

.user-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.25;
}

.primary-txt {
  font-weight: 700;
  color: #1f1a17;
}

.sub-txt {
  font-size: 12px;
  color: #7c6a63;
}

.role-pill {
  display: inline-block;
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  text-transform: capitalize;
  white-space: nowrap;
}

.role-admin {
  background: #fbeee9;
  color: #8b2619;
  border: 1px solid #f2cfc6;
}

.role-student {
  background: #ecfdf5;
  color: #15803d;
  border: 1px solid #bbf7d0;
}

.role-instructor {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.role-applicant {
  background: #fbf3df;
  color: #9e6b24;
  border: 1px solid #edd9b0;
}

.credit-pill {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  color: #4a3a36;
  background: #f5f1ee;
  padding: 4px 10px;
  border-radius: 8px;
  white-space: nowrap;
}

.muted-dash {
  color: #a89b94;
}

.actions-cell {
  white-space: nowrap;
}

.btn-sm {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #ffffff;
  border: 1px solid #d2c6bf;
  border-radius: 8px;
  padding: 6px 10px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  margin-right: 6px;
  transition: all 0.14s ease;
}
.btn-sm:last-child {
  margin-right: 0;
}
.btn-sm.edit {
  color: #2b1a17;
}
.btn-sm.edit:hover {
  background: #f5f0ec;
}
.btn-sm.delete {
  color: #b91c1c;
  border-color: #fca5a5;
}
.btn-sm.delete:hover {
  background: #fef2f2;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.empty-row {
  text-align: center;
  padding: 30px 14px;
  color: #82726b;
}

/* Right Form Card */
.form-card {
  overflow: hidden;
  position: sticky;
  top: 86px;
}

.form-banner {
  background: linear-gradient(135deg, #963424 0%, #6b1d1d 100%);
  color: #ffffff;
  padding: 16px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.form-banner-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.form-badge-ic {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  font-size: 18px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.form-banner h2 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
}
.form-banner p {
  margin: 2px 0 0;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.82);
}

.cancel-link {
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  padding: 5px 11px;
  border-radius: 8px;
  cursor: pointer;
}

.side-form {
  padding: 20px;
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
  font-size: 12.5px;
  font-weight: 700;
  color: #4a3a36;
}

.optional-hint {
  font-weight: 500;
  color: #8c7b74;
  font-size: 11.5px;
}

.field input,
.field select {
  height: 42px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #dcd1ca;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
}

.field input:focus,
.field select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.field input:disabled,
.field select:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.btn-submit {
  margin-top: 6px;
  height: 44px;
  width: 100%;
  background: linear-gradient(135deg, #7b1e22 0%, #5c1317 100%);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(107, 29, 29, 0.22);
}

.btn-submit:hover:not(:disabled) {
  opacity: 0.92;
}

.btn-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

@media (max-width: 1100px) {
  .stats-strip {
    grid-template-columns: repeat(2, 1fr);
  }
  .workspace-grid {
    grid-template-columns: 1fr;
  }
  .form-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .stats-strip,
  .tab-bar,
  .filters-row,
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>