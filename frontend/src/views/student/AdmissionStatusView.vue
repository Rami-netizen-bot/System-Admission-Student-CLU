<script setup lang="ts">
import { computed, inject, onMounted, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

const user = computed(() =>
  JSON.parse(
    localStorage.getItem("clu_user") ||
      sessionStorage.getItem("clu_user") ||
      "{}"
  )
);

const admission = ref<any>(
  JSON.parse(localStorage.getItem("clu_admission") || "null")
);
const studentRecord = ref<any>(null);

const loadMyApplication = async () => {
  try {
    const res = await api.get("/my-application");
    if (res.data?.data) {
      admission.value = res.data.data;
      localStorage.setItem("clu_admission", JSON.stringify(res.data.data));
      if (Array.isArray(res.data.data.documents) && res.data.data.documents.length) {
        documents.value = res.data.data.documents.map((d: any) => ({
          id: Number(d.id),
          en: String(d.doc_type || "Document").replace(/_/g, " "),
          km: String(d.doc_type || "ឯកសារ").replace(/_/g, " "),
          status: d.status || "pending",
        }));
      }
    }
    if (res.data?.student) {
      studentRecord.value = res.data.student;
    }
  } catch {
    // Keep cached admission if offline
  }
};

const studentName = computed(
  () => admission.value?.student_name || user.value.user_name || "Sokha Phan"
);
const applicationNo = computed(
  () =>
    studentRecord.value?.student_no ||
    admission.value?.application_no ||
    `CU2026-${String(user.value.user_id || 842).padStart(4, "0")}`
);
const programName = computed(
  () =>
    admission.value?.program_detail?.name ||
    admission.value?.program ||
    "B.Sc. in Computer Science"
);
const statusRaw = computed(() =>
  (admission.value?.status || "pending").toLowerCase()
);

onMounted(loadMyApplication);

const steps = computed(() => {
  const idx =
    statusRaw.value === "approved"
      ? 4
      : statusRaw.value === "under_review"
        ? 3
        : statusRaw.value === "pending"
          ? 2
          : 1;
  return [
    {
      num: 1,
      en: "Application Submitted",
      km: "ដាក់ពាក្យស្នើសុំរួចរាល់",
      done: idx >= 1,
      active: idx === 1,
    },
    {
      num: 2,
      en: "Documents Checked",
      km: "ត្រួតពិនិត្យឯកសារ",
      done: idx >= 2,
      active: idx === 2,
    },
    {
      num: 3,
      en: "Committee Review",
      km: "គណៈកម្មការពិនិត្យ",
      done: idx >= 3,
      active: idx === 3,
    },
    {
      num: 4,
      en: "Admission Decision",
      km: "លទ្ធផលការចូលរៀន",
      done: idx >= 4,
      active: idx === 4,
    },
  ];
});

const documents = ref([
  { id: 1, en: "National ID / Passport", km: "អត្តសញ្ញាណប័ណ្ណ / លិខិតឆ្លងដែន", status: "verified" },
  { id: 2, en: "High School Certificate (BacII)", km: "សញ្ញាបត្រមធ្យមសិក្សាទុតិយភូមិ", status: "verified" },
  { id: 3, en: "Academic Transcript", km: "ព្រឹត្តិបត្រពិន្ទុ", status: "verified" },
  { id: 4, en: "4×6 ID Photo", km: "រូបថត 4×6", status: "pending" },
]);

const statusBadgeText = computed(() => {
  if (statusRaw.value === "approved") return lang.value === "EN" ? "Admitted / Active" : "បានអនុម័ត / កំពុងសិក្សា";
  if (statusRaw.value === "rejected") return lang.value === "EN" ? "Not Admitted" : "មិនត្រូវបានអនុម័ត";
  if (statusRaw.value === "under_review") return lang.value === "EN" ? "Under Review" : "កំពុងពិនិត្យ";
  return lang.value === "EN" ? "Submitted" : "បានដាក់ពាក្យ";
});
</script>

<template>
  <div class="admission-page">
    <!-- Hero Banner -->
    <section class="hero-card">
      <div>
        <div class="status-chip" :class="statusRaw">
          <span class="dot"></span>
          <span>{{ statusBadgeText }}</span>
        </div>
        <h1 class="hero-title">
          {{ lang === "EN" ? "Admission Status & Digital ID" : "ស្ថានភាពចូលរៀន និងកាតនិស្សិត" }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? `Application ${applicationNo} · ${programName} · Academic Year 2026–2027`
              : `លេខពាក្យស្នើសុំ ${applicationNo} · ${programName} · ឆ្នាំសិក្សា ២០២៦–២០២៧`
          }}
        </p>
      </div>

      <div class="hero-actions">
        <button
          type="button"
          class="btn-outline"
          @click="router.push('/student/application')"
        >
          {{ lang === "EN" ? "Application Form" : "ទម្រង់ពាក្យស្នើសុំ" }}
        </button>
        <button
          type="button"
          class="btn-maroon"
          @click="router.push('/student/letter')"
        >
          <span>📄 {{ lang === "EN" ? "Admission Letter" : "លិខិតអនុញ្ញាតចូលរៀន" }}</span>
        </button>
      </div>
    </section>

    <!-- 4-Step Progress Tracker -->
    <section class="panel-card">
      <h2 class="section-title">
        {{ lang === "EN" ? "Application Progress" : "ដំណើរការពិនិត្យពាក្យស្នើសុំ" }}
      </h2>
      <div class="stepper">
        <div
          v-for="s in steps"
          :key="s.num"
          class="step-item"
          :class="{ done: s.done, active: s.active }"
        >
          <div class="step-circle">
            <span v-if="s.done">✓</span>
            <span v-else>{{ s.num }}</span>
          </div>
          <div class="step-label">{{ lang === "EN" ? s.en : s.km }}</div>
        </div>
      </div>
    </section>

    <!-- Main 2-Column Content -->
    <section class="content-grid">
      <!-- Left: Applicant Details & Documents -->
      <div class="left-stack">
        <article class="panel-card">
          <h2 class="section-title">
            {{ lang === "EN" ? "Applicant Summary" : "ព័ត៌មានសង្ខេបបេក្ខជន" }}
          </h2>
          <dl class="info-grid">
            <div>
              <dt>{{ lang === "EN" ? "Full Name" : "ឈ្មោះពេញ" }}</dt>
              <dd>{{ studentName }}</dd>
            </div>
            <div>
              <dt>{{ lang === "EN" ? "Email" : "អ៊ីមែល" }}</dt>
              <dd>{{ user.email || "sokha.phan@chenla.edu.kh" }}</dd>
            </div>
            <div>
              <dt>{{ lang === "EN" ? "Application No." : "លេខពាក្យស្នើសុំ" }}</dt>
              <dd>{{ applicationNo }}</dd>
            </div>
            <div>
              <dt>{{ lang === "EN" ? "Program" : "ជំនាញសិក្សា" }}</dt>
              <dd>{{ programName }}</dd>
            </div>
            <div>
              <dt>{{ lang === "EN" ? "Campus" : "សាខា" }}</dt>
              <dd>{{ lang === "EN" ? "Phnom Penh Main Campus" : "សាខាធំ ភ្នំពេញ" }}</dd>
            </div>
            <div>
              <dt>{{ lang === "EN" ? "Shift" : "វេនសិក្សា" }}</dt>
              <dd>{{ lang === "EN" ? "Morning Shift" : "វេនព្រឹក" }}</dd>
            </div>
          </dl>
        </article>

        <article class="panel-card">
          <h2 class="section-title">
            {{ lang === "EN" ? "Document Verification" : "ការផ្ទៀងផ្ទាត់ឯកសារ" }}
          </h2>
          <ul class="doc-list">
            <li v-for="doc in documents" :key="doc.id" class="doc-row">
              <span>{{ lang === "EN" ? doc.en : doc.km }}</span>
              <span class="doc-badge" :class="doc.status">
                {{
                  doc.status === "verified"
                    ? lang === "EN"
                      ? "Verified ✓"
                      : "បានផ្ទៀងផ្ទាត់ ✓"
                    : lang === "EN"
                      ? "Pending"
                      : "រង់ចាំពិនិត្យ"
                }}
              </span>
            </li>
          </ul>
        </article>
      </div>

      <!-- Right: Digital Student ID Card -->
      <aside class="panel-card id-panel">
        <h2 class="section-title">
          {{ lang === "EN" ? "Digital Campus Pass" : "កាតនិស្សិតឌីជីថល" }}
        </h2>
        <div class="id-card">
          <div class="id-head">
            <span class="id-uni">CHENLA UNIVERSITY</span>
            <span class="id-pill">ACTIVE</span>
          </div>
          <div class="id-student">{{ studentName }}</div>
          <div class="id-sub">{{ applicationNo }} · {{ programName }}</div>
          <div class="qr-card">
            <div class="qr-matrix" aria-hidden="true">
              <span v-for="n in 36" :key="n" :class="{ on: (n * 7 + 3) % 3 !== 0 }"></span>
            </div>
            <span class="qr-hint">
              {{ lang === "EN" ? "Scan at Campus Gate & Library" : "ស្កេននៅច្រកចូលសាលា និងបណ្ណាល័យ" }}
            </span>
          </div>
          <div class="id-footer">
            <span>{{ lang === "EN" ? "Valid Through: Dec 2027" : "មានសុពលភាពដល់៖ ធ្នូ ២០២៧" }}</span>
            <span>PHNOM PENH</span>
          </div>
        </div>
      </aside>
    </section>
  </div>
