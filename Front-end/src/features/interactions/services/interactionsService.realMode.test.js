import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  patch: vi.fn(),
  delete: vi.fn(),
}));

vi.mock('../../../shared/api/httpClient.js', async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, API_MODE: 'real', isMockMode: () => false, httpClient: mocks };
});

import { interactionsService } from './interactionsService.js';

describe('interactionsService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('crée une interaction sur le lead', async () => {
    const payload = {
      type: 'CALL',
      direction: 'OUTBOUND',
      summary: 'Appel de qualification',
      followUpDueAt: '2026-12-25T10:00',
      followUpNote: 'Rappeler',
    };
    mocks.post.mockResolvedValueOnce({ data: { interaction: { id: '5' }, lead: { stageId: 2 } } });

    const result = await interactionsService.create('3', payload);

    expect(mocks.post).toHaveBeenCalledWith('/leads/3/interactions', payload);
    expect(result.lead.stageId).toBe(2);
  });

  it('supprime une interaction en normalisant l’id préfixé du détail lead', async () => {
    mocks.delete.mockResolvedValueOnce({ data: { deleted: true } });

    const result = await interactionsService.remove('int-5');

    expect(mocks.delete).toHaveBeenCalledWith('/interactions/5');
    expect(result).toEqual({ deleted: true });
  });
});
