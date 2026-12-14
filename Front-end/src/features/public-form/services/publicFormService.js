import { normalizeApiError } from '../../../shared/api/apiError.js';
import { isMockMode, rawHttpClient } from '../../../shared/api/httpClient.js';
import { normalizePhoneMA } from '../../../shared/utils/validators.js';
import { mockSubmitPublicLead } from '../mocks/publicFormMock.js';

const env = typeof import.meta !== 'undefined' && import.meta.env ? import.meta.env : {};

function buildPublicPayload(payload) {
  const rawPhone = String(payload?.phone || '').trim();
  return {
    firstName: String(payload?.firstName || '').trim(),
    lastName: String(payload?.lastName || '').trim(),
    company: String(payload?.company || '').trim(),
    email: String(payload?.email || '').trim().toLowerCase(),
    phone: rawPhone ? normalizePhoneMA(rawPhone) : '',
    city: String(payload?.city || '').trim(),
    notes: String(payload?.notes || '').trim(),
    consentCndp: Boolean(payload?.consentCndp),
    website: String(payload?.website || ''),
  };
}

export const publicFormService = {
  async submitLead(payload) {
    const cleanPayload = buildPublicPayload(payload);
    try {
      if (isMockMode()) return await mockSubmitPublicLead(cleanPayload);
      const { data } = await rawHttpClient.post('/public/leads', cleanPayload, {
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
