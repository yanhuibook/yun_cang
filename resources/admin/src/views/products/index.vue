<template>
  <PageContainer title="商品管理" description="维护商品信息与库存状态">
    <template #search>
      <el-form inline>
        <el-form-item><el-input v-model="filters.keyword" placeholder="按名称搜索" clearable /></el-form-item>
        <el-form-item>
          <el-select v-model="filters.category_id" placeholder="全部分类" clearable class="ctrl">
            <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-select v-model="filters.status" placeholder="全部状态" clearable class="ctrl">
            <el-option v-for="s in PRODUCT_STATUS" :key="s.value" :label="s.label" :value="s.value" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="load(1)">查询</el-button>
        </el-form-item>
      </el-form>
    </template>

    <template #toolbar>
      <el-button @click="openCreate">新建商品</el-button>
    </template>

    <el-table :data="list" border>
      <el-table-column prop="name" label="商品名称" />
      <el-table-column prop="category_name" label="分类" />
      <el-table-column prop="price" label="价格" />
      <el-table-column label="库存">
        <template #default="{ row }">{{ row.stock_quantity }}</template>
      </el-table-column>
      <el-table-column label="状态">
        <template #default="{ row }">
          <el-tag v-if="row.stock_quantity === 0" type="danger">缺货</el-tag>
          <el-tag v-else :type="productStatusType(row.status)">{{ productStatusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="260">
        <template #default="{ row }">
          <el-button size="small" @click="openEdit(row)">编辑</el-button>
          <el-button size="small" type="warning" @click="openStock(row)">库存</el-button>
          <el-button size="small" type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <template #footer>
      <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" />
    </template>

    <ProductForm
      v-model="dialogVisible"
      :editing="editing"
      :form="form"
      :categories="categories"
      @save="save"
    />

    <el-dialog v-model="stockVisible" title="库存调整" width="480px">
      <el-form label-width="100px">
        <el-form-item label="调整数量"><el-input-number v-model="stockForm.change_quantity" /></el-form-item>
        <el-form-item label="原因"><el-input v-model="stockForm.reason" /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="stockVisible = false">取消</el-button>
        <el-button type="primary" @click="submitStock">提交</el-button>
      </template>
    </el-dialog>
  </PageContainer>
</template>

<script setup>
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import ProductForm from './form/index.vue';
import { PRODUCT_STATUS, productStatusLabel, productStatusType } from '../../constants/enums';
import { useProducts } from './utils/hook';

// 状态与行为全部来自 useProducts；模板只负责渲染
const {
  list,
  total,
  page,
  pageSize,
  setPageSize,
  categories,
  filters,
  dialogVisible,
  editing,
  form,
  stockVisible,
  stockForm,
  load,
  openCreate,
  openEdit,
  save,
  remove,
  openStock,
  submitStock
} = useProducts();
</script>
