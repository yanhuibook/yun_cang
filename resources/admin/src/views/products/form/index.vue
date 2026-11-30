<template>
  <el-dialog
    :model-value="visible"
    :title="editing ? '编辑商品' : '新建商品'"
    width="560px"
    @update:model-value="onVisibleChange"
  >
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
          <el-option v-for="s in statusOptions" :key="s.value" :label="s.label" :value="s.value" />
        </el-select>
      </el-form-item>
      <el-form-item label="描述"><el-input v-model="form.description" type="textarea" /></el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('update:visible', false)">取消</el-button>
      <el-button type="primary" @click="emit('save')">保存</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { PRODUCT_STATUS } from '../../../constants/enums';

/**
 * 商品新建/编辑弹窗（受控组件）。
 *
 * 契约：
 *   props
 *     visible       Boolean  弹窗是否显示（配合 v-model 使用）
 *     editing       Boolean  编辑态（影响标题与 SKU 是否只读）
 *     form          Object   表单对象，由 useProducts() 持有；组件直接 v-model 到它的字段
 *     categories    Array    分类选项
 *     statusOptions Array    状态选项，默认取 constants/enums 的 PRODUCT_STATUS
 *   emits
 *     update:visible (Boolean)  取消 / 关闭时触发
 *     save           ()         点「保存」时触发，由页面调用 useProducts().save()
 *
 * 设计说明：form 由 hook 持有，组件不复制副本——这样 save() 读到的就是用户刚输入的同一份数据，
 * 避免"弹窗内改一份、提交另一份"的双状态问题。
 */
defineProps({
  visible: { type: Boolean, default: false },
  editing: { type: Boolean, default: false },
  form: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  statusOptions: { type: Array, default: () => PRODUCT_STATUS }
});

const emit = defineEmits(['update:visible', 'save']);

function onVisibleChange(value) {
  emit('update:visible', value);
}
</script>
