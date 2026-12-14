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
import {
  mockChangePassword,
  mockFetchMe,
  mockForgotPassword,
  mockLogin,
  mockRefreshToken,
  mockRegister,
  mockResetPassword,
  mockUpdateProfile,
} from '../mocks/authMock.js';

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

  async register({ firstName, lastName, email, password, confirmPassword }) {
    try {
      return API_MODE === 'mock'
        ? await mockRegister({ firstName, lastName, email, password, confirmPassword })
        : (
            await rawHttpClient.post('/auth/register', {
              firstName,
              lastName,
              email,
              password,
            })
          ).data;
    } catch (error) {
      throw normalizeApiError(error);
    }
  },

  async forgotPassword({ email }) {
    try {
      return API_MODE === 'mock'
        ? await mockForgotPassword({ email })
        : (await rawHttpClient.post('/auth/forgot-password', { email })).data;
    } catch (error) {
      throw normalizeApiError(error);
    }
  },

  async resetPassword({ token, password, confirmPassword }) {
    try {
      return API_MODE === 'mock'
        ? await mockResetPassword({ token, password, confirmPassword })
        : (await rawHttpClient.post('/auth/reset-password', { token, password })).data;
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

  async updateProfile({ firstName, lastName }) {
    try {
      const tokens = getStoredTokens();
      const updated =
        API_MODE === 'mock'
          ? await mockUpdateProfile(tokens?.accessToken, { firstName, lastName })
          : (await httpClient.patch('/auth/me', { firstName, lastName })).data;
      setStoredUser(updated);
      return updated;
    } catch (error) {
      throw normalizeApiError(error);
    }
  },

  async changePassword({ currentPassword, newPassword, confirmPassword }) {
    try {
      const tokens = getStoredTokens();
      return API_MODE === 'mock'
        ? await mockChangePassword(tokens?.accessToken, {
            currentPassword,
            newPassword,
            confirmPassword,
          })
        : (
            await httpClient.put('/auth/me/password', {
              currentPassword,
              newPassword,
            })
          ).data;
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
