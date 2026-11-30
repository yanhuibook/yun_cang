import { request } from '../utils/request';

export function dashboard() {
  return request('GET', '/api/admin/dashboard');
}
