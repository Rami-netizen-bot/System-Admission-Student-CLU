import {
  createRouter,
  createWebHistory,
  type RouteRecordRaw,
} from "vue-router";
import StudentLayout from "../layouts/StudentLayout.vue";
// import MainLayout from "../layouts/MainLayout.vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import {
  getAdminToken,
  getAdminUser,
  getStudentToken,
  getStudentUser,
} from "../services/authSession";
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
  { path: "/schedule", redirect: "/student/schedule" },
  { path: "/apply", redirect: "/student/application" },
  { path: "/admission", redirect: "/student/admission" },
  { path: "/fees", redirect: "/student/fees" },
  { path: "/profile", redirect: "/student/profile" },

  // Student Portal (Normal User only)
  {
    path: "/student",
    component: StudentLayout,
    meta: { requiresAuth: true, requiresStudent: true },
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
        path: "profile",
        name: "StudentProfile",
        component: () => import("../views/student/ProfileView.vue"),
      },
    ],
  },

  // Admin Portal
  // Admin Portal (with Navbar + AdminSidebar + Footer)
  // Admin Portal (with Navbar + AdminSidebar + Footer)
  {
    path: "/admin",
    component: AdminLayout,
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: "", redirect: "/admin/dashboard" },
      {
        path: "dashboard",
        name: "AdminDashboard",
        component: () => import("../views/admin/AdminDashboardView.vue"),
      },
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
      {
        path: "applications/:id",
        name: "AdminApplicationReview",
        component: () => import("../views/admin/ApplicationReviewView.vue"),
      },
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
        component: () => import("../views/admin/AdminResourcesView.vue"),
      },
      {
        path: "instructors",
        name: "AdminInstructors",
        component: () => import("../views/admin/AdminResourcesView.vue"),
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
        component: () => import("../views/admin/AdminSettingsView.vue"),
      },
    ],
  },

  // Fallback so unknown URLs route to the user's proper portal
  { path: "/:pathMatch(.*)*", redirect: "/login" },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to) => {
  // Admin Portal routes use Admin Session ONLY (independent of Student tab)
  if (to.meta.requiresAdmin) {
    const adminToken = getAdminToken();
    const adminUser = getAdminUser();
    if (!adminToken || adminUser?.user_role !== "admin") {
      return "/login?role=admin";
    }
    return;
  }

  // Student Portal routes use Normal User Session ONLY (independent of Admin tab)
  if (to.meta.requiresStudent || to.meta.requiresAuth) {
    const studentToken = getStudentToken();
    const studentUser = getStudentUser();
    if (!studentToken || studentUser?.user_role === "admin") {
      return "/login";
    }
    return;
  }
});

export default router;
