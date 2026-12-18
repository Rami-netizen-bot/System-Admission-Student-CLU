<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import AuthLayout, { type TrackKey } from "../../layouts/AuthLayout.vue";
import api from "../../services/api";
import { saveStudentSession } from "../../services/authSession";

const router = useRouter();

const selectedTrack = ref<TrackKey>("undergraduate");
const showPassword = ref(false);
const showConfirm = ref(false);

interface ProgramOption {
  value: string;
  en: string;
  km: string;
  registered_count?: number;
  max_students?: number;
  remaining_seats?: number;
  is_full?: boolean;
}

const programTranslations: Record<string, string> = {
  "Computer Science": "វិទ្យាសាស្ត្រកុំព្យូទ័រ",
  "Information Technology": "ព័ត៌មានវិទ្យា",
  "Business Administration": "គ្រប់គ្រងពាណិជ្ជកម្ម",
  "Accounting & Finance": "គណនេយ្យ និងហិរញ្ញវត្ថុ",
  "English Literature": "អក្សរសាស្ត្រអង់គ្លេស",
  "Law & Public Administration": "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ",
  "Software Engineering": "វិស្វកម្មសូហ្វវែរ",
  "Nursing": "គិលានុបដ្ឋាក",
  "Pharmacy": "ឱសថសាស្ត្រ",
  "Medicine": "វេជ្ជសាស្ត្រ",
};

const defaultPrograms: ProgramOption[] = [
  { value: "Computer Science", en: "Computer Science", km: "វិទ្យាសាស្ត្រកុំព្យូទ័រ" },
  { value: "Information Technology", en: "Information Technology", km: "ព័ត៌មានវិទ្យា" },
  { value: "Business Administration", en: "Business Administration", km: "គ្រប់គ្រងពាណិជ្ជកម្ម" },
  { value: "Accounting & Finance", en: "Accounting & Finance", km: "គណនេយ្យ និងហិរញ្ញវត្ថុ" },
  { value: "English Literature", en: "English Literature", km: "អក្សរសាស្ត្រអង់គ្លេស" },
  { value: "Law & Public Administration", en: "Law & Public Administration", km: "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ" },
];

const degreeLevels: ProgramOption[] = [
  { value: "Bachelor", en: "Bachelor's Degree", km: "បរិញ្ញាបត្រ" },
  { value: "Associate", en: "Associate Degree", km: "បរិញ្ញាបត្ររង" },
  { value: "Master", en: "Master's Degree", km: "បរិញ្ញាបត្រជាន់ខ្ពស់" },
];

const departments = ref<ProgramOption[]>(defaultPrograms);

const selectedProgramOption = computed(() =>
  departments.value.find((d) => d.value === form.program) || null
);
const availablePrograms = computed(() =>
  departments.value.filter((d) => !d.is_full && (d.remaining_seats ?? 35) > 0)
);
const isSelectedProgramFull = computed(() =>
  Boolean(selectedProgramOption.value?.is_full)
);

const form = reactive({
  full_name: "",
  dob: "",
  email: "",
  phone: "",
  degree_level: "",
  program: "",
  password: "",
  password_confirmation: "",
  terms: false,
});

const loading = ref(false);
const errorMessage = ref("");
const infoMessage = ref("");
const fieldErrors = ref<Record<string, string[]>>({});

// Cambodia timezone (Asia/Phnom_Penh) today
const getCambodiaToday = () => {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Phnom_Penh",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  const y = Number(parts.find((p) => p.type === "year")?.value || 2026);
  const m = Number(parts.find((p) => p.type === "month")?.value || 1);
  const d = Number(parts.find((p) => p.type === "day")?.value || 1);
  return { year: y, month: m, day: d };
};

const cambodiaToday = getCambodiaToday();
const MIN_YEAR = 1900;

const dobText = ref("");
const dobError = ref("");
const showDobPicker = ref(false);
const dobContainerRef = ref<HTMLElement | null>(null);
const pickerYear = ref(2005);
const pickerMonth = ref(1); // 1-12

const yearsList = computed(() => {
  const list: number[] = [];
  for (let y = cambodiaToday.year; y >= MIN_YEAR; y--) {
    list.push(y);
  }
  return list;
});

