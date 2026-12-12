import { normalizeApiError } from '../../../shared/api/apiError.js';
import { httpClient, isMockMode } from '../../../shared/api/httpClient.js';
import { mockSubmitPublicLead } from '../mocks/publicFormMock.js';

const env = typeof import.meta !== 'undefined' && import.meta.env ? import.meta.env : {};

export const publicFormService = {
  async submitLead(payload) {
    try {
      if (isMockMode()) return await mockSubmitPublicLead(payload);
      const { data } = await httpClient.post('/public/leads', payload, {
        headers: {
          'X-API-Key': env.VITE_PUBLIC_API_KEY || '',
        },
      });
      return data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
