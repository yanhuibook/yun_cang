// 由 es-plus MCP generate_scene 生成，人工适配为纯 JS 项目口径。
// 注意：roles 是关联表数据，不是 yc_admins 直列；password 只在新增弹窗出现，不映射表格列。
export const pageSchema = {
  formItems: [
    {
      prop: 'username',
      label: '用户名',
      formtype: 'Input',
      span: 6,
      attrs: { clearable: true, placeholder: '按用户名搜索' }
    },
    {
      prop: 'roles',
      label: '角色',
      formtype: 'Input',
      span: 6,
      attrs: { clearable: true, placeholder: '按角色搜索' }
    }
  ],
  columns: [
    { prop: 'username', label: '用户名' },
    { prop: 'roles', label: '角色' },
    { prop: 'id', label: 'ID', width: 80 },
    { prop: 'created_at', label: '创建时间' }
  ],
  tableOptions: {
    border: true,
    stripe: true,
    highlightCurrentRow: true,
    headerCellStyle: { background: '#f5f7fa' },
    apiParams: { url: '/api/admin/users' },
    configTableOut: { total: 'total', tableData: 'data', pageSize: 'pageSize', current: 'pageIndex' },
    rowkey: 'id'
  },
  dialogs: {
    add: {
      title: '新增用户',
      formItems: [
        { prop: 'username', label: '用户名', formtype: 'Input', span: 24, attrs: { clearable: true } },
        { prop: 'password', label: '初始密码', formtype: 'Input', span: 24, attrs: { type: 'password', clearable: true } }
      ]
    },
    edit: {
      title: '编辑用户',
      formItems: [
        { prop: 'username', label: '用户名', formtype: 'Input', span: 24, attrs: { clearable: true } }
      ]
    }
  },
  actions: ['add', 'edit', 'delete'],
  pagination: { pageSize: 10 }
};
