import { API_MODE, getStoredUser, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import {
  mockCreateUser,
  mockGetCrmSettings,
  mockListUsers,
  mockReassignUserLeads,
  mockRejectPendingUser,
  mockToggleUserStatus,
  mockUpdateCrmSettings,
  mockUpdateUser,
} from '../mocks/usersMock.js';

export const usersService = {
  async list() {
    try {
      return API_MODE === 'mock'
        ? await mockListUsers()
        : (await httpClient.get('/users')).data.users;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async create(payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockCreateUser(payload, actor)
        : (await httpClient.post('/users', payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async update(id, payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockUpdateUser(id, payload, actor)
        : (await httpClient.patch(`/users/${id}`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async toggleStatus(id, isActive) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockToggleUserStatus(id, isActive, actor)
        : (await httpClient.patch(`/users/${id}/status`, { isActive })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async rejectPending(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockRejectPendingUser(id, actor)
        : (await httpClient.delete(`/users/${id}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async reassignLeads(fromUserId, toUserId) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockReassignUserLeads(fromUserId, toUserId, actor)
        : (await httpClient.post(`/users/${fromUserId}/reassign-leads`, { toUserId })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getSettings() {
    try {
      return API_MODE === 'mock'
        ? await mockGetCrmSettings()
        : (await httpClient.get('/settings/scoring')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async updateSettings(payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockUpdateCrmSettings(payload, actor)
        : (await httpClient.put('/settings/scoring', payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
