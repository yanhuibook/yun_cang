export const PRODUCT_STATUS = [
  { value: 'draft',    label: '草稿', type: 'info' },
  { value: 'on_sale',  label: '在售', type: 'success' },
  { value: 'off_sale', label: '下架', type: 'warning' }
];
export const productStatusLabel = (v) => PRODUCT_STATUS.find((s) => s.value === v)?.label || v;
export const productStatusType  = (v) => PRODUCT_STATUS.find((s) => s.value === v)?.type || 'info';
