<script setup lang="ts">
import { ref } from 'vue';
import api from '../../services/api';

const studentId = ref(1);
const enrollments = ref<any[]>([]);
const message = ref('');

const loadEnrollments = async () => {
  const res = await api.get(`/students/${studentId.value}/enrollments`);
  enrollments.value = res.data.data || [];
};

const dropCourse = async (id: number) => {
  try {
    await api.delete(`/enrollments/${id}`);
    message.value = 'ទម្លាក់មុខវិជ្ជាជោគជ័យ';
    await loadEnrollments();
  } catch (err: any) {
    message.value = err.response?.data?.error || 'មិនអាច Drop បានទេ';
  }
};
</script>

<template>
  <div>
    <h2>៤. ការចុះឈ្មោះរៀនរបស់និស្សិត (Enrollments)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <div style="margin-bottom: 12px">
      Student ID: <input v-model.number="studentId" type="number" style="width: 80px" />
      <button @click="loadEnrollments">ទាញទិន្នន័យ</button>
    </div>

    <table border="1" cellpadding="8" cellspacing="0" width="100%">
      <thead>
        <tr>
          <th>ID</th>
          <th>មុខវិជ្ជា</th>
          <th>ស្ថានភាព</th>
          <th>ថ្ងៃចុះឈ្មោះ</th>
          <th>សកម្មភាព</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="e in enrollments" :key="e.id">
          <td>{{ e.id }}</td>
          <td>{{ e.course?.code }} - {{ e.course?.title }}</td>
          <td>{{ e.status }}</td>
          <td>{{ e.enrolled_at }}</td>
          <td>
            <button v-if="e.status === 'enrolled'" @click="dropCourse(e.id)">Drop</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>