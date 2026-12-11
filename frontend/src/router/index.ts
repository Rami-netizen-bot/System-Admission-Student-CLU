import {
  createRouter,
  createWebHistory,
  type RouteRecordRaw,
} from "vue-router";
import StudentLayout from "../layouts/StudentLayout.vue";
// import MainLayout from "../layouts/MainLayout.vue";
import AdminLayout from "../layouts/AdminLayout.vue";

const routes: RouteRecordRaw[] = [
  { path: "/", redirect: "/login" },
  {
    path: "/login",
    name: "Login",
    component: () => import("../views/auth/LoginView.vue"),
  },
  {
    path: "/register",
    name: "Register",
    component: () => import("../views/auth/RegisterView.vue"),
  },

  // Root-level redirects to /student/*
  { path: "/courses", redirect: "/student/courses" },
  { path: "/dashboard", redirect: "/student/courses" },
  { path: "/enrollments", redirect: "/student/enrollments" },
  { path: "/schedule", redirect: "/student/schedule" },
  { path: "/apply", redirect: "/student/application" },
  { path: "/admission", redirect: "/student/admission" },
  { path: "/fees", redirect: "/student/fees" },
  { path: "/notifications", redirect: "/student/messages" },
  { path: "/profile", redirect: "/student/profile" },

  // Student Portal
  {
    path: "/student",
    component: StudentLayout,
    meta: { requiresAuth: true },
    children: [
 
      { path: "", redirect: "/student/courses" },
      {
        path: "courses",
        name: "StudentCourses",
        component: () => import("../views/student/CoursesView.vue"),
      },
      {
        path: "course-detail",
        name: "StudentCourseDetail",
        component: () => import("../views/student/CourseDetailView.vue"),
      },
    {
        path: "enrollments",
        name: "StudentEnrollments",
        component: () => import("../views/student/EnrollmentsView.vue"),
      },
      {
        path: "schedule",
        name: "StudentSchedule",
        component: () => import("../views/student/ScheduleView.vue"),
      },
      {
        path: "application",
        name: "StudentApplication",
        component: () => import("../views/student/ApplicationView.vue"),
      },
      {
        path: "admission",
        name: "StudentAdmission",
        component: () => import("../views/student/AdmissionStatusView.vue"),
      },
      {
        path: "letter",
        name: "StudentLetter",
        component: () => import("../views/student/AdmissionLetterView.vue"),
      },
      {
        path: "fees",
        name: "StudentFees",
        component: () => import("../views/student/FeesView.vue"),
      },
      {
        path: "messages",
        name: "StudentMessages",
        component: () => import("../views/student/MessagesView.vue"),
      },
      {
        path: "profile",
        name: "StudentProfile",
        component: () => import("../views/student/ProfileView.vue"),
      },
    ],
  },


  // Admin Portal (with Navbar + AdminSidebar + Footer)
  {
    path: "/admin",
    component: AdminLayout,
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: "", redirect: "/admin/overview" },
      {
        path: "overview",
        name: "AdminOverview",
        component: () => import("../views/admin/OverView.vue"),
      },
      {
        path: "applications",
        name: "AdminApplications",
        component: () => import("../views/admin/ApplicationsView.vue"),
      },
      // {
      //   path: "applications/:id",
      //   name: "AdminApplicationReview",
      //   component: () => import("../views/admin/ApplicationReviewView.vue"),
      // },
      
     {
        path: "courses",
        name: "AdminCourses",
        component: () => import("../views/admin/CoursesView.vue"),
      },
      {
        path: "students",
        name: "AdminStudents",
        component: () => import("../views/admin/StudentsView.vue"),
      },
      {
        path: "requests",
        name: "AdminRequests",
        component: () => import("../views/admin/ApplicationsView.vue"),
      },
      {
        path: "departments",
        name: "AdminDepartments",
        component: () => import("../views/admin/DepartmentsView.vue"),
      },
     {
        path: "schedules",
        name: "AdminSchedules",
        component: () => import("../views/admin/SchedulesView.vue"),
      },
      {
        path: "schedules/create",
        name: "AdminScheduleCreate",
        component: () => import("../views/admin/ScheduleFormView.vue"),
      },
     {
        path: "instructors",
        name: "AdminInstructors",
        component: () => import("../views/admin/InstructorsView.vue"),
      },
     {
        path: "programs",
        name: "AdminPrograms",
        component: () => import("../views/admin/ProgramsView.vue"),
      },
     {
        path: "semesters",
        name: "AdminSemesters",
        component: () => import("../views/admin/SemestersView.vue"),
      },
      {
        path: "classrooms",
        name: "AdminClassrooms",
        component: () => import("../views/admin/ClassroomsView.vue"),
      },
     {
        path: "users",
        name: "AdminUsers",
        component: () => import("../views/admin/UsersView.vue"),
      },
      {
        path: "reports",
        name: "AdminReports",
        component: () => import("../views/admin/OverView.vue"),
      },
     {
        path: "settings",
        name: "AdminSettings",
        component: () => import("../views/admin/SettingsView.vue"),
      },
    ],
  },

  // Fallback so unknown URLs never show a blank screen
  { path: "/:pathMatch(.*)*", redirect: "/student/courses" },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

const getStoredUser = () => {
  const raw =
    localStorage.getItem("clu_user") || sessionStorage.getItem("clu_user");
  if (!raw || raw === "undefined" || raw === "null") {
    localStorage.removeItem("clu_user");
    sessionStorage.removeItem("clu_user");
    return {};
  }
  try {
    return JSON.parse(raw) || {};
  } catch {
    localStorage.removeItem("clu_user");
    sessionStorage.removeItem("clu_user");
    return {};
  }
};

router.beforeEach((to) => {
  const rawToken =
    localStorage.getItem("clu_token") || sessionStorage.getItem("clu_token");
  const token =
    rawToken && rawToken !== "undefined" && rawToken !== "null"
      ? rawToken
      : null;

  if (!token) {
    localStorage.removeItem("clu_token");
    sessionStorage.removeItem("clu_token");
  }

  const user = getStoredUser();

  if (to.meta.requiresAuth && !token) {
    return "/login";
  }

  if (to.meta.requiresAdmin && user.user_role !== "admin") {
    return "/student/courses";
  }
});

export default router;
