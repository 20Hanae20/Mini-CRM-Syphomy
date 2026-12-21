import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ROLES, STAGE_IDS } from '../../shared/theme/tokens.js';
import { evaluateStageTransitionIntent } from '../../shared/utils/pipelineRules.js';
import { LeadFormModal } from './components/LeadFormModal.jsx';
import { LeadDetailPage } from './pages/LeadDetailPage.jsx';

const mockState = vi.hoisted(() => ({
  auth: {
    user: { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: 'ROLE_ADMIN' },
    isAdmin: true,
  },
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
  leadsService: {
    getById: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
    anonymize: vi.fn(),
  },
  usersService: {
    list: vi.fn(),
  },
  pipelineService: {
    transitionStage: vi.fn(),
  },
}));

vi.mock('../auth/index.js', () => ({
  useAuth: () => mockState.auth,
}));

vi.mock('../../app/providers/ToastProvider.jsx', () => ({
  useToast: () => ({ toast: mockState.toast }),
}));

vi.mock('./services/leadsService.js', () => ({
  leadsService: mockState.leadsService,
}));

vi.mock('../users/index.js', () => ({
  usersService: mockState.usersService,
}));

vi.mock('../pipeline/index.js', () => ({
  pipelineService: mockState.pipelineService,
}));

vi.mock('../interactions/index.js', () => ({
  LeadInteractionsSection: () => <div data-testid="interactions-mock" />,
}));

vi.mock('../scoring/index.js', () => ({
  ScoreBreakdownCard: () => <div data-testid="score-mock" />,
}));

function buildDetailPayload(stageId = STAGE_IDS.NOUVEAU) {
  return {
    lead: {
      id: 'lead-1',
      firstName: 'Mehdi',
      lastName: 'Berrada',
      company: 'Atlas Digital',
      email: 'mehdi@atlas.ma',
      phone: '+212661223344',
      city: 'Casablanca',
      country: 'Maroc',
      source: 'Site web',
      estimatedAmount: 45000,
      stageId,
      assigneeId: 'usr-2',
      version: 1,
      createdAt: '2026-12-01T10:00:00Z',
      lastActivityAt: '2026-12-05T10:00:00Z',
      isAnonymized: false,
    },
    assignee: { id: 'usr-2', firstName: 'Salma', lastName: 'El Fassi' },
    interactions: [],
    followUps: [],
    tasks: [],
    stageHistory: [],
    assignmentHistory: [],
    users: [
      { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN, isActive: true },
      { id: 'usr-2', firstName: 'Salma', lastName: 'El Fassi', role: ROLES.COMMERCIAL, isActive: true },
      { id: 'usr-3', firstName: 'Youssef', lastName: 'Alami', role: ROLES.COMMERCIAL, isActive: true },
    ],
    settings: { scoreAmountThreshold: 25000 },
  };
}

