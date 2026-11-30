<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../services/api';

const courses = ref<any[]>([]);
const semesters = ref<any[]>([]);
const departments = ref<any[]>([]);
const message = ref('');

const newCourse = ref({
  department_id: '',
  semester_id: '',
  code: '',
  title: '',
  credits: 3,
  capacity: 30,
});

const loadData = async () => {
  const [cRes, sRes, dRes] = await Promise.all([
    api.get('/courses'),
    api.get('/semesters'),
    api.get('/departments'),
  ]);
  courses.value = cRes.data.data || [];
  semesters.value = sRes.data.data || [];
  departments.value = dRes.data.data || [];
};

const createCourse = async () => {
  try {
    await api.post('/courses', newCourse.value);
    message.value = 'បង្កើតមុខវិជ្ជាថ្មីជោគជ័យ';
    await loadData();
  } catch (err: any) {
    message.value = err.response?.data?.error || 'មិនអាចបង្កើតមុខវិជ្ជាបានទេ';
  }
};

const enroll = async (courseId: number) => {
  try {
    await api.post('/enrollments', { course_id: courseId });
    message.value = 'ចុះឈ្មោះរៀនជោគជ័យ!';
  } catch (err: any) {
    message.value = err.response?.data?.error || 'ចុះឈ្មោះមិនជោគជ័យ';
  }
};

const deleteCourse = async (id: number) => {
  await api.delete(`/courses/${id}`);
  await loadData();
};

onMounted(loadData);
</script>

<template>
  <div>
    <h2>៣. មុខវិជ្ជាសិក្សា (Courses & Enrollment)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <table border="1" cellpadding="8" cellspacing="0" width="100%">
      <thead>
        <tr>
          <th>កូដ</th>
          <th>ឈ្មោះមុខវិជ្ជា</th>
          <th>ក្រេឌីត</th>
          <th>កៅអី (Capacity)</th>
          <th>សកម្មភាព</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="c in courses" :key="c.id">
          <td>{{ c.code }}</td>
          <td>{{ c.title }}</td>
          <td>{{ c.credits }}</td>
          <td>{{ c.capacity }}</td>
          <td>
            <button @click="enroll(c.id)">Enroll (Student)</button>
            <button @click="deleteCourse(c.id)">Delete (Admin)</button>
          </td>
        </tr>
      </tbody>
    </table>

    <hr />
    <h3>បង្កើតមុខវិជ្ជាថ្មី (Admin Only)</h3>
    <form @submit.prevent="createCourse" style="display: flex; gap: 8px; flex-wrap: wrap">
      <select v-model="newCourse.department_id" required>
        <option value="">-- Department --</option>
        <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>
      <select v-model="newCourse.semester_id" required>
        <option value="">-- Semester --</option>
        <option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>
      <input v-model="newCourse.code" placeholder="កូដ (CS103)" required />
      <input v-model="newCourse.title" placeholder="ឈ្មោះមុខវិជ្ជា" required />
      <input v-model.number="newCourse.credits" type="number" style="width: 70px" />
      <input v-model.number="newCourse.capacity" type="number" style="width: 70px" />
      <button type="submit">បន្ថែម</button>
    </form>
  </div>
</template>