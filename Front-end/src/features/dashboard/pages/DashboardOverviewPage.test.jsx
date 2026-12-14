import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { formatMAD } from '../../../shared/utils/formatters.js';
import { DashboardOverviewPage } from './DashboardOverviewPage.jsx';

const mockState = vi.hoisted(() => ({
  auth: {
    user: { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: 'ROLE_ADMIN' },
    isAdmin: true,
  },
  getDashboardData: vi.fn(),
}));

vi.mock('../../auth/index.js', () => ({
  useAuth: () => mockState.auth,
}));

vi.mock('../services/dashboardService.js', () => ({
  dashboardService: {
    getDashboardData: mockState.getDashboardData,
  },
}));

vi.mock('../components/DashboardCharts.jsx', () => ({
  DashboardCharts: () => <div data-testid="charts-mock" />,
}));

vi.mock('../../../shared/three/ThreeCanvasShell.jsx', () => ({
  ThreeCanvasShell: ({ fallback }) => <div>{fallback}</div>,
}));

describe('DashboardOverviewPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('affiche ErrorState et permet de réessayer si le chargement du tableau de bord échoue', async () => {
    mockState.getDashboardData.mockRejectedValueOnce(new Error('Serveur indisponible'));

    render(
      <MemoryRouter>
        <DashboardOverviewPage />
      </MemoryRouter>,
    );

    const alert = await screen.findByRole('alert');
    expect(alert).toHaveTextContent('Serveur indisponible');

    mockState.getDashboardData.mockResolvedValueOnce({
      kpis: {
        totalLeads: 12,
        wonCount: 3,
        lostCount: 1,
        activeCount: 8,
        globalConversion: 25,
        winRate: 75,
        avgFirstContactHours: 4.5,
        wonAmount: 120000,
        pipelineAmount: 240000,
        overdueFollowUpsCount: 2,
        overdueRatio: 20,
      },
      stageSummary: [{ id: 1, label: 'Nouveau', color: '#0284C7', count: 4, amount: 80000 }],
      bySource: [],
      trend: [],
      lostReasons: [],
      leaderboard: [],
      recentLeads: [],
    });

    fireEvent.click(screen.getByRole('button', { name: /Réessayer/i }));
    await waitFor(() => expect(screen.getByText(formatMAD(120000))).toBeInTheDocument());
  });
});
