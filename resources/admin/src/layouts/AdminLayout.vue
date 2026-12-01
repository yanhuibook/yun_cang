<template>
  <el-container style="min-height:100vh">
    <el-aside width="200px" style="background:#1e293b">
      <div class="logo">云仓后台</div>
      <el-menu :default-active="$route.path" router background-color="#1e293b" text-color="#cbd5e1" active-text-color="#60a5fa">
        <el-menu-item index="/admin/dashboard">仪表盘</el-menu-item>
        <el-menu-item index="/admin/products">商品管理</el-menu-item>
        <el-menu-item index="/admin/users">用户管理</el-menu-item>
        <el-menu-item index="/admin/warnings">库存预警</el-menu-item>
        <el-menu-item index="/admin/settings">系统设置</el-menu-item>
        <el-menu-item index="/admin/logs">操作日志</el-menu-item>
      </el-menu>
    </el-aside>
    <el-container>
      <el-header style="display:flex;justify-content:flex-end;align-items:center;background:#fff;border-bottom:1px solid #e5e7eb">
        <el-button text @click="logout">退出登录</el-button>
      </el-header>
      <el-main><router-view /></el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { logout as logoutApi } from '../api/auth.api';

const router = useRouter();

async function logout() {
  try { await logoutApi(); } catch (e) { /* ignore */ }
  router.push('/admin/login');
}
</script>

<style scoped>
.logo { color: #fff; font-weight: 700; padding: 20px; font-size: 18px; }
</style>
