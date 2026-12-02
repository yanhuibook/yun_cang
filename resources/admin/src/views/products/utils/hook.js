import { onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { products, createProduct, updateProduct, deleteProduct, adjustStock } from '../../../api/product.api';
import { categories as categoriesApi } from '../../../api/category.api';
import { PRODUCT_STATUS } from '../../../constants/enums';
import { useTable } from '../../../composables/useTable';

/** 新建/编辑表单的初始值（category_id 在 openCreate 时按分类列表覆盖） */
function defaultForm() {
  return {
    name: '',
    sku: '',
    category_id: null,
    price: 0,
    stock_quantity: 0,
    warning_threshold: 10,
    status: PRODUCT_STATUS[0].value,
    description: ''
  };
}

/**
 * 商品页的状态与行为（模板只管渲染，逻辑全在这里）。
 *
 * 与拆分前 Products.vue 内联实现逐行等价：
 *   - load() 的筛选参数拼装顺序、page 回写时机不变
 *   - openCreate/openEdit 的字段覆盖顺序不变
 *   - save/remove/submitStock 的提示文案与刷新时机不变
 *   - 挂载时先取分类、再取列表
 */
export function useProducts() {
  const categories = ref([]);
  const filters = reactive({ keyword: '', category_id: null, status: '' });

  const dialogVisible = ref(false);
  const editing = ref(false);
  const editingId = ref(null);
  const form = reactive(defaultForm());

  const stockVisible = ref(false);
  const stockProductId = ref(null);
  const stockForm = reactive({ change_quantity: 0, reason: '' });

  // 列表状态与解包统一交给 useTable（契约 §2.3）；fetcher 只负责拼筛选参数、返回原始响应。
  const { list, total, page, pageSize, load, setPageSize } = useTable(
    (params) => {
      const query = { ...params };
      if (filters.keyword) query.keyword = filters.keyword;
      if (filters.category_id) query.category_id = filters.category_id;
      if (filters.status) query.status = filters.status;
      return products(query);
    },
    10
  );

  async function loadCategories() {
    const res = await categoriesApi();
    categories.value = res.data;
  }

  function openCreate() {
    editing.value = false;
    editingId.value = null;
    Object.assign(form, defaultForm(), { category_id: categories.value[0]?.id || null });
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
        await updateProduct(editingId.value, form);
      } else {
        await createProduct(form);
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
      await deleteProduct(row.id);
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
      await adjustStock(stockProductId.value, stockForm);
      ElMessage.success('库存已调整');
      stockVisible.value = false;
      load(page.value);
    } catch (e) {
      ElMessage.error(e.message);
    }
  }

  onMounted(async () => {
    await loadCategories();
    // useTable 内部已在 onMounted 自动 load(1)，此处不再重复加载列表
  });

  return {
    list,
    total,
    page,
    pageSize,
    setPageSize,
    categories,
    filters,
    dialogVisible,
    editing,
    editingId,
    form,
    stockVisible,
    stockProductId,
    stockForm,
    load,
    loadCategories,
    openCreate,
    openEdit,
    save,
    remove,
    openStock,
    submitStock
  };
}
