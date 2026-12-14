import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getMockDb, resetMockDb } from '../../shared/mocks/crmStore.js';
import { ROLES } from '../../shared/theme/tokens.js';
import {
  mockDeleteTask,
  mockRescheduleFollowUp,
  mockUpdateTask,
} from './mocks/tasksMock.js';
import { TasksFollowUpsPage } from './pages/TasksFollowUpsPage.jsx';

const mockState = vi.hoisted(() => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
  tasksService: {
    listAll: vi.fn(),
    completeFollowUp: vi.fn(),
    rescheduleFollowUp: vi.fn(),
    createTask: vi.fn(),
    toggleTask: vi.fn(),
    updateTask: vi.fn(),
    deleteTask: vi.fn(),
  },
}));

vi.mock('../../app/providers/ToastProvider.jsx', () => ({
  useToast: () => ({ toast: mockState.toast }),
}));

vi.mock('./services/tasksService.js', () => ({
  tasksService: mockState.tasksService,
}));

const adminActor = { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: ROLES.ADMIN };

function buildTasksPayload() {
  return {
    followUps: [
      {
        id: 'fu-1',
        leadId: 'lead-1',
        leadCompany: 'Atlas Digital',
        note: 'Relancer pour validation devis',
        dueAt: '2026-12-12T11:00:00.000Z',
        ownerName: 'Salma El Fassi',
        status: 'PENDING',
        bucket: 'TODAY',
      },
    ],
    tasks: [
      {
        id: 'task-1',
        leadId: 'lead-1',
        leadCompany: 'Atlas Digital',
        title: 'Préparer contrat annuel',
        dueAt: '2026-12-12T15:00:00.000Z',
        status: 'TODO',
        bucket: 'TODAY',
      },
    ],
    leads: [{ id: 'lead-1', company: 'Atlas Digital' }],
  };
}

describe('Module C : tâches, relances et protection double chargement / double clic', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    resetMockDb();
    mockState.tasksService.listAll.mockResolvedValue(buildTasksPayload());
    mockState.tasksService.rescheduleFollowUp.mockResolvedValue({ ok: true });
    mockState.tasksService.updateTask.mockResolvedValue({ ok: true });
    mockState.tasksService.deleteTask.mockResolvedValue({ deleted: true });
  });

  it('tasksMock gère la modification/suppression de tâche et la reprogrammation de relance', async () => {
    const db = getMockDb();
    const firstFollowUp = db.followUps[0];
    const firstTask = db.tasks[0];

    const rescheduled = await mockRescheduleFollowUp(
      firstFollowUp.id,
      '2026-12-20T14:30:00.000Z',
      adminActor,
    );
    expect(rescheduled.dueAt).toBe('2026-12-20T14:30:00.000Z');

    const updatedTask = await mockUpdateTask(
      firstTask.id,
      { title: 'Relire le devis final' },
      adminActor,
    );
    expect(updatedTask.title).toBe('Relire le devis final');

    const deleted = await mockDeleteTask(firstTask.id, adminActor);
    expect(deleted.deleted).toBe(true);
    expect(getMockDb().tasks.find((t) => t.id === firstTask.id)).toBeUndefined();
  });

  it('charge la page une seule fois et désactive les actions pendant le traitement', async () => {
    let resolveComplete;
    mockState.tasksService.completeFollowUp.mockImplementation(
      () => new Promise((resolve) => { resolveComplete = resolve; }),
    );

    render(
      <MemoryRouter>
        <TasksFollowUpsPage />
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByText('Relancer pour validation devis')).toBeInTheDocument());
    expect(mockState.tasksService.listAll).toHaveBeenCalledTimes(1);

    const completeBtn = screen.getByRole('button', { name: /Marquer terminée/i });
    fireEvent.click(completeBtn);
    expect(completeBtn).toBeDisabled();
    fireEvent.click(completeBtn);
    expect(mockState.tasksService.completeFollowUp).toHaveBeenCalledTimes(1);

    resolveComplete({ ok: true });
    await waitFor(() => expect(mockState.tasksService.listAll).toHaveBeenCalledTimes(2));
  });

  it('permet de reprogrammer une relance, modifier une tâche et supprimer une tâche', async () => {
    render(
      <MemoryRouter>
        <TasksFollowUpsPage />
      </MemoryRouter>,
    );

    await waitFor(() => expect(screen.getByText('Préparer contrat annuel')).toBeInTheDocument());

    // Reprogrammer relance
    fireEvent.click(screen.getByRole('button', { name: /Reprogrammer/i }));
    fireEvent.change(screen.getByLabelText(/Nouvelle échéance/i), {
      target: { value: '2026-12-25T10:30' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Valider la nouvelle date' }));
    await waitFor(() =>
      expect(mockState.tasksService.rescheduleFollowUp).toHaveBeenCalledWith(
        'fu-1',
        '2026-12-25T10:30',
      ),
    );

    // Modifier tâche
    fireEvent.click(screen.getByRole('button', { name: /Modifier la tâche Préparer contrat annuel/i }));
    fireEvent.change(screen.getByLabelText(/Intitulé de la tâche/i), {
      target: { value: 'Contrat annuel validé' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Enregistrer' }));
    await waitFor(() =>
      expect(mockState.tasksService.updateTask).toHaveBeenCalledWith(
        'task-1',
        expect.objectContaining({ title: 'Contrat annuel validé' }),
      ),
    );

    // Supprimer tâche
    fireEvent.click(screen.getByRole('button', { name: /Supprimer la tâche Préparer contrat annuel/i }));
    fireEvent.click(screen.getByRole('button', { name: 'Supprimer' }));
    await waitFor(() => expect(mockState.tasksService.deleteTask).toHaveBeenCalledWith('task-1'));
  });
});
