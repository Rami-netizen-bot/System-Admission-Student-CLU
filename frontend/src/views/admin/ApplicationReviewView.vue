<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PageHead from '@/components/ui/PageHead.vue';
import Pill from '@/components/ui/Pill.vue';
import api from '../../services/api';

interface DocumentItem {
  id: number;
  doc_type: string;
  file_url: string;
  status: string;
}

interface HistoryItem {
  id: number;
  event: string;
  created_at?: string;
}

interface ApplicationDetail {
  id: number;
  application_no?: string;
  student_name?: string;
  gender?: string;
  dob?: string;
  nationality?: string;
  id_number?: string;
  phone?: string;
  email?: string;
  province?: string;
  guardian_name?: string;
  guardian_phone?: string;
  high_school?: string;
  graduation_year?: string;
  grade?: string;
  program?: string;
  program_detail?: { id: number; name: string };
  shift?: string;
  status?: string;
  remarks?: string | null;
  created_at?: string;
  decided_at?: string | null;
  documents?: DocumentItem[];
  histories?: HistoryItem[];
}

const route = useRoute();
const router = useRouter();

const application = ref<ApplicationDetail | null>(null);
const remarks = ref('');
const loading = ref(false);
const saving = ref(false);
const verifyingId = ref<number | null>(null);
const previewDocId = ref<number | null>(null);
const feedback = ref('');
const isError = ref(false);

const applicationId = computed(() => String(route.params.id || ''));

const formatDate = (val?: string | null) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
};