const monthsEn = [
  "January", "February", "March", "April", "May", "June",
  "July", "August", "September", "October", "November", "December",
];
const monthsKm = [
  "មករា", "កុម្ភៈ", "មីនា", "មេសា", "ឧសភា", "មិថុនា",
  "កក្កដា", "សីហា", "កញ្ញា", "តុលា", "វិច្ឆិកា", "ធ្នូ",
];
const weekdaysEn = ["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"];
const weekdaysKm = ["អា", "ច", "អ", "ព", "ព្រ", "សុ", "ស"];

const pad2 = (n: number) => String(n).padStart(2, "0");

const isAfterCambodiaToday = (y: number, m: number, d: number) => {
  if (y !== cambodiaToday.year) return y > cambodiaToday.year;
  if (m !== cambodiaToday.month) return m > cambodiaToday.month;
  return d > cambodiaToday.day;
};

const calendarCells = computed(() => {
  const firstDow = new Date(pickerYear.value, pickerMonth.value - 1, 1).getDay();
  const daysInMonth = new Date(pickerYear.value, pickerMonth.value, 0).getDate();
  const cells: (number | null)[] = [];
  for (let i = 0; i < firstDow; i++) cells.push(null);
  for (let d = 1; d <= daysInMonth; d++) cells.push(d);
  return cells;
});

const parseCambodiaDob = (raw: string): string | null => {
  const match = raw.trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (!match) return null;
  const day = Number(match[1]);
  const month = Number(match[2]);
  const year = Number(match[3]);
  if (year < MIN_YEAR || year > cambodiaToday.year) return null;
  if (month < 1 || month > 12) return null;
  const maxDay = new Date(year, month, 0).getDate();
  if (day < 1 || day > maxDay) return null;
  if (isAfterCambodiaToday(year, month, day)) return null;
  return `${year}-${pad2(month)}-${pad2(day)}`;
};

const onDobInput = (e: Event) => {
  const input = e.target as HTMLInputElement;
  const digits = input.value.replace(/\D/g, "").slice(0, 8);
  let formatted = digits;
  if (digits.length > 4) {
    formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
  } else if (digits.length > 2) {
    formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
  }
  dobText.value = formatted;
  dobError.value = "";

  if (formatted.length === 10) {
    const iso = parseCambodiaDob(formatted);
    if (iso) {
      form.dob = iso;
      const [y, m] = iso.split("-").map(Number);
      pickerYear.value = y;
      pickerMonth.value = m;
    } else {
      form.dob = "";
      dobError.value = `សូមបញ្ចូលថ្ងៃ/ខែ/ឆ្នាំ ឱ្យត្រឹមត្រូវ (1900–${cambodiaToday.year})`;
    }
  } else {
    form.dob = "";
  }
};

const selectCalendarDay = (day: number) => {
  if (isAfterCambodiaToday(pickerYear.value, pickerMonth.value, day)) return;
  dobText.value = `${pad2(day)}/${pad2(pickerMonth.value)}/${pickerYear.value}`;
  form.dob = `${pickerYear.value}-${pad2(pickerMonth.value)}-${pad2(day)}`;
  dobError.value = "";
  showDobPicker.value = false;
};

const isSelectedDay = (day: number) =>
  form.dob === `${pickerYear.value}-${pad2(pickerMonth.value)}-${pad2(day)}`;

const toggleDobPicker = () => {
  if (!showDobPicker.value && form.dob) {
    const [y, m] = form.dob.split("-").map(Number);
    if (y >= MIN_YEAR && y <= cambodiaToday.year) pickerYear.value = y;
    if (m >= 1 && m <= 12) pickerMonth.value = m;
  }
  showDobPicker.value = !showDobPicker.value;
};

const handleOutsideClick = (e: MouseEvent) => {
  if (
    showDobPicker.value &&
    dobContainerRef.value &&
    !dobContainerRef.value.contains(e.target as Node)
  ) {
    showDobPicker.value = false;
  }
};

const loadPrograms = async () => {
  try {
    const res = await api.get("/programs");
    const list = res.data?.data || res.data || [];
    const options: ProgramOption[] = Array.isArray(list)
      ? list
          .filter((p: any) => p?.name)
          .map((p: any) => {
            const reg = Number(p.registered_count ?? 0);
            const max = Number(p.max_students ?? 35);
            return {
              value: p.name,
              en: p.name,
              km: p.name_km || programTranslations[p.name] || p.name,
              registered_count: reg,
              max_students: max,
              remaining_seats: Math.max(0, max - reg),
              is_full: Boolean(p.is_full ?? reg >= max),
            };
          })
      : [];
    if (options.length) {
      departments.value = options;
    }
  } catch {
    // Keep default fallback list if backend is offline
  }
};

