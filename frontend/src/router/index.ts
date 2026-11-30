import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import StudentLayout from '../layouts/StudentLayout.vue';
import MainLayout from '../layouts/MainLayout.vue';

const routes: RouteRecordRaw[] = [
  { path: '/', redirect: '/login' },

  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/auth/LoginView.vue'),
  },
  {
    path: '/register',
    name: 'Register',
    component: () => import('../views/auth/RegisterView.vue'),
  },

  // User Portal (Figma Maroon & Gold Header)
  {
    path: '/',
    component: StudentLayout,
    meta: { requiresAuth: true },
    children: [
      {
        path: 'courses',
        name: 'Courses',
        component: () => import('../views/student/CoursesView.vue'),
      },
      {
        path: 'enrollments',
        name: 'Enrollments',
        component: () => import('../views/student/EnrollmentsView.vue'),
      },
      {
        path: 'schedule',
        name: 'Schedule',
        component: () => import('../views/student/EnrollmentsView.vue'),
      },
      {
        path: 'apply',
        name: 'Apply',
        component: () => import('../views/public/ApplyView.vue'),
      },
      {
        path: 'dashboard',
        name: 'Dashboard',
        component: () => import('../views/student/Dashboard.vue'),
      },
      {
        path: 'fees',
        name: 'Fees',
        component: () => import('../views/student/Dashboard.vue'),
      },
      {
        path: 'notifications',
        name: 'Notifications',
        component: () => import('../views/shared/NotificationsView.vue'),
      },
      {
        path: 'profile',
        name: 'Profile',
        component: () => import('../views/student/Dashboard.vue'),
      },
    ],
  },

  // Admin Portal
  {
    path: '/admin',
    component: MainLayout,
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: '', redirect: '/admin/applications' },
      {
        path: 'applications',
        name: 'AdminApplications',
        component: () => import('../views/admin/ApplicationsView.vue'),
      },
      {
        path: 'academic',
        name: 'AdminAcademic',
        component: () => import('../views/admin/AdminAcademicView.vue'),
      },
      {
        path: 'resources',
        name: 'AdminResources',
        component: () => import('../views/admin/AdminResourcesView.vue'),
      },
      {
        path: 'settings',
        name: 'AdminSettings',
        component: () => import('../views/admin/AdminSettingsView.vue'),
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
    localStorage.getItem('clu_token') || sessionStorage.getItem('clu_token');
  const user = JSON.parse(
    localStorage.getItem('clu_user') || sessionStorage.getItem('clu_user') || '{}'
  );

  if (to.meta.requiresAuth && !token) {
    return '/login';
  }

  if (to.meta.requiresAdmin && user.user_role !== 'admin') {
    return '/courses';
  }
});

export default router;