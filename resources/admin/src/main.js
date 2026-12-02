import { createApp } from 'vue';
import ElementPlus from 'element-plus';
import zhCn from 'element-plus/es/locale/lang/zh-cn';
import 'element-plus/dist/index.css';
import EsPlus from '@es-plus/vue3';
import '@es-plus/vue3/dist/style.css';
import './styles/tokens.css';
import App from './App.vue';
import router from './router';
import { request } from './utils/request';

// es-plus 的全局请求适配器：接到项目现有 request()，带上 CSRF 与统一错误语义。
// EsTable/EsForm 内部传 params = { url, method, formParams, pageIndex, pageSize, ... }
function esPlusHttpRequest(params) {
  const { url, method = 'GET', formParams = {}, pageIndex, pageSize, data, body } = params || {};
  let finalUrl = url;
  if (method.toUpperCase() === 'GET' && (pageIndex || pageSize || Object.keys(formParams).length)) {
    const q = new URLSearchParams({ ...formParams });
    if (pageIndex) q.set('page', pageIndex);
    if (pageSize) q.set('page_size', pageSize);
    finalUrl += (url.includes('?') ? '&' : '?') + q.toString();
  }
  return request(method, finalUrl, data ?? body);
}

const app = createApp(App);
app.use(ElementPlus, { locale: zhCn });
app.use(EsPlus, { httpRequest: esPlusHttpRequest });
app.use(router);
app.mount('#app');
