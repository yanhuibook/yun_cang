import { request } from '../utils/request';

export function settings() {
  return request('GET', '/api/admin/settings');
}

export function saveSettings(payload) {
  return request('POST', '/api/admin/settings', payload);
}

export function restoreDefaults() {
  return request('POST', '/api/admin/settings/restore-defaults');
}
