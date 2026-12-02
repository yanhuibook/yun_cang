<template>
  <el-container class="admin-layout">
    <el-aside class="admin-aside">
      <div class="admin-logo">
        <span class="admin-logo__mark">YC</span>
        <span class="admin-logo__text">云仓管理后台</span>
      </div>
      <el-menu
        class="admin-menu"
        :default-active="route.path"
        router
      >
        <el-menu-item
          v-for="item in menuRoutes"
          :key="item.path"
          :index="item.fullPath"
        >
          <el-icon v-if="item.meta?.icon"><component :is="item.meta.icon" /></el-icon>
          <span>{{ item.meta.title }}</span>
        </el-menu-item>
      </el-menu>
    </el-aside>

    <el-container class="admin-main">
      <el-header class="admin-header">
        <el-breadcrumb separator="/">
          <el-breadcrumb-item>云仓后台</el-breadcrumb-item>
          <el-breadcrumb-item>{{ route.meta.title || '页面' }}</el-breadcrumb-item>
        </el-breadcrumb>
        <div class="admin-header__right">
          <span class="admin-header__user">管理员</span>
          <el-button text @click="logout">退出登录</el-button>
        </div>
      </el-header>
      <el-main class="admin-content">
        <router-view />
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { logout as logoutApi } from '../api/auth.api';

const route = useRoute();
const router = useRouter();

const menuRoutes = computed(() =>
  router.options.routes
    .find((r) => r.path === '/admin')
    .children.filter((c) => c.meta?.title)
    .map((c) => ({ ...c, fullPath: '/admin/' + c.path }))
);

async function logout() {
  try { await logoutApi(); } catch (e) { /* ignore */ }
  router.push('/admin/login');
}
</script>

<style scoped>
.admin-layout { min-height: 100vh; }

.admin-aside {
  width: var(--aside-width);
  background: var(--aside-bg);
}

.admin-logo {
  height: var(--header-height);
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.admin-logo__mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--brand-color);
  color: #fff;
  font-weight: 700;
  font-size: 13px;
}
.admin-logo__text { color: #fff; font-weight: 600; font-size: 16px; }

.admin-menu {
  border-right: none;
  --el-menu-bg-color: var(--aside-bg);
  --el-menu-text-color: var(--aside-text);
  --el-menu-active-color: var(--aside-active);
  --el-menu-hover-bg-color: rgba(255, 255, 255, 0.06);
}

.admin-main { min-width: 0; }

.admin-header {
  height: var(--header-height);
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--header-bg);
  border-bottom: 1px solid var(--border-color);
}
.admin-header__right { display: flex; align-items: center; gap: 12px; }
.admin-header__user { font-size: 13px; color: var(--el-text-color-regular); }

.admin-content {
  background: var(--content-bg);
  padding: 0;
}
</style>