const handleDemoFill = () => {
  errorMessage.value = "";
  const rand = Math.floor(1000 + Math.random() * 9000);
  form.full_name = "Sokha Phan";
  form.dob = "2005-05-15";
  dobText.value = "15/05/2005";
  dobError.value = "";
  pickerYear.value = 2005;
  pickerMonth.value = 5;
  form.email = `sokha.phan.${rand}@chenla.edu.kh`;
  form.phone = "+855 12 345 678";
  form.degree_level = degreeLevels[0]?.value || "Bachelor";
  form.program = departments.value[0]?.value || "Computer Science";
  form.password = "password123";
  form.password_confirmation = "password123";
  form.terms = true;
  infoMessage.value = "Demo applicant data filled.";
};

const handleRegister = async () => {
  if (isSelectedProgramFull.value) {
    errorMessage.value =
      "ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង";
    return;
  }

  const parsedIso = parseCambodiaDob(dobText.value);
  if (!parsedIso) {
    dobError.value = `សូមបញ្ចូលថ្ងៃ/ខែ/ឆ្នាំ (dd/mm/yyyy) ចាប់ពីឆ្នាំ 1900 ដល់ ${cambodiaToday.year}`;
    return;
  }
  form.dob = parsedIso;

  loading.value = true;
  errorMessage.value = "";
  infoMessage.value = "";
  fieldErrors.value = {};

  try {
    const { data } = await api.post("/register", form);
    saveStudentSession(data.token, data.user, true);
    if (data.admission) {
      localStorage.setItem("clu_admission", JSON.stringify(data.admission));
    }

    router.push("/student/courses");
  } catch (err: any) {
    if (err.response?.status === 422) {
      if (err.response.data?.is_program_full) {
        await loadPrograms();
      }
      fieldErrors.value = err.response.data.errors || {};
      errorMessage.value =
        err.response.data.message || "Please check the highlighted fields.";
    } else if (err.response) {
      errorMessage.value =
        err.response.data?.message || `Server error (${err.response.status}).`;
    } else {
      errorMessage.value =
        "Unable to create account. Please verify your connection.";
    }
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  loadPrograms();
  document.addEventListener("click", handleOutsideClick);
});

onBeforeUnmount(() => {
  document.removeEventListener("click", handleOutsideClick);
});
</script>

<template>
  <AuthLayout
    v-model:selected-track="selectedTrack"
    @demo-fill="handleDemoFill"
    v-slot="{ lang }"
  >
    <div class="auth-card register-card">
      <!-- Segmented Switcher -->
      <div class="auth-tabs" role="tablist">
        <router-link to="/login" class="auth-tab" role="tab" aria-selected="false">
          {{ lang === "EN" ? "Sign In" : "ចូលប្រព័ន្ធ" }}
        </router-link>
        <button type="button" class="auth-tab active" role="tab" aria-selected="true">
          {{ lang === "EN" ? "Create Account" : "បង្កើតគណនី" }}
        </button>
      </div>

      <h2 class="card-title">
        {{ lang === "EN" ? "Create your Chenla account" : "បង្កើតគណនី ចេនឡា របស់អ្នក" }}
      </h2>
      <p class="card-subtitle">
        {{
          lang === "EN"
            ? "Register as an applicant to submit documents and track admission status."
            : "ចុះឈ្មោះគណនីថ្មី ដើម្បីដាក់ពាក្យស្នើសុំ និងតាមដានលទ្ធផលការចូលរៀន។"
        }}
      </p>

      <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
      <div v-if="infoMessage" class="alert alert-info">{{ infoMessage }}</div>

      <form class="auth-form" @submit.prevent="handleRegister">
        <div class="grid-2">
          <div class="form-group">
            <label for="full_name">
              {{ lang === "EN" ? "Full Name" : "ឈ្មោះពេញ" }}
            </label>
            <input
              id="full_name"
              v-model="form.full_name"
              type="text"
              placeholder="Sokha Phan"
              required
            />
            <span v-if="fieldErrors.full_name" class="field-error">
              {{ fieldErrors.full_name[0] }}
            </span>
          </div>

          <div ref="dobContainerRef" class="form-group dob-group">
            <label for="dob">
              {{ lang === "EN" ? "Date of Birth" : "ថ្ងៃខែឆ្នាំកំណើត" }}
            </label>
            <div class="input-wrap">
              <input
                id="dob"
                :value="dobText"
                type="text"
                inputmode="numeric"
                maxlength="10"
                :placeholder="lang === 'EN' ? 'dd/mm/yyyy' : 'ថ្ងៃ/ខែ/ឆ្នាំ'"
                autocomplete="bday"
                required
                @input="onDobInput"
              />
              <button
                type="button"
                class="cal-btn"
                :aria-label="lang === 'EN' ? 'Open calendar' : 'បើកប្រតិទិន'"
                @click="toggleDobPicker"
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                  <rect
                    x="3"
                    y="4.5"
                    width="18"
                    height="16.5"
                    rx="2.5"
                    stroke="currentColor"
                    stroke-width="1.7"
                  />
                  <path
                    d="M3 9.5H21M8 3V6M16 3V6"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                  />
                </svg>
              </button>
            </div>

            <div v-if="showDobPicker" class="dob-popover">
              <div class="dob-popover-head">
                <select v-model.number="pickerMonth" class="dob-select">
                  <option
                    v-for="(mName, idx) in lang === 'EN' ? monthsEn : monthsKm"
                    :key="idx"
                    :value="idx + 1"
                  >
                    {{ mName }}
                  </option>
                </select>
                <select v-model.number="pickerYear" class="dob-select">
                  <option v-for="y in yearsList" :key="y" :value="y">
                    {{ y }}
                  </option>
                </select>
              </div>

              <div class="dob-weekdays">
                <span
                  v-for="(wd, idx) in lang === 'EN' ? weekdaysEn : weekdaysKm"
                  :key="idx"
                >
                  {{ wd }}
                </span>
              </div>

              <div class="dob-days">
                <template v-for="(cell, idx) in calendarCells" :key="idx">
                  <span v-if="cell === null" class="dob-empty"></span>
                  <button
                    v-else
                    type="button"
                    class="dob-day"
                    :class="{ selected: isSelectedDay(cell) }"
                    :disabled="isAfterCambodiaToday(pickerYear, pickerMonth, cell)"
                    @click="selectCalendarDay(cell)"
                  >
                    {{ cell }}
                  </button>
                </template>
              </div>
            </div>

            <span v-if="dobError" class="field-error">{{ dobError }}</span>
            <span v-else-if="fieldErrors.dob" class="field-error">
              {{ fieldErrors.dob[0] }}
            </span>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label for="reg_email">
              {{ lang === "EN" ? "Email Address" : "អ៊ីមែល" }}
            </label>
            <input
              id="reg_email"
              v-model="form.email"
              type="email"
              placeholder="sokha.phan@chenla.edu.kh"
              required
            />
            <span v-if="fieldErrors.email" class="field-error">
              {{ fieldErrors.email[0] }}
            </span>
          </div>

          <div class="form-group">
            <label for="phone">
              {{ lang === "EN" ? "Phone Number" : "លេខទូរស័ព្ទ" }}
            </label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              placeholder="+855 12 345 678"
              required
            />
            <span v-if="fieldErrors.phone" class="field-error">
              {{ fieldErrors.phone[0] }}
            </span>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label for="degree_level">
              {{ lang === "EN" ? "Degree Level" : "កម្រិតការសិក្សា" }}
            </label>
            <select id="degree_level" v-model="form.degree_level" required>
              <option value="" disabled>
                {{ lang === "EN" ? "Choose degree level" : "ជ្រើសរើសកម្រិតការសិក្សា" }}
              </option>
              <option v-for="lvl in degreeLevels" :key="lvl.value" :value="lvl.value">
                {{ lang === "EN" ? lvl.en : lvl.km }}
              </option>
            </select>
            <span v-if="fieldErrors.degree_level" class="field-error">
              {{ fieldErrors.degree_level[0] }}
            </span>
          </div>

          <div class="form-group">
            <label for="program">
              {{ lang === "EN" ? "Preferred Program (Max 35)" : "ជំនាញ / កម្មវិធីសិក្សា (អតិបរមា ៣៥ នាក់)" }}
            </label>
            <select id="program" v-model="form.program" required>
              <option value="" disabled>
                {{ lang === "EN" ? "Choose a program" : "ជ្រើសរើសជំនាញសិក្សា" }}
              </option>
              <option v-for="dept in departments" :key="dept.value" :value="dept.value">
                {{ lang === "EN" ? dept.en : dept.km }}
              </option>
            </select>
            <span v-if="fieldErrors.program" class="field-error">
              {{ fieldErrors.program[0] }}
            </span>
          </div>
        </div>

        <div v-if="isSelectedProgramFull" class="full-program-box">
          <div class="full-msg">
            ⚠️
            {{
              lang === "EN"
                ? "The program you selected is full . Please choose another available program:"
                : "ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង"
            }}
          </div>
          <div v-if="availablePrograms.length" class="alt-pills">
            <button
              v-for="alt in availablePrograms"
              :key="alt.value"
              type="button"
              class="alt-pill"
              @click="form.program = alt.value; errorMessage = ''"
            >
              <span>{{ lang === "EN" ? alt.en : alt.km }}</span>
              <small>
                {{
                  lang === "EN"
                    ? `${alt.remaining_seats ?? 35} left`
                    : `សល់ ${alt.remaining_seats ?? 35}`
                }}
              </small>
            </button>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label for="reg_password">
              {{ lang === "EN" ? "Password" : "ពាក្យសម្ងាត់" }}
            </label>
            <div class="input-wrap">
              <input
                id="reg_password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                :placeholder="lang === 'EN' ? 'Min. 8 characters' : 'យ៉ាងតិច ៨ តួអក្សរ'"
                required
              />
              <button
                type="button"
                class="eye-btn"
                @click="showPassword = !showPassword"
              >
                {{
                  showPassword
                    ? lang === "EN"
                      ? "Hide"
                      : "លាក់"
                    : lang === "EN"
                      ? "Show"
                      : "បង្ហាញ"
                }}
              </button>
            </div>
            <span v-if="fieldErrors.password" class="field-error">
              {{ fieldErrors.password[0] }}
            </span>
          </div>

          <div class="form-group">
            <label for="password_confirmation">
              {{ lang === "EN" ? "Confirm Password" : "បញ្ជាក់ពាក្យសម្ងាត់" }}
            </label>
            <div class="input-wrap">
              <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                :type="showConfirm ? 'text' : 'password'"
                :placeholder="lang === 'EN' ? 'Re-enter password' : 'បញ្ចូលពាក្យសម្ងាត់ម្តងទៀត'"
                required
              />
              <button
                type="button"
                class="eye-btn"
                @click="showConfirm = !showConfirm"
              >
                {{
                  showConfirm
                    ? lang === "EN"
                      ? "Hide"
                      : "លាក់"
                    : lang === "EN"
                      ? "Show"
                      : "បង្ហាញ"
                }}
              </button>
            </div>
          </div>
        </div>

        <label class="checkbox-row">
          <input v-model="form.terms" type="checkbox" required />
          <span>
            {{
              lang === "EN"
                ? "I agree to the admission terms and privacy policy"
                : "ខ្ញុំយល់ព្រមតាមលក្ខខណ្ឌចុះឈ្មោះ និងគោលការណ៍ឯកជនភាព"
            }}
          </span>
        </label>
        <span v-if="fieldErrors.terms" class="field-error">
          {{ fieldErrors.terms[0] }}
        </span>

        <button
          type="submit"
          class="btn-primary"
          :disabled="loading || isSelectedProgramFull"
        >
          <span>
            {{
              loading
                ? lang === "EN"
                  ? "Creating account..."
                  : "កំពុងបង្កើតគណនី..."
                : lang === "EN"
                  ? "Create Account"
                  : "បង្កើតគណនីថ្មី"
            }}
          </span>
          <span aria-hidden="true">→</span>
        </button>
      </form>
    </div>
  </AuthLayout>
