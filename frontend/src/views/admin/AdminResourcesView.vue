<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../services/api';

const programs = ref<any[]>([]);
const courses = ref<any[]>([]);
const instructors = ref<any[]>([]);
const classrooms = ref<any[]>([]);
const schedules = ref<any[]>([]);
const message = ref('');
const messageType = ref<'success' | 'error'>('success');
const saving = ref(false);

const programTranslations: Record<string, string> = {
  'Computer Science': 'វិទ្យាសាស្ត្រកុំព្យូទ័រ',
  'Information Technology': 'ព័ត៌មានវិទ្យា',
  'Business Administration': 'គ្រប់គ្រងពាណិជ្ជកម្ម',
  'Accounting & Finance': 'គណនេយ្យ និងហិរញ្ញវត្ថុ',
  'English Literature': 'អក្សរសាស្ត្រអង់គ្លេស',
  'Law & Public Administration': 'នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ',
};

const programLabel = (name?: string) => (name ? programTranslations[name] || name : '');

// Top creation forms
const instForm = ref({ program_id: '', name: '', phone: '' });
const roomForm = ref({ building: '', room_number: '', capacity: 35 });
const schedForm = ref({
  subject_name: '',
  instructor_id: '' as number | string,
  classroom_id: '',
  degree_level: 'bachelor',
  day_of_week: 1,
  start_time: '08:00',
  end_time: '10:00',
});

// Global Edit mode & editable row drafts
const isEditMode = ref(false);
const editInstructors = ref<Record<number, { program_id: number | string; name: string; phone: string }>>({});
const editClassrooms = ref<Record<number, { building: string; room_number: string; capacity: number }>>({});
const editSchedules = ref<Record<number, { subject_name: string; instructor_id: number | string; classroom_id: number | string; degree_level: string; day_of_week: number; start_time: string; end_time: string }>>({});

// Row selection for top-right Delete
const selectedInstructorIds = ref<number[]>([]);
const selectedClassroomIds = ref<number[]>([]);
const selectedScheduleIds = ref<number[]>([]);

const degreeLabels: Record<string, string> = {
  bachelor: 'បរិញ្ញាបត្រ',
  associate: 'បរិញ្ញាបត្ររង',
  master: 'បរិញ្ញាបត្រជាន់ខ្ពស់',
};

const dayNames: Record<number, string> = {
  1: 'ចន្ទ', 2: 'អង្គារ', 3: 'ពុធ', 4: 'ព្រហស្បតិ៍', 5: 'សុក្រ', 6: 'សៅរ៍', 7: 'អាទិត្យ',
};

const setMsg = (text: string, type: 'success' | 'error' = 'success') => {
  message.value = text;
  messageType.value = type;
};

const loadAll = async () => {
  const [p, c, i, r, s] = await Promise.all([
    api.get('/programs'),
    api.get('/courses'),
    api.get('/instructors'),
    api.get('/classrooms'),
    api.get('/course-schedules'),
  ]);
  programs.value = p.data.data || [];
  courses.value = c.data.data || [];
  instructors.value = i.data.data || [];
  classrooms.value = r.data.data || [];
  schedules.value = s.data.data || [];
};

const toggleSelect = (list: number[], id: number) => {
  const idx = list.indexOf(id);
  if (idx >= 0) list.splice(idx, 1);
  else list.push(id);
};

// Individual add buttons (still work if Admin clicks បន្ថែម)
const addInstructor = async () => {
  try {
    await api.post('/instructors', instForm.value);
    instForm.value = { program_id: '', name: '', phone: '' };
    setMsg('បន្ថែមសាស្ត្រាចារ្យជោគជ័យ');
    await loadAll();
  } catch (e: any) {
    setMsg(e.response?.data?.error || e.response?.data?.message || 'មានកំហុស', 'error');
  }
};

const addClassroom = async () => {
  try {
    await api.post('/classrooms', roomForm.value);
    roomForm.value = { building: '', room_number: '', capacity: 35 };
    setMsg('បន្ថែមបន្ទប់រៀនជោគជ័យ');
    await loadAll();
  } catch (e: any) {
    setMsg(e.response?.data?.error || e.response?.data?.message || 'មានកំហុស', 'error');
  }
};

