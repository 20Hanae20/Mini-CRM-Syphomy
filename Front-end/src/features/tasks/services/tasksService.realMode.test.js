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

import { tasksService } from './tasksService.js';

describe('tasksService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('charge les relances et tâches depuis GET /follow-ups', async () => {
    const payload = { followUps: [{ id: '1' }], tasks: [{ id: '2' }], leads: [{ id: '3' }] };
    mocks.get.mockResolvedValueOnce({ data: payload });

    const result = await tasksService.listAll();

    expect(mocks.get).toHaveBeenCalledWith('/follow-ups');
    expect(result).toEqual(payload);
  });

  it('marque une relance terminée en normalisant l’id préfixé du détail lead', async () => {
    mocks.patch.mockResolvedValueOnce({ data: { interaction: { id: '5' } } });

    await tasksService.completeFollowUp('int-5');

    expect(mocks.patch).toHaveBeenCalledWith('/interactions/5/follow-up', { status: 'DONE' });
  });

  it('reprogramme une relance', async () => {
    mocks.patch.mockResolvedValueOnce({ data: { interaction: { id: '5' } } });

    await tasksService.rescheduleFollowUp('int-5', '2026-12-25T10:30');

    expect(mocks.patch).toHaveBeenCalledWith('/interactions/5/follow-up', { dueAt: '2026-12-25T10:30' });
  });

  it('crée, bascule, modifie et supprime une tâche', async () => {
    mocks.post.mockResolvedValue({ data: { task: { id: '9' } } });
    mocks.patch.mockResolvedValue({ data: { task: { id: '9' } } });
    mocks.delete.mockResolvedValue({ data: { deleted: true } });

    await tasksService.createTask({ title: 'Tâche', leadId: '3', dueAt: '2026-12-27T10:00' });
    expect(mocks.post).toHaveBeenCalledWith('/tasks', { title: 'Tâche', leadId: '3', dueAt: '2026-12-27T10:00' });

    await tasksService.toggleTask('task-9');
    expect(mocks.patch).toHaveBeenCalledWith('/tasks/9');

    await tasksService.updateTask('task-9', { title: 'Tâche modifiée' });
    expect(mocks.patch).toHaveBeenCalledWith('/tasks/9', { title: 'Tâche modifiée' });

    await tasksService.deleteTask('task-9');
    expect(mocks.delete).toHaveBeenCalledWith('/tasks/9');
  });
});
