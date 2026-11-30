<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../services/api';

const applications = ref<any[]>([]);
const selected = ref<any | null>(null);
const filterStatus = ref('');
const message = ref('');

const loadApplications = async () => {
  try {
    const q = filterStatus.value ? `?status=${filterStatus.value}` : '';
    const res = await api.get(`/applications${q}`);
    applications.value = res.data.data?.data || res.data.data || [];
  } catch (err: any) {
    message.value = err.response?.data?.error || 'ត្រូវការគណនី Admin ដើម្បីមើល';
  }
};

const viewDetail = async (id: number) => {
  const res = await api.get(`/applications/${id}`);
  selected.value = res.data.data;
};

const changeStatus = async (id: number, status: string) => {
  await api.patch(`/applications/${id}/status`, { status });
  message.value = `បានប្តូរស្ថានភាព #${id} ទៅជា ${status}`;
  await loadApplications();
  if (selected.value?.id === id) await viewDetail(id);
};

const verifyDoc = async (docId: number) => {
  await api.patch(`/documents/${docId}/verify`, { status: 'verified' });
  if (selected.value) await viewDetail(selected.value.id);
};

onMounted(loadApplications);
</script>

<template>
  <div>
    <h2>២. បញ្ជីពាក្យស្នើសុំ (Admin Applications)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <div style="margin-bottom: 12px">
      ច្រោះតាមស្ថានភាព៖
      <select v-model="filterStatus" @change="loadApplications">
        <option value="">ទាំងអស់</option>
        <option value="pending">pending</option>
        <option value="under_review">under_review</option>
        <option value="approved">approved</option>
        <option value="rejected">rejected</option>
      </select>
    </div>

    <table border="1" cellpadding="8" cellspacing="0" width="100%">
      <thead>
        <tr>
          <th>លេខកូដ</th>
          <th>ឈ្មោះបេក្ខជន</th>
          <th>ជំនាញ</th>
          <th>ស្ថានភាព</th>
          <th>សកម្មភាព</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="app in applications" :key="app.id">
          <td>{{ app.application_no }}</td>
          <td>{{ app.student_name }}</td>
          <td>{{ app.program }}</td>
          <td>{{ app.status }}</td>
          <td>
            <button @click="viewDetail(app.id)">មើលលម្អិត</button>
            <button @click="changeStatus(app.id, 'approved')">Approve</button>
            <button @click="changeStatus(app.id, 'rejected')">Reject</button>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-if="selected" style="margin-top: 20px; padding: 12px; border: 1px solid #333">
      <h3>លម្អិតពាក្យសុំ៖ {{ selected.application_no }} - {{ selected.student_name }}</h3>
      <p>Email: {{ selected.email }} | Phone: {{ selected.phone }} | Shift: {{ selected.shift }}</p>

      <h4>ឯកសារភ្ជាប់ (application_documents)</h4>
      <ul>
        <li v-for="doc in selected.documents || []" :key="doc.id">
          {{ doc.doc_type }} - {{ doc.status }}
          <button v-if="doc.status !== 'verified'" @click="verifyDoc(doc.id)">Verify</button>
        </li>
      </ul>

      <h4>ប្រវត្តិសកម្មភាព (application_histories)</h4>
      <ul>
        <li v-for="h in selected.histories || []" :key="h.id">
          {{ h.event }} ({{ h.created_at }})
        </li>
      </ul>
    </div>
  </div>
</template>