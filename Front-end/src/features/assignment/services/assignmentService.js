import { API_MODE, getStoredUser, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import {
  mockAssignLead,
  mockBulkAssign,
  mockGetAssignmentOverview,
  mockUpdateAssignmentMode,
} from '../mocks/assignmentMock.js';

export const assignmentService = {
  async getOverview() {
    try {
      return API_MODE === 'mock'
        ? await mockGetAssignmentOverview()
        : (await httpClient.get('/settings/assignment')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async updateMode(mode) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockUpdateAssignmentMode(mode, actor)
        : (await httpClient.put('/settings/assignment', { mode })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async assignSingle(leadId, assigneeId) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockAssignLead(leadId, assigneeId, actor)
        : (await httpClient.put(`/leads/${leadId}/assignee`, { assigneeId })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async bulkAssign({ leadIds, assigneeId = null, mode = null }) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockBulkAssign(leadIds, assigneeId, mode, actor)
        : (await httpClient.post('/leads/bulk-assign', { leadIds, assigneeId, mode })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
