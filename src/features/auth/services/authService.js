import {
  API_MODE,
  clearSessionStorage,
  getStoredTokens,
  getStoredUser,
  httpClient,
  rawHttpClient,
  setStoredTokens,
  setStoredUser,
} from '../../../shared/api/httpClient.js';
import { normalizeApiError } from '../../../shared/api/apiError.js';
import { mockFetchMe, mockLogin, mockRefreshToken } from '../mocks/authMock.js';

export const authService = {
  async login({ email, password }) {
    try {
      const data =
        API_MODE === 'mock'
          ? await mockLogin({ email, password })
          : (await httpClient.post('/auth/login', { email, password })).data;

      setStoredTokens({
        accessToken: data.accessToken,
        refreshToken: data.refreshToken,
      });
      setStoredUser(data.user);
      return data;
    } catch (error) {
      throw normalizeApiError(error);
    }
  },

  async refresh() {
    try {
      const tokens = getStoredTokens();
      if (!tokens?.refreshToken) {
        throw new Error('Aucun jeton de rafraîchissement disponible.');
      }
      const next =
        API_MODE === 'mock'
          ? await mockRefreshToken(tokens.refreshToken)
          : (await rawHttpClient.post('/auth/refresh', { refreshToken: tokens.refreshToken })).data;

      setStoredTokens({
        accessToken: next.accessToken,
        refreshToken: next.refreshToken || tokens.refreshToken,
      });
      return next;
    } catch (error) {
      clearSessionStorage();
      throw normalizeApiError(error);
    }
  },

  async me() {
    try {
      const tokens = getStoredTokens();
      if (!tokens?.accessToken) return null;
      const user =
        API_MODE === 'mock'
          ? await mockFetchMe(tokens.accessToken)
          : (await httpClient.get('/auth/me')).data;
      setStoredUser(user);
      return user;
    } catch (error) {
      throw normalizeApiError(error);
    }
  },

  async logout() {
    try {
      if (API_MODE !== 'mock') {
        await httpClient.post('/auth/logout').catch(() => {});
      }
    } finally {
      clearSessionStorage();
    }
  },

  getCachedUser() {
    return getStoredUser();
  },
};
