import { request } from '../utils/request';

export function categories() {
  return request('GET', '/api/admin/categories');
}
