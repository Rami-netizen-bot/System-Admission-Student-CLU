import {
  createRouter,
  createWebHistory,
  type RouteRecordRaw,
} from "vue-router";
import LoginView from "../views/auth/LoginView.vue";
import RegisterView from "../views/auth/RegisterView.vue";
import MainLayout from "../layouts/MainLayout.vue";

const routes: RouteRecordRaw[] = [
  { path: "/", redirect: "/apply" },
  { path: "/login", name: "Login", component: LoginView },
  { path: "/register", name: "Register", component: RegisterView },
  {
    path: "/",
    component: MainLayout,
    children: [
      {
        path: "apply",
        name: "Apply",
        component: () => import("../views/public/ApplyView.vue"),
      },
      {
        path: "dashboard",
        name: "Dashboard",
        component: () => import("../views/student/Dashboard.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "applications",
        name: "Applications",
        component: () => import("../views/admin/ApplicationsView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "courses",
        name: "Courses",
        component: () => import("../views/public/CoursesView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "enrollments",
        name: "Enrollments",
        component: () => import("../views/public/EnrollmentsView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "notifications",
        name: "Notifications",
        component: () => import("../views/shared/NotificationsView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "admin/academic",
        name: "AdminAcademic",
        component: () => import("../views/admin/AdminAcademicView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "admin/resources",
        name: "AdminResources",
        component: () => import("../views/admin/AdminResourcesView.vue"),
        meta: { requiresAuth: true },
      },
      {
        path: "admin/settings",
        name: "AdminSettings",
        component: () => import("../views/admin/AdminSettingsView.vue"),
        meta: { requiresAuth: true },
      },
    ],
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to) => {
  const token =
    localStorage.getItem("clu_token") || sessionStorage.getItem("clu_token");
  if (to.meta.requiresAuth && !token) {
    return "/login";
  }
});

export default router;