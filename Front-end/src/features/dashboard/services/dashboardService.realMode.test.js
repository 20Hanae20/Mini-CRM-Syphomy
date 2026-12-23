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

import { dashboardService } from './dashboardService.js';

describe('dashboardService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  function stubEndpoints({ byUserFails = false } = {}) {
    mocks.get.mockImplementation((url) => {
      if (url === '/dashboard/summary') {
        return Promise.resolve({
          data: { kpis: { totalLeads: 6 }, stageSummary: [{ id: 1 }], recentLeads: [{ id: '1' }] },
        });
      }
      if (url === '/dashboard/by-source') {
        return Promise.resolve({ data: [{ source: 'Site web', count: 3, amount: 45000 }] });
      }
      if (url === '/dashboard/by-user') {
        return byUserFails
          ? Promise.reject(new Error('403'))
          : Promise.resolve({ data: [{ id: '2', name: 'Amina CRM' }] });
      }
      if (url === '/dashboard/trend') {
        return Promise.resolve({ data: [{ date: '2026-12-21', label: '12-21', leads: 6, won: 2 }] });
      }
      if (url === '/dashboard/lost-reasons') {
        return Promise.resolve({ data: [{ reason: 'Budget insuffisant', count: 1 }] });
      }
      return Promise.reject(new Error(`URL inattendue : ${url}`));
    });
  }

  it('appelle les 5 endpoints avec la période et fusionne les réponses', async () => {
    stubEndpoints();

    const data = await dashboardService.getDashboardData({ period: '7d', user: { id: '1' } });

    for (const endpoint of ['summary', 'by-source', 'by-user', 'trend', 'lost-reasons']) {
      expect(mocks.get).toHaveBeenCalledWith(`/dashboard/${endpoint}`, { params: { period: '7d' } });
    }
    expect(data.period).toBe('7d');
    expect(data.kpis.totalLeads).toBe(6);
    expect(data.bySource).toEqual([{ source: 'Site web', count: 3, amount: 45000 }]);
    expect(data.leaderboard).toEqual([{ id: '2', name: 'Amina CRM' }]);
    expect(data.trend[0].won).toBe(2);
    expect(data.lostReasons[0].reason).toBe('Budget insuffisant');
  });

  it('tolère l’échec de by-user (non admin) avec un classement vide', async () => {
    stubEndpoints({ byUserFails: true });

    const data = await dashboardService.getDashboardData({ period: '30d', user: { id: '2' } });

    expect(data.leaderboard).toEqual([]);
    expect(data.kpis.totalLeads).toBe(6);
  });
});
