import { API_MODE, getStoredUser, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { mockGetPipelineBoard, mockTransitionStage } from '../mocks/pipelineMock.js';

export const pipelineService = {
  async getStages() {
    if (API_MODE === 'mock') return PIPELINE_STAGES;
    return (await httpClient.get('/pipeline/stages')).data;
  },

  async getBoard() {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockGetPipelineBoard(actor)
        : (await httpClient.get('/pipeline/board')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async transitionStage(leadId, payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockTransitionStage(leadId, payload, actor)
        : (await httpClient.patch(`/leads/${leadId}/stage`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
