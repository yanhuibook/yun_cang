<template>
  <div>
    <h2>库存预警</h2>
    <el-table :data="list" border>
      <el-table-column prop="name" label="商品名称" />
      <el-table-column prop="category_name" label="分类" />
      <el-table-column prop="stock_quantity" label="当前库存" />
      <el-table-column prop="warning_threshold" label="预警阈值" />
    </el-table>
    <el-pagination
      style="margin-top:16px"
      layout="prev, pager, next, total"
      :total="total"
      :page-size="10"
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
  const res = await api.warnings({ page: p });
  list.value = res.data.list;
  total.value = res.data.total;
}

onMounted(() => load(1));
</script>
