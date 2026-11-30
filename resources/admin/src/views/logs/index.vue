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
    <PaginationBar :total="total" :page="page" :page-size="20" @change="load" />
  </div>
</template>

<script setup>
import { logs } from '../../api/log.api';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';

const { list, total, page, load } = useTable(logs, 20);
</script>
