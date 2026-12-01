import { createRouter, createWebHistory } from 'vue-router';
import { me } from './api/auth.api';
import { setCsrfToken } from './utils/request';

const routes = [
  { path: '/admin/login', component: () => import('./views/Login.vue'), meta: { public: true } },
  {
    path: '/admin',
    component: () => import('./layouts/AdminLayout.vue'),
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', component: () => import('./views/dashboard/index.vue') },
      { path: 'products', component: () => import('./views/products/index.vue') },
      { path: 'users', component: () => import('./views/users/index.vue') },
      { path: 'warnings', component: () => import('./views/warnings/index.vue') },
      { path: 'settings', component: () => import('./views/settings/index.vue') },
      { path: 'logs', component: () => import('./views/logs/index.vue') }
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
    const res = await me();
    setCsrfToken(res.data.csrf_token);
    return true;
  } catch (e) {
    return '/admin/login';
  }
});

export default router;
