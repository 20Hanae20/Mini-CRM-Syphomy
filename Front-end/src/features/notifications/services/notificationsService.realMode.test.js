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

import { notificationsService } from './notificationsService.js';

describe('notificationsService (mode real)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('liste les notifications de l’utilisateur courant via GET /notifications', async () => {
    const list = [{ id: '1', userId: '2', read: false }];
    mocks.get.mockResolvedValueOnce({ data: list });

    expect(await notificationsService.list('2')).toEqual(list);
    expect(mocks.get).toHaveBeenCalledWith('/notifications');
  });

  it('marque une notification lue et renvoie la liste complète', async () => {
    const list = [{ id: '7', read: true }];
    mocks.patch.mockResolvedValueOnce({ data: list });

    expect(await notificationsService.markAsRead('7', '2')).toEqual(list);
    expect(mocks.patch).toHaveBeenCalledWith('/notifications/7/read');
  });

  it('marque tout comme lu et renvoie la liste complète', async () => {
    const list = [{ id: '7', read: true }, { id: '8', read: true }];
    mocks.post.mockResolvedValueOnce({ data: list });

    expect(await notificationsService.markAllAsRead('2')).toEqual(list);
    expect(mocks.post).toHaveBeenCalledWith('/notifications/read-all');
  });
});
