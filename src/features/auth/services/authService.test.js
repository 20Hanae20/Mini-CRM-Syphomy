import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
  rawPost: vi.fn(),
  httpPatch: vi.fn(),
  httpPut: vi.fn(),
  setStoredUser: vi.fn(),
}));

vi.mock('../../../shared/api/httpClient.js', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    ...actual,
    API_MODE: 'api',
    rawHttpClient: { post: mocks.rawPost },
    httpClient: {
      patch: mocks.httpPatch,
      put: mocks.httpPut,
      post: vi.fn(),
      get: vi.fn(),
    },
    setStoredUser: mocks.setStoredUser,
  };
});

import { authService } from './authService.js';

describe('authService (mode API Symfony /api/v1)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('appelle les 5 routes REST attendues avec les bonnes méthodes HTTP', async () => {
    mocks.rawPost.mockResolvedValue({ data: { message: 'OK' } });
    mocks.httpPatch.mockResolvedValue({
      data: { id: 'usr-2', firstName: 'Salma', lastName: 'Tazi', email: 's@crm.ma', role: 'ROLE_COMMERCIAL' },
    });
    mocks.httpPut.mockResolvedValue({ data: { message: 'Mot de passe mis à jour' } });

    await authService.register({
      firstName: 'Salma',
      lastName: 'Tazi',
      email: 'salma@crm.ma',
      password: 'Password1',
      confirmPassword: 'Password1',
    });
    expect(mocks.rawPost).toHaveBeenCalledWith('/auth/register', {
      firstName: 'Salma',
      lastName: 'Tazi',
      email: 'salma@crm.ma',
      password: 'Password1',
    });

    await authService.forgotPassword({ email: 'salma@crm.ma' });
    expect(mocks.rawPost).toHaveBeenCalledWith('/auth/forgot-password', { email: 'salma@crm.ma' });

    await authService.resetPassword({
      token: 'tok-123',
      password: 'Password2',
      confirmPassword: 'Password2',
    });
    expect(mocks.rawPost).toHaveBeenCalledWith('/auth/reset-password', {
      token: 'tok-123',
      password: 'Password2',
    });

    const updated = await authService.updateProfile({ firstName: 'Salma', lastName: 'Bennani' });
    expect(mocks.httpPatch).toHaveBeenCalledWith('/auth/me', {
      firstName: 'Salma',
      lastName: 'Bennani',
    });
    expect(mocks.setStoredUser).toHaveBeenCalledWith(updated);

    await authService.changePassword({
      currentPassword: 'Password1',
      newPassword: 'Password2',
      confirmPassword: 'Password2',
    });
    expect(mocks.httpPut).toHaveBeenCalledWith('/auth/me/password', {
      currentPassword: 'Password1',
      newPassword: 'Password2',
    });
  });
});