const addSchedule = async () => {
  try {
    await api.post('/course-schedules', {
      ...schedForm.value,
      instructor_id: schedForm.value.instructor_id || null,
    });
    schedForm.value.subject_name = '';
    setMsg('បន្ថែមកាលវិភាគជោគជ័យ');
    await loadAll();
  } catch (e: any) {
    setMsg(e.response?.data?.error || e.response?.data?.message || 'ជាន់ម៉ោង ឬមានកំហុស', 'error');
  }
};

// Top-right toolbar: Edit
const handleEditClick = () => {
  if (isEditMode.value) {
    isEditMode.value = false;
    setMsg('បានបោះបង់ការកែប្រែ');
    return;
  }

  if (instructors.value.length === 0 && classrooms.value.length === 0 && schedules.value.length === 0) {
    setMsg('មិនទាន់មានទិន្នន័យសម្រាប់កែប្រែទេ', 'error');
    return;
  }

  const instDraft: typeof editInstructors.value = {};
  for (const i of instructors.value) {
    instDraft[i.id] = {
      program_id: i.program_id || '',
      name: i.name || '',
      phone: i.phone || '',
    };
  }
  editInstructors.value = instDraft;

  const roomDraft: typeof editClassrooms.value = {};
  for (const r of classrooms.value) {
    roomDraft[r.id] = {
      building: r.building || '',
      room_number: r.room_number || '',
      capacity: Number(r.capacity || 35),
    };
  }
  editClassrooms.value = roomDraft;

  const schedDraft: typeof editSchedules.value = {};
  for (const s of schedules.value) {
    schedDraft[s.id] = {
      subject_name: s.subject_name || (s.course ? `${s.course.code} - ${s.course.title}` : ''),
      instructor_id: s.instructor_id || '',
      classroom_id: s.classroom_id || '',
      degree_level: s.degree_level || 'bachelor',
      day_of_week: Number(s.day_of_week || 1),
      start_time: String(s.start_time || '08:00').slice(0, 5),
      end_time: String(s.end_time || '10:00').slice(0, 5),
    };
  }
  editSchedules.value = schedDraft;

  isEditMode.value = true;
  setMsg('កំពុងកែប្រែទិន្នន័យ — សូមកែព័ត៌មានរួចចុច Save ដើម្បីរក្សាទុក');
};

// Top-right toolbar: Save (saves new form entries AND/OR all edited rows)
const handleSaveClick = async () => {
  saving.value = true;
  try {
    let savedAnything = false;

    // 1. Save edited existing rows if in Edit Mode
    if (isEditMode.value) {
      for (const i of instructors.value) {
        const draft = editInstructors.value[i.id];
        if (draft) {
          await api.put(`/instructors/${i.id}`, draft);
          savedAnything = true;
        }
      }
      for (const r of classrooms.value) {
        const draft = editClassrooms.value[r.id];
        if (draft) {
          await api.put(`/classrooms/${r.id}`, draft);
          savedAnything = true;
        }
      }
      for (const s of schedules.value) {
        const draft = editSchedules.value[s.id];
        if (draft) {
          await api.put(`/course-schedules/${s.id}`, {
            ...draft,
            instructor_id: draft.instructor_id || null,
          });
          savedAnything = true;
        }
      }
      isEditMode.value = false;
    }

    // 2. Save any newly filled forms (Instructors, Classrooms, Schedules)
    if (instForm.value.name.trim() && instForm.value.program_id) {
      await api.post('/instructors', instForm.value);
      instForm.value = { program_id: '', name: '', phone: '' };
      savedAnything = true;
    }
    if (roomForm.value.building.trim() && roomForm.value.room_number.trim()) {
      await api.post('/classrooms', roomForm.value);
      roomForm.value = { building: '', room_number: '', capacity: 35 };
      savedAnything = true;
    }
    if (schedForm.value.subject_name.trim() && schedForm.value.classroom_id) {
      await api.post('/course-schedules', {
        ...schedForm.value,
        instructor_id: schedForm.value.instructor_id || null,
      });
      schedForm.value.subject_name = '';
      savedAnything = true;
    }

    if (!savedAnything) {
      setMsg('សូមបំពេញព័ត៌មាន ឬចុច Edit ជាមុនសិន រួចចុច Save', 'error');
    } else {
      setMsg('រក្សាទុកទិន្នន័យជោគជ័យ');
      await loadAll();
    }
  } catch (e: any) {
    setMsg(e.response?.data?.error || e.response?.data?.message || 'មានកំហុសក្នុងការរក្សាទុកទិន្នន័យ', 'error');
  } finally {
    saving.value = false;
  }
};

