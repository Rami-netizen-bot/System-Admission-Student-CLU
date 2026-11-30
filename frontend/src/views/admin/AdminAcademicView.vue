<script setup lang="ts">
import { ref, onMounted } from "vue";
import api from "../../services/api";

const departments = ref<any[]>([]);
const programs = ref<any[]>([]);
const semesters = ref<any[]>([]);
const periods = ref<any[]>([]);
const message = ref("");

const deptForm = ref({ code: "", name: "" });
const progForm = ref({
  department_id: "",
  name: "",
  degree_level: "bachelor",
  duration_months: 48,
});
const semForm = ref({
  name: "",
  start_date: "",
  end_date: "",
  is_current: false,
});
const periodForm = ref({ semester_id: "", open_at: "", close_at: "" });

const loadAll = async () => {
  const [d, p, s, ad] = await Promise.all([
    api.get("/departments"),
    api.get("/programs"),
    api.get("/semesters"),
    api.get("/add-drop-periods"),
  ]);
  departments.value = d.data.data || [];
  programs.value = p.data.data || [];
  semesters.value = s.data.data || [];
  periods.value = ad.data.data || [];
};

const addDept = async () => {
  try {
    await api.post("/departments", deptForm.value);
    deptForm.value = { code: "", name: "" };
    message.value = "បន្ថែមមហាវិទ្យាល័យជោគជ័យ";
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || "មានកំហុស";
  }
};

const addProgram = async () => {
  try {
    await api.post("/programs", progForm.value);
    progForm.value.name = "";
    message.value = "បន្ថែមជំនាញជោគជ័យ";
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || "មានកំហុស";
  }
};

const addSemester = async () => {
  try {
    await api.post("/semesters", semForm.value);
    semForm.value = {
      name: "",
      start_date: "",
      end_date: "",
      is_current: false,
    };
    message.value = "បន្ថែមឆមាសជោគជ័យ";
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || "មានកំហុស";
  }
};

const addPeriod = async () => {
  try {
    await api.post("/add-drop-periods", periodForm.value);
    message.value = "កំណត់រយៈពេល Add/Drop ជោគជ័យ";
    await loadAll();
  } catch (e: any) {
    message.value = e.response?.data?.error || "មានកំហុស";
  }
};

const removeItem = async (endpoint: string, id: number) => {
  await api.delete(`${endpoint}/${id}`);
  await loadAll();
};

onMounted(loadAll);
</script>

<template>
  <div>
    <h2>
      ការគ្រប់គ្រងផ្នែកសិក្សា (Departments, Programs, Semesters, Add/Drop)
    </h2>
    <p v-if="message">
      <strong>{{ message }}</strong>
    </p>

    <!-- 1. Departments -->
    <section class="box">
      <h3>១. មហាវិទ្យាល័យ (departments)</h3>
      <form @submit.prevent="addDept" class="row">
        <input v-model="deptForm.code" placeholder="កូដ (ឧ. IT)" required />
        <input
          v-model="deptForm.name"
          placeholder="ឈ្មោះមហាវិទ្យាល័យ"
          required
        />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead>
          <tr>
            <th>ID</th>
            <th>កូដ</th>
            <th>ឈ្មោះ</th>
            <th>សកម្មភាព</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="d in departments" :key="d.id">
            <td>{{ d.id }}</td>
            <td>{{ d.code }}</td>
            <td>{{ d.name }}</td>
            <td>
              <button @click="removeItem('/departments', d.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- 2. Programs -->
    <section class="box">
      <h3>២. ជំនាញសិក្សា (programs)</h3>
      <form @submit.prevent="addProgram" class="row">
        <select v-model="progForm.department_id" required>
          <option value="">-- មហាវិទ្យាល័យ --</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">
            {{ d.name }}
          </option>
        </select>
        <input v-model="progForm.name" placeholder="ឈ្មោះជំនាញ" required />
        <select v-model="progForm.degree_level">
          <option value="associate">Associate</option>
          <option value="bachelor">Bachelor</option>
          <option value="master">Master</option>
        </select>
        <input
          v-model.number="progForm.duration_months"
          type="number"
          placeholder="រយៈពេល (ខែ)"
          style="width: 110px"
        />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead>
          <tr>
            <th>ID</th>
            <th>Dept ID</th>
            <th>ជំនាញ</th>
            <th>កម្រិត</th>
            <th>រយៈពេល (ខែ)</th>
            <th>សកម្មភាព</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in programs" :key="p.id">
            <td>{{ p.id }}</td>
            <td>{{ p.department_id }}</td>
            <td>{{ p.name }}</td>
            <td>{{ p.degree_level }}</td>
            <td>{{ p.duration_months }}</td>
            <td>
              <button @click="removeItem('/programs', p.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- 3. Semesters -->
    <section class="box">
      <h3>៣. ឆមាសសិក្សា (semesters)</h3>
      <form @submit.prevent="addSemester" class="row">
        <input
          v-model="semForm.name"
          placeholder="ឈ្មោះឆមាស (ឧ. Sem 2 - 2026)"
          required
        />
        <input v-model="semForm.start_date" type="date" required />
        <input v-model="semForm.end_date" type="date" required />
        <label
          ><input v-model="semForm.is_current" type="checkbox" />
          ឆមាសបច្ចុប្បន្ន</label
        >
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead>
          <tr>
            <th>ID</th>
            <th>ឆមាស</th>
            <th>ចាប់ផ្តើម</th>
            <th>បញ្ចប់</th>
            <th>បច្ចុប្បន្ន</th>
            <th>សកម្មភាព</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in semesters" :key="s.id">
            <td>{{ s.id }}</td>
            <td>{{ s.name }}</td>
            <td>{{ s.start_date }}</td>
            <td>{{ s.end_date }}</td>
            <td>{{ s.is_current ? "Yes" : "No" }}</td>
            <td>
              <button @click="removeItem('/semesters', s.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- 4. Add/Drop Periods -->
    <section class="box">
      <h3>៤. រយៈពេល Add/Drop (add_drop_periods)</h3>
      <form @submit.prevent="addPeriod" class="row">
        <select v-model="periodForm.semester_id" required>
          <option value="">-- ជ្រើសរើសឆមាស --</option>
          <option v-for="s in semesters" :key="s.id" :value="s.id">
            {{ s.name }}
          </option>
        </select>
        <input v-model="periodForm.open_at" type="datetime-local" required />
        <input v-model="periodForm.close_at" type="datetime-local" required />
        <button type="submit">បន្ថែម</button>
      </form>
      <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead>
          <tr>
            <th>ID</th>
            <th>ឆមាស</th>
            <th>បើក (open_at)</th>
            <th>បិទ (close_at)</th>
            <th>សកម្មភាព</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ad in periods" :key="ad.id">
            <td>{{ ad.id }}</td>
            <td>{{ ad.semester?.name || ad.semester_id }}</td>
            <td>{{ ad.open_at }}</td>
            <td>{{ ad.close_at }}</td>
            <td>
              <button @click="removeItem('/add-drop-periods', ad.id)">
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </section>
  </div>
</template>

<style scoped>
.box {
  border: 1px solid #999;
  padding: 14px;
  margin-bottom: 18px;
}
.row {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 10px;
  align-items: center;
}
input,
select,
button {
  padding: 6px 8px;
  border: 1px solid #999;
}
</style>