const formatDateTime = (val?: string | null) => {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const mapStatusLabel = (
  raw?: string
): 'Submitted' | 'Under review' | 'Approved' | 'Rejected' => {
  const s = (raw || 'pending').toLowerCase();
  if (s === 'under_review') return 'Under review';
  if (s === 'approved') return 'Approved';
  if (s === 'rejected') return 'Rejected';
  return 'Submitted';
};

const statusTone = (label: string) =>
  (
    {
      'Under review': 'gold',
      Submitted: 'gray',
      Approved: 'green',
      Rejected: 'red',
    }[label] || 'gray'
  ) as 'gold' | 'gray' | 'green' | 'red';

const docTone = (status?: string) => {
  const s = (status || 'pending').toLowerCase();
  if (s === 'verified') return 'green';
  if (s === 'rejected') return 'red';
  return 'gold';
};

const formatEvent = (event: string) => {
  const labels: Record<string, string> = {
    photo: "Applicant Photo (រូបថត 4×6)",
    certificate: "High School Certificate (សញ្ញាបត្រ)",
    national_id: "National ID / Passport (អត្តសញ្ញាប័ណ្ណ ឬ លិខិតឆ្លងដែន)",
    family_book: "Family / Residence Book (សៀវភៅគ្រួសារ ឬ សៀវភៅស្នាក់នៅ)",
    birth_certificate: "Birth Certificate (សំបុត្រកំណើត ឬ សំបុត្រកំណើតបញ្ជាក់)",
    transcript: "Academic Transcript (ព្រឹត្តិបត្រពិន្ទុ)",
  };
  return labels[event] || event.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
};

const resolveFileUrl = (url?: string) => {
  if (!url) return "";
  if (/^https?:\/\//i.test(url)) return url;
  const apiBase = String(api.defaults.baseURL || "http://127.0.0.1:8000/api");
  const origin = apiBase.replace(/\/api\/?$/, "");
  const normalized = url.replace(/^\/?storage\//i, "/files/");
  return `${origin}${normalized.startsWith("/") ? "" : "/"}${normalized}`;
};

const isImageDoc = (doc: DocumentItem) => {
  if (doc.doc_type === 'photo') return true;
  return /\.(png|jpe?g|gif|webp|bmp|svg)(\?.*)?$/i.test(doc.file_url || '');
};

const isPdfDoc = (doc: DocumentItem) => {
  return /\.pdf(\?.*)?$/i.test(doc.file_url || '');
};

const toggleDocPreview = (docId: number) => {
  previewDocId.value = previewDocId.value === docId ? null : docId;
};

const loadApplication = async () => {
  if (!applicationId.value) return;
  loading.value = true;
  isError.value = false;
  feedback.value = '';
  try {
    const res = await api.get(`/applications/${applicationId.value}`);
    const data = res.data?.data ?? res.data;
    application.value = data;
    remarks.value = data?.remarks || '';
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Unable to load application details.';
  } finally {
    loading.value = false;
  }
};

const updateStatus = async (
  target: 'under_review' | 'approved' | 'rejected'
) => {
  if (!application.value) return;
  saving.value = true;
  isError.value = false;
  feedback.value = '';
  try {
    await api.patch(`/applications/${application.value.id}/status`, {
      status: target,
      remarks: remarks.value.trim() || null,
    });
    feedback.value = `Application marked as ${mapStatusLabel(target)}.`;
    await loadApplication();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Failed to update application status.';
  } finally {
    saving.value = false;
  }
};

const verifyDoc = async (docId: number, status: 'verified' | 'rejected') => {
  verifyingId.value = docId;
  isError.value = false;
  feedback.value = '';
  try {
    await api.patch(`/documents/${docId}/verify`, { status });
    feedback.value = `Document marked as ${status}.`;
    await loadApplication();
  } catch (err: any) {
    isError.value = true;
    feedback.value =
      err.response?.data?.message ||
      err.response?.data?.error ||
      'Failed to update document status.';
  } finally {
    verifyingId.value = null;
  }
};

const statusLabel = computed(() => mapStatusLabel(application.value?.status));

onMounted(loadApplication);
</script>

<template>
  <div class="application-review">
    <PageHead
      :title="application?.student_name || `Application #${applicationId}`"
      :sub="
        application
          ? `${application.application_no || `ADM-${application.id}`} · Submitted ${formatDate(application.created_at)}`
          : 'Inspect applicant information, documents, and decision history.'
      "
    >
      <div class="header-actions">
        <Pill v-if="application" :tone="statusTone(statusLabel)">
          {{ statusLabel }}
        </Pill>
        <button
          type="button"
          class="btn-sm gray"
          @click="router.push('/admin/applications')"
        >
          Back to Applications
        </button>
      </div>
    </PageHead>

    <p v-if="feedback" class="feedback" :class="{ error: isError }">
      {{ feedback }}
    </p>

    <div v-if="loading && !application" class="card muted-note">
      Loading application details...
    </div>

    <div v-else-if="application" class="review-grid">
      <div class="main-col">
        <section class="card">
          <h3>Applicant Information</h3>
          <dl class="info-grid">
            <div>
              <dt>Full Name</dt>
              <dd>{{ application.student_name || '—' }}</dd>
            </div>
            <div>
              <dt>Application No</dt>
              <dd>{{ application.application_no || `ADM-${application.id}` }}</dd>
            </div>
            <div>
              <dt>Email</dt>
              <dd>{{ application.email || '—' }}</dd>
            </div>
            <div>
              <dt>Phone</dt>
              <dd>{{ application.phone || '—' }}</dd>
            </div>
            <div>
              <dt>Gender</dt>
              <dd>{{ application.gender || '—' }}</dd>
            </div>
            <div>
              <dt>Date of Birth</dt>
              <dd>{{ formatDate(application.dob) }}</dd>
            </div>
            <div>
              <dt>Nationality</dt>
              <dd>{{ application.nationality || '—' }}</dd>
            </div>
            <div>
              <dt>ID Number</dt>
              <dd>{{ application.id_number || '—' }}</dd>
            </div>
            <div>
              <dt>Province / Address</dt>
              <dd>{{ application.province || '—' }}</dd>
            </div>
            <div>
              <dt>Guardian</dt>
              <dd>
                {{ application.guardian_name || '—' }}
                <span v-if="application.guardian_phone">
                  ({{ application.guardian_phone }})
                </span>
              </dd>
            </div>
          </dl>
        </section>

        <section class="card">
          <h3>Academic &amp; Program</h3>
          <dl class="info-grid">
            <div>
              <dt>Program</dt>
              <dd>
                {{ application.program_detail?.name || application.program || '—' }}
              </dd>
            </div>
            <div>
              <dt>Shift</dt>
              <dd>{{ application.shift || '—' }}</dd>
            </div>
            <div>
              <dt>High School</dt>
              <dd>{{ application.high_school || '—' }}</dd>
            </div>
            <div>
              <dt>Graduation Year / Grade</dt>
              <dd>
                {{ application.graduation_year || '—' }} /
                {{ application.grade || '—' }}
              </dd>
            </div>
          </dl>
        </section>

        <section class="card">
          <h3>Submitted Documents</h3>
          <p
            v-if="!application.documents || application.documents.length === 0"
            class="muted-note"
          >
            No documents uploaded yet.
          </p>
          <ul v-else class="doc-list">
            <li v-for="doc in application.documents" :key="doc.id" class="doc-item-wrap">
              <div class="doc-item">
                <div>
                  <div class="doc-title">{{ formatEvent(doc.doc_type) }}</div>
                  <div v-if="doc.file_url" class="doc-links">
                    <button
                      type="button"
                      class="doc-link-btn"
                      @click="toggleDocPreview(doc.id)"
                    >
                      {{ previewDocId === doc.id ? 'Hide file' : 'Open file' }}
                    </button>
                  </div>
                </div>
                <div class="doc-actions">
                  <Pill :tone="docTone(doc.status)">{{ doc.status }}</Pill>
                  <button
                    type="button"
                    class="btn-sm green"
                    :disabled="verifyingId === doc.id || doc.status === 'verified'"
                    @click="verifyDoc(doc.id, 'verified')"
                  >
                    Verify
                  </button>
                  <button
                    type="button"
                    class="btn-sm red"
                    :disabled="verifyingId === doc.id || doc.status === 'rejected'"
                    @click="verifyDoc(doc.id, 'rejected')"
                  >
                    Reject
                  </button>
                </div>
              </div>

              <div v-if="previewDocId === doc.id && doc.file_url" class="doc-preview">
                <img
                  v-if="isImageDoc(doc)"
                  :src="resolveFileUrl(doc.file_url)"
                  :alt="formatEvent(doc.doc_type)"
                  class="doc-preview-img"
                />
                <iframe
                  v-else-if="isPdfDoc(doc)"
                  :src="resolveFileUrl(doc.file_url)"
                  :title="formatEvent(doc.doc_type)"
                  class="doc-preview-pdf"
                />
                <div v-else class="doc-preview-fallback">
                  <a :href="resolveFileUrl(doc.file_url)" target="_blank" rel="noopener" class="doc-link">
                    Download / Open file ↗
                  </a>
                </div>
              </div>
            </li>
          </ul>
        </section>
      </div>

      <div class="side-col">
        <section class="card">
          <h3>Review Decision</h3>
          <div class="field">
            <label for="review-remarks">Remarks</label>
            <textarea
              id="review-remarks"
              v-model="remarks"
              rows="4"
              placeholder="Add optional notes for this decision..."
            />
          </div>
          <div class="decision-actions">
            <button
              type="button"
              class="btn-sm gray"
              :disabled="saving"
              @click="updateStatus('under_review')"
            >
              Mark Under Review
            </button>
            <button
              type="button"
              class="btn-sm green"
              :disabled="saving"
              @click="updateStatus('approved')"
            >
              Approve
            </button>
            <button
              type="button"
              class="btn-sm red"
              :disabled="saving"
              @click="updateStatus('rejected')"
            >
              Reject
            </button>
          </div>
        </section>

        <section class="card">
          <h3>Activity History</h3>
          <p
            v-if="!application.histories || application.histories.length === 0"
            class="muted-note"
          >
            No history recorded yet.
          </p>
          <ul v-else class="history-list">
            <li v-for="item in application.histories" :key="item.id">
              <div class="history-event">{{ formatEvent(item.event) }}</div>
              <div class="muted-note">{{ formatDateTime(item.created_at) }}</div>
            </li>
          </ul>
        </section>
      </div>
    </div>
  </div>
</template>

<style scoped>
.header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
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
.review-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 16px;
  align-items: start;
}
.main-col,
.side-col {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.card {
  background: #ffffff;
  border: 1px solid #e6ddd7;
  border-radius: 12px;
  padding: 18px 20px;
}
.card h3 {
  margin: 0 0 14px;
  font-size: 15px;
  font-weight: 700;
  color: #2b1a17;
}
.info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 18px;
  margin: 0;
}
.info-grid dt {
  font-size: 12px;
  font-weight: 600;
  color: #6e5e59;
  margin-bottom: 2px;
}
.info-grid dd {
  margin: 0;
  font-size: 13.5px;
  color: #2b1a17;
}
.doc-list,
.history-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.doc-item-wrap {
  border: 1px solid #eee6e1;
  border-radius: 10px;
  overflow: hidden;
  background: #ffffff;
}
.doc-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
}
.doc-title,
.history-event {
  font-size: 13.5px;
  font-weight: 600;
  color: #2b1a17;
}
.doc-links {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 2px;
}
.doc-sep {
  color: #b4a79e;
  font-size: 12px;
}
.doc-link-btn {
  background: none;
  border: none;
  padding: 0;
  font-size: 12.5px;
  font-weight: 600;
  color: #9e3321;
  text-decoration: underline;
  cursor: pointer;
}
.doc-link {
  font-size: 12.5px;
  color: #9e3321;
  text-decoration: underline;
}
.doc-preview {
  border-top: 1px solid #eee6e1;
  background: #faf7f5;
  padding: 12px;
  display: flex;
  justify-content: center;
}
.doc-preview-img {
  max-width: 100%;
  max-height: 460px;
  border-radius: 8px;
  border: 1px solid #e6ddd7;
  object-fit: contain;
  background: #ffffff;
}
.doc-preview-pdf {
  width: 100%;
  height: 540px;
  border: 1px solid #e6ddd7;
  border-radius: 8px;
  background: #ffffff;
}
.doc-preview-fallback {
  padding: 12px;
}
.doc-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 12px;
}
.field label {
  font-size: 13px;
  font-weight: 600;
  color: #2b1a17;
}
.field textarea {
  padding: 10px 12px;
  border: 1px solid #d8cdc6;
  border-radius: 10px;
  font-size: 13.5px;
  color: #2b1a17;
  resize: vertical;
  outline: none;
}
.field textarea:focus {
  border-color: #9e3321;
}
.decision-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.btn-sm {
  background: #ffffff;
  border: 1px solid #ccbfb8;
  border-radius: 8px;
  padding: 7px 14px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-sm.gray {
  color: #2b1a17;
}
.btn-sm.gray:hover:not(:disabled) {
  background: #faf7f5;
}
.btn-sm.green {
  color: #1f8a4d;
  border-color: #1f8a4d;
}
.btn-sm.green:hover:not(:disabled) {
  background: #f0fdf4;
}
.btn-sm.red {
  color: #b2261f;
  border-color: #b2261f;
}
.btn-sm.red:hover:not(:disabled) {
  background: #fef2f2;
}
.btn-sm:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.muted-note {
  font-size: 13px;
  color: #6e5e59;
  margin: 0;
}
@media (max-width: 900px) {
  .review-grid,
  .info-grid {
    grid-template-columns: 1fr;
  }
}
</style>
