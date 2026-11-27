import { createRouter, createWebHistory } from 'vue-router';
import { api, setCsrfToken } from './api';

const routes = [
  { path: '/admin/login', component: () => import('./views/Login.vue'), meta: { public: true } },
  {
    path: '/admin',
    component: () => import('./views/Layout.vue'),
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', component: () => import('./views/Dashboard.vue') },
      { path: 'products', component: () => import('./views/Products.vue') },
      { path: 'warnings', component: () => import('./views/Warnings.vue') },
      { path: 'settings', component: () => import('./views/Settings.vue') },
      { path: 'logs', component: () => import('./views/Logs.vue') }
    ]
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach(async (to) => {
  if (to.meta.public) return true;
  try {
    const res = await api.me();
    setCsrfToken(res.data.csrf_token);
    return true;
  } catch (e) {
    return '/admin/login';
  }
});

export default router;
