import { API_MODE, getStoredUser, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import { mockCreateInteraction, mockDeleteInteraction } from '../mocks/interactionsMock.js';

export const interactionsService = {
  async create(leadId, payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockCreateInteraction(leadId, payload, actor)
        : (await httpClient.post(`/leads/${leadId}/interactions`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async remove(interactionId) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockDeleteInteraction(interactionId, actor)
        : (await httpClient.delete(`/interactions/${interactionId}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
