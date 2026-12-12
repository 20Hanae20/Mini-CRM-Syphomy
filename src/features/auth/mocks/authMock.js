import { getMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { getStoredItem, setStoredItem } from '../../../shared/utils/storage.js';

const ATTEMPTS_KEY = 'atlascrm_login_attempts';
const MAX_ATTEMPTS = 5;
const LOCKOUT_MS = 60 * 1000;

const MOCK_PASSWORDS = {
  'admin@crm.ma': 'Admin123',
  'commercial@crm.ma': 'Commercial123',
  'youssef.amrani@crm.ma': 'Commercial123',
  'nadia.tazi@crm.ma': 'Commercial123',
  'karim.bennani@crm.ma': 'Commercial123',
};

export function registerMockPassword(email, password) {
  if (email && password) {
    MOCK_PASSWORDS[String(email).trim().toLowerCase()] = password;
  }
}

function makeToken(prefix, userId, expiresInSec) {
  const payload = btoa(
    JSON.stringify({
      sub: userId,
      exp: Math.floor(Date.now() / 1000) + expiresInSec,
      prefix,
    }),
  );
  return `mock.${payload}.sig`;
}

export async function mockLogin({ email, password }) {
  await simulateLatency(160);
  const normalizedEmail = String(email || '').trim().toLowerCase();
  const attemptsMap = getStoredItem(ATTEMPTS_KEY, {});
  const entry = attemptsMap[normalizedEmail] || { count: 0, lockedUntil: 0 };

  if (entry.lockedUntil && Date.now() < entry.lockedUntil) {
    const remainingSec = Math.ceil((entry.lockedUntil - Date.now()) / 1000);
    throwMockError(
      429,
      `Trop de tentatives échouées. Réessayez dans ${remainingSec} secondes.`,
      { retryAfter: remainingSec },
    );
  }

  if (entry.lockedUntil && Date.now() >= entry.lockedUntil) {
    entry.count = 0;
    entry.lockedUntil = 0;
  }

  const db = getMockDb();
  const user = db.users.find((u) => u.email.toLowerCase() === normalizedEmail);
  const expectedPassword = MOCK_PASSWORDS[normalizedEmail];

  if (!user || !expectedPassword || password !== expectedPassword) {
    const nextCount = entry.count + 1;
    const isNowLocked = nextCount >= MAX_ATTEMPTS;
    attemptsMap[normalizedEmail] = {
      count: nextCount,
      lockedUntil: isNowLocked ? Date.now() + LOCKOUT_MS : 0,
    };
    setStoredItem(ATTEMPTS_KEY, attemptsMap);

    if (isNowLocked) {
      throwMockError(
        429,
        'Trop de tentatives échouées (5/5). Compte temporairement bloqué pendant 60 secondes.',
        { retryAfter: 60 },
      );
    }

    throwMockError(
      401,
      `Identifiants incorrects. Tentative ${nextCount} sur ${MAX_ATTEMPTS}.`,
      { attemptsUsed: nextCount, maxAttempts: MAX_ATTEMPTS },
    );
  }

  if (!user.isActive) {
    throwMockError(
      403,
      'Ce compte est désactivé. Contactez votre administrateur pour réactiver l’accès.',
      { disabled: true },
    );
  }

  // Réinitialise le compteur après succès
  if (attemptsMap[normalizedEmail]) {
    delete attemptsMap[normalizedEmail];
    setStoredItem(ATTEMPTS_KEY, attemptsMap);
  }

  return {
    user,
    accessToken: makeToken('acc', user.id, 3600),
    refreshToken: makeToken('ref', user.id, 7 * 86400),
    expiresIn: 3600,
  };
}

export async function mockRefreshToken(refreshToken) {
  await simulateLatency(80);
  if (!refreshToken) {
    throwMockError(401, 'Jeton de rafraîchissement manquant.');
  }
  try {
    const parts = refreshToken.split('.');
    const decoded = JSON.parse(atob(parts[1]));
    if (!decoded?.sub || decoded.exp * 1000 < Date.now()) {
      throwMockError(401, 'Session expirée, veuillez vous reconnecter.');
    }
    return {
      accessToken: makeToken('acc', decoded.sub, 3600),
      refreshToken,
      expiresIn: 3600,
    };
  } catch {
    throwMockError(401, 'Jeton de rafraîchissement invalide.');
  }
}

export async function mockFetchMe(accessToken) {
  await simulateLatency(70);
  if (!accessToken) throwMockError(401, 'Non authentifié.');
  try {
    const parts = accessToken.split('.');
    const decoded = JSON.parse(atob(parts[1]));
    const db = getMockDb();
    const user = db.users.find((u) => u.id === decoded.sub);
    if (!user) throwMockError(401, 'Utilisateur introuvable.');
    if (!user.isActive) throwMockError(403, 'Compte désactivé.');
    return user;
  } catch (err) {
    if (err?.status) throw err;
    throwMockError(401, 'Jeton invalide.');
  }
}
