import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
  rawPost: vi.fn(),
}));

vi.mock('../../../shared/api/httpClient.js', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    ...actual,
    isMockMode: () => false,
    rawHttpClient: { post: mocks.rawPost },
  };
});

import { publicFormService } from './publicFormService.js';

describe('publicFormService (mode API /api/v1/public/leads)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('envoie POST /public/leads avec X-API-Key et téléphone normalisé +212', async () => {
    mocks.rawPost.mockResolvedValueOnce({
      data: { accepted: true, reference: 'DEM-123456', message: 'OK' },
    });

    const result = await publicFormService.submitLead({
      firstName: '  Sanae ',
      lastName: ' Berrada ',
      company: 'Atlas Studio',
      email: 'SANAE@ATLAS.MA',
      phone: '06 61 23 45 67',
      city: 'Casablanca',
      notes: '  Demande d’informations ',
      consentCndp: true,
      website: '',
    });

    expect(result.accepted).toBe(true);
    expect(mocks.rawPost).toHaveBeenCalledWith(
      '/public/leads',
      {
        firstName: 'Sanae',
        lastName: 'Berrada',
        company: 'Atlas Studio',
        email: 'sanae@atlas.ma',
        phone: '+212661234567',
        city: 'Casablanca',
        notes: 'Demande d’informations',
        consentCndp: true,
        website: '',
      },
      expect.objectContaining({
        headers: expect.objectContaining({
          'X-API-Key': expect.any(String),
        }),
      }),
    );
  });
});
