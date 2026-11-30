import { request } from '../utils/request';

export function products(params) {
  return request('GET', '/api/admin/products?' + new URLSearchParams(params).toString());
}

export function product(id) {
  return request('GET', '/api/admin/products/' + id);
}

export function createProduct(payload) {
  return request('POST', '/api/admin/products', payload);
}

export function updateProduct(id, payload) {
  return request('PUT', '/api/admin/products/' + id, payload);
}

export function deleteProduct(id) {
  return request('DELETE', '/api/admin/products/' + id);
}

export function adjustStock(id, payload) {
  return request('POST', '/api/admin/products/' + id + '/stock', payload);
}

export function movements(id) {
  return request('GET', '/api/admin/products/' + id + '/movements');
}

export function warnings(params) {
  return request('GET', '/api/admin/warnings?' + new URLSearchParams(params).toString());
}