</template>

<style scoped>
.auth-card {
  width: 100%;
  max-width: 520px;
  background: #ffffff;
  border-radius: 20px;
  padding: 1.65rem 2rem 1.85rem;
  box-shadow: 0 14px 36px rgba(42, 24, 18, 0.06);
  border: 1px solid #ece6dc;
}

.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: #f4f0e8;
  border-radius: 12px;
  padding: 4px;
  margin-bottom: 1.35rem;
}

.auth-tab {
  height: 38px;
  border: none;
  border-radius: 9px;
  background: transparent;
  color: #6b635b;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.16s ease;
}

.auth-tab.active {
  background: #ffffff;
  color: #5a1518;
  box-shadow: 0 2px 6px rgba(34, 24, 20, 0.07);
}

.card-title {
  font-size: 1.4rem;
  font-weight: 800;
  color: #1f1a17;
  letter-spacing: -0.02em;
  margin: 0 0 0.25rem;
}

.card-subtitle {
  font-size: 0.81rem;
  color: #78716c;
  margin: 0 0 1.1rem;
}

.alert {
  padding: 0.65rem 0.85rem;
  border-radius: 10px;
  font-size: 0.8rem;
  margin-bottom: 0.9rem;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.alert-info {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.8rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.32rem;
}

.form-group label {
  font-size: 0.77rem;
  font-weight: 600;
  color: #292524;
}

.form-group input,
.form-group select {
  width: 100%;
  height: 42px;
  padding: 0 0.85rem;
  border: 1px solid #e2dbd0;
  border-radius: 10px;
  background: #f9f7f4;
  font-size: 0.85rem;
  color: #1f1a17;
  outline: none;
  transition: border-color 0.16s, background-color 0.16s;
}

.form-group input:focus,
.form-group select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.input-wrap input {
  padding-right: 3.2rem;
}

.eye-btn {
  position: absolute;
  right: 0.65rem;
  background: transparent;
  border: none;
  color: #7b1e22;
  font-size: 0.72rem;
  font-weight: 600;
  cursor: pointer;
}

.field-error {
  font-size: 0.73rem;
  color: #b91c1c;
}

.checkbox-row {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.78rem;
  color: #57534e;
  cursor: pointer;
}

.checkbox-row input[type="checkbox"] {
  accent-color: #2563eb;
  width: 15px;
  height: 15px;
}

.full-program-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
  padding: 0.75rem 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.full-msg {
  font-size: 0.78rem;
  font-weight: 700;
  color: #b91c1c;
}

.alt-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.alt-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.65rem;
  border-radius: 999px;
  background: #ffffff;
  border: 1px solid #16a34a;
  color: #166534;
  font-size: 0.73rem;
  font-weight: 700;
  cursor: pointer;
}

