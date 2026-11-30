<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '../../services/api';

const departments = ref<any[]>([]);
const programs = ref<any[]>([]);
const selectedDept = ref('');
const message = ref('');
const createdAppId = ref<number | null>(null);

const form = ref({
  first_name: '',
  last_name: '',
  gender: 'Male',
  date_of_birth: '',
  nationality: 'Cambodian',
  id_number: '',
  phone: '',
  email: '',
  province: '',
  guardian_name: '',
  guardian_phone: '',
  high_school_name: '',
  graduation_year: '2026',
  grade: 'B',
  program_id: '',
  shift: 'Morning',
});

const docType = ref('national_id');
const selectedFile = ref<File | null>(null);

onMounted(async () => {
  const res = await api.get('/departments');
  departments.value = res.data.data || [];
});

watch(selectedDept, async (deptId) => {
  form.value.program_id = '';
  if (!deptId) {
    programs.value = [];
    return;
  }
  const res = await api.get(`/programs?department_id=${deptId}`);
  programs.value = res.data.data || [];
});

const submitApplication = async () => {
  message.value = '';
  try {
    const res = await api.post('/applications', form.value);
    createdAppId.value = res.data.id;
    message.value = `ដាក់ពាក្យជោគជ័យ! លេខកូដ៖ ${res.data.application_no}`;
  } catch (err: any) {
    message.value = err.response?.data?.error || 'មានកំហុសក្នុងការដាក់ពាក្យ';
  }
};

const onFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  selectedFile.value = input.files?.[0] || null;
};

const uploadDocument = async () => {
  if (!createdAppId.value || !selectedFile.value) return;
  const fd = new FormData();
  fd.append('doc_type', docType.value);
  fd.append('file', selectedFile.value);
  try {
    await api.post(`/applications/${createdAppId.value}/documents`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    message.value = 'Upload ឯកសារជោគជ័យ!';
  } catch (err: any) {
    message.value = err.response?.data?.error || 'Upload បរាជ័យ';
  }
};
</script>

<template>
  <div>
    <h2>១. ទម្រង់ដាក់ពាក្យស្នើសុំចូលរៀន (Public Application)</h2>
    <p v-if="message"><strong>{{ message }}</strong></p>

    <form @submit.prevent="submitApplication" class="grid-form">
      <input v-model="form.last_name" placeholder="នាមត្រកូល (last_name)" required />
      <input v-model="form.first_name" placeholder="នាមខ្លួន (first_name)" required />
      <select v-model="form.gender">
        <option value="Male">Male</option>
        <option value="Female">Female</option>
      </select>
      <input v-model="form.date_of_birth" type="date" required />
      <input v-model="form.nationality" placeholder="សញ្ជាតិ" required />
      <input v-model="form.id_number" placeholder="លេខអត្តសញ្ញាណប័ណ្ណ (Unique)" required />
      <input v-model="form.phone" placeholder="លេខទូរសព្ទ" required />
      <input v-model="form.email" type="email" placeholder="អ៊ីមែល" required />
      <input v-model="form.province" placeholder="ខេត្ត/រាជធានី" />
      <input v-model="form.guardian_name" placeholder="ឈ្មោះអាណាព្យាបាល" required />
      <input v-model="form.guardian_phone" placeholder="ទូរសព្ទអាណាព្យាបាល" required />
      <input v-model="form.high_school_name" placeholder="ឈ្មោះវិទ្យាល័យ" required />
      <input v-model="form.graduation_year" placeholder="ឆ្នាំប្រឡងជាប់ (ឧ. 2026)" required />
      <input v-model="form.grade" maxlength="1" placeholder="និទ្ទេស (A-E)" required />

      <select v-model="selectedDept" required>
        <option value="">-- ជ្រើសរើសមហាវិទ្យាល័យ --</option>
        <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.code }} - {{ d.name }}</option>
      </select>

      <select v-model="form.program_id" required>
        <option value="">-- ជ្រើសរើសជំនាញ --</option>
        <option v-for="p in programs" :key="p.id" :value="p.id">{{ p.name }} ({{ p.degree_level }})</option>
      </select>

      <select v-model="form.shift">
        <option>Morning</option>
        <option>Afternoon</option>
        <option>Evening</option>
        <option>Weekend</option>
      </select>

      <button type="submit">បញ្ជូនពាក្យស្នើសុំ</button>
    </form>

    <hr v-if="createdAppId" />
    <div v-if="createdAppId">
      <h3>Upload ឯកសារភ្ជាប់ (Application #{{ createdAppId }})</h3>
      <select v-model="docType">
        <option value="national_id">National ID</option>
        <option value="certificate">Certificate</option>
        <option value="transcript">Transcript</option>
        <option value="photo">Photo</option>
      </select>
      <input type="file" @change="onFileChange" />
      <button @click="uploadDocument">Upload</button>
    </div>
  </div>
</template>

<style scoped>
.grid-form { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; max-width: 700px; }
input, select, button { padding: 8px; border: 1px solid #999; }
</style>