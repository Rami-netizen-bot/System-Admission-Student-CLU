<script setup lang="ts">
import { computed, inject, onBeforeUnmount, onMounted, reactive, ref, type Ref } from "vue";
import { useRouter } from "vue-router";
import api from "../../services/api";
import { getStudentUser } from "../../services/authSession";

const router = useRouter();
const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));

interface ProgramItem {
  id: number;
  name: string;
  km: string;
  registered_count: number;
  max_students: number;
  remaining_seats: number;
  is_full: boolean;
}

const programTranslations: Record<string, string> = {
  "Computer Science": "វិទ្យាសាស្ត្រកុំព្យូទ័រ",
  "Information Technology": "ព័ត៌មានវិទ្យា",
  "Business Administration": "គ្រប់គ្រងពាណិជ្ជកម្ម",
  "Accounting & Finance": "គណនេយ្យ និងហិរញ្ញវត្ថុ",
  "English Literature": "អក្សរសាស្ត្រអង់គ្លេស",
  "Law & Public Administration": "នីតិសាស្ត្រ និងរដ្ឋបាលសាធារណៈ",
};

const programs = ref<ProgramItem[]>([
  { id: 1, name: "Computer Science", km: "វិទ្យាសាស្ត្រកុំព្យូទ័រ", registered_count: 0, max_students: 35, remaining_seats: 35, is_full: false },
  { id: 2, name: "Information Technology", km: "ព័ត៌មានវិទ្យា", registered_count: 0, max_students: 35, remaining_seats: 35, is_full: false },
  { id: 3, name: "Business Administration", km: "គ្រប់គ្រងពាណិជ្ជកម្ម", registered_count: 0, max_students: 35, remaining_seats: 35, is_full: false },
  { id: 4, name: "Accounting & Finance", km: "គណនេយ្យ និងហិរញ្ញវត្ថុ", registered_count: 0, max_students: 35, remaining_seats: 35, is_full: false },
]);

const selectedProgram = computed(() =>
  programs.value.find((p) => p.id === form.program_id) || null
);

const availablePrograms = computed(() =>
  programs.value.filter((p) => !p.is_full && p.remaining_seats > 0)
);

const isSelectedProgramFull = computed(() => Boolean(selectedProgram.value?.is_full));

const degreeLevels = [
  { value: "Bachelor", en: "Bachelor's Degree", km: "បរិញ្ញាបត្រ" },
  { value: "Associate", en: "Associate Degree", km: "បរិញ្ញាបត្ររង" },
  { value: "Master", en: "Master's Degree", km: "អនុបណ្ឌិត" },
];

const user = getStudentUser();
const nameParts = String(user.user_name || "").trim().split(/\s+/);

const form = reactive({
  first_name: nameParts.slice(1).join(" ") || nameParts[0] || "",
  last_name: nameParts[0] || "",
  gender: "Male",
  date_of_birth: "",
  nationality: "Cambodian",
  id_number: "",
  phone: "",
  email: user.email || "",
  province: "Phnom Penh",
  guardian_name: "",
  guardian_phone: "",
  high_school_name: "",
  graduation_year: "2026",
  grade: "B",
  program_id: 1,
  degree_level: "Bachelor",
  shift: "Morning",
});

// Cambodia timezone (Asia/Phnom_Penh) date picker (dd/mm/yyyy, 1900..today)
const getCambodiaToday = () => {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Phnom_Penh",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  return {
    year: Number(parts.find((p) => p.type === "year")?.value || 2026),
    month: Number(parts.find((p) => p.type === "month")?.value || 1),
    day: Number(parts.find((p) => p.type === "day")?.value || 1),
  };
};

const cambodiaToday = getCambodiaToday();
const MIN_YEAR = 1900;

const dobText = ref("");
const dobError = ref("");
const showDobPicker = ref(false);
const dobContainerRef = ref<HTMLElement | null>(null);
const pickerYear = ref(2005);
const pickerMonth = ref(1);

const yearsList = computed(() => {
  const list: number[] = [];
  for (let y = cambodiaToday.year; y >= MIN_YEAR; y--) list.push(y);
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
      form.date_of_birth = iso;
      const [y, m] = iso.split("-").map(Number);
      pickerYear.value = y;
      pickerMonth.value = m;
    } else {
      form.date_of_birth = "";
      dobError.value =
        lang.value === "EN"
          ? `Enter a valid dd/mm/yyyy date (1900–${cambodiaToday.year})`
          : `សូមបញ្ចូលថ្ងៃ/ខែ/ឆ្នាំ ឱ្យត្រឹមត្រូវ (1900–${cambodiaToday.year})`;
    }
  } else {
    form.date_of_birth = "";
  }
};

const selectCalendarDay = (day: number) => {
  if (isAfterCambodiaToday(pickerYear.value, pickerMonth.value, day)) return;
  dobText.value = `${pad2(day)}/${pad2(pickerMonth.value)}/${pickerYear.value}`;
  form.date_of_birth = `${pickerYear.value}-${pad2(pickerMonth.value)}-${pad2(day)}`;
  dobError.value = "";
  showDobPicker.value = false;
};

const isSelectedDay = (day: number) =>
  form.date_of_birth === `${pickerYear.value}-${pad2(pickerMonth.value)}-${pad2(day)}`;

const toggleDobPicker = () => {
  if (!showDobPicker.value && form.date_of_birth) {
    const [y, m] = form.date_of_birth.split("-").map(Number);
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

const submitting = ref(false);
const feedback = ref("");
const isError = ref(false);

type DocKey =
  | "photo"
  | "certificate"
  | "transcript"
  | "national_id"
  | "family_book"
  | "birth_certificate";

const docFiles = reactive<Record<DocKey, File | null>>({
  photo: null,
  certificate: null,
  transcript: null,
  national_id: null,
  family_book: null,
  birth_certificate: null,
});

const docPreviews = reactive<Record<DocKey, string>>({
  photo: "",
  certificate: "",
  transcript: "",
  national_id: "",
  family_book: "",
  birth_certificate: "",
});

const documentFields: { key: DocKey; en: string; km: string; accept: string; hintEn: string; hintKm: string }[] = [
  {
    key: "certificate",
    en: "High School Certificate (BacII)",
    km: "សញ្ញាបត្រ",
    accept: ".pdf,application/pdf",
    hintEn: "PDF only (max 5MB)",
    hintKm: "ឯកសារ PDF ប៉ុណ្ណោះ (អតិបរមា 5MB)",
  },
  {
    key: "transcript",
    en: "Academic Transcript",
    km: "ព្រឹត្តិបត្រពិន្ទុ",
    accept: ".pdf,application/pdf",
    hintEn: "PDF only (max 5MB)",
    hintKm: "ឯកសារ PDF ប៉ុណ្ណោះ (អតិបរមា 5MB)",
  },
  {
    key: "national_id",
    en: "National ID Card / Passport",
    km: "អត្តសញ្ញាប័ណ្ណ ឬ លិខិតឆ្លងដែន",
    accept: ".pdf,application/pdf",
    hintEn: "PDF only (max 5MB)",
    hintKm: "ឯកសារ PDF ប៉ុណ្ណោះ (អតិបរមា 5MB)",
  },
  {
    key: "family_book",
    en: "Family Book / Residence Book",
    km: "សៀវភៅគ្រួសារ ឬ សៀវភៅស្នាក់នៅ",
    accept: ".pdf,application/pdf",
    hintEn: "PDF only (max 5MB)",
    hintKm: "ឯកសារ PDF ប៉ុណ្ណោះ (អតិបរមា 5MB)",
  },
  {
    key: "birth_certificate",
    en: "Birth Certificate / Certified Birth Extract",
    km: "សំបុត្រកំណើត ឬ សំបុត្រកំណើតបញ្ជាក់",
    accept: ".pdf,application/pdf",
    hintEn: "PDF only (max 5MB)",
    hintKm: "ឯកសារ PDF ប៉ុណ្ណោះ (អតិបរមា 5MB)",
  },
];

const onFileChange = (key: DocKey, e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0] || null;

  if (
    file &&
    key !== "photo" &&
    file.type !== "application/pdf" &&
    !file.name.toLowerCase().endsWith(".pdf")
  ) {
    input.value = "";
    isError.value = true;
    feedback.value =
      lang.value === "EN"
        ? "Only PDF files are allowed for supporting documents."
        : "ឯកសារភ្ជាប់អនុញ្ញាតឱ្យបញ្ចូលតែប្រភេទ PDF ប៉ុណ្ណោះ។";
    return;
  }

  if (docPreviews[key]) {
    URL.revokeObjectURL(docPreviews[key]);
    docPreviews[key] = "";
  }
  docFiles[key] = file;
  if (file) {
    docPreviews[key] = URL.createObjectURL(file);
  }
};

const clearFile = (key: DocKey) => {
  if (docPreviews[key]) {
    URL.revokeObjectURL(docPreviews[key]);
    docPreviews[key] = "";
  }
  docFiles[key] = null;
};

const formatFileSize = (bytes: number) => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const loadPrograms = async () => {
  try {
    const res = await api.get("/programs");
    const list = res.data?.data || res.data || [];
    if (Array.isArray(list) && list.length > 0) {
      programs.value = list.map((p: any) => {
        const reg = Number(p.registered_count ?? 0);
        const max = Number(p.max_students ?? 35);
        const rem = Math.max(0, max - reg);
        return {
          id: Number(p.id),
          name: p.name,
          km: p.name_km || programTranslations[p.name] || p.name,
          registered_count: reg,
          max_students: max,
          remaining_seats: rem,
          is_full: Boolean(p.is_full ?? reg >= max),
        };
      });
      const firstOpen = programs.value.find((p) => !p.is_full);
      form.program_id = firstOpen ? firstOpen.id : programs.value[0].id;
    }
  } catch {
    // Keep fallback programs
  }
};

const submitApplication = async () => {
  const parsedIso = parseCambodiaDob(dobText.value);
  if (!parsedIso) {
    dobError.value =
      lang.value === "EN"
        ? `Enter a valid dd/mm/yyyy date (1900–${cambodiaToday.year})`
        : `សូមបញ្ចូលថ្ងៃ/ខែ/ឆ្នាំ (dd/mm/yyyy) ចាប់ពីឆ្នាំ 1900 ដល់ ${cambodiaToday.year}`;
    return;
  }
  form.date_of_birth = parsedIso;

  if (isSelectedProgramFull.value) {
    isError.value = true;
    feedback.value =
      lang.value === "EN"
        ? "The program you selected is full (35/35). Please choose another available program."
        : "ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង";
    return;
  }

  submitting.value = true;
  feedback.value = "";
  isError.value = false;
  try {
    const selectedProg = programs.value.find((p) => p.id === form.program_id);
    const { data } = await api.post("/applications", {
      ...form,
      program_name: selectedProg?.name || "Computer Science",
    });

    // Upload all attached photo & documents
    const docKeys: DocKey[] = [
      "photo",
      "certificate",
      "transcript",
      "national_id",
      "family_book",
      "birth_certificate",
    ];
    let uploadedCount = 0;
    for (const key of docKeys) {
      const file = docFiles[key];
      if (!file) continue;
      const fd = new FormData();
      fd.append("doc_type", key);
      fd.append("file", file);
      await api.post(`/applications/${data.id}/documents`, fd, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      uploadedCount++;
    }

    localStorage.setItem(
      "clu_admission",
      JSON.stringify({
        id: data.id,
        application_no: data.application_no,
        status: data.status || "submitted",
        program: selectedProg?.name || "",
        degree_level: form.degree_level,
      })
    );
    feedback.value =
      lang.value === "EN"
        ? `Application ${data.application_no} submitted with ${uploadedCount} document(s)! Sent to Admin for review.`
        : `បានដាក់ពាក្យស្នើសុំលេខ ${data.application_no} ព្រមទាំងឯកសារ ${uploadedCount} ច្បាប់ដោយជោគជ័យ!`;
    await loadPrograms();
  } catch (err: any) {
    isError.value = true;
    if (err.response?.data?.is_program_full) {
      await loadPrograms();
      feedback.value =
        lang.value === "EN"
          ? err.response.data.error_en ||
            "The program you selected is full (40/40). Please choose another available program."
          : err.response.data.error ||
            "ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង";
      return;
    }
    const fields = err.response?.data?.fields;
    const firstFieldMsg = fields
      ? Object.values(fields).flat().filter(Boolean)[0]
      : null;
    feedback.value =
      (firstFieldMsg as string) ||
      err.response?.data?.error ||
      err.response?.data?.message ||
      (lang.value === "EN"
        ? "Please check all required fields and try again."
        : "សូមពិនិត្យព័ត៌មានចាំបាច់ទាំងអស់ រួចព្យាយាមម្តងទៀត។");
  } finally {
    submitting.value = false;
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
  <div class="application-page">
    <section class="hero-card">
      <div>
        <div class="term-chip">
          <span class="dot"></span>
          <span>
            {{
              lang === "EN"
                ? "Online Admission Form · 2026–2027 Intake"
                : "ទម្រង់ដាក់ពាក្យចូលរៀនអនឡាញ · ឆ្នាំសិក្សា ២០២៦–២០២៧"
            }}
          </span>
        </div>
        <h1 class="hero-title">
          {{ lang === "EN" ? "My Admission Application" : "ពាក្យស្នើសុំចូលរៀនរបស់ខ្ញុំ" }}
        </h1>
        <p class="hero-sub">
          {{
            lang === "EN"
              ? "Complete your personal, guardian, and high school details to submit your application."
              : "បំពេញព័ត៌មានផ្ទាល់ខ្លួន អាណាព្យាបាល និងកម្រិតសិក្សាវិទ្យាល័យ ដើម្បីដាក់ពាក្យស្នើសុំ។"
          }}
        </p>
      </div>
      <button
        type="button"
        class="btn-outline"
        @click="router.push('/student/admission')"
      >
        {{ lang === "EN" ? "Check Admission Status →" : "ពិនិត្យស្ថានភាពចូលរៀន →" }}
      </button>
    </section>

    <div v-if="feedback" class="banner-alert" :class="{ error: isError }">
      {{ feedback }}
    </div>

    <form class="form-card" @submit.prevent="submitApplication">
      <h2 class="sec-title">
        {{ lang === "EN" ? "1. Personal Information" : "១. ព័ត៌មានផ្ទាល់ខ្លួន" }}
      </h2>
      <div class="grid-3">
        <div class="field">
          <label>{{ lang === "EN" ? "Last Name" : "នាមត្រកូល" }}</label>
          <input v-model="form.last_name" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "First Name" : "នាមខ្លួន" }}</label>
          <input v-model="form.first_name" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Gender" : "ភេទ" }}</label>
          <select v-model="form.gender" required>
            <option value="Male">{{ lang === "EN" ? "Male" : "ប្រុស" }}</option>
            <option value="Female">{{ lang === "EN" ? "Female" : "ស្រី" }}</option>
          </select>
        </div>

        <!-- Cambodia Date of Birth (dd/mm/yyyy, 1900..today) -->
        <div ref="dobContainerRef" class="field dob-group">
          <label for="app-dob">{{ lang === "EN" ? "Date of Birth" : "ថ្ងៃខែឆ្នាំកំណើត" }}</label>
          <div class="input-wrap">
            <input
              id="app-dob"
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
              <span v-for="(wd, idx) in lang === 'EN' ? weekdaysEn : weekdaysKm" :key="idx">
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
        </div>

        <div class="field">
          <label>{{ lang === "EN" ? "Nationality" : "សញ្ជាតិ" }}</label>
          <input v-model="form.nationality" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "National ID / Passport" : "លេខអត្តសញ្ញាណប័ណ្ណ" }}</label>
          <input v-model="form.id_number" type="text" placeholder="010203040" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Email" : "អ៊ីមែល" }}</label>
          <input v-model="form.email" type="email" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Phone Number" : "លេខទូរស័ព្ទ" }}</label>
          <input v-model="form.phone" type="tel" placeholder="+855 12 345 678" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Province / City" : "រាជធានី / ខេត្ត" }}</label>
          <input v-model="form.province" type="text" />
        </div>
      </div>

      <h2 class="sec-title">
        {{ lang === "EN" ? "2. Guardian & Education" : "២. អាណាព្យាបាល និងការសិក្សា" }}
      </h2>
      <div class="grid-3">
        <div class="field">
          <label>{{ lang === "EN" ? "Guardian Name" : "ឈ្មោះអាណាព្យាបាល" }}</label>
          <input v-model="form.guardian_name" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Guardian Phone" : "លេខទូរស័ព្ទអាណាព្យាបាល" }}</label>
          <input v-model="form.guardian_phone" type="tel" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "High School Name" : "ឈ្មោះវិទ្យាល័យ" }}</label>
          <input v-model="form.high_school_name" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Graduation Year" : "ឆ្នាំប្រឡងជាប់" }}</label>
          <input v-model="form.graduation_year" type="text" required />
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "BacII Grade" : "និទ្ទេសបាក់ឌុប" }}</label>
          <select v-model="form.grade" required>
            <option v-for="g in ['A', 'B', 'C', 'D', 'E']" :key="g" :value="g">{{ g }}</option>
          </select>
        </div>
        <div class="field">
          <label>{{ lang === "EN" ? "Study Shift" : "វេនសិក្សា" }}</label>
          <select v-model="form.shift" required>
            <option value="Morning">{{ lang === "EN" ? "Morning" : "ព្រឹក" }}</option>
            <option value="Afternoon">{{ lang === "EN" ? "Afternoon" : "រសៀល" }}</option>
            <option value="Evening">{{ lang === "EN" ? "Evening" : "ល្ងាច" }}</option>
            <option value="Weekend">{{ lang === "EN" ? "Weekend" : "ចុងសប្តាហ៍" }}</option>
          </select>
        </div>
      </div>

      <!-- Program (Left) + Degree Level (Right) -->
      <div class="grid-2">
        <div class="field">
          <label>{{ lang === "EN" ? "Preferred Program (Max 35Students)" : "ជំនាញសិក្សាដែលជ្រើសរើស (កំណត់ត្រឹម ៣៥ នាក់)" }}</label>
          <select v-model.number="form.program_id" required>
            <option v-for="p in programs" :key="p.id" :value="p.id">
              {{ lang === "EN" ? p.name : p.km }}
            </option>
          </select>
        </div>

        <div class="field">
          <label>{{ lang === "EN" ? "Degree Level" : "កម្រិតសិក្សា" }}</label>
          <select v-model="form.degree_level" required>
            <option v-for="lvl in degreeLevels" :key="lvl.value" :value="lvl.value">
              {{ lang === "EN" ? lvl.en : lvl.km }}
            </option>
          </select>
        </div>
      </div>

      <!-- Full Program Warning + Available Alternatives -->
      <div v-if="isSelectedProgramFull" class="full-program-box">
        <div class="full-msg">
          ⚠️
          {{
            lang === "EN"
              ? "The program you selected is already full (35/35). Please select another available program below:"
              : "ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង"
          }}
        </div>
        <div v-if="availablePrograms.length" class="alt-wrap">
          <div class="alt-title">
            {{
              lang === "EN"
                ? "Available programs (click to select):"
                : "ជំនាញដែលមិនទាន់ពេញ (ចុចដើម្បីជ្រើសរើស)៖"
            }}
          </div>
          <div class="alt-pills">
            <button
              v-for="alt in availablePrograms"
              :key="alt.id"
              type="button"
              class="alt-pill"
              @click="form.program_id = alt.id; isError = false; feedback = ''"
            >
              <span>{{ lang === "EN" ? alt.name : alt.km }}</span>
              <small>
                {{
                  lang === "EN"
                    ? `${alt.remaining_seats} seats left`
                    : `នៅសល់ ${alt.remaining_seats} កៅអី`
                }}
              </small>
            </button>
          </div>
        </div>
      </div>

      <!-- 3. Photo & Supporting Documents -->
      <h2 class="sec-title">
        {{ lang === "EN" ? "3. Photo & Supporting Documents" : "៣. រូបថត និងឯកសារភ្ជាប់" }}
      </h2>

      <div class="docs-layout">
        <!-- 4x6 Photo Upload Box -->
        <div class="photo-card">
          <div class="photo-preview">
            <img v-if="docPreviews.photo" :src="docPreviews.photo" alt="Applicant Photo" />
            <div v-else class="photo-placeholder">
              <span>📷</span>
              <small>{{ lang === "EN" ? "4×6 Photo" : "រូបថត 4×6" }}</small>
            </div>
            <div v-if="docFiles.photo" class="photo-hover-overlay">
              <button
                type="button"
                class="overlay-trash-btn"
                :title="lang === 'EN' ? 'Delete photo' : 'លុបរូបថត'"
                :aria-label="lang === 'EN' ? 'Delete photo' : 'លុបរូបថត'"
                @click="clearFile('photo')"
              >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                  <path
                    d="M3 6H21M8 6V4.5C8 3.7 8.7 3 9.5 3H14.5C15.3 3 16 3.7 16 4.5V6M19 6L18.2 19.2C18.1 20.2 17.3 21 16.2 21H7.8C6.7 21 5.9 20.2 5.8 19.2L5 6M10 11V16M14 11V16"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
              </button>
            </div>
          </div>

          <div class="photo-info">
            <div class="doc-label">{{ lang === "EN" ? "Applicant Photo (4×6)" : "រូបថតបេក្ខជន (4×6)" }}</div>
            <div class="doc-hint">
              {{ docFiles.photo ? `${docFiles.photo.name} (${formatFileSize(docFiles.photo.size)})` : lang === "EN" ? "JPG, PNG (max 5MB)" : "រូបភាព JPG, PNG (អតិបរមា 5MB)" }}
            </div>
            <div v-if="!docFiles.photo" class="upload-actions">
              <label class="btn-upload">
                <span>{{ lang === "EN" ? "Upload Photo" : "ជ្រើសរើសរូបថត" }}</span>
                <input type="file" accept="image/*" hidden @change="onFileChange('photo', $event)" />
              </label>
            </div>
          </div>
        </div>

        <!-- 4 Required Documents Grid -->
        <div class="docs-grid">
          <div v-for="doc in documentFields" :key="doc.key" class="doc-upload-card">
            <div class="doc-card-head">
              <span class="doc-label">{{ lang === "EN" ? doc.en : doc.km }}</span>
              <span v-if="docFiles[doc.key]" class="doc-ok">✓</span>
            </div>

            <a
              v-if="docFiles[doc.key]"
              :href="docPreviews[doc.key]"
              target="_blank"
              rel="noopener"
              class="pdf-preview-row"
              :title="lang === 'EN' ? 'Click to preview PDF' : 'ចុចដើម្បីមើលឯកសារ PDF'"
            >
              <span class="pdf-icon" aria-hidden="true">
                <svg width="38" height="44" viewBox="0 0 38 44" fill="none">
                  <path
                    d="M6 2H25L36 13V38C36 40.2 34.2 42 32 42H6C3.8 42 2 40.2 2 38V6C2 3.8 3.8 2 6 2Z"
                    fill="#FFFFFF"
                    stroke="#DC2626"
                    stroke-width="2.4"
                    stroke-linejoin="round"
                  />
                  <path
                    d="M25 2V11C25 12.1 25.9 13 27 13H36"
                    stroke="#DC2626"
                    stroke-width="2.2"
                    stroke-linejoin="round"
                  />
                  <path
                    d="M18.6 10.5C17.8 10.5 17.6 12.2 18.2 14.3C18.8 16.4 17.5 20.1 15.6 22.8C13.7 25.4 11.4 25.9 11.1 24.9C10.8 23.8 12.9 22.4 16.6 21.5C20.4 20.6 24.4 20.7 25.7 21.7C26.9 22.6 25.9 24.2 23.9 23.6C21.8 23 19.6 19.3 18.8 15.8C18.1 12.6 19.4 10.5 18.6 10.5Z"
                    stroke="#DC2626"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                  <text
                    x="19"
                    y="36.5"
                    text-anchor="middle"
                    fill="#1F1A17"
                    font-size="9.5"
                    font-weight="800"
                    font-family="Inter, Arial, sans-serif"
                  >
                    PDF
                  </text>
                </svg>
              </span>
              <span class="pdf-meta">
                <strong class="pdf-name">{{ docFiles[doc.key]!.name }}</strong>
                <span class="pdf-size">
                  {{ formatFileSize(docFiles[doc.key]!.size) }} ·
                  {{ lang === "EN" ? "View PDF" : "មើល PDF" }}
                </span>
              </span>
            </a>

            <div v-else class="doc-hint">
              {{ lang === "EN" ? doc.hintEn : doc.hintKm }}
            </div>

            <div class="upload-actions">
              <label class="btn-upload">
                <span>
                  {{
                    docFiles[doc.key]
                      ? lang === "EN"
                        ? "Replace File"
                        : "ប្តូរឯកសារ"
                      : lang === "EN"
                        ? "Upload File"
                        : "បញ្ចូលឯកសារ"
                  }}
                </span>
                <input
                  type="file"
                  :accept="doc.accept"
                  hidden
                  @change="onFileChange(doc.key, $event)"
                />
              </label>
              <button
                v-if="docFiles[doc.key]"
                type="button"
                class="btn-clear"
                @click="clearFile(doc.key)"
              >
                {{ lang === "EN" ? "Remove" : "លុប" }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="form-footer">
        <button
          type="submit"
          class="btn-maroon"
          :disabled="submitting || isSelectedProgramFull"
        >
          {{
            submitting
              ? lang === "EN"
                ? "Submitting..."
                : "កំពុងដាក់ស្នើ..."
              : lang === "EN"
                ? "Submit Application →"
                : "ដាក់ពាក្យស្នើសុំ →"
          }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.application-page {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}
.hero-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.35rem 1.6rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}
.term-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #fbf4f4;
  border: 1px solid #f0dede;
  color: #7b1e22;
  font-size: 0.73rem;
  font-weight: 600;
  border-radius: 999px;
  padding: 0.24rem 0.72rem;
  margin-bottom: 0.6rem;
}
.term-chip .dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #16a34a;
}
.hero-title {
  margin: 0 0 0.25rem;
  font-size: 1.5rem;
  font-weight: 800;
}
.hero-sub {
  margin: 0;
  font-size: 0.84rem;
  color: #6b635b;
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
.banner-alert.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}
.form-card {
  background: #ffffff;
  border: 1px solid #ebe5dc;
  border-radius: 16px;
  padding: 1.45rem 1.6rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.sec-title {
  margin: 0.25rem 0 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: #7b1e22;
}
.grid-3 {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.85rem;
}
.grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.field label {
  font-size: 0.76rem;
  font-weight: 700;
  color: #44403c;
}
.field input,
.field select {
  width: 100%;
  height: 42px;
  padding: 0 0.8rem;
  border: 1px solid #e2dbd0;
  border-radius: 10px;
  background: #faf9f6;
  font-size: 0.86rem;
  color: #1f1a17;
  outline: none;
}
.field input:focus,
.field select:focus {
  border-color: #7b1e22;
  background: #ffffff;
}
.field-error {
  font-size: 0.73rem;
  color: #b91c1c;
}

/* Cambodia DOB Picker */
.dob-group {
  position: relative;
}
.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.input-wrap input {
  padding-right: 2.5rem;
}
.cal-btn {
  position: absolute;
  right: 0.55rem;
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
  left: 0;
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

/* Photo & Documents Section */
.docs-layout {
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
}
.photo-card {
  display: flex;
  align-items: center;
  gap: 1.15rem;
  padding: 1rem 1.15rem;
  border-radius: 13px;
  background: #faf9f6;
  border: 1px dashed #d4c9be;
  flex-wrap: wrap;
}
.photo-preview {
  position: relative;
  width: 84px;
  height: 104px;
  border-radius: 10px;
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e2dbd0;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.photo-hover-overlay {
  position: absolute;
  inset: 0;
  background: rgba(24, 15, 12, 0.58);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.18s ease;
}
.photo-preview:hover .photo-hover-overlay,
.photo-preview:focus-within .photo-hover-overlay {
  opacity: 1;
  pointer-events: auto;
}
.overlay-trash-btn {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: none;
  background: rgba(185, 28, 28, 0.92);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.28);
  transition: transform 0.14s, background-color 0.15s;
}
.overlay-trash-btn:hover {
  background: #991b1b;
  transform: scale(1.08);
}
.photo-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.photo-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  color: #8c837a;
  font-size: 1.25rem;
}
.photo-placeholder small {
  font-size: 0.68rem;
  font-weight: 600;
}
.photo-info {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.docs-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}
.doc-upload-card {
  padding: 0.95rem 1.05rem;
  border-radius: 12px;
  background: #faf9f6;
  border: 1px solid #e6dfd5;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.doc-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.doc-label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #1f1a17;
}
.doc-ok {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #dcfce7;
  color: #15803d;
  font-size: 0.72rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.pdf-preview-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.6rem 0.75rem;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #eadfd6;
  text-decoration: none;
  transition: border-color 0.15s, background-color 0.15s;
}
.pdf-preview-row:hover {
  border-color: #dc2626;
  background: #fffafa;
}
.pdf-icon {
  display: inline-flex;
  flex-shrink: 0;
}
.pdf-meta {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.pdf-name {
  font-size: 0.8rem;
  font-weight: 700;
  color: #1f1a17;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.pdf-size {
  font-size: 0.72rem;
  color: #78716c;
}
.doc-hint {
  font-size: 0.74rem;
  color: #78716c;
  word-break: break-word;
}
.upload-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.15rem;
}
.btn-upload {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 34px;
  padding: 0 0.9rem;
  border-radius: 8px;
  background: #ffffff;
  border: 1px solid #7b1e22;
  color: #7b1e22;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
}
.btn-upload:hover {
  background: #fdf2f2;
}
.btn-clear {
  height: 34px;
  padding: 0 0.75rem;
  border-radius: 8px;
  background: transparent;
  border: 1px solid #fecaca;
  color: #b91c1c;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
}

.full-program-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 12px;
  padding: 0.95rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}
.full-msg {
  font-size: 0.84rem;
  font-weight: 700;
  color: #b91c1c;
}
.alt-title {
  font-size: 0.76rem;
  font-weight: 600;
  color: #7f1d1d;
  margin-bottom: 0.4rem;
}
.alt-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.alt-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.4rem 0.8rem;
  border-radius: 999px;
  background: #ffffff;
  border: 1px solid #16a34a;
  color: #166534;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s;
}
.alt-pill:hover {
  background: #f0fdf4;
}
.alt-pill small {
  font-weight: 600;
  color: #15803d;
  background: #dcfce7;
  padding: 0.1rem 0.45rem;
  border-radius: 999px;
}

.form-footer {
  display: flex;
  justify-content: flex-end;
  padding-top: 0.5rem;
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
  white-space: nowrap;
}
.btn-maroon {
  height: 42px;
  padding: 0 1.35rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(90deg, #651619 0%, #831f23 100%);
  color: #ffffff;
  font-size: 0.85rem;
  font-weight: 700;
  cursor: pointer;
}
@media (max-width: 900px) {
  .grid-3 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 640px) {
  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }
  .grid-3,
  .grid-2,
  .docs-grid {
    grid-template-columns: 1fr;
  }
  .form-card {
    padding: 1.15rem;
  }
  .btn-maroon {
    width: 100%;
  }
}
</style>
