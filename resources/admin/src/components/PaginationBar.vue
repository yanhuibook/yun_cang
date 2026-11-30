<template>
  <el-pagination
    class="stack-gap"
    layout="prev, pager, next, total"
    :total="total"
    :page-size="pageSize"
    :current-page="page"
    @current-change="onChange"
  />
</template>

<script setup>
defineProps({
  total: { type: Number, default: 0 },
  page: { type: Number, default: 1 },
  pageSize: { type: Number, default: 10 }
});
const emit = defineEmits(['change']);
function onChange(p) {
  emit('change', p);
}
</script>
