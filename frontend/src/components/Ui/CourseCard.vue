<script setup lang="ts">
import { computed } from "vue";

export interface CourseItem {
  id: number;
  code: string;
  title: string;
  department: string;
  instructor: string;
  credits: number;
  enrolled: number;
  capacity: number;
  schedule: string;
  room: string;
  status: "open" | "full" | "closed";
  description: string;
  fromApi?: boolean;
}

const props = withDefaults(
  defineProps<{
    course: CourseItem;
    lang?: "EN" | "KM";
    isEnrolled?: boolean;
    isBusy?: boolean;
    isNewPreview?: boolean;
  }>(),
  {
    lang: "EN",
    isEnrolled: false,
    isBusy: false,
    isNewPreview: false,
  }
);

const emit = defineEmits<{
  (e: "view-details", course: CourseItem): void;
  (e: "enroll", course: CourseItem): void;
}>();

const seatPercent = computed(() =>
  Math.min(100, Math.round((props.course.enrolled / Math.max(1, props.course.capacity)) * 100))
);

const seatTone = computed<"green" | "gold" | "red">(() => {
  if (props.course.status === "full" || props.course.enrolled >= props.course.capacity) {
    return "red";
  }
  if (seatPercent.value >= 80) return "gold";
  return "green";
});

const statusLabel = computed(() => {
  if (props.course.status === "closed") {
    return props.lang === "EN" ? "Closed" : "បានបិទ";
  }
  if (props.course.status === "full" || props.course.enrolled >= props.course.capacity) {
    return props.lang === "EN" ? "Full" : "ចំនួនសិស្សក្នុងថ្នាក់";
  }
  if (seatPercent.value >= 80) {
    return props.lang === "EN" ? "Almost Full" : "ជិតពេញ";
  }
  return props.lang === "EN" ? "Open" : "បើកចុះឈ្មោះ";
});
</script>

<template>
  <article class="course-card" :class="{ 'is-preview': isNewPreview }">
    <div class="card-top">
      <div class="code-row">
        <span class="course-code">{{ course.code }}</span>
        <span class="credit-tag">
          {{ course.credits }} {{ lang === "EN" ? "Credits" : "ក្រេឌីត" }}
        </span>
        <span v-if="isNewPreview" class="new-badge">
          {{ lang === "EN" ? "New" : "ថ្មី" }}
        </span>
      </div>
      <span class="status-pill" :class="seatTone">
        {{ statusLabel }}
      </span>
    </div>

    <h2 class="course-title">{{ course.title }}</h2>
    <div class="course-dept">{{ course.department }}</div>
    <p class="course-desc">{{ course.description }}</p>

    <div class="meta-list">
      <div class="meta-item">
        <span>👤</span>
        <span>{{ course.instructor }}</span>
      </div>
      <div class="meta-item">
        <span>🕒</span>
        <span>{{ course.schedule }}</span>
      </div>
      <div class="meta-item">
        <span>📍</span>
        <span>{{ course.room }}</span>
      </div>
    </div>

    <div class="seat-box">
      <div class="seat-head">
        <span>{{ lang === "EN" ? "Students in Class" : "ចំនួនសិស្សក្នុងថ្នាក់" }}</span>
        <strong>{{ course.enrolled }} / {{ course.capacity }}</strong>
      </div>
      <div class="seat-track">
        <div
          class="seat-fill"
          :class="seatTone"
          :style="{ width: `${seatPercent}%` }"
        ></div>
      </div>
    </div>

    <div class="card-actions">
      <button type="button" class="btn-outline" @click="emit('view-details', course)">
        {{ lang === "EN" ? "View Details" : "មើលព័ត៌មានលម្អិត" }}
      </button>

      <button v-if="isEnrolled" type="button" class="btn-enrolled" disabled>
        {{ lang === "EN" ? "Enrolled ✓" : "បានចុះឈ្មោះ ✓" }}
      </button>

      <button
        v-else
        type="button"
        class="btn-enroll"
        :disabled="course.status !== 'open' || isBusy"
        @click="emit('enroll', course)"
      >
        {{
          isBusy
            ? lang === "EN"
              ? "Enrolling..."
              : "កំពុងចុះឈ្មោះ..."
            : course.status !== "open"
              ? lang === "EN"
                ? "Class Full"
                : "ចំនួនសិស្សក្នុងថ្នាក់"
              : lang === "EN"
                ? "Enroll Now"
                : "ចុះឈ្មោះរៀន"
        }}
      </button>
    </div>
  </article>
