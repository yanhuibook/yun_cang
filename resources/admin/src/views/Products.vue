<template>
  <div>
    <h2>商品管理</h2>
    <el-form inline>
      <el-form-item><el-input v-model="filters.keyword" placeholder="按名称搜索" clearable /></el-form-item>
      <el-form-item>
        <el-select v-model="filters.category_id" placeholder="全部分类" clearable style="width: 150px">
          <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-select v-model="filters.status" placeholder="全部状态" clearable style="width: 150px">
          <el-option label="草稿" value="draft" />
          <el-option label="在售" value="on_sale" />
          <el-option label="下架" value="off_sale" />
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
          <el-tag v-else>{{ statusLabel(row.status) }}</el-tag>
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

    <el-pagination
      style="margin-top:16px"
      layout="prev, pager, next, total"
      :total="total"
      :page-size="10"
      :current-page="page"
      @current-change="load"
    />

    <el-dialog v-model="dialogVisible" :title="editing ? '编辑商品' : '新建商品'" width="560px">
      <el-form label-width="100px">
        <el-form-item label="名称" required><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="SKU"><el-input v-model="form.sku" :disabled="editing" /></el-form-item>
        <el-form-item label="分类" required>
          <el-select v-model="form.category_id" style="width: 150px">
            <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="价格"><el-input-number v-model="form.price" :min="0" :precision="2" /></el-form-item>
        <el-form-item label="库存"><el-input-number v-model="form.stock_quantity" :min="0" /></el-form-item>
        <el-form-item label="预警阈值"><el-input-number v-model="form.warning_threshold" :min="0" /></el-form-item>
        <el-form-item label="状态">
          <el-select v-model="form.status" style="width: 150px">
            <el-option label="草稿" value="draft" />
            <el-option label="在售" value="on_sale" />
            <el-option label="下架" value="off_sale" />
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
import { onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { api } from '../api';

const list = ref([]);
const total = ref(0);
const page = ref(1);
const categories = ref([]);
const filters = reactive({ keyword: '', category_id: null, status: '' });
const dialogVisible = ref(false);
const editing = ref(false);
const editingId = ref(null);
const form = reactive({ name: '', sku: '', category_id: null, price: 0, stock_quantity: 0, warning_threshold: 10, status: 'draft', description: '' });
const stockVisible = ref(false);
const stockProductId = ref(null);
const stockForm = reactive({ change_quantity: 0, reason: '' });

function statusLabel(s) {
  return { draft: '草稿', on_sale: '在售', off_sale: '下架' }[s] || s;
}

async function load(p = 1) {
  page.value = p;
  const params = { page: p };
  if (filters.keyword) params.keyword = filters.keyword;
  if (filters.category_id) params.category_id = filters.category_id;
  if (filters.status) params.status = filters.status;
  const res = await api.products(params);
  list.value = res.data.list;
  total.value = res.data.total;
}

async function loadCategories() {
  const res = await api.categories();
  categories.value = res.data;
}

function openCreate() {
  editing.value = false;
  editingId.value = null;
  Object.assign(form, { name: '', sku: '', category_id: categories.value[0]?.id || null, price: 0, stock_quantity: 0, warning_threshold: 10, status: 'draft', description: '' });
  dialogVisible.value = true;
}

function openEdit(row) {
  editing.value = true;
  editingId.value = row.id;
  Object.assign(form, row);
  dialogVisible.value = true;
}

async function save() {
  try {
    if (editing.value) {
      await api.updateProduct(editingId.value, form);
    } else {
      await api.createProduct(form);
    }
    ElMessage.success('已保存');
    dialogVisible.value = false;
    load(page.value);
  } catch (e) {
    ElMessage.error(e.message);
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除该商品？', '提示', { type: 'warning' });
    await api.deleteProduct(row.id);
    ElMessage.success('已删除');
    load(page.value);
  } catch (e) {
    if (e !== 'cancel') ElMessage.error(e.message || '操作失败');
  }
}

function openStock(row) {
  stockProductId.value = row.id;
  stockForm.change_quantity = 0;
  stockForm.reason = '';
  stockVisible.value = true;
}

async function submitStock() {
  try {
    await api.adjustStock(stockProductId.value, stockForm);
    ElMessage.success('库存已调整');
    stockVisible.value = false;
    load(page.value);
  } catch (e) {
    ElMessage.error(e.message);
  }
}

onMounted(async () => {
  await loadCategories();
  await load(1);
});
</script>
