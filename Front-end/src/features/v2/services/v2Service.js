import { API_MODE, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import {
  mockActivateMlModel,
  mockGetLeadEnrichment,
  mockGetLeadScore,
  mockGetLeadsMap,
  mockGetMlMetrics,
  mockGetMlModels,
  mockRescoreLead,
  mockRetrainMl,
} from '../mocks/v2Mock.js';

export const v2Service = {
  async getLeadScore(leadId) {
    try {
      return API_MODE === 'mock'
        ? await mockGetLeadScore(leadId)
        : (await httpClient.get(`/leads/${leadId}/score`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async rescoreLead(leadId) {
    try {
      return API_MODE === 'mock'
        ? await mockRescoreLead(leadId)
        : (await httpClient.post(`/leads/${leadId}/rescore`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getModels() {
    try {
      return API_MODE === 'mock'
        ? await mockGetMlModels()
        : (await httpClient.get('/ml/models')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getMetrics() {
    try {
      return API_MODE === 'mock'
        ? await mockGetMlMetrics()
        : (await httpClient.get('/ml/metrics')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async retrain() {
    try {
      return API_MODE === 'mock'
        ? await mockRetrainMl()
        : (await httpClient.post('/ml/retrain')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async activateModel(id) {
    try {
      return API_MODE === 'mock'
        ? await mockActivateMlModel(id)
        : (await httpClient.post(`/ml/models/${id}/activate`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getLeadEnrichment(leadId) {
    try {
      return API_MODE === 'mock'
        ? await mockGetLeadEnrichment(leadId)
        : (await httpClient.get(`/leads/${leadId}/enrichment`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getLeadsMap() {
    try {
      return API_MODE === 'mock'
        ? await mockGetLeadsMap()
        : (await httpClient.get('/leads/map')).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
