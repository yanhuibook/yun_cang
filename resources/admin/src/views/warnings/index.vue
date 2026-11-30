<template>
  <div>
    <h2>库存预警</h2>
    <el-table :data="list" border>
      <el-table-column prop="name" label="商品名称" />
      <el-table-column prop="category_name" label="分类" />
      <el-table-column prop="stock_quantity" label="当前库存" />
      <el-table-column prop="warning_threshold" label="预警阈值" />
    </el-table>
    <PaginationBar :total="total" :page="page" :page-size="10" @change="load" />
  </div>
</template>

<script setup>
import { warnings } from '../../api/product.api';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';

const { list, total, page, load } = useTable(warnings, 10);
</script>
