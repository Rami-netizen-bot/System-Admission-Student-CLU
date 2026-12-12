<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import api from '../../services/api';

const classrooms = ref<any[]>([]);
const editingId = ref<number | null>(null);
const saving = ref(false);
const busyId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

const form = reactive({
  room_number: '',
  building: '',
  capacity: 60,
  equipment: '',
});

const stats = computed(() => {
  const roomsCount = classrooms.value.length;
  const buildingsCount = new Set(
    classrooms.value
      .map((c) => (c.building || '').trim().toLowerCase())
      .filter(Boolean)
  ).size;
  const totalCapacity = classrooms.value.reduce(
    (sum, c) => sum + Number(c.capacity || 0),
    0
  );

  return {
    rooms: roomsCount,
    buildings: buildingsCount,
    capacity: totalCapacity,
  };
});

const loadClassrooms = async () => {
  try {
    const res = await api.get('/classrooms');
    classrooms.value = res.data.data || [];
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message || 'Unable to load classrooms from server.';
  }
};

const resetForm = () => {
  editingId.value = null;
  form.room_number = '';
  form.building = '';
  form.capacity = 60;
  form.equipment = '';
};

const startEdit = (room: any) => {
  editingId.value = room.id;
  form.room_number = room.room_number || '';
  form.building = room.building || '';
  form.capacity = Number(room.capacity || 60);
  form.equipment = room.equipment || '';
  feedback.value = '';
  isError.value = false;
};

const submitClassroom = async () => {
  if (!form.room_number.trim() || !form.building.trim()) return;
  saving.value = true;
  feedback.value = '';
  isError.value = false;

  const payload = {
    room_number: form.room_number.trim(),
    building: form.building.trim(),
    capacity: Number(form.capacity),
    equipment: form.equipment.trim() || null,
  };

  try {
    if (editingId.value) {
      await api.put(`/classrooms/${editingId.value}`, payload);
      feedback.value = `Updated classroom ${payload.room_number}.`;
    } else {
      await api.post('/classrooms', payload);
      feedback.value = `Added classroom ${payload.room_number}.`;
    }
    resetForm();
    await loadClassrooms();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Could not save classroom.';
  } finally {
    saving.value = false;
  }
};

const deleteClassroom = async (room: any) => {
  if (!confirm(`Delete room "${room.room_number}" (${room.building})?`)) return;
  busyId.value = room.id;
  feedback.value = '';
  isError.value = false;

  try {
    await api.delete(`/classrooms/${room.id}`);
    if (editingId.value === room.id) resetForm();
    feedback.value = `Deleted classroom ${room.room_number}.`;
    await loadClassrooms();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to delete classroom (it may be assigned to active course schedules).';
  } finally {
    busyId.value = null;
  }
};

onMounted(loadClassrooms);
</script>

<template>
  <div class="classrooms-admin">
    <div class="page-header">
      <h1>Classrooms</h1>
      <p>Rooms, capacity and equipment.</p>
    </div>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <!-- 3 KPI Stat Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <b>{{ stats.rooms.toLocaleString() }}</b>
        <span>Rooms</span>
      </div>
      <div class="stat-card">
        <b>{{ stats.buildings.toLocaleString() }}</b>
        <span>Buildings</span>
      </div>
      <div class="stat-card">
        <b>{{ stats.capacity.toLocaleString() }}</b>
        <span>Total capacity</span>
      </div>
    </div>

    <!-- Two-Column Workspace -->
    <div class="workspace-grid">
      <!-- Left Card: All Classrooms Table -->
      <section class="panel-card">
        <h2>All classrooms</h2>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Room</th>
                <th>Building</th>
                <th>Capacity</th>
                <th>Equipment</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="room in classrooms" :key="room.id">
                <td class="room-col">{{ room.room_number }}</td>
                <td>{{ room.building }}</td>
                <td>{{ room.capacity }}</td>
                <td>{{ room.equipment || '—' }}</td>
                <td class="actions-cell">
                  <button
                    type="button"
                    class="btn-sm gray"
                    @click="startEdit(room)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="busyId === room.id"
                    @click="deleteClassroom(room)"
                  >
                    Delete
                  </button>
                </td>
              </tr>
              <tr v-if="!classrooms.length">
                <td colspan="5" class="empty-row">No classrooms found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Card: Add / Edit Classroom Form -->
      <aside class="panel-card form-card">
        <div class="form-head">
          <h2>{{ editingId ? 'Edit classroom' : 'Add classroom' }}</h2>
          <button
            v-if="editingId"
            type="button"
            class="cancel-link"
            @click="resetForm"
          >
            Cancel
          </button>
        </div>

        <form @submit.prevent="submitClassroom" class="room-form">
          <div class="field">
            <label for="room-number">Room number</label>
            <input
              id="room-number"
              v-model="form.room_number"
              type="text"
              placeholder="e.g. A-101"
              required
            />
          </div>

          <div class="field">
            <label for="room-building">Building</label>
            <input
              id="room-building"
              v-model="form.building"
              type="text"
              placeholder="e.g. Building A"
              required
            />
          </div>

          <div class="field">
            <label for="room-capacity">Capacity</label>
            <input
              id="room-capacity"
              v-model.number="form.capacity"
              type="number"
              min="1"
              max="1000"
              placeholder="60"
              required
            />
          </div>

          <div class="field">
            <label for="room-equipment">Equipment</label>
            <input
              id="room-equipment"
              v-model="form.equipment"
              type="text"
              placeholder="e.g. Projector, whiteboard"
            />
          </div>

          <button type="submit" class="btn-submit" :disabled="saving">
            {{
              saving
                ? 'Saving...'
                : editingId
                  ? 'Save changes'
                  : 'Add classroom'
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
.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  margin-bottom: 20px;
}
.stat-card {
  background: #ffffff;
  border: 1px solid #e3d9d4;
  border-radius: 14px;
  padding: 18px 20px;
}
.stat-card b {
  display: block;
  font-size: 26px;
  font-weight: 700;
  color: #2b1a17;
}
.stat-card span {
  font-size: 13px;
  color: #6e5e59;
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
  background: #faf7f5;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 12px 14px;
  border-bottom: 1px solid #e3d9d4;
}
tbody td {
  padding: 14px;
  border-bottom: 1px solid #eee5df;
  vertical-align: middle;
}
tbody tr:last-child td {
  border-bottom: none;
}
.room-col {
  font-weight: 600;
  white-space: nowrap;
}
.actions-cell {
  white-space: nowrap;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 7px 14px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  margin-right: 6px;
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
.room-form {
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
.field input {
  height: 44px;
  padding: 0 12px;
  background: #faf7f5;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 14px;
  color: #2b1a17;
  outline: none;
}
.field input:focus {
  border-color: #9e3321;
  background: #ffffff;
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
  .stats-grid,
  .workspace-grid {
    grid-template-columns: 1fr;
  }
}
</style>