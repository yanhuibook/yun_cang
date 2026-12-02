<template>
  <PageContainer title="用户管理" description="管理系统用户与角色分配">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="load(1)">
        <el-form-item>
          <el-input v-model="filters.username" placeholder="按用户名搜索" clearable class="ctrl" />
        </el-form-item>
        <el-form-item>
          <el-input v-model="filters.roles" placeholder="按角色搜索" clearable class="ctrl" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" native-type="submit">查询</el-button>
        </el-form-item>
      </el-form>
    </template>

    <template #toolbar>
      <el-button type="primary" @click="openCreate">新建用户</el-button>
    </template>

    <el-table :data="list" border v-loading="loading">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="username" label="用户名" />
      <el-table-column prop="roles" label="角色" />
      <el-table-column prop="created_at" label="创建时间" />
      <el-table-column label="操作" width="160">
        <template #default="{ row }">
          <el-button size="small" @click="openEdit(row)">编辑</el-button>
          <el-button size="small" type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <template #footer>
      <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" />
    </template>

    <el-dialog v-model="dialogVisible" :title="editing ? '编辑用户' : '新建用户'" width="480px">
      <el-form label-width="100px">
        <el-form-item label="用户名">
          <el-input v-model="form.username" class="ctrl" />
        </el-form-item>
        <el-form-item :label="editing ? '新密码(留空不改)' : '初始密码'">
          <el-input v-model="form.password" type="password" class="ctrl" />
        </el-form-item>
        <el-form-item label="角色ID">
          <el-input v-model="form.role_ids" placeholder="多个用逗号分隔" class="ctrl" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">确定</el-button>
      </template>
    </el-dialog>
  </PageContainer>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';
import { users, createUser, updateUser, deleteUser } from '../../api/users.api';

const filters = reactive({ username: '', roles: '' });
const { list, total, page, pageSize, loading, load, setPageSize } = useTable(
  (params) => {
    const query = { ...params };
    if (filters.username) query.username = filters.username;
    if (filters.roles) query.roles = filters.roles;
    return users(query);
  },
  10
);

const dialogVisible = ref(false);
const editing = ref(false);
const editingId = ref(null);
const saving = ref(false);
const form = reactive({ username: '', password: '', role_ids: '' });

function openCreate() {
  editing.value = false;
  editingId.value = null;
  Object.assign(form, { username: '', password: '', role_ids: '' });
  dialogVisible.value = true;
}

function openEdit(row) {
  editing.value = true;
  editingId.value = row.id;
  Object.assign(form, { username: row.username, password: '', role_ids: '' });
  dialogVisible.value = true;
}

async function save() {
  saving.value = true;
  try {
    const roleIds = form.role_ids
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean)
      .map(Number);
    const payload = { username: form.username };
    if (form.password) payload.password = form.password;
    if (roleIds.length) payload.role_ids = roleIds;
    if (editing.value) {
      await updateUser(editingId.value, payload);
    } else {
      await createUser(payload);
    }
    ElMessage.success('已保存');
    dialogVisible.value = false;
    load(page.value);
  } catch (e) {
    ElMessage.error(e.message || '操作失败');
  } finally {
    saving.value = false;
  }
}

function remove(row) {
  ElMessageBox.confirm('确定删除该用户吗？', '提示', { type: 'warning' })
    .then(async () => {
      try {
        await deleteUser(row.id);
        ElMessage.success('删除成功');
        load(page.value);
      } catch (e) {
        ElMessage.error(e.message || '删除失败');
      }
    })
    .catch(() => {});
}
</script>