// Top-right toolbar: Delete selected rows
const handleDeleteClick = async () => {
  const totalSelected =
    selectedInstructorIds.value.length +
    selectedClassroomIds.value.length +
    selectedScheduleIds.value.length;

  if (totalSelected === 0) {
    setMsg('សូមធីកជ្រើសរើសទិន្នន័យក្នុងតារាងជាមុនសិន មុននឹងចុច Delete', 'error');
    return;
  }

  try {
    // Delete schedules first so classroom foreign keys don't block classroom deletion
    for (const id of [...selectedScheduleIds.value]) {
      await api.delete(`/course-schedules/${id}`);
    }
    for (const id of [...selectedInstructorIds.value]) {
      await api.delete(`/instructors/${id}`);
    }
    for (const id of [...selectedClassroomIds.value]) {
      await api.delete(`/classrooms/${id}`);
    }

    selectedScheduleIds.value = [];
    selectedInstructorIds.value = [];
    selectedClassroomIds.value = [];
    isEditMode.value = false;

    setMsg('លុបទិន្នន័យជោគជ័យ');
    await loadAll();
  } catch (e: any) {
    setMsg(e.response?.data?.error || 'មិនអាចលុបទិន្នន័យបានទេ (អាចកំពុងត្រូវបានប្រើប្រាស់ក្នុងកាលវិភាគ)', 'error');
  }
};

onMounted(loadAll);
</script>