.alt-pill small {
  background: #dcfce7;
  color: #15803d;
  padding: 0.05rem 0.4rem;
  border-radius: 999px;
}

.btn-primary {
  margin-top: 0.2rem;
  height: 46px;
  background: linear-gradient(90deg, #6e181b 0%, #831f23 100%);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  box-shadow: 0 6px 16px rgba(110, 24, 27, 0.22);
  transition: filter 0.15s;
}

.btn-primary:hover:not(:disabled) {
  filter: brightness(1.07);
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.dob-group {
  position: relative;
}

.cal-btn {
  position: absolute;
  right: 0.6rem;
  background: transparent;
  border: none;
  color: #6b635b;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
  border-radius: 6px;
}

.cal-btn:hover {
  color: #7b1e22;
  background: #f4f0e8;
}

.dob-popover {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  z-index: 30;
  width: 268px;
  background: #ffffff;
  border: 1px solid #e2dbd0;
  border-radius: 14px;
  padding: 0.85rem;
  box-shadow: 0 14px 32px rgba(34, 24, 20, 0.14);
}

.dob-popover-head {
  display: grid;
  grid-template-columns: 1.35fr 1fr;
  gap: 0.45rem;
  margin-bottom: 0.65rem;
}

.dob-select {
  height: 34px !important;
  padding: 0 0.5rem !important;
  font-size: 0.8rem !important;
  border-radius: 8px !important;
  background: #f9f7f4 !important;
}

.dob-weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  text-align: center;
  font-size: 0.7rem;
  font-weight: 700;
  color: #8c837a;
  margin-bottom: 0.35rem;
}

.dob-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
}

.dob-empty {
  height: 30px;
}

.dob-day {
  height: 30px;
  border: none;
  border-radius: 7px;
  background: transparent;
  color: #292524;
  font-size: 0.78rem;
  font-weight: 500;
  cursor: pointer;
  transition: background-color 0.12s, color 0.12s;
}

.dob-day:hover:not(:disabled) {
  background: #f4f0e8;
  color: #7b1e22;
}

.dob-day.selected {
  background: #7b1e22;
  color: #ffffff;
  font-weight: 700;
}

.dob-day:disabled {
  color: #d6cfc7;
  cursor: not-allowed;
}

@media (max-width: 560px) {
  .auth-card {
    padding: 1.4rem 1.2rem;
  }
  .grid-2 {
    grid-template-columns: 1fr;
  }
  .dob-popover {
    left: 0;
    right: auto;
  }
}
</style>
