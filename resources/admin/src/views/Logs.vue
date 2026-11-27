<template>
  <div>
    <h2>操作日志</h2>
    <el-table :data="list" border>
      <el-table-column prop="created_at" label="时间" width="180" />
      <el-table-column prop="admin_username" label="管理员" width="120" />
      <el-table-column prop="action" label="动作" width="180" />
      <el-table-column prop="target_type" label="对象" width="120" />
      <el-table-column prop="target_id" label="对象ID" width="100" />
      <el-table-column prop="detail" label="摘要" />
      <el-table-column prop="ip" label="IP" width="140" />
    </el-table>
    <el-pagination
      style="margin-top:16px"
      layout="prev, pager, next, total"
      :total="total"
      :page-size="20"
      :current-page="page"
      @current-change="load"
    />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../api';

const list = ref([]);
const total = ref(0);
const page = ref(1);

async function load(p = 1) {
  page.value = p;
  const res = await api.logs({ page: p });
  list.value = res.data.list;
  total.value = res.data.total;
}

onMounted(() => load(1));
</script>
