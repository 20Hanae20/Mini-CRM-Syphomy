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

import { leadsService } from './leadsService.js';

describe('leadsService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('liste les leads avec filtres et pagination sur GET /leads', async () => {
    const payload = { items: [{ id: '1' }], total: 1, page: 2, limit: 15, totalPages: 1, users: [] };
    mocks.get.mockResolvedValueOnce({ data: payload });
    const params = { search: 'Atlas', stageId: '2', assigneeId: 'UNASSIGNED', page: 2, limit: 15 };

    const result = await leadsService.list(params);

    expect(mocks.get).toHaveBeenCalledWith('/leads', { params });
    expect(result).toEqual(payload);
  });

  it('charge la fiche agrégée du lead sur GET /leads/{id}', async () => {
    const aggregate = { lead: { id: '12' }, assignee: null, interactions: [], followUps: [], tasks: [] };
    mocks.get.mockResolvedValueOnce({ data: aggregate });

    const result = await leadsService.getById('12');

    expect(mocks.get).toHaveBeenCalledWith('/leads/12');
    expect(result).toEqual(aggregate);
  });

  it('crée un lead sur POST /leads avec le flag de doublon', async () => {
    const payload = { firstName: 'Nadia', lastName: 'Kabbaj', email: 'nadia@kabbaj.ma', forceDuplicate: false };
    mocks.post.mockResolvedValueOnce({ data: { id: '42' } });

    const result = await leadsService.create(payload);

    expect(mocks.post).toHaveBeenCalledWith('/leads', payload);
    expect(result).toEqual({ id: '42' });
  });

  it('met à jour un lead avec la version optimiste sur PATCH /leads/{id}', async () => {
    const payload = { company: 'Atlas SARL', version: 3, forceDuplicate: true };
    mocks.patch.mockResolvedValueOnce({ data: { id: '12', company: 'Atlas SARL' } });

    await leadsService.update('12', payload);

    expect(mocks.patch).toHaveBeenCalledWith('/leads/12', payload);
  });

  it('transmet excludeId au contrôle de doublon', async () => {
    mocks.get.mockResolvedValue({ data: { duplicate: null } });

    await leadsService.checkDuplicate({ email: 'a@b.ma', phone: '' }, 'lead-99');
    expect(mocks.get).toHaveBeenCalledWith('/leads/duplicate-check', {
      params: { email: 'a@b.ma', phone: '', excludeId: 'lead-99' },
    });

    await leadsService.checkDuplicate({ email: 'a@b.ma', phone: '' });
    expect(mocks.get).toHaveBeenLastCalledWith('/leads/duplicate-check', {
      params: { email: 'a@b.ma', phone: '' },
    });
  });

  it('récupère l’export CSV en réponse binaire sur GET /export/leads', async () => {
    const blob = new Blob(['id;company\n1;Atlas'], { type: 'text/csv' });
    mocks.get.mockResolvedValueOnce({ data: blob });
    const params = { stageId: '2', search: 'Atlas' };

    const result = await leadsService.exportCsv(params);

    expect(mocks.get).toHaveBeenCalledWith('/export/leads', {
      params,
      responseType: 'blob',
    });
    expect(result.blob).toBe(blob);
  });

  it('anonymise et supprime un lead sur les routes dédiées', async () => {
    mocks.post.mockResolvedValueOnce({ data: { id: '12', isAnonymized: true } });
    mocks.delete.mockResolvedValueOnce({ data: { deleted: true } });

    await leadsService.anonymize('12');
    expect(mocks.post).toHaveBeenCalledWith('/leads/12/anonymize');

    const result = await leadsService.remove('12');
    expect(mocks.delete).toHaveBeenCalledWith('/leads/12');
    expect(result).toEqual({ deleted: true });
  });
});
