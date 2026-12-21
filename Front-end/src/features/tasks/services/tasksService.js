import { API_MODE, getStoredUser, httpClient, toApiId } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import {
  mockCompleteFollowUp,
  mockCreateTask,
  mockDeleteTask,
  mockListFollowUpsAndTasks,
  mockRescheduleFollowUp,
  mockToggleTask,
  mockUpdateTask,
} from '../mocks/tasksMock.js';

export const tasksService = {
  async listAll() {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockListFollowUpsAndTasks(actor)
        : (await httpClient.get('/follow-ups')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async completeFollowUp(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockCompleteFollowUp(id, actor)
        : (await httpClient.patch(`/interactions/${toApiId(id)}/follow-up`, { status: 'DONE' })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async rescheduleFollowUp(id, dueAt) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockRescheduleFollowUp(id, dueAt, actor)
        : (await httpClient.patch(`/interactions/${toApiId(id)}/follow-up`, { dueAt })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async createTask(payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockCreateTask(payload, actor)
        : (await httpClient.post('/tasks', payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async toggleTask(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockToggleTask(id, actor)
        : (await httpClient.patch(`/tasks/${toApiId(id)}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async updateTask(id, payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockUpdateTask(id, payload, actor)
        : (await httpClient.patch(`/tasks/${toApiId(id)}`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async deleteTask(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockDeleteTask(id, actor)
        : (await httpClient.delete(`/tasks/${toApiId(id)}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
