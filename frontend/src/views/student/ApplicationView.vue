<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';

interface ApplicationDoc {
  id: number;
  doc_type: 'national_id' | 'certificate' | 'transcript' | 'photo';
  file_url: string;
  status: string;
}

interface ProgramDetail {
  id: number;
  name: string;
  degree_level: 'associate' | 'bachelor' | 'master';
  duration_months: number;
}

interface IntakeDetail {
  id: number;
  name: string;
}

interface AdmissionData {
  id: number;
  application_no: string;
  student_name: string;
  phone: string;
  program: string;
  program_id: number | null;
  status: 'pending' | 'under_review' | 'approved' | 'rejected';
  program_detail?: ProgramDetail | null;
  intake?: IntakeDetail | null;
  documents: ApplicationDoc[];
}

const router = useRouter();

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const requiredDocuments: Array<{
  type: 'national_id' | 'certificate' | 'photo';
  label: string;
}> = [
  { type: 'national_id', label: 'National ID or passport' },
  { type: 'certificate', label: 'High school certificate' },
  { type: 'photo', label: 'Passport photo' },
];

const application = ref<AdmissionData | null>(null);
const loading = ref(true);
const uploadingType = ref<string | null>(null);
const submitting = ref(false);
const selectedDocType = ref<string | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const alert = reactive({ type: '', message: '' });

function showAlert(type: 'success' | 'error', message: string) {
  alert.type = type;
  alert.message = message;
  setTimeout(() => {
    alert.message = '';
  }, 4000);
}

const uploadedTypes = computed(() => {
  return (application.value?.documents || []).map((d) => d.doc_type);
});

const uploadedCount = computed(() => {
  return requiredDocuments.filter((doc) => uploadedTypes.value.includes(doc.type)).length;
});

const detailsCompleted = computed(() => {
  const app = application.value;
  return Boolean(app?.student_name && app?.phone && app?.program_id);
});

const isSubmitted = computed(() => {
  return ['under_review', 'approved', 'rejected'].includes(application.value?.status || '');
});

const reviewStepLabel = computed(() => {
  if (isSubmitted.value) return 'Completed';
  if (uploadedCount.value === 3) return 'Ready to submit';
  return 'Not started';
});

const statusLabel = computed(() => {
  const map: Record<string, string> = {
    pending: 'Draft',
    under_review: 'Under review',
    approved: 'Approved',
    rejected: 'Rejected',
  };
  return map[application.value?.status || 'pending'] || 'Draft';
});

const programName = computed(() => {
  return (
    application.value?.program_detail?.name ||
    application.value?.program ||
    'Business Administration'
  );
});

const intakeName = computed(() => {
  return application.value?.intake?.name || 'September intake';
});

const programDurationLabel = computed(() => {
  const prog = application.value?.program_detail;
  if (!prog) return 'Bachelor, 48 months';
  const level = prog.degree_level.charAt(0).toUpperCase() + prog.degree_level.slice(1);
  return `${level}, ${prog.duration_months} months`;
});

function isUploaded(docType: 'national_id' | 'certificate' | 'photo'): boolean {
  return uploadedTypes.value.includes(docType);
}

async function fetchApplication() {
  loading.value = true;
  try {
    const { data } = await api.get('/my-application');
    application.value = data.data;
  } catch (err) {
    showAlert('error', 'Unable to load application data.');
  } finally {
    loading.value = false;
  }
}

function triggerUpload(docType: string) {
  selectedDocType.value = docType;
  if (fileInput.value) {
    fileInput.value.value = '';
    fileInput.value.click();
  }
}

async function handleFileChange(event: Event) {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file || !selectedDocType.value || !application.value) return;

  if (file.size > 5 * 1024 * 1024) {
    showAlert('error', 'File size must be 5 MB or less.');
    return;
  }

  uploadingType.value = selectedDocType.value;
  try {
    const formData = new FormData();
    formData.append('doc_type', selectedDocType.value);
    formData.append('file', file);

    await api.post(`/applications/${application.value.id}/documents`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    await fetchApplication();
    showAlert('success', 'Document uploaded successfully.');
  } catch (err: any) {
    showAlert('error', err.response?.data?.error || err.response?.data?.message || 'Upload failed.');
  } finally {
    uploadingType.value = null;
  }
}

