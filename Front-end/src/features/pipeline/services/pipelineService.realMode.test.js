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

import { pipelineService } from './pipelineService.js';

describe('pipelineService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('charge les étapes sur GET /pipeline/stages', async () => {
    const stages = [{ id: 1, key: 'NOUVEAU', label: 'Nouveau' }];
    mocks.get.mockResolvedValueOnce({ data: stages });

    await expect(pipelineService.getStages()).resolves.toEqual(stages);
    expect(mocks.get).toHaveBeenCalledWith('/pipeline/stages');
  });

  it('charge le board Kanban sur GET /pipeline/board', async () => {
    const board = { columns: [{ id: 1, items: [] }], users: [] };
    mocks.get.mockResolvedValueOnce({ data: board });

    await expect(pipelineService.getBoard()).resolves.toEqual(board);
    expect(mocks.get).toHaveBeenCalledWith('/pipeline/board');
  });

  it('déplace un lead sur PATCH /leads/{id}/stage avec version et motif', async () => {
    const payload = { toStageId: 6, version: 4, lostReason: 'Budget insuffisant' };
    mocks.patch.mockResolvedValueOnce({ data: { id: '7', stageId: 6 } });

    await pipelineService.transitionStage('7', payload);

    expect(mocks.patch).toHaveBeenCalledWith('/leads/7/stage', payload);
  });

  it('normalise les erreurs API des étapes', async () => {
    mocks.get.mockRejectedValueOnce({ response: { status: 403, data: { message: 'Accès refusé' } } });

    await expect(pipelineService.getStages()).rejects.toMatchObject({
      name: 'ApiError',
      status: 403,
      message: 'Accès refusé',
    });
  });
});