</template>

<style scoped>
.course-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
  box-shadow: 0 4px 14px rgba(34, 24, 20, 0.025);
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.course-card:hover {
  transform: translateY(-2px);
  border-color: #d9cfc3;
  box-shadow: 0 10px 24px rgba(34, 24, 20, 0.06);
}

.course-card.is-preview {
  border-color: #e5b84b;
  box-shadow: 0 8px 20px rgba(229, 184, 75, 0.16);
}

.card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.code-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.course-code {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  color: #7b1e22;
  background: #fdf2f2;
  border: 1px solid #f4d8d8;
  border-radius: 7px;
  padding: 0.18rem 0.55rem;
}

.credit-tag {
  font-size: 0.71rem;
  font-weight: 600;
  color: #6b635b;
  background: #f4f0e8;
  border-radius: 7px;
  padding: 0.18rem 0.5rem;
}

.new-badge {
  font-size: 0.68rem;
  font-weight: 700;
  color: #7a2021;
  background: #fef3c7;
  border: 1px solid #e5b84b;
  border-radius: 999px;
  padding: 0.12rem 0.5rem;
}

.status-pill {
  font-size: 0.69rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.18rem 0.6rem;
}

.status-pill.green {
  background: #dcfce7;
  color: #15803d;
}

.status-pill.gold {
  background: #fef3c7;
  color: #a16207;
}

.status-pill.red {
  background: #fee2e2;
  color: #b91c1c;
}

.course-title {
  margin: 0.1rem 0 0;
  font-size: 1.02rem;
  font-weight: 800;
  color: #1f1a17;
  line-height: 1.3;
}

.course-dept {
  font-size: 0.76rem;
  font-weight: 600;
  color: #8c837a;
  margin-top: -0.35rem;
}

.course-desc {
  margin: 0;
  font-size: 0.8rem;
  color: #57534e;
  line-height: 1.5;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.meta-list {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  padding: 0.65rem 0.75rem;
  background: #faf9f6;
  border: 1px solid #f0ebe3;
  border-radius: 10px;
  font-size: 0.76rem;
  color: #44403c;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.seat-box {
  margin-top: auto;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.seat-head {
  display: flex;
  justify-content: space-between;
  font-size: 0.73rem;
  color: #78716c;
}

.seat-head strong {
  color: #292524;
}

.seat-track {
  height: 6px;
  border-radius: 999px;
  background: #f0ebe3;
  overflow: hidden;
}

.seat-fill {
  height: 100%;
  border-radius: 999px;
}

.seat-fill.green {
  background: #16a34a;
}

.seat-fill.gold {
  background: #d97706;
}

.seat-fill.red {
  background: #dc2626;
}

.card-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.55rem;
  margin-top: 0.2rem;
}

.btn-outline {
  height: 36px;
  border-radius: 9px;
  border: 1px solid #e2dbd0;
  background: #ffffff;
  color: #292524;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-outline:hover {
  background: #f6f4ef;
}

.btn-enroll {
  height: 36px;
  border-radius: 9px;
  border: none;
  background: #6c181b;
  color: #ffffff;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-enroll:hover:not(:disabled) {
  background: #531214;
}

.btn-enroll:disabled {
  background: #d6cfc7;
  color: #78716c;
  cursor: not-allowed;
}

.btn-enrolled {
  height: 36px;
  border-radius: 9px;
  border: 1px solid #bbf7d0;
  background: #ecfdf5;
  color: #15803d;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: default;
}
</style>
