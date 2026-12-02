<template>
  <PageContainer title="库存预警" description="当前库存低于阈值的商品">
    <el-table :data="list" border>
      <el-table-column prop="name" label="商品名称" />
      <el-table-column prop="category_name" label="分类" />
      <el-table-column prop="stock_quantity" label="当前库存" />
      <el-table-column prop="warning_threshold" label="预警阈值" />
    </el-table>
    <template #footer>
      <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" />
    </template>
  </PageContainer>
</template>

<script setup>
import { warnings } from '../../api/product.api';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';

const { list, total, page, pageSize, load, setPageSize } = useTable(warnings, 10);
</script>