async function submitApplication() {
  if (!application.value) return;
  submitting.value = true;
  try {
    const { data } = await api.post(`/applications/${application.value.id}/submit`);
    application.value = data.data;
    showAlert('success', data.message || 'Application submitted!');
  } catch (err: any) {
    showAlert('error', err.response?.data?.error || 'Could not submit application.');
  } finally {
    submitting.value = false;
  }
}

onMounted(fetchApplication);
</script>

<template>
  <div class="application-page">
    <div class="container">
      <!-- Page Header -->
      <div class="page-header">
        <div>
          <h1>My application</h1>
          <p v-if="application">
            {{ programName }}<span v-if="intakeName"> · {{ intakeName }}</span>
          </p>
          <p v-else>No application form data yet.</p>
        </div>

        <button
          type="button"
          class="btn-outline"
          @click="router.push('/student/admission')"
        >
          Check Admission Status
        </button>
      </div>

      <!-- Alert Banner -->
      <div v-if="alert.message" :class="['alert', alert.type]">
        {{ alert.message }}
      </div>

      <div v-if="loading" class="card">Loading your application...</div>

      <template v-else-if="application">
        <!-- 4-Step Progress Cards -->
        <div class="steps-grid">
          <div class="step-card step-account">
            <div class="step-title">1. Account</div>
            <div class="step-status">Completed</div>
          </div>

          <div class="step-card step-details">
            <div class="step-title">2. Details</div>
            <div class="step-status">{{ detailsCompleted ? 'Completed' : 'In progress' }}</div>
          </div>

          <div class="step-card step-documents">
            <div class="step-title">3. Documents</div>
            <div class="step-status">{{ uploadedCount }} of 3 uploaded</div>
          </div>

          <div class="step-card step-review">
            <div class="step-title">4. Review and submit</div>
            <div class="step-status">{{ reviewStepLabel }}</div>
          </div>
        </div>

        <!-- Two-Column Content -->
        <div class="content-grid">
          <!-- Left Card: Documents -->
          <div class="card">
            <h2 class="card-title">Documents</h2>

            <div class="doc-list">
              <div
                v-for="item in requiredDocuments"
                :key="item.type"
                class="doc-row"
              >
                <span class="doc-label">{{ item.label }}</span>

                <div class="doc-actions">
                  <span
                    :class="[
                      'status-pill',
                      isUploaded(item.type) ? 'pill-uploaded' : 'pill-missing'
                    ]"
                  >
                    {{ isUploaded(item.type) ? 'Uploaded' : 'Missing' }}
                  </span>

                  <button
                    type="button"
                    class="btn-outline"
                    :disabled="isSubmitted || uploadingType === item.type"
                    @click="triggerUpload(item.type)"
                  >
                    {{
                      uploadingType === item.type
                        ? 'Uploading...'
                        : isUploaded(item.type)
                          ? 'Replace'
                          : 'Upload'
                    }}
                  </button>
                </div>
              </div>
            </div>

            <input
              ref="fileInput"
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              class="hidden-input"
              @change="handleFileChange"
            />

            <p class="doc-hint">PDF, JPG or PNG, up to 5 MB each.</p>
          </div>

          <!-- Right Card: Submission -->
          <div class="card">
            <h2 class="card-title">Submission</h2>

            <div class="meta-row">
              <span class="meta-label">Program</span>
              <span class="meta-value">{{ programDurationLabel }}</span>
            </div>

            <div class="meta-row">
              <span class="meta-label">Status</span>
              <span :class="['draft-pill', isSubmitted ? 'pill-submitted' : '']">
                {{ statusLabel }}
              </span>
            </div>

            <button
              type="button"
              class="btn-submit"
              :disabled="isSubmitted || uploadedCount < 3 || submitting"
              @click="submitApplication"
            >
              {{
                submitting
                  ? 'Submitting...'
                  : isSubmitted
                    ? 'Application submitted'
                    : 'Submit application'
              }}
            </button>

            <p class="edit-note">
              {{ isSubmitted ? 'Your application is locked for review.' : 'You can edit until you submit.' }}
            </p>
          </div>
        </div>
      </template>

      <div v-else class="card">
        <p>No active application found for your account.</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
