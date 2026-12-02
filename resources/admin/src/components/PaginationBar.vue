<template>
  <el-pagination
    layout="total, sizes, prev, pager, next"
    :total="total"
    :page-size="pageSize"
    :page-sizes="sizes"
    :current-page="page"
    @current-change="onPageChange"
    @size-change="onSizeChange"
  />
</template>

<script setup>
defineProps({
  total: { type: Number, default: 0 },
  page: { type: Number, default: 1 },
  pageSize: { type: Number, default: 10 },
  sizes: { type: Array, default: () => [10, 20, 50] }
});
const emit = defineEmits(['change', 'size-change']);
function onPageChange(p) {
  emit('change', p);
}
function onSizeChange(size) {
  emit('size-change', size);
}
</script>
