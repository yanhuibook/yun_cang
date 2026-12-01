<template>
  <div>
    <h2>用户管理</h2>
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
  // 项目后端返回 { code, data: { list, total } }；字段映射由 schema.js 的 configTableOut 声明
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


