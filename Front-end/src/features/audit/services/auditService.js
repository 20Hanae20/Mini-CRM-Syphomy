import { API_MODE, httpClient } from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import { mockListAuditLogs } from '../mocks/auditMock.js';

export const auditService = {
  async list(filters = {}) {
    try {
      return API_MODE === 'mock'
        ? await mockListAuditLogs(filters)
        : (await httpClient.get('/audit-logs', { params: filters })).data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
