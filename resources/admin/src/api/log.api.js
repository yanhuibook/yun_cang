import { request } from '../utils/request';

export function logs(params) {
  return request('GET', '/api/admin/logs?' + new URLSearchParams(params).toString());
}
