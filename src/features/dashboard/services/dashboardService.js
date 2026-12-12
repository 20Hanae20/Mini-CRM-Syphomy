import { normalizeApiError } from '../../../shared/api/apiError.js';
import { httpClient, isMockMode } from '../../../shared/api/httpClient.js';
import { mockGetDashboardSummary } from '../mocks/dashboardMock.js';

export const dashboardService = {
  async getDashboardData({ period = '30d', user }) {
    try {
      if (isMockMode()) {
        return await mockGetDashboardSummary({ period, user });
      }

      const [summaryRes, bySourceRes, byUserRes, trendRes, lostRes] = await Promise.all([
        httpClient.get('/dashboard/summary', { params: { period } }),
        httpClient.get('/dashboard/by-source', { params: { period } }),
        httpClient.get('/dashboard/by-user', { params: { period } }).catch(() => ({ data: [] })),
        httpClient.get('/dashboard/trend', { params: { period } }),
        httpClient.get('/dashboard/lost-reasons', { params: { period } }),
      ]);

      return {
        period,
        ...summaryRes.data,
        bySource: bySourceRes.data,
        leaderboard: byUserRes.data,
        trend: trendRes.data,
        lostReasons: lostRes.data,
      };
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
