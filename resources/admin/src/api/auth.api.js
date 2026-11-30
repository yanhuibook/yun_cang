import { request } from '../utils/request';

export function login(payload) {
  return request('POST', '/api/admin/login', payload);
}

export function logout() {
  return request('POST', '/api/admin/logout');
}

export function me() {
  return request('GET', '/api/admin/me');
}
