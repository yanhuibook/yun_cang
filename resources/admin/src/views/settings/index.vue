<template>
  <PageContainer title="系统设置" description="配置平台名称、预警策略与通知方式">
    <el-form label-width="180px" class="form-narrow">
      <el-form-item label="平台名称"><el-input v-model="form.platform_name" /></el-form-item>
      <el-form-item label="默认预警阈值"><el-input-number v-model="form.default_warning_threshold" :min="0" /></el-form-item>
      <el-form-item label="通知开关"><el-switch v-model="form.notification_enabled" /></el-form-item>
      <el-form-item label="默认分类">
        <el-select v-model="form.default_category_id">
          <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
      </el-form-item>
      <el-form-item label="日志保留天数"><el-input-number v-model="form.operation_log_retention_days" :min="1" /></el-form-item>
      <el-form-item label="低库存邮件开关"><el-switch v-model="form.low_stock_email_enabled" /></el-form-item>
      <el-form-item label="邮件收件人"><el-input v-model="form.low_stock_email_recipients" placeholder="逗号分隔" /></el-form-item>
      <el-form-item label="发送时间"><el-input v-model="form.low_stock_email_send_time" placeholder="HH:mm" /></el-form-item>
    </el-form>

    <template #footer>
      <el-button type="primary" @click="save">保存</el-button>
      <el-button type="danger" @click="restore">恢复默认</el-button>
    </template>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { settings, saveSettings, restoreDefaults } from '../../api/settings.api';
import { categories as categoriesApi } from '../../api/category.api';

const form = reactive({
  platform_name: '',
  default_warning_threshold: 10,
  notification_enabled: false,
  default_category_id: null,
  operation_log_retention_days: 90,
  low_stock_email_enabled: false,
  low_stock_email_recipients: '',
  low_stock_email_send_time: '09:00'
});
const categories = ref([]);

async function load() {
  const res = await settings();
  for (const key of Object.keys(form)) {
    if (res.data[key]) form[key] = res.data[key].value;
  }
  const catRes = await categoriesApi();
  categories.value = catRes.data;
}

async function save() {
  try {
    await saveSettings({ ...form });
    ElMessage.success('设置已保存');
  } catch (e) {
    ElMessage.error(e.message);
  }
}

async function restore() {
  try {
    await ElMessageBox.confirm('恢复默认将重置所有设置项，但不会删除商品、分类、库存记录或管理员。确认继续？', '二次确认', { type: 'warning', confirmButtonText: '确认恢复' });
    await ElMessageBox.confirm('请再次确认：所有设置将恢复为默认值。', '最终确认', { type: 'warning', confirmButtonText: '确定恢复' });
    await restoreDefaults();
    ElMessage.success('已恢复默认');
    await load();
  } catch (e) {
    if (e !== 'cancel') ElMessage.error(e.message || '操作失败');
  }
}

onMounted(load);
</script>