</template>

<style scoped>
.admission-page {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.hero-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.4rem 1.65rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  box-shadow: 0 4px 16px rgba(34, 24, 20, 0.03);
}

.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  color: #15803d;
  font-size: 0.74rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.24rem 0.75rem;
  margin-bottom: 0.65rem;
}

.status-chip .dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #16a34a;
}

.hero-title {
  margin: 0 0 0.3rem;
  font-size: 1.55rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.hero-sub {
  margin: 0;
  font-size: 0.84rem;
  color: #6b635b;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-shrink: 0;
}

.btn-outline {
  height: 40px;
  padding: 0 1rem;
  border-radius: 10px;
  border: 1px solid #e2dbd0;
  background: #faf9f6;
  color: #292524;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-maroon {
  height: 40px;
  padding: 0 1.1rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #7d1d21 100%);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 5px 14px rgba(101, 22, 25, 0.18);
}

.panel-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.3rem 1.5rem;
}

.section-title {
  margin: 0 0 1rem;
  font-size: 1rem;
  font-weight: 800;
  color: #1f1a17;
}

/* Stepper */
.stepper {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.75rem;
}

.step-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 0.5rem;
  padding: 0.75rem 0.5rem;
  border-radius: 12px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
}

.step-item.done {
  background: #fdf6f6;
  border-color: #efd4d4;
}

