<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../services/api';

const departments = ref<any[]>([]);
const courses = ref<any[]>([]);
const instructors = ref<any[]>([]);
const classrooms = ref<any[]>([]);
const schedules = ref<any[]>([]);
const message = ref('');

const instForm = ref({ department_id: '', name: '', email: '', phone: '' });
const roomForm = ref({ building: '', room_number: '', capacity: 35, equipment: '' });
const schedForm = ref({
  course_id: '',
  classroom_id: '',
  degree_level: 'bachelor',
  day_of_week: 1,
  start_time: '08:00',
  end_time: '10:00',
});

const degreeLabels: Record<string, string> = {
  bachelor: 'បរិញ្ញាបត្រ',
  associate: 'បរិញ្ញាបត្ររង',
  master: 'បរិញ្ញាបត្រជាន់ខ្ពស់',
};

const dayNames: Record<number, string> = {
  1: 'ចន្ទ', 2: 'អង្គារ', 3: 'ពុធ', 4: 'ព្រហស្បតិ៍', 5: 'សុក្រ', 6: 'សៅរ៍', 7: 'អាទិត្យ',
};

const loadAll = async () => {
  const [d, c, i, r, s] = await Promise.all([
    api.get('/departments'),
    api.get('/courses'),
    api.get('/instructors'),
    api.get('/classrooms'),
    api.get('/course-schedules'),
  ]);
  departments.value = d.data.data || [];
  courses.value = c.data.data || [];
  instructors.value = i.data.data || [];
  classrooms.value = r.data.data || [];
  schedules.value = s.data.data || [];
};

const addInstructor = async () => {
  try {
    await api.post('/instructors', instForm.value);
    instForm.value = { department_id: '', name: '', email: '', phone: '' };
    message.value = 'បន្ថែមសាស្ត្រាចារ្យជោគជ័យ';
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || 'មានកំហុស';
  }
};

const addClassroom = async () => {
  try {
    await api.post('/classrooms', roomForm.value);
    roomForm.value = { building: '', room_number: '', capacity: 35, equipment: '' };
    message.value = 'បន្ថែមបន្ទប់រៀនជោគជ័យ';
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || 'មានកំហុស';
  }
};

const addSchedule = async () => {
  try {
    await api.post('/course-schedules', schedForm.value);
    message.value = 'បន្ថែមកាលវិភាគជោគជ័យ';
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || 'ជាន់ម៉ោង ឬមានកំហុស';
  }
};

const removeItem = async (endpoint: string, id: number) => {
  await api.delete(`${endpoint}/${id}`);
  await loadAll();
};

onMounted(loadAll);
</script>

<template>
  <div>
    <h2>ធនធានបង្រៀន និងកាលវិភាគ (Instructors, Classrooms, Schedules)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <!-- 1. Instructors -->
    <section class="box">
      <h3>១. សាស្ត្រាចារ្យ (instructors)</h3>
      <form @submit.prevent="addInstructor" class="row">
        <select v-model="instForm.department_id" required>
          <option value="">-- មហាវិទ្យាល័យ --</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <input v-model="instForm.name" placeholder="ឈ្មោះសាស្ត្រាចារ្យ" required />
        <input v-model="instForm.email" type="email" placeholder="អ៊ីមែល" />
        <input v-model="instForm.phone" placeholder="ទូរសព្ទ" />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead><tr><th>ID</th><th>ឈ្មោះ</th><th>មហាវិទ្យាល័យ</th><th>អ៊ីមែល</th><th>ទូរសព្ទ</th><th>សកម្មភាព</th></tr></thead>
        <tbody>
          <tr v-for="i in instructors" :key="i.id">
            <td>{{ i.id }}</td><td>{{ i.name }}</td><td>{{ i.department?.name }}</td>
            <td>{{ i.email }}</td><td>{{ i.phone }}</td>
            <td><button @click="removeItem('/instructors', i.id)">Delete</button></td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- 2. Classrooms -->
    <section class="box">
      <h3>២. បន្ទប់រៀន (classrooms)</h3>
      <form @submit.prevent="addClassroom" class="row">
        <input v-model="roomForm.building" placeholder="អគារ (ឧ. Building A)" required />
        <input v-model="roomForm.room_number" placeholder="លេខបន្ទប់ (ឧ. A-33)" required />
        <input v-model.number="roomForm.capacity" type="number" placeholder="ចំណុះ" style="width: 90px" required />
        <input v-model="roomForm.equipment" placeholder="ឧបករណ៍ (Projector, AC)" />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead><tr><th>ID</th><th>អគារ</th><th>លេខបន្ទប់</th><th>ចំណុះ</th><th>ឧបករណ៍</th><th>សកម្មភាព</th></tr></thead>
        <tbody>
          <tr v-for="r in classrooms" :key="r.id">
            <td>{{ r.id }}</td><td>{{ r.building }}</td><td>{{ r.room_number }}</td>
            <td>{{ r.capacity }}</td><td>{{ r.equipment }}</td>
            <td><button @click="removeItem('/classrooms', r.id)">Delete</button></td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- 3. Course Schedules -->
    <section class="box">
      <h3>៣. កាលវិភាគមុខវិជ្ជា (course_schedules)</h3>
      <form @submit.prevent="addSchedule" class="row">
        <select v-model="schedForm.course_id" required>
          <option value="">-- មុខវិជ្ជា --</option>
          <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.code }} - {{ c.title }}</option>
        </select>
        <select v-model="schedForm.classroom_id" required>
          <option value="">-- បន្ទប់រៀន --</option>
          <option v-for="r in classrooms" :key="r.id" :value="r.id">{{ r.building }} {{ r.room_number }}</option>
        </select>
        <select v-model="schedForm.degree_level" required>
          <option value="" disabled>-- កម្រិត --</option>
          <option value="bachelor">បរិញ្ញាបត្រ</option>
          <option value="associate">បរិញ្ញាបត្ររង</option>
          <option value="master">បរិញ្ញាបត្រជាន់ខ្ពស់</option>
        </select>
        <select v-model.number="schedForm.day_of_week">
          <option v-for="(label, num) in dayNames" :key="num" :value="Number(num)">{{ label }}</option>
        </select>
        <input v-model="schedForm.start_time" type="time" required />
        <input v-model="schedForm.end_time" type="time" required />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead><tr><th>ID</th><th>មុខវិជ្ជា</th><th>បន្ទប់</th><th>កម្រិត</th><th>ថ្ងៃ</th><th>ម៉ោង</th><th>សកម្មភាព</th></tr></thead>
        <tbody>
          <tr v-for="s in schedules" :key="s.id">
            <td>{{ s.id }}</td>
            <td>{{ s.course?.code }} - {{ s.course?.title }}</td>
            <td>{{ s.classroom?.building }} {{ s.classroom?.room_number }}</td>
            <td>{{ degreeLabels[s.degree_level] || s.degree_level || 'បរិញ្ញាបត្រ' }}</td>
            <td>{{ dayNames[s.day_of_week] || s.day_of_week }}</td>
            <td>{{ s.start_time }} - {{ s.end_time }}</td>
            <td><button @click="removeItem('/course-schedules', s.id)">Delete</button></td>
          </tr>
        </tbody>
      </table>
    </section>
  </div>
</template>

<style scoped>
.box { border: 1px solid #999; padding: 14px; margin-bottom: 18px; }
.row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; align-items: center; }
input, select, button { padding: 6px 8px; border: 1px solid #999; }
</style>