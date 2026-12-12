<script setup lang="ts">
import { computed, inject, ref, type Ref } from "vue";

const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

interface FeeLine {
  id: number;
  en: string;
  km: string;
  amount: number;
  status: "paid" | "due";
}

const feeLines = ref<FeeLine[]>([
  { id: 1, en: "Semester 1 Tuition (15 Credits)", km: "ថ្លៃសិក្សា ឆមាសទី ១ (១៥ ក្រេឌីត)", amount: 450, status: "paid" },
  { id: 2, en: "Computer Lab & Software License", km: "ថ្លៃបន្ទប់កុំព្យូទ័រ និងកម្មវិធី", amount: 45, status: "paid" },
  { id: 3, en: "Digital Campus ID & Library Pass", km: "កាតនិស្សិតឌីជីថល និងបណ្ណាល័យ", amount: 15, status: "paid" },
  { id: 4, en: "Student Activity & Exam Fee", km: "ថ្លៃសកម្មភាពនិស្សិត និងការប្រឡង", amount: 25, status: "paid" },
]);

const payments = ref([
  {
    id: "INV-2026-0842",
    date: "Oct 10, 2026",
    method: "KHQR · Bakong / ABA",
    amount: 535,
    status: "Cleared",
  },
]);

const totalFee = computed(() =>
  feeLines.value.reduce((sum, f) => sum + f.amount, 0)
);
const totalPaid = computed(() =>
  feeLines.value
    .filter((f) => f.status === "paid")
    .reduce((sum, f) => sum + f.amount, 0)
);
const balance = computed(() => Math.max(0, totalFee.value - totalPaid.value));

const showKhqrModal = ref(false);
const receiptNotice = ref("");

const downloadReceipt = (invId: string) => {
  receiptNotice.value =
    lang.value === "EN"
      ? `Receipt ${invId} is ready — printed/saved copy generated.`
      : `វិក្កយបត្រ ${invId} ត្រៀមរួចរាល់សម្រាប់ទាញយក។`;
};
</script>

<template>
  <div class="fees-page">
    <!-- Hero Banner -->
    <section class="hero-card">
      <div>
        <div class="status-chip">
          <span class="dot"></span>
          <span>
            {{
              balance === 0
                ? lang === "EN"
                  ? "Cleared for Final Exams · Paid in Full"
                  : "បានទូទាត់គ្រប់ចំនួន · មានសិទ្ធិប្រឡងឆមាស"
                : lang === "EN"
                  ? "Payment Pending"
                  : "នៅមានសមតុល្យត្រូវទូទាត់"
            }}
          </span>
        </div>
        <h1 class="hero-title">
          {{ lang === "EN" ? "Tuition Fees & KHQR Payments" : "ថ្លៃសិក្សា និងការទូទាត់ KHQR" }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? "Review semester tuition breakdown, instant KHQR clearance, and official payment receipts."
              : "ពិនិត្យមើលតារាងថ្លៃសិក្សាប្រចាំឆមាស ការទូទាត់រហ័សតាម KHQR និងវិក្កយបត្រផ្លូវការ។"
          }}
        </p>
      </div>

      <div class="hero-actions">
        <button type="button" class="btn-maroon" @click="showKhqrModal = true">
          <span>▦ {{ lang === "EN" ? "Pay / View KHQR" : "បង់ប្រាក់តាម KHQR" }}</span>
        </button>
      </div>
    </section>

    <div v-if="receiptNotice" class="banner-alert">{{ receiptNotice }}</div>

    <!-- KPI Strip -->
    <section class="kpi-grid">
      <article class="kpi-card">
        <span class="kpi-label">
          {{ lang === "EN" ? "SEMESTER TUITION" : "ថ្លៃសិក្សាសរុបឆមាសនេះ" }}
        </span>
        <strong class="kpi-val">${{ totalFee.toFixed(2) }}</strong>
        <span class="kpi-sub">
          {{ lang === "EN" ? "Academic Year 2026–2027" : "ឆ្នាំសិក្សា ២០២៦–២០២៧" }}
        </span>
      </article>

      <article class="kpi-card">
        <span class="kpi-label">
          {{ lang === "EN" ? "AMOUNT PAID" : "ចំនួនទឹកប្រាក់បានបង់" }}
        </span>
        <strong class="kpi-val green">${{ totalPaid.toFixed(2) }}</strong>
        <span class="kpi-sub">
          {{ lang === "EN" ? "Verified via Bakong KHQR" : "បានផ្ទៀងផ្ទាត់តាម Bakong KHQR" }}
        </span>
      </article>

      <article class="kpi-card">
        <span class="kpi-label">
          {{ lang === "EN" ? "OUTSTANDING BALANCE" : "សមតុល្យនៅសល់" }}
        </span>
        <div class="kpi-row">
          <strong class="kpi-val">${{ balance.toFixed(2) }}</strong>
          <span v-if="balance === 0" class="paid-pill">
            {{ lang === "EN" ? "Paid in Full" : "បង់រួចរាល់" }}
          </span>
        </div>
        <span class="kpi-sub">
          {{ lang === "EN" ? "Next installment: May 15, 2027" : "កាលបរិច្ឆេទបង់បន្ទាប់៖ 15 ឧសភា 2027" }}
        </span>
      </article>
    </section>

    <!-- Main 2-Column Layout -->
    <section class="content-grid">
      <!-- Left: Fee Breakdown + History -->
      <div class="left-stack">
        <article class="panel-card">
          <h2 class="section-title">
            {{ lang === "EN" ? "Semester 1 Fee Breakdown" : "លម្អិតថ្លៃសិក្សា ឆមាសទី ១" }}
          </h2>
          <div class="fee-table">
            <div v-for="line in feeLines" :key="line.id" class="fee-row">
              <div>
                <div class="fee-name">{{ lang === "EN" ? line.en : line.km }}</div>
              </div>
              <div class="fee-right">
                <strong>${{ line.amount.toFixed(2) }}</strong>
                <span class="paid-pill">{{ lang === "EN" ? "Paid" : "បានបង់" }}</span>
              </div>
            </div>
            <div class="fee-total">
              <span>{{ lang === "EN" ? "Total" : "សរុប" }}</span>
              <strong>${{ totalFee.toFixed(2) }}</strong>
            </div>
          </div>
        </article>

        <article class="panel-card">
          <h2 class="section-title">
            {{ lang === "EN" ? "Payment History & Receipts" : "ប្រវត្តិការទូទាត់ និងវិក្កយបត្រ" }}
          </h2>
          <div v-for="p in payments" :key="p.id" class="history-row">
            <div>
              <div class="inv-id">{{ p.id }}</div>
              <div class="inv-meta">{{ p.date }} · {{ p.method }}</div>
            </div>
            <div class="inv-right">
              <strong>${{ p.amount.toFixed(2) }}</strong>
              <button type="button" class="btn-outline" @click="downloadReceipt(p.id)">
                {{ lang === "EN" ? "Receipt" : "វិក្កយបត្រ" }}
              </button>
            </div>
          </div>
        </article>
      </div>

      <!-- Right: KHQR Quick Pay Card -->
      <aside class="panel-card khqr-panel">
        <div class="khqr-banner">KHQR · BAKONG</div>
        <h2 class="khqr-title">
          {{ lang === "EN" ? "Instant Tuition Clearance" : "ទូទាត់ថ្លៃសិក្សារហ័សតាម KHQR" }}
        </h2>
        <p class="khqr-desc">
          {{
            lang === "EN"
              ? "Scan with ABA, ACLEDA, Wing, or any Bakong-supported banking app for automatic receipt verification."
              : "ស្កេនជាមួយ ABA, ACLEDA, Wing ឬធនាគារដែលគាំទ្រ Bakong ដើម្បីទូទាត់ និងទទួលវិក្កយបត្រដោយស្វ័យប្រវត្តិ។"
          }}
        </p>

        <div class="qr-box">
          <div class="qr-matrix" aria-hidden="true">
            <span v-for="n in 36" :key="n" :class="{ on: (n * 5 + 2) % 3 !== 0 }"></span>
          </div>
          <div class="qr-merchant">CHENLA UNIVERSITY FINANCE</div>
          <div class="qr-sub">USD · 000 123 456</div>
        </div>

        <button type="button" class="btn-maroon full" @click="showKhqrModal = true">
          {{ lang === "EN" ? "Open Fullscreen KHQR" : "បើកកូដ KHQR ពេញអេក្រង់" }}
        </button>
      </aside>
    </section>

    <!-- KHQR Modal -->
    <div v-if="showKhqrModal" class="modal-backdrop" @click.self="showKhqrModal = false">
      <div class="modal-box">
        <div class="modal-head">
          <h3>{{ lang === "EN" ? "Chenla University KHQR" : "កូដ KHQR សាកលវិទ្យាល័យ ចេនឡា" }}</h3>
          <button type="button" class="close-btn" @click="showKhqrModal = false">✕</button>
        </div>
        <div class="khqr-card-lg">
          <div class="khqr-red-top">KHQR</div>
          <div class="khqr-body">
            <div class="qr-merchant">CHENLA UNIVERSITY</div>
            <div class="qr-amount">${{ balance > 0 ? balance.toFixed(2) : "0.00" }} USD</div>
            <div class="qr-matrix lg" aria-hidden="true">
              <span v-for="n in 49" :key="n" :class="{ on: (n * 3 + 1) % 2 === 0 }"></span>
            </div>
            <p class="qr-sub">
              {{
                balance === 0
                  ? lang === "EN"
                    ? "Your current semester balance is $0.00 (Paid in Full)."
                    : "សមតុល្យឆមាសនេះរបស់អ្នកគឺ $0.00 (បានបង់រួចរាល់)។"
                  : lang === "EN"
                    ? "Scan using any Bakong KHQR mobile banking app."
                    : "ស្កេនដោយប្រើកម្មវិធីធនាគារ Bakong KHQR ណាមួយ។"
              }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fees-page {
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

.btn-maroon {
  height: 40px;
  padding: 0 1.15rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #7d1d21 100%);
  color: #ffffff;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 5px 14px rgba(101, 22, 25, 0.18);
}

.btn-maroon.full {
  width: 100%;
}

.btn-outline {
  height: 32px;
  padding: 0 0.8rem;
  border-radius: 8px;
  border: 1px solid #e2dbd0;
  background: #ffffff;
  color: #292524;
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
}

.banner-alert {
  padding: 0.75rem 1rem;
  border-radius: 11px;
  font-size: 0.82rem;
  font-weight: 600;
  background: #ecfdf5;
  border: 1px solid #bbf7d0;
  color: #15803d;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.kpi-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 15px;
  padding: 1.15rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.kpi-label {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: #78716c;
}

.kpi-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.kpi-val {
  font-size: 1.65rem;
  font-weight: 800;
  color: #1f1a17;
}

.kpi-val.green {
  color: #15803d;
}

.kpi-sub {
  font-size: 0.75rem;
  color: #8c837a;
}

.paid-pill {
  font-size: 0.7rem;
  font-weight: 700;
  color: #15803d;
  background: #dcfce7;
  border-radius: 999px;
  padding: 0.14rem 0.55rem;
}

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
}

.fee-table {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.fee-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.75rem 0.95rem;
  border-radius: 11px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
}

.fee-name {
  font-size: 0.84rem;
  font-weight: 600;
}

.fee-right {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.86rem;
}

.fee-total {
  display: flex;
  justify-content: space-between;
  padding: 0.75rem 0.95rem 0.25rem;
  border-top: 1px solid #ece6dc;
  font-size: 0.94rem;
  font-weight: 800;
}

.history-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem 1rem;
  border-radius: 11px;
  background: #faf9f6;
  border: 1px solid #ece6dc;
}

.inv-id {
  font-size: 0.86rem;
  font-weight: 700;
  color: #1f1a17;
}

.inv-meta {
  font-size: 0.75rem;
  color: #6b635b;
  margin-top: 2px;
}

.inv-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

/* KHQR Card */
.khqr-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 0.75rem;
}

.khqr-banner {
  background: #b91c1c;
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  padding: 0.25rem 0.85rem;
  border-radius: 999px;
}

.khqr-title {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
}

.khqr-desc {
  margin: 0;
  font-size: 0.78rem;
  color: #6b635b;
  line-height: 1.5;
}

.qr-box {
  width: 100%;
  background: #faf9f6;
  border: 1px solid #e6dfd5;
  border-radius: 14px;
  padding: 1.1rem;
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

.qr-matrix.lg {
  grid-template-columns: repeat(7, 14px);
}

.qr-matrix span {
  width: 13px;
  height: 13px;
  border-radius: 2px;
  background: #ece6dc;
}

.qr-matrix.lg span {
  width: 14px;
  height: 14px;
}

.qr-matrix span.on {
  background: #1f1a17;
}

.qr-merchant {
  font-size: 0.8rem;
  font-weight: 800;
  color: #1f1a17;
}

.qr-sub {
  font-size: 0.73rem;
  color: #78716c;
  margin: 0;
}

/* Modal */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(24, 15, 12, 0.52);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 60;
}

.modal-box {
  width: 100%;
  max-width: 380px;
  background: #ffffff;
  border-radius: 16px;
  padding: 1.25rem;
  box-shadow: 0 20px 44px rgba(0, 0, 0, 0.25);
}

.modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.9rem;
}

.modal-head h3 {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
}

.close-btn {
  background: transparent;
  border: none;
  font-size: 1rem;
  color: #78716c;
  cursor: pointer;
}

.khqr-card-lg {
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid #e6dfd5;
}

.khqr-red-top {
  background: #b91c1c;
  color: #ffffff;
  text-align: center;
  padding: 0.65rem;
  font-weight: 900;
  letter-spacing: 0.1em;
}

.khqr-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.65rem;
  text-align: center;
}

.qr-amount {
  font-size: 1.4rem;
  font-weight: 800;
  color: #7b1e22;
}

@media (max-width: 960px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
