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
  <div class="application-page">
    <header class="application-topbar">
      <a class="application-brand" href="/">Chenla University</a>
      <router-link to="/login" class="signin-link">Already have an account? Sign in</router-link>
    </header>
    <main class="application-content">
      <section class="application-heading">
        <span class="eyebrow">ADMISSIONS · 2026</span>
        <h1>Public Application</h1>
        <p>Complete the form below to apply to Chenla University.</p>
      </section>
      <section class="application-card">
        <h2 class="form-heading">Applicant information <span>Complete all required fields</span></h2>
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
    <div v-if="createdAppId" class="upload-panel">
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
      </section>
    </main>
  </div>
</template>

<style scoped>
.application-page { min-height: 100vh; background: #f6f3ec; color: #2b1a17; }
.application-topbar { height: 72px; display: flex; align-items: center; justify-content: space-between; padding: 0 max(24px, calc((100% - 1080px) / 2)); color: #fff; background: #7a2414; border-bottom: 4px solid #d9a826; }
.application-brand { color: #fff; font: 700 20px Georgia, 'Times New Roman', serif; text-decoration: none; }
.signin-link { color: #fff; font-size: 14px; text-decoration: none; }
.signin-link:hover { text-decoration: underline; }
.application-content { max-width: 1080px; margin: 0 auto; padding: 54px 24px 72px; }
.application-heading { margin-bottom: 28px; }
.eyebrow { color: #9e3321; font-size: 12px; font-weight: 700; letter-spacing: 1.4px; }
.application-heading h1 { margin: 8px 0; color: #2b1a17; font: 700 34px/1.2 Georgia, 'Times New Roman', serif; letter-spacing: 0; }
.application-heading p { color: #6e5e59; font-size: 15px; }
.application-card { background: #fff; border: 1px solid #e3d9d4; border-radius: 16px; padding: 28px; box-shadow: 0 8px 24px rgba(43, 26, 23, .06); }
.application-card > h2:not(.form-heading) { display: none; }
.application-card > p { margin-bottom: 16px; }
.form-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; margin: 0 0 20px; color: #2b1a17; font: 700 20px Georgia, 'Times New Roman', serif; letter-spacing: 0; }
.form-heading span { color: #867872; font: 400 12px system-ui, sans-serif; }
.grid-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.grid-form input, .grid-form select, .upload-panel input, .upload-panel select { width: 100%; min-width: 0; height: 46px; padding: 0 13px; color: #2b1a17; background: #fcfaf8; border: 1px solid #ccbfb8; border-radius: 8px; font: 400 14px 'Kantumruy Pro', system-ui, sans-serif; }
.grid-form input:focus, .grid-form select:focus, .upload-panel input:focus, .upload-panel select:focus { outline: 3px solid rgba(158, 51, 33, .14); border-color: #9e3321; }
.grid-form button, .upload-panel button { min-height: 46px; padding: 10px 18px; color: #fff; background: #9e3321; border: 0; border-radius: 8px; font: 600 14px 'Kantumruy Pro', system-ui, sans-serif; cursor: pointer; }
.grid-form button { grid-column: 1 / -1; }
.grid-form button:hover, .upload-panel button:hover { background: #7a2414; }
.upload-panel { display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: center; margin-top: 22px; padding-top: 22px; border-top: 1px solid #e3d9d4; }
.upload-panel h3 { grid-column: 1 / -1; color: #2b1a17; font-size: 16px; }
@media (max-width: 640px) {
  .application-topbar { height: 64px; padding: 0 18px; }
  .application-brand { font-size: 17px; }
  .signin-link { max-width: 130px; text-align: right; font-size: 12px; }
  .application-content { padding: 34px 16px 48px; }
  .application-heading h1 { font-size: 29px; }
  .application-card { padding: 20px 16px; }
  .form-heading { display: block; }
  .form-heading span { display: block; margin-top: 6px; }
  .grid-form, .upload-panel { grid-template-columns: 1fr; }
  .grid-form button, .upload-panel h3 { grid-column: auto; }
}
</style>