describe('Module B : règles leads, export, réassignation et réouverture', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mockState.auth = {
      user: { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN },
      isAdmin: true,
    };
    mockState.usersService.list.mockResolvedValue([
      { id: 'usr-2', firstName: 'Salma', lastName: 'El Fassi', role: ROLES.COMMERCIAL, isActive: true },
      { id: 'usr-3', firstName: 'Youssef', lastName: 'Alami', role: ROLES.COMMERCIAL, isActive: true },
    ]);
    mockState.leadsService.getById.mockResolvedValue(buildDetailPayload());
    mockState.leadsService.update.mockResolvedValue({ id: 'lead-1' });
  });

  afterEach(() => {
    vi.unstubAllEnvs();
    vi.resetModules();
  });

  it('transmet excludeId sur checkDuplicate et appelle GET /export/leads en mode API réel', async () => {
    vi.resetModules();
    vi.stubEnv('VITE_API_MODE', 'api');
    const { httpClient } = await import('../../shared/api/httpClient.js');
    const { leadsService } = await vi.importActual('./services/leadsService.js');

    const getSpy = vi.spyOn(httpClient, 'get').mockResolvedValue({
      data: new Blob(['id;company\n1;Atlas']),
    });

    await leadsService.checkDuplicate({ email: 'a@b.ma', phone: '' }, 'lead-99');
    expect(getSpy).toHaveBeenCalledWith('/leads/duplicate-check', {
      params: { email: 'a@b.ma', phone: '', excludeId: 'lead-99' },
    });

    await leadsService.exportCsv({ stageId: '2' });
    expect(getSpy).toHaveBeenCalledWith('/export/leads', {
      params: { stageId: '2' },
      responseType: 'blob',
    });

    getSpy.mockRestore();
  });

  it('masque le bouton Supprimer au commercial et l’affiche à l’Admin sur LeadDetailPage', async () => {
    mockState.auth = {
      user: { id: 'usr-2', firstName: 'Salma', lastName: 'El Fassi', role: ROLES.COMMERCIAL },
      isAdmin: false,
    };
    const { unmount } = render(
      <MemoryRouter initialEntries={['/leads/lead-1']}>
        <Routes>
          <Route path="/leads/:id" element={<LeadDetailPage />} />
        </Routes>
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByRole('heading', { name: 'Atlas Digital' })).toBeInTheDocument());
    expect(screen.queryByRole('button', { name: /Supprimer/i })).not.toBeInTheDocument();
    unmount();

    mockState.auth = {
      user: { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN },
      isAdmin: true,
    };
    render(
      <MemoryRouter initialEntries={['/leads/lead-1']}>
        <Routes>
          <Route path="/leads/:id" element={<LeadDetailPage />} />
        </Routes>
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByRole('button', { name: /Supprimer/i })).toBeInTheDocument());
  });

  it('permet à l’Admin de réassigner un lead depuis sa fiche et de choisir le commercial à la création', async () => {
    const { unmount } = render(
      <MemoryRouter initialEntries={['/leads/lead-1']}>
        <Routes>
          <Route path="/leads/:id" element={<LeadDetailPage />} />
        </Routes>
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByLabelText('Réassigner à un commercial')).toBeInTheDocument());
    fireEvent.change(screen.getByLabelText('Réassigner à un commercial'), {
      target: { value: 'usr-3' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Réassigner' }));
    await waitFor(() =>
      expect(mockState.leadsService.update).toHaveBeenCalledWith('lead-1', {
        assigneeId: 'usr-3',
        version: 1,
      }),
    );
    unmount();

    const onSaved = vi.fn();
    mockState.leadsService.create.mockResolvedValue({ id: 'lead-new' });
    render(<LeadFormModal open onClose={vi.fn()} onSaved={onSaved} />);

    const assigneeSelect = await screen.findByLabelText(/Commercial assigné/i);
    await waitFor(() => expect(screen.getByRole('option', { name: 'Youssef Alami' })).toBeInTheDocument());

    fireEvent.change(screen.getByLabelText(/Prénom/i), { target: { value: 'Nadia' } });
    fireEvent.change(screen.getByLabelText(/^Nom/i), { target: { value: 'Kabbaj' } });
    fireEvent.change(screen.getByLabelText(/Email/i), { target: { value: 'nadia@kabbaj.ma' } });
    fireEvent.change(assigneeSelect, { target: { value: 'usr-3' } });

    fireEvent.click(screen.getByRole('button', { name: 'Créer le lead' }));
    await waitFor(() =>
      expect(mockState.leadsService.create).toHaveBeenCalledWith(
        expect.objectContaining({ assigneeId: 'usr-3' }),
      ),
    );
  });

  it('affiche le libellé Forcer la modification (Admin) lors d’un doublon 409 en édition', async () => {
    mockState.leadsService.update.mockRejectedValueOnce({
      status: 409,
      message: 'Doublon détecté',
      details: {
        existingLead: {
          id: 'lead-2',
          company: 'Rabat Cloud',
          firstName: 'Yassine',
          lastName: 'Bennani',
          city: 'Rabat',
          estimatedAmount: 30000,
        },
      },
    });

    render(
      <LeadFormModal
        open
        onClose={vi.fn()}
        onSaved={vi.fn()}
        initialLead={buildDetailPayload().lead}
      />,
    );

    fireEvent.click(screen.getByRole('button', { name: 'Enregistrer les modifications' }));
    await waitFor(() =>
      expect(screen.getByRole('button', { name: 'Forcer la modification (Admin)' })).toBeInTheDocument(),
    );
  });

  it('affiche le libellé Forcer la création (Admin) lors d’un doublon 409 en création', async () => {
    mockState.leadsService.create.mockRejectedValueOnce({
      status: 409,
      message: 'Doublon détecté',
      details: {
        existingLead: {
          id: 'lead-2',
          company: 'Rabat Cloud',
          firstName: 'Yassine',
          lastName: 'Bennani',
          city: 'Rabat',
          estimatedAmount: 30000,
        },
      },
    });

    render(<LeadFormModal open onClose={vi.fn()} onSaved={vi.fn()} />);

    fireEvent.change(screen.getByLabelText(/Prénom/i), { target: { value: 'Nadia' } });
    fireEvent.change(screen.getByLabelText(/^Nom/i), { target: { value: 'Kabbaj' } });
    fireEvent.change(screen.getByLabelText(/Email/i), { target: { value: 'nadia@kabbaj.ma' } });
    fireEvent.click(screen.getByRole('button', { name: 'Créer le lead' }));

    await waitFor(() =>
      expect(screen.getByRole('button', { name: 'Forcer la création (Admin)' })).toBeInTheDocument(),
    );
  });

  it('n’ouvre pas la modale de réouverture vers une étape interdite', async () => {
    expect(
      evaluateStageTransitionIntent({
        fromStageId: STAGE_IDS.GAGNE,
        toStageId: STAGE_IDS.NOUVEAU,
        userRole: ROLES.ADMIN,
      }).action,
    ).toBe('reject');
    expect(
      evaluateStageTransitionIntent({
        fromStageId: STAGE_IDS.PERDU,
        toStageId: STAGE_IDS.QUALIFICATION,
        userRole: ROLES.ADMIN,
      }).action,
    ).toBe('reject');
    expect(
      evaluateStageTransitionIntent({
        fromStageId: STAGE_IDS.GAGNE,
        toStageId: STAGE_IDS.QUALIFICATION,
        userRole: ROLES.ADMIN,
      }).action,
    ).toBe('open_modal');
    expect(
      evaluateStageTransitionIntent({
        fromStageId: STAGE_IDS.PERDU,
        toStageId: STAGE_IDS.NOUVEAU,
        userRole: ROLES.ADMIN,
      }).action,
    ).toBe('open_modal');

    mockState.leadsService.getById.mockResolvedValue(buildDetailPayload(STAGE_IDS.GAGNE));
    render(
      <MemoryRouter initialEntries={['/leads/lead-1']}>
        <Routes>
          <Route path="/leads/:id" element={<LeadDetailPage />} />
        </Routes>
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByRole('heading', { name: 'Atlas Digital' })).toBeInTheDocument());
    fireEvent.click(screen.getByRole('button', { name: /01\s*Nouveau/i }));

    expect(mockState.toast.error).toHaveBeenCalledWith(
      'Un lead Gagné ne peut être rouvert que vers Qualification.',
    );
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /03\s*Qualif\./i }));
    expect(screen.getByRole('dialog')).toBeInTheDocument();
  });
});