.step-circle {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #e5dfd5;
  color: #57534e;
  font-size: 0.8rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.step-item.done .step-circle {
  background: #7b1e22;
  color: #ffffff;
}

.step-label {
  font-size: 0.76rem;
  font-weight: 700;
  color: #292524;
}

/* Content Grid */
.content-grid {
  display: grid;
  grid-template-columns: 1.55fr 1fr;
  gap: 1.15rem;
  align-items: start;
}

.left-stack {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.9rem 1.25rem;
  margin: 0;
}

.info-grid dt {
  font-size: 0.72rem;
  font-weight: 700;
  color: #8c837a;
}

.info-grid dd {
  margin: 3px 0 0;
  font-size: 0.86rem;
  font-weight: 600;
  color: #1f1a17;
}

.doc-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.doc-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 0.95rem;
  border-radius: 11px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
  font-size: 0.83rem;
  font-weight: 600;
}

.doc-badge {
  font-size: 0.71rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.16rem 0.6rem;
}

.doc-badge.verified {
  background: #dcfce7;
  color: #15803d;
}

.doc-badge.pending {
  background: #fef3c7;
  color: #a16207;
}

/* Digital ID Card */
.id-card {
  background: linear-gradient(145deg, #4b1013 0%, #761b1f 100%);
  color: #ffffff;
  border-radius: 16px;
  padding: 1.3rem;
  box-shadow: 0 12px 28px rgba(75, 16, 19, 0.22);
}

.id-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #f0c05a;
  margin-bottom: 1rem;
}

.id-pill {
  background: rgba(74, 222, 128, 0.22);
  color: #86efac;
  padding: 0.14rem 0.55rem;
  border-radius: 999px;
}

.id-student {
  font-size: 1.25rem;
  font-weight: 800;
}

.id-sub {
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.76);
  margin: 0.2rem 0 1.1rem;
}

.qr-card {
  background: #ffffff;
  color: #292524;
  border-radius: 12px;
  padding: 0.95rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

.qr-matrix {
  display: grid;
  grid-template-columns: repeat(6, 13px);
  gap: 3px;
}

.qr-matrix span {
  width: 13px;
  height: 13px;
  border-radius: 2px;
  background: #f0ebe3;
}

.qr-matrix span.on {
  background: #292524;
}

.qr-hint {
  font-size: 0.72rem;
  color: #78716c;
  font-weight: 500;
}

.id-footer {
  margin-top: 0.9rem;
  display: flex;
  justify-content: space-between;
  font-size: 0.68rem;
  color: rgba(255, 255, 255, 0.7);
  letter-spacing: 0.04em;
}

@media (max-width: 960px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
  .stepper {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 680px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .info-grid {
    grid-template-columns: 1fr;
  }
}
</style>
