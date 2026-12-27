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

import { v2Service } from './v2Service.js';

describe('v2Service (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('charge le score d’un lead et force un rescore', async () => {
    const payload = { leadId: '3', score: 78, source: 'ML', ml: { modelVersion: 'v2' } };
    mocks.get.mockResolvedValueOnce({ data: payload });
    mocks.post.mockResolvedValueOnce({ data: payload });

    await expect(v2Service.getLeadScore('3')).resolves.toEqual(payload);
    expect(mocks.get).toHaveBeenCalledWith('/leads/3/score');

    await expect(v2Service.rescoreLead('3')).resolves.toEqual(payload);
    expect(mocks.post).toHaveBeenCalledWith('/leads/3/rescore');
  });

  it('charge le registre des modèles et les métriques ML', async () => {
    const models = { items: [], activeId: null, mlConfigured: false };
    const metrics = { modelVersion: null, metrics: null, mlConfigured: false };
    mocks.get.mockResolvedValueOnce({ data: models }).mockResolvedValueOnce({ data: metrics });

    await expect(v2Service.getModels()).resolves.toEqual(models);
    expect(mocks.get).toHaveBeenCalledWith('/ml/models');

    await expect(v2Service.getMetrics()).resolves.toEqual(metrics);
    expect(mocks.get).toHaveBeenLastCalledWith('/ml/metrics');
  });

  it('réentraîne puis active un modèle', async () => {
    mocks.post.mockResolvedValue({ data: { id: '1' } });

    await v2Service.retrain();
    expect(mocks.post).toHaveBeenCalledWith('/ml/retrain');

    await v2Service.activateModel('1');
    expect(mocks.post).toHaveBeenLastCalledWith('/ml/models/1/activate');
  });

  it('charge l enrichissement d un lead et la carte des leads', async () => {
    const enrichment = { leadId: '3', status: 'success', data: {}, attempts: 1 };
    const map = { points: [], unmapped: [], attribution: 'OSM' };
    mocks.get.mockResolvedValueOnce({ data: enrichment }).mockResolvedValueOnce({ data: map });

    await expect(v2Service.getLeadEnrichment('3')).resolves.toEqual(enrichment);
    expect(mocks.get).toHaveBeenCalledWith('/leads/3/enrichment');

    await expect(v2Service.getLeadsMap()).resolves.toEqual(map);
    expect(mocks.get).toHaveBeenLastCalledWith('/leads/map');
  });
});