<template>
  <div class="resources-page">
    <!-- Page Header with Top-Right Toolbar (Save / Delete / Edit) -->
    <header class="page-header">
      <div class="header-copy">
        <h2>ធនធានបង្រៀន និងកាលវិភាគ</h2>
        <p class="header-sub">គ្រប់គ្រងសាស្ត្រាចារ្យ បន្ទប់រៀន និងកាលវិភាគមុខវិជ្ជា (Instructors, Classrooms, Schedules)</p>
      </div>
      <div class="top-actions">
        <button type="button" class="btn-action btn-save" :disabled="saving" @click="handleSaveClick">
          {{ saving ? 'Saving...' : 'Save' }}
        </button>
        <button type="button" class="btn-action btn-delete" @click="handleDeleteClick">
          Delete
        </button>
        <button type="button" class="btn-action btn-edit" @click="handleEditClick">
          {{ isEditMode ? 'Cancel Edit' : 'Edit' }}
        </button>
      </div>
    </header>

    <div v-if="message" :class="['alert-banner', messageType]">
      <span class="alert-dot"></span>
      <span>{{ message }}</span>
    </div>

    <!-- 1. Instructors -->
    <section class="panel-card">
      <div class="card-head">
        <div class="card-title-wrap">
          <span class="step-badge">១</span>
          <div>
            <h3>សាស្ត្រាចារ្យ <span class="en-tag">Instructors</span></h3>
          </div>
        </div>
        <span class="count-pill">{{ instructors.length }} នាក់</span>
      </div>

      <form @submit.prevent="addInstructor" class="form-bar">
        <select v-model="instForm.program_id" class="field-ctrl" required>
          <option value="">-- ជ្រើសរើសជំនាញ --</option>
          <option v-for="p in programs" :key="p.id" :value="p.id">{{ programLabel(p.name) }}</option>
        </select>
        <input v-model="instForm.name" class="field-ctrl" placeholder="ឈ្មោះសាស្ត្រាចារ្យ" required />
        <input v-model="instForm.phone" class="field-ctrl" placeholder="លេខទូរសព្ទ" />
        <button type="submit" class="btn-add">+ បន្ថែម</button>
      </form>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th class="col-check">ជ្រើស</th>
              <th class="col-id">ID</th>
              <th>ឈ្មោះសាស្ត្រាចារ្យ</th>
              <th>ជំនាញ</th>
              <th>ទូរសព្ទ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="i in instructors" :key="i.id" :class="{ 'row-selected': selectedInstructorIds.includes(i.id) }">
              <td class="col-check">
                <input
                  type="checkbox"
                  class="row-check"
                  :checked="selectedInstructorIds.includes(i.id)"
                  @change="toggleSelect(selectedInstructorIds, i.id)"
                />
              </td>
              <td class="col-id">#{{ i.id }}</td>
              <template v-if="isEditMode && editInstructors[i.id]">
                <td><input v-model="editInstructors[i.id].name" class="inline-ctrl" required /></td>
                <td>
                  <select v-model="editInstructors[i.id].program_id" class="inline-ctrl" required>
                    <option v-for="p in programs" :key="p.id" :value="p.id">{{ programLabel(p.name) }}</option>
                  </select>
                </td>
                <td><input v-model="editInstructors[i.id].phone" class="inline-ctrl" /></td>
              </template>
              <template v-else>
                <td class="cell-strong">{{ i.name }}</td>
                <td><span class="badge-soft maroon">{{ programLabel(i.program?.name) || '—' }}</span></td>
                <td class="cell-muted">{{ i.phone || '—' }}</td>
              </template>
            </tr>
            <tr v-if="!instructors.length">
              <td colspan="5" class="empty-cell">មិនទាន់មានទិន្នន័យសាស្ត្រាចារ្យនៅឡើយទេ។</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 2. Classrooms -->
    <section class="panel-card">
      <div class="card-head">
        <div class="card-title-wrap">
          <span class="step-badge">២</span>
          <div>
            <h3>បន្ទប់រៀន <span class="en-tag">Classrooms</span></h3>
          </div>
        </div>
        <span class="count-pill">{{ classrooms.length }} បន្ទប់</span>
      </div>

      <form @submit.prevent="addClassroom" class="form-bar">
        <input v-model="roomForm.building" class="field-ctrl" placeholder="អគារ (ឧ. Building A)" required />
        <input v-model="roomForm.room_number" class="field-ctrl" placeholder="លេខបន្ទប់ (ឧ. A-33)" required />
        <input v-model.number="roomForm.capacity" type="number" class="field-ctrl ctrl-sm" placeholder="ចំណុះ" required />
        <button type="submit" class="btn-add">+ បន្ថែម</button>
      </form>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th class="col-check">ជ្រើស</th>
              <th class="col-id">ID</th>
              <th>អគារ</th>
              <th>លេខបន្ទប់</th>
              <th>ចំណុះសិស្ស</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in classrooms" :key="r.id" :class="{ 'row-selected': selectedClassroomIds.includes(r.id) }">
              <td class="col-check">
                <input
                  type="checkbox"
                  class="row-check"
                  :checked="selectedClassroomIds.includes(r.id)"
                  @change="toggleSelect(selectedClassroomIds, r.id)"
                />
              </td>
              <td class="col-id">#{{ r.id }}</td>
              <template v-if="isEditMode && editClassrooms[r.id]">
                <td><input v-model="editClassrooms[r.id].building" class="inline-ctrl" required /></td>
                <td><input v-model="editClassrooms[r.id].room_number" class="inline-ctrl" required /></td>
                <td><input v-model.number="editClassrooms[r.id].capacity" type="number" class="inline-ctrl ctrl-sm" required /></td>
              </template>
              <template v-else>
                <td class="cell-strong">{{ r.building }}</td>
                <td><span class="badge-soft gold">{{ r.room_number }}</span></td>
                <td><span class="badge-soft neutral">{{ r.capacity }} នាក់</span></td>
              </template>
            </tr>
            <tr v-if="!classrooms.length">
              <td colspan="5" class="empty-cell">មិនទាន់មានទិន្នន័យបន្ទប់រៀននៅឡើយទេ។</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 3. Course Schedules -->
    <section class="panel-card">
      <div class="card-head">
        <div class="card-title-wrap">
          <span class="step-badge">៣</span>
          <div>
            <h3>កាលវិភាគមុខវិជ្ជា <span class="en-tag">Course Schedules</span></h3>
          </div>
        </div>
        <span class="count-pill">{{ schedules.length }} កាលវិភាគ</span>
      </div>

      <form @submit.prevent="addSchedule" class="form-bar">
        <input v-model="schedForm.subject_name" class="field-ctrl" placeholder="ឈ្មោះមុខវិជ្ជា" required />
        <select v-model="schedForm.instructor_id" class="field-ctrl">
          <option value="">-- សាស្ត្រាចារ្យ --</option>
          <option v-for="i in instructors" :key="i.id" :value="i.id">{{ i.name }}</option>
        </select>
        <select v-model="schedForm.classroom_id" class="field-ctrl" required>
          <option value="">-- បន្ទប់រៀន --</option>
          <option v-for="r in classrooms" :key="r.id" :value="r.id">{{ r.building }} {{ r.room_number }}</option>
        </select>
        <select v-model="schedForm.degree_level" class="field-ctrl" required>
          <option value="" disabled>-- កម្រិត --</option>
          <option value="bachelor">បរិញ្ញាបត្រ</option>
          <option value="associate">បរិញ្ញាបត្ររង</option>
          <option value="master">បរិញ្ញាបត្រជាន់ខ្ពស់</option>
        </select>
        <select v-model.number="schedForm.day_of_week" class="field-ctrl ctrl-day">
          <option v-for="(label, num) in dayNames" :key="num" :value="Number(num)">{{ label }}</option>
        </select>
        <input v-model="schedForm.start_time" type="time" class="field-ctrl ctrl-time" required />
        <input v-model="schedForm.end_time" type="time" class="field-ctrl ctrl-time" required />
        <button type="submit" class="btn-add">+ បន្ថែម</button>
      </form>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th class="col-check">ជ្រើស</th>
              <th class="col-id">ID</th>
              <th>មុខវិជ្ជា</th>
              <th>សាស្ត្រាចារ្យ</th>
              <th>បន្ទប់</th>
              <th>កម្រិត</th>
              <th>ថ្ងៃ</th>
              <th>ម៉ោង</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in schedules" :key="s.id" :class="{ 'row-selected': selectedScheduleIds.includes(s.id) }">
              <td class="col-check">
                <input
                  type="checkbox"
                  class="row-check"
                  :checked="selectedScheduleIds.includes(s.id)"
                  @change="toggleSelect(selectedScheduleIds, s.id)"
                />
              </td>
              <td class="col-id">#{{ s.id }}</td>
              <template v-if="isEditMode && editSchedules[s.id]">
                <td><input v-model="editSchedules[s.id].subject_name" class="inline-ctrl" required /></td>
                <td>
                  <select v-model="editSchedules[s.id].instructor_id" class="inline-ctrl">
                    <option value="">-- សាស្ត្រាចារ្យ --</option>
                    <option v-for="i in instructors" :key="i.id" :value="i.id">{{ i.name }}</option>
                  </select>
                </td>
                <td>
                  <select v-model="editSchedules[s.id].classroom_id" class="inline-ctrl" required>
                    <option v-for="r in classrooms" :key="r.id" :value="r.id">{{ r.building }} {{ r.room_number }}</option>
                  </select>
                </td>
                <td>
                  <select v-model="editSchedules[s.id].degree_level" class="inline-ctrl" required>
                    <option value="bachelor">បរិញ្ញាបត្រ</option>
                    <option value="associate">បរិញ្ញាបត្ររង</option>
                    <option value="master">បរិញ្ញាបត្រជាន់ខ្ពស់</option>
                  </select>
                </td>
                <td>
                  <select v-model.number="editSchedules[s.id].day_of_week" class="inline-ctrl">
                    <option v-for="(label, num) in dayNames" :key="num" :value="Number(num)">{{ label }}</option>
                  </select>
                </td>
                <td class="time-cell">
                  <input v-model="editSchedules[s.id].start_time" type="time" class="inline-ctrl" required />
                  <input v-model="editSchedules[s.id].end_time" type="time" class="inline-ctrl" required />
                </td>
              </template>
              <template v-else>
                <td class="cell-strong">{{ s.subject_name || (s.course ? `${s.course.code} - ${s.course.title}` : '—') }}</td>
                <td>{{ s.instructor?.name || s.course?.instructor?.name || '—' }}</td>
                <td><span class="badge-soft gold">{{ s.classroom?.building }} {{ s.classroom?.room_number }}</span></td>
                <td><span class="badge-soft maroon">{{ degreeLabels[s.degree_level] || s.degree_level || 'បរិញ្ញាបត្រ' }}</span></td>
                <td><span class="badge-soft neutral">{{ dayNames[s.day_of_week] || s.day_of_week }}</span></td>
                <td class="cell-time">{{ String(s.start_time || '').slice(0, 5) }} – {{ String(s.end_time || '').slice(0, 5) }}</td>
              </template>
            </tr>
            <tr v-if="!schedules.length">
              <td colspan="8" class="empty-cell">មិនទាន់មានកាលវិភាគមុខវិជ្ជានៅឡើយទេ។</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.resources-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.header-copy h2 {
  margin: 0;
  font-size: 24px;
  font-weight: 800;
  color: #2b1a17;
}
.header-sub {
  margin: 4px 0 0;
  font-size: 13.5px;
  color: #6e5e59;
}

