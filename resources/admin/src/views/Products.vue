<template>
  <div>
    <h2>商品管理</h2>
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
      <el-button type="primary" @click="load(1)">查询</el-button>
      <el-button @click="openCreate">新建商品</el-button>
    </el-form>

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

    <PaginationBar :total="total" :page="page" :page-size="10" @change="load" />

    <el-dialog v-model="dialogVisible" :title="editing ? '编辑商品' : '新建商品'" width="560px">
      <el-form label-width="100px">
        <el-form-item label="名称" required><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="SKU"><el-input v-model="form.sku" :disabled="editing" /></el-form-item>
        <el-form-item label="分类" required>
          <el-select v-model="form.category_id" class="ctrl">
            <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="价格"><el-input-number v-model="form.price" :min="0" :precision="2" /></el-form-item>
        <el-form-item label="库存"><el-input-number v-model="form.stock_quantity" :min="0" /></el-form-item>
        <el-form-item label="预警阈值"><el-input-number v-model="form.warning_threshold" :min="0" /></el-form-item>
        <el-form-item label="状态">
          <el-select v-model="form.status" class="ctrl">
            <el-option v-for="s in PRODUCT_STATUS" :key="s.value" :label="s.label" :value="s.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="描述"><el-input v-model="form.description" type="textarea" /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="save">保存</el-button>
      </template>
    </el-dialog>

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
  </div>
</template>

<script setup>
import PaginationBar from '../components/PaginationBar.vue';
import { PRODUCT_STATUS, productStatusLabel, productStatusType } from '../constants/enums';
import { useProducts } from './products/utils/hook';

// 状态与行为全部来自 useProducts；模板只负责渲染
const {
  list,
  total,
  page,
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