.application-page {
  background-color: #f5f2eb;
  min-height: 100vh;
  padding: 2rem 1.5rem;
  color: #1c1917;
  font-family: system-ui, -apple-system, sans-serif;
}

.container {
  max-width: 1120px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.page-header h1 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  color: #1c1917;
}

.page-header p {
  font-size: 0.875rem;
  color: #78716c;
  margin: 0.35rem 0 0;
}

.alert {
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.alert.success {
  background-color: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.alert.error {
  background-color: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.steps-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.85rem;
  margin-bottom: 1.5rem;
}

@media (max-width: 820px) {
  .steps-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

.step-card {
  border-radius: 0.75rem;
  padding: 1rem 1.15rem;
  color: #1c1917;
}

.step-title {
  font-size: 0.85rem;
  font-weight: 700;
  margin-bottom: 0.35rem;
}

.step-status {
  font-size: 0.78rem;
  opacity: 0.9;
}

.step-account {
  background-color: #1f93a8;
  border: 1px solid #17788a;
}

.step-details {
  background-color: #bad374;
  border: 1px solid #9db858;
}

.step-documents {
  background-color: #ea7878;
  border: 1px solid #c95858;
}

.step-review {
  background-color: #e342b8;
  border: 1px solid #c4309d;
}

.content-grid {
  display: grid;
  grid-template-columns: 1.65fr 1fr;
  gap: 1.5rem;
  align-items: start;
}

@media (max-width: 860px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
}

.card {
  background: #ffffff;
  border-radius: 1rem;
  padding: 1.5rem;
  border: 1px solid #e7e5e4;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}

.card-title {
  font-size: 1.05rem;
  font-weight: 700;
  margin: 0 0 1.25rem;
  color: #1c1917;
}

.doc-list {
  display: flex;
  flex-direction: column;
}

.doc-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.15rem 0;
  border-bottom: 1px solid #e7e5e4;
}

.doc-label {
  font-size: 0.92rem;
  font-weight: 700;
  color: #1c1917;
}

.doc-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.status-pill {
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.25rem 0.7rem;
  border-radius: 9999px;
  border: 1px solid;
}

.pill-uploaded {
  color: #16a34a;
  border-color: #86efac;
  background-color: #f0fdf4;
}

.pill-missing {
  color: #dc2626;
  border-color: #fca5a5;
  background-color: #fef2f2;
}

.btn-outline {
  background: #ffffff;
  border: 1px solid #d6d3d1;
  border-radius: 0.5rem;
  padding: 0.55rem 0.95rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: #1c1917;
  cursor: pointer;
}

.btn-outline:hover:not(:disabled) {
  background-color: #fafaf9;
}

.btn-outline:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.hidden-input {
  display: none;
}

.doc-hint {
  font-size: 0.78rem;
  color: #78716c;
  margin: 1.15rem 0 0;
}

.meta-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 0;
  border-bottom: 1px solid #e7e5e4;
}

.meta-label {
  font-size: 0.875rem;
  color: #78716c;
}

.meta-value {
  font-size: 0.9rem;
  font-weight: 700;
  color: #1c1917;
}

.draft-pill {
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.22rem 0.75rem;
  border-radius: 9999px;
  border: 1px solid #d4b96a;
  color: #856404;
  background-color: #fefce8;
}

.pill-submitted {
  border-color: #86efac;
  color: #166534;
  background-color: #f0fdf4;
}

.btn-submit {
  width: 100%;
  margin-top: 1.35rem;
  background-color: #9e2a22;
  color: #ffffff;
  border: none;
  border-radius: 0.5rem;
  padding: 0.85rem 1rem;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-submit:hover:not(:disabled) {
  background-color: #822019;
}

.btn-submit:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.edit-note {
  text-align: center;
  font-size: 0.78rem;
  color: #78716c;
  margin: 0.75rem 0 0;
}
</style>