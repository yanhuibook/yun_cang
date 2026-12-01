<template>
  <div>
    <h2>用户管理</h2>
    <p class="es-demo-note">
      本页由 es-plus MCP 生成后人工适配。后端 <code>/api/admin/users</code> 尚未实现，
      因此表格会空；生成链路（schema → SFC → build）本身已验证通过。
    </p>
    <es-crud-page
      ref="crudRef"
      :schema="pageSchema"
      :http-request="fetchData"
      @delete="handleDelete"
      @dialog-confirm="handleDialogConfirm"
      @btn-click="handleBtnClick"
    />
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { ElMessageBox, ElMessage } from 'element-plus';
import { httpRequest } from '@es-plus/vue3';
import { pageSchema } from './schema';

const crudRef = ref(null);

async function fetchData(params) {
  const res = await httpRequest({
    url: '/api/admin/users',
    method: 'GET',
    params: { ...params.formParams, pageIndex: params.pageIndex, pageSize: params.pageSize }
  });
  // 项目后端统一返回 { code, data: { list, total } }；es-plus 默认吃 { data, total }
  return {
    data: res?.data?.list || res?.data || [],
    total: res?.data?.total || 0,
    pageSize: params.pageSize,
    pageIndex: params.pageIndex
  };
}

function handleDelete(row) {
  ElMessageBox.confirm('确定删除该用户吗？', '提示', { type: 'warning' })
    .then(async () => {
      try {
        await httpRequest({ url: `/api/admin/users/${row.id}`, method: 'DELETE' });
        ElMessage.success('删除成功');
        crudRef.value?.refresh();
      } catch (err) {
        ElMessage.error('删除失败');
      }
    })
    .catch(() => {});
}

function handleDialogConfirm(dialogKey, data) {
  const isAdd = dialogKey === 'add';
  const url = isAdd ? '/api/admin/users' : `/api/admin/users/${data.id}`;
  const method = isAdd ? 'POST' : 'PUT';
  httpRequest({ url, method, data })
    .then(() => {
      ElMessage.success('操作成功');
      crudRef.value?.refresh();
    })
    .catch(() => ElMessage.error('操作失败'));
}

function handleBtnClick() {}
</script>

<style scoped>
.es-demo-note {
  margin: 8px 0 16px;
  padding: 8px 12px;
  background: #fdf6ec;
  border: 1px solid #f5dab1;
  border-radius: 4px;
  color: #8a6d3b;
  font-size: 13px;
}
.es-demo-note code {
  background: #fff;
  padding: 1px 4px;
  border-radius: 3px;
}
</style>
