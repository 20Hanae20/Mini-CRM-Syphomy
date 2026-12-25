import axios from 'axios';
import { getStoredItem, removeStoredItem, setStoredItem } from '../utils/storage.js';
import { ApiError } from './apiError.js';

const env = typeof import.meta !== 'undefined' && import.meta.env ? import.meta.env : {};
export const API_MODE = env.VITE_API_MODE || 'mock';
export const API_BASE_URL = env.VITE_API_URL || 'http://localhost:8000/api/v1';
export const isMockMode = () => API_MODE === 'mock';

const TOKEN_KEY = 'atlascrm_tokens';
const USER_KEY = 'atlascrm_user';

export function getStoredTokens() {
  return getStoredItem(TOKEN_KEY, null);
}

export function setStoredTokens(tokens) {
  setStoredItem(TOKEN_KEY, tokens);
}

export function clearSessionStorage() {
  removeStoredItem(TOKEN_KEY);
  removeStoredItem(USER_KEY);
}

export function getStoredUser() {
  return getStoredItem(USER_KEY, null);
}

/**
 * Les ids renvoyés par l'API peuvent être préfixés (int-12, task-3) alors que
 * les routes attendent l'identifiant numérique : on ne garde que les chiffres finaux.
 */
export function toApiId(value) {
  const match = String(value ?? '').match(/(\d+)$/);
  return match ? match[1] : String(value ?? '');
}

export function setStoredUser(user) {
  setStoredItem(USER_KEY, user);
}

/**
 * Simule la latence réseau réaliste en mode mock (80-180ms).
 */
export function simulateLatency(ms = 110) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

export const rawHttpClient = axios.create({
  baseURL: API_BASE_URL,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

export const httpClient = axios.create({
  baseURL: API_BASE_URL,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

let refreshHandler = null;
let unauthorizedHandler = null;
let isRefreshing = false;
let pendingQueue = [];

export function registerAuthHandlers({ onRefresh, onUnauthorized }) {
  refreshHandler = onRefresh;
  unauthorizedHandler = onUnauthorized;
}

function resolveQueue(error, newAccessToken = null) {
  pendingQueue.forEach((prom) => {
    if (error) prom.reject(error);
    else prom.resolve(newAccessToken);
  });
  pendingQueue = [];
}

httpClient.interceptors.request.use((config) => {
  const tokens = getStoredTokens();
  if (tokens?.accessToken && !config.headers.Authorization) {
    config.headers.Authorization = `Bearer ${tokens.accessToken}`;
  }
  return config;
});

httpClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config;
    const status = error?.response?.status;
    const requestUrl = String(originalRequest?.url || '');
    const isAuthRoute = requestUrl.includes('/auth/refresh') || requestUrl.includes('/auth/login');

    if (
      status === 401 &&
      originalRequest &&
      !originalRequest._retry &&
      !isAuthRoute &&
      refreshHandler
    ) {
      if (isRefreshing) {
        return new Promise((resolve, reject) => {
          pendingQueue.push({ resolve, reject });
        }).then((token) => {
          originalRequest.headers = originalRequest.headers || {};
          originalRequest.headers.Authorization = `Bearer ${token}`;
          return httpClient(originalRequest);
        });
      }

      originalRequest._retry = true;
      isRefreshing = true;
      try {
        const nextTokens = await refreshHandler();
        if (!nextTokens?.accessToken) {
          throw new Error('Jeton d’accès manquant après rafraîchissement.');
        }
        resolveQueue(null, nextTokens.accessToken);
        originalRequest.headers = originalRequest.headers || {};
        originalRequest.headers.Authorization = `Bearer ${nextTokens.accessToken}`;
        return httpClient(originalRequest);
      } catch (refreshError) {
        resolveQueue(refreshError, null);
        clearSessionStorage();
        if (unauthorizedHandler) unauthorizedHandler();
        return Promise.reject(refreshError);
      } finally {
        isRefreshing = false;
      }
    }

    return Promise.reject(error);
  },
);

/**
 * Helper pour déclencher une erreur API normalisée depuis les services mock.
 */
export function throwMockError(status, message, details = null) {
  throw new ApiError({ status, code: `HTTP_${status}`, message, details });
}
