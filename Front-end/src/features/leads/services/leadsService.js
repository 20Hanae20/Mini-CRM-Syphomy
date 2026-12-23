import { API_MODE, getStoredUser, httpClient, toApiId } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import {
  mockAnonymizeLead,
  mockCreateLead,
  mockDeleteLead,
  mockDuplicateCheck,
  mockExportLeads,
  mockGetLeadDetail,
  mockListLeads,
  mockUpdateLead,
} from '../mocks/leadsMock.js';

export const leadsService = {
  async list(params = {}) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockListLeads(params, actor)
        : (await httpClient.get('/leads', { params })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async exportCsv(params = {}) {
    try {
      const actor = getStoredUser();
      if (API_MODE === 'mock') {
        const items = await mockExportLeads(params, actor);
        return { items };
      }
      const response = await httpClient.get('/export/leads', {
        params,
        responseType: 'blob',
      });
      return { blob: response.data };
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async checkDuplicate({ email, phone }, excludeId = null) {
    try {
      const params = { email, phone };
      if (excludeId) params.excludeId = excludeId;
      return API_MODE === 'mock'
        ? await mockDuplicateCheck({ email, phone }, excludeId)
        : (await httpClient.get('/leads/duplicate-check', { params })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async getById(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockGetLeadDetail(id, actor)
        : (await httpClient.get(`/leads/${toApiId(id)}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async create(payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockCreateLead(payload, actor)
        : (await httpClient.post('/leads', payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async update(id, payload) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockUpdateLead(id, payload, actor)
        : (await httpClient.patch(`/leads/${toApiId(id)}`, payload)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async anonymize(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockAnonymizeLead(id, actor)
        : (await httpClient.post(`/leads/${toApiId(id)}/anonymize`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async remove(id) {
    try {
      const actor = getStoredUser();
      return API_MODE === 'mock'
        ? await mockDeleteLead(id, actor)
        : (await httpClient.delete(`/leads/${toApiId(id)}`)).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
