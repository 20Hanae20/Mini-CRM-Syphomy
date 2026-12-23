import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { MlModelPage } from './MlModelPage.jsx';

const mocks = vi.hoisted(() => ({
  toast: { success: vi.fn(), error: vi.fn(), info: vi.fn() },
  v2Service: {
    getModels: vi.fn(),
    getMetrics: vi.fn(),
    retrain: vi.fn(),
    activateModel: vi.fn(),
  },
}));

vi.mock('../../../app/providers/ToastProvider.jsx', () => ({
  useToast: () => ({ toast: mocks.toast }),
}));

vi.mock('../services/v2Service.js', () => ({
  v2Service: mocks.v2Service,
}));

describe('MlModelPage (API réelle)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mocks.v2Service.getModels.mockResolvedValue({
      items: [
        {
          id: '1',
          version: 'ml-v1',
          status: 'ACTIVE',
          metrics: { auc: 0.82 },
          trainedAt: '2026-12-15T09:00:00Z',
          activatedAt: '2026-12-16T10:00:00Z',
          createdAt: '2026-12-15T09:00:00Z',
        },
        {
          id: '2',
          version: 'ml-v2',
          status: 'CANDIDATE',
          metrics: { auc: 0.86 },
          trainedAt: '2026-12-20T09:00:00Z',
          activatedAt: null,
          createdAt: '2026-12-20T09:00:00Z',
        },
      ],
      activeId: '1',
      mlConfigured: true,
    });
    mocks.v2Service.getMetrics.mockResolvedValue({
      modelVersion: 'ml-v1',
      metrics: { auc: 0.82, accuracy: 0.79 },
      trainedAt: '2026-12-15T09:00:00Z',
      activatedAt: '2026-12-16T10:00:00Z',
      mlConfigured: true,
    });
  });

  it('affiche le modèle actif, ses métriques et le registre depuis l’API', async () => {
    render(<MlModelPage />);

    expect(await screen.findByText('Registre des modèles')).toBeInTheDocument();
    expect(screen.getAllByText('ml-v1').length).toBeGreaterThan(0);
    expect(screen.getByText('AUC')).toBeInTheDocument();
    expect(screen.getByText('82.0 %')).toBeInTheDocument();
    expect(screen.getByText('Exactitude')).toBeInTheDocument();
    expect(mocks.v2Service.getModels).toHaveBeenCalledTimes(1);
    expect(mocks.v2Service.getMetrics).toHaveBeenCalledTimes(1);
  });

  it('affiche un avertissement quand le service ML n’est pas configuré', async () => {
    mocks.v2Service.getMetrics.mockResolvedValue({
      modelVersion: null,
      metrics: null,
      trainedAt: null,
      activatedAt: null,
      mlConfigured: false,
    });

    render(<MlModelPage />);

    expect(
      await screen.findByText(/Service ML non configuré/),
    ).toBeInTheDocument();
  });

  it('réentraîne puis recharge le registre', async () => {
    mocks.v2Service.retrain.mockResolvedValue({ id: '3', version: 'ml-v3' });

    render(<MlModelPage />);
    await screen.findByText('Registre des modèles');

    fireEvent.click(screen.getByRole('button', { name: /Réentraîner/ }));

    await waitFor(() => expect(mocks.v2Service.retrain).toHaveBeenCalledTimes(1));
    await waitFor(() => expect(mocks.v2Service.getModels).toHaveBeenCalledTimes(2));
    expect(mocks.toast.success).toHaveBeenCalled();
  });

  it('active un modèle candidat', async () => {
    mocks.v2Service.activateModel.mockResolvedValue({ active: { id: '2' } });

    render(<MlModelPage />);
    await screen.findByText('Registre des modèles');

    fireEvent.click(screen.getByRole('button', { name: 'Activer' }));

    await waitFor(() => expect(mocks.v2Service.activateModel).toHaveBeenCalledWith('2'));
    expect(mocks.toast.success).toHaveBeenCalled();
  });
});
