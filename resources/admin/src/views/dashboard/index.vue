<template>
  <PageContainer title="仪表盘" description="云仓运营概览">
    <el-row :gutter="16">
      <el-col :span="6">
        <el-card class="kpi-card" shadow="never">
          <div class="kpi-card__label">商品总数</div>
          <div class="kpi-card__value">{{ stats.total_products }}</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card class="kpi-card" shadow="never">
          <div class="kpi-card__label">商品分类</div>
          <div class="kpi-card__value">{{ stats.category_count }}</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card class="kpi-card kpi-card--sale" shadow="never">
          <div class="kpi-card__label">在售商品</div>
          <div class="kpi-card__value">{{ stats.on_sale_products }}</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card class="kpi-card kpi-card--warn" shadow="never">
          <div class="kpi-card__label">库存预警</div>
          <div class="kpi-card__value">{{ stats.low_stock_count }}</div>
        </el-card>
      </el-col>
    </el-row>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive } from 'vue';
import PageContainer from '../../components/PageContainer.vue';
import { dashboard } from '../../api/dashboard.api';

const stats = reactive({ total_products: 0, category_count: 0, on_sale_products: 0, low_stock_count: 0 });

onMounted(async () => {
  const res = await dashboard();
  Object.assign(stats, res.data);
});
</script>

<style scoped>
.kpi-card { border-color: var(--border-color); }
.kpi-card__label { font-size: 13px; color: var(--el-text-color-secondary); }
.kpi-card__value { margin-top: 8px; font-size: 30px; font-weight: 700; line-height: 1.1; color: var(--brand-color); }
.kpi-card--sale .kpi-card__value { color: #059669; }
.kpi-card--warn .kpi-card__value { color: #dc2626; }
</style>