.top-actions {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}

.alert-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
}
.alert-banner.success {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}
.alert-banner.error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}
.alert-dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: currentColor;
  flex-shrink: 0;
}

.panel-card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 16px;
  padding: 20px 22px;
  box-shadow: 0 4px 16px rgba(43, 26, 23, 0.04);
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.card-title-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
}
.step-badge {
  width: 30px;
  height: 30px;
  border-radius: 10px;
  background: #963424;
  color: #ffffff;
  font-weight: 800;
  font-size: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.card-title-wrap h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 800;
  color: #2b1a17;
  display: flex;
  align-items: center;
  gap: 8px;
}
.en-tag {
  font-size: 12px;
  font-weight: 600;
  color: #8c7b74;
}
.count-pill {
  background: #faf3ea;
  border: 1px solid #ead8c3;
  color: #8a4b14;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12.5px;
  font-weight: 700;
}

.form-bar {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  align-items: center;
  background: #faf7f5;
  border: 1px solid #eee5df;
  border-radius: 12px;
  padding: 12px;
}

.field-ctrl {
  height: 40px;
  padding: 0 12px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  outline: none;
  min-width: 150px;
  flex: 1 1 160px;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.field-ctrl:focus,
.inline-ctrl:focus {
  border-color: #963424;
  box-shadow: 0 0 0 3px rgba(150, 52, 36, 0.1);
}
.ctrl-sm {
  flex: 0 0 100px;
  min-width: 90px;
}
.ctrl-day {
  flex: 0 0 115px;
  min-width: 105px;
}
.ctrl-time {
  flex: 0 0 135px;
  min-width: 125px;
}

.btn-add {
  height: 40px;
  padding: 0 18px;
  background: #963424;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.15s ease, transform 0.12s ease;
}
.btn-add:hover {
  background: #7c281b;
  transform: translateY(-1px);
}

.table-wrap {
  border: 1px solid #eee5df;
  border-radius: 12px;
  overflow-x: auto;
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
.data-table thead th {
  background: #e2a052;
  color: #2b1a17;
  text-align: left;
  font-weight: 700;
  padding: 11px 14px;
  white-space: nowrap;
}
.data-table tbody td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1e9e4;
  color: #2b1a17;
  vertical-align: middle;
}
.data-table tbody tr:last-child td {
  border-bottom: none;
}
.data-table tbody tr:hover {
  background: #fdfaf7;
}
.data-table tbody tr.row-selected {
  background: #fef2f2;
}

.col-check {
  width: 56px;
  text-align: center !important;
}
.col-id {
  width: 64px;
  color: #8c7b74;
  font-weight: 700;
}
.row-check {
  width: 16px;
  height: 16px;
  accent-color: #963424;
  cursor: pointer;
}
.cell-strong {
  font-weight: 700;
  color: #1f1a17;
}
.cell-muted {
  color: #5c504b;
}
.cell-time {
  font-weight: 700;
  color: #574b46;
  white-space: nowrap;
}
.empty-cell {
  text-align: center;
  color: #8c7b74;
  padding: 22px 14px !important;
}

.badge-soft {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}
.badge-soft.maroon {
  background: #fbeee9;
  color: #8b2619;
}
.badge-soft.gold {
  background: #fef3c7;
  color: #92400e;
}
.badge-soft.neutral {
  background: #f3efec;
  color: #4b423e;
}

.inline-ctrl {
  height: 34px;
  padding: 0 9px;
  background: #ffffff;
  border: 1px solid #d8cdc6;
  border-radius: 8px;
  font-size: 13px;
  color: #2b1a17;
  outline: none;
  width: 100%;
  min-width: 90px;
}
.time-cell {
  display: flex;
  gap: 6px;
  align-items: center;
}

.btn-action {
  padding: 8px 20px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 14px;
  line-height: 1.2;
  cursor: pointer;
  transition: all 0.15s ease;
}
.btn-save {
  background: #ffffff;
  border: 1.5px solid #15803d;
  color: #15803d;
}
.btn-save:hover:not(:disabled) {
  background: #f0fdf4;
}
.btn-save:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.btn-delete {
  background: #ffffff;
  border: 1.5px solid #b91c1c;
  color: #b91c1c;
}
.btn-delete:hover {
  background: #fef2f2;
}
.btn-edit {
  background: #963424;
  border: 1.5px solid #963424;
  color: #ffffff;
}
.btn-edit:hover {
  background: #7c281b;
  border-color: #7c281b;
}

@media (max-width: 768px) {
  .panel-card {
    padding: 16px;
  }
  .field-ctrl {
    min-width: 100%;
  }
  .btn-add {
    width: 100%;
  }
}
</style>
