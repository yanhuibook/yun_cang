import { request } from '../utils/request';

export function users(params) {
  return request('GET', '/api/admin/users?' + new URLSearchParams(params).toString());
}

export function createUser(payload) {
  return request('POST', '/api/admin/users', payload);
}

export function updateUser(id, payload) {
  return request('PUT', '/api/admin/users/' + id, payload);
}

export function deleteUser(id) {
  return request('DELETE', '/api/admin/users/' + id);
}
