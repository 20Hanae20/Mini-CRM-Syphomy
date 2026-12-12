import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
  clearSessionStorage,
  getStoredTokens,
  httpClient,
  rawHttpClient,
  registerAuthHandlers,
  setStoredTokens,
} from './httpClient.js';

describe('httpClient 401 refresh & queue handling', () => {
  beforeEach(() => {
    clearSessionStorage();
  });

  it('rejette la file d’attente et déclenche onUnauthorized lorsque refresh échoue', async () => {
    setStoredTokens({ accessToken: 'expired', refreshToken: 'bad-refresh' });
    const onUnauthorized = vi.fn();

    let rejectRefresh;
    const onRefresh = vi.fn(
      () =>
        new Promise((_, reject) => {
          rejectRefresh = reject;
        }),
    );

    registerAuthHandlers({ onRefresh, onUnauthorized });

    const originalAdapter = httpClient.defaults.adapter;
    httpClient.defaults.adapter = async (config) => {
      const err = new Error('Unauthorized');
      err.config = config;
      err.response = { status: 401, data: { message: 'Token expiré' } };
      throw err;
    };

    try {
      const req1 = httpClient.get('/leads');
      const req2 = httpClient.get('/tasks');

      await vi.waitFor(() => {
        expect(onRefresh).toHaveBeenCalledTimes(1);
      });

      rejectRefresh(new Error('Refresh expiré'));

      await expect(req1).rejects.toThrow('Refresh expiré');
      await expect(req2).rejects.toThrow('Refresh expiré');
      expect(onUnauthorized).toHaveBeenCalledTimes(1);
      expect(getStoredTokens()).toBeNull();
    } finally {
      httpClient.defaults.adapter = originalAdapter;
    }
  });

  it('rawHttpClient ne possède aucun intercepteur de requête ou de réponse', () => {
    expect(rawHttpClient.interceptors.request.handlers.length).toBe(0);
    expect(rawHttpClient.interceptors.response.handlers.length).toBe(0);
  });
});
