import { createRouter, createWebHistory } from 'vue-router';
import { Odometer, Goods, User, Warning, Setting, Document } from '@element-plus/icons-vue';
import { me } from './api/auth.api';
import { setCsrfToken } from './utils/request';

const routes = [
  { path: '/admin/login', component: () => import('./views/Login.vue'), meta: { public: true } },
  {
    path: '/admin',
    component: () => import('./layouts/AdminLayout.vue'),
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', component: () => import('./views/dashboard/index.vue'), meta: { title: '仪表盘', icon: Odometer } },
      { path: 'products', component: () => import('./views/products/index.vue'), meta: { title: '商品管理', icon: Goods } },
      { path: 'users', component: () => import('./views/users/index.vue'), meta: { title: '用户管理', icon: User } },
      { path: 'warnings', component: () => import('./views/warnings/index.vue'), meta: { title: '库存预警', icon: Warning } },
      { path: 'settings', component: () => import('./views/settings/index.vue'), meta: { title: '系统设置', icon: Setting } },
      { path: 'logs', component: () => import('./views/logs/index.vue'), meta: { title: '操作日志', icon: Document } }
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
