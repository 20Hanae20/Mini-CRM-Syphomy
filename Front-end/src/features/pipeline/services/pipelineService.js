import { API_MODE, getStoredUser, httpClient, toApiId } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { mockGetPipelineBoard, mockTransitionStage } from '../mocks/pipelineMock.js';

export const pipelineService = {
  async getStages() {
    try {
      return API_MODE === 'mock'
        ? PIPELINE_STAGES
        : (await httpClient.get('/pipeline/stages')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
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
        : (await httpClient.patch(`/leads/${toApiId(leadId)}/stage`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
