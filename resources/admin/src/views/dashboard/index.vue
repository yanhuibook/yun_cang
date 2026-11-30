<template>
  <div>
    <h2>仪表盘</h2>
    <el-row :gutter="20">
      <el-col :span="6"><el-card><div class="kpi">{{ stats.total_products }}</div><div>商品总数</div></el-card></el-col>
      <el-col :span="6"><el-card><div class="kpi">{{ stats.category_count }}</div><div>商品分类</div></el-card></el-col>
      <el-col :span="6"><el-card><div class="kpi">{{ stats.on_sale_products }}</div><div>在售商品</div></el-card></el-col>
      <el-col :span="6"><el-card><div class="kpi">{{ stats.low_stock_count }}</div><div>库存预警</div></el-card></el-col>
    </el-row>
  </div>
</template>

<script setup>
import { onMounted, reactive } from 'vue';
import { dashboard } from '../../api/dashboard.api';

const stats = reactive({ total_products: 0, category_count: 0, on_sale_products: 0, low_stock_count: 0 });

onMounted(async () => {
  const res = await dashboard();
  Object.assign(stats, res.data);
});
</script>

<style scoped>
.kpi { font-size: 28px; font-weight: 700; color: #2563eb; }
</style>
