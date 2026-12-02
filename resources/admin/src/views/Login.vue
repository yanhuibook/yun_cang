<template>
  <div class="login-page">
    <div class="login-layout">
      <section class="login-brand">
        <div class="login-brand__header">
          <span class="login-brand__logo">YC</span>
          <div class="login-brand__identity">
            <span class="login-brand__name">云仓管理后台</span>
            <span class="login-brand__version">Enterprise Ready</span>
          </div>
        </div>
        <div class="login-brand__hero">
          <h1 class="login-brand__title">简单可靠的<br />仓储管理解决方案</h1>
          <p class="login-brand__desc">商品、库存、预警与权限，一处掌控</p>
          <div class="login-brand__features">
            <span class="login-brand__feature">安全可靠</span>
            <span class="login-brand__feature">高效稳定</span>
            <span class="login-brand__feature">灵活扩展</span>
          </div>
        </div>
      </section>

      <section class="login-card">
        <div class="login-card__inner">
          <h2 class="login-card__title">欢迎回来</h2>
          <p class="login-card__desc">请完成身份验证后进入系统</p>
          <el-form size="large" @submit.prevent="onSubmit">
            <el-form-item>
              <el-input
                v-model="username"
                placeholder="用户名"
                autocomplete="username"
                :prefix-icon="UserIcon"
              />
            </el-form-item>
            <el-form-item>
              <el-input
                v-model="password"
                placeholder="密码"
                type="password"
                autocomplete="current-password"
                show-password
                :prefix-icon="LockIcon"
                @keyup.enter="onSubmit"
              />
            </el-form-item>
            <el-form-item>
              <el-button
                type="primary"
                native-type="submit"
                :loading="loading"
                class="login-btn"
              >登录</el-button>
            </el-form-item>
          </el-form>
          <p v-if="error" class="error">{{ error }}</p>
        </div>
      </section>
    </div>
    <footer class="login-footer">Copyright © 2026 云仓</footer>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import { User, Lock } from '@element-plus/icons-vue';
import { login } from '../api/auth.api';
import { setCsrfToken } from '../utils/request';

const UserIcon = User;
const LockIcon = Lock;

const router = useRouter();
const username = ref('');
const password = ref('');
const loading = ref(false);
const error = ref('');

async function onSubmit() {
  loading.value = true;
  error.value = '';
  try {
    const res = await login({ username: username.value, password: password.value });
    setCsrfToken(res.data.csrf_token);
    ElMessage.success('登录成功');
    router.push('/admin/dashboard');
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.login-page {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  overflow-x: hidden;
  background: linear-gradient(180deg, #ffffff 0%, var(--content-bg) 100%);
}

.login-layout { display: flex; flex: 1; min-height: 0; }

.login-brand {
  position: relative;
  display: flex;
  flex: 0 0 60%;
  flex-direction: column;
  justify-content: space-between;
  min-height: calc(100vh - 40px);
  padding: 48px 64px;
  overflow: hidden;
  background: linear-gradient(160deg, color-mix(in srgb, var(--brand-color) 8%, #fff) 0%, color-mix(in srgb, var(--brand-color) 22%, #fff) 100%);
}
.login-brand::before {
  position: absolute;
  inset: 0;
  pointer-events: none;
  content: "";
  background-image:
    linear-gradient(to right, color-mix(in srgb, var(--brand-color) 6%, transparent) 1px, transparent 1px),
    linear-gradient(to bottom, color-mix(in srgb, var(--brand-color) 6%, transparent) 1px, transparent 1px);
  background-size: 32px 32px;
}
.login-brand > * { position: relative; z-index: 1; }

.login-brand__header { display: flex; align-items: center; gap: 14px; }
.login-brand__logo {
  display: inline-flex; align-items: center; justify-content: center;
  width: 44px; height: 44px; border-radius: 12px;
  background: var(--brand-color); color: #fff; font-weight: 700; font-size: 18px;
}
.login-brand__identity { display: flex; flex-direction: column; gap: 4px; }
.login-brand__name { font-size: 20px; font-weight: 600; color: #1e293b; }
.login-brand__version { font-size: 12px; letter-spacing: 1px; color: var(--brand-color); }

.login-brand__hero { max-width: 520px; }
.login-brand__title { margin: 0 0 16px; font-size: 40px; line-height: 1.25; font-weight: 700; color: #1e293b; }
.login-brand__desc { margin: 0 0 32px; font-size: 16px; color: #475569; }
.login-brand__features { display: flex; flex-wrap: wrap; gap: 12px; }
.login-brand__feature {
  padding: 6px 14px; border-radius: 999px;
  font-size: 13px; color: var(--brand-color);
  background: color-mix(in srgb, var(--brand-color) 10%, #fff);
  border: 1px solid color-mix(in srgb, var(--brand-color) 20%, transparent);
}

.login-card { display: flex; flex: 1; align-items: center; justify-content: center; padding: 48px; }
.login-card__inner { width: 100%; max-width: 380px; }
.login-card__title { margin: 0; font-size: 26px; font-weight: 600; color: #1e293b; }
.login-card__desc { margin: 8px 0 32px; font-size: 14px; color: var(--el-text-color-secondary); }
.login-btn { width: 100%; height: 44px; font-size: 15px; font-weight: 600; border-radius: 8px; }
.error { margin: 12px 0 0; font-size: 13px; color: #dc2626; }

.login-footer { padding: 12px; text-align: center; font-size: 12px; color: var(--el-text-color-placeholder); }

@media (max-width: 1024px) {
  .login-layout { flex-direction: column; }
  .login-brand { flex: none; min-height: auto; padding: 28px 32px; }
  .login-brand__hero { display: none; }
  .login-card { flex: 1; padding: 48px 32px 32px; }
}

@media (max-width: 640px) {
  .login-brand { padding: 24px; }
  .login-brand__name { font-size: 18px; }
  .login-card { padding: 32px 24px 24px; }
  .login-card__inner { max-width: none; }
}
</style>
