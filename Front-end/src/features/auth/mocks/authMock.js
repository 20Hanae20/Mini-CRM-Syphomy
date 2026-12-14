import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ROLES } from '../../../shared/theme/tokens.js';
import { getStoredItem, removeStoredItem, setStoredItem } from '../../../shared/utils/storage.js';
import { isValidEmail, validatePassword } from '../../../shared/utils/validators.js';

const ATTEMPTS_KEY = 'atlascrm_login_attempts';
const PASSWORDS_KEY = 'atlascrm_mock_passwords_v1';
const RESET_TOKENS_KEY = 'atlascrm_reset_tokens_v1';
const REGISTER_RATE_KEY = 'atlascrm_register_rate_v1';
const FORGOT_RATE_KEY = 'atlascrm_forgot_rate_v1';
const RESET_RATE_KEY = 'atlascrm_reset_rate_v1';

const MAX_ATTEMPTS = 5;
const LOCKOUT_MS = 60 * 1000;
const PUBLIC_RATE_LIMIT = 5;
const PUBLIC_WINDOW_MS = 60 * 1000;
const RESET_TOKEN_TTL_MS = 30 * 60 * 1000;

const DEFAULT_MOCK_PASSWORDS = {
  'admin@crm.ma': 'Admin123',
  'commercial@crm.ma': 'Commercial123',
  'youssef.amrani@crm.ma': 'Commercial123',
  'nadia.tazi@crm.ma': 'Commercial123',
  'karim.bennani@crm.ma': 'Commercial123',
};

function getPasswordMap() {
  const overrides = getStoredItem(PASSWORDS_KEY, {});
  return { ...DEFAULT_MOCK_PASSWORDS, ...(overrides && typeof overrides === 'object' ? overrides : {}) };
}

function getMockPassword(email) {
  const map = getPasswordMap();
  return map[String(email || '').trim().toLowerCase()];
}

export function registerMockPassword(email, password) {
  if (email && password) {
    const overrides = getStoredItem(PASSWORDS_KEY, {});
    overrides[String(email).trim().toLowerCase()] = password;
    setStoredItem(PASSWORDS_KEY, overrides);
  }
}

export function removeMockPassword(email) {
  if (!email) return;
  const overrides = getStoredItem(PASSWORDS_KEY, {});
  delete overrides[String(email).trim().toLowerCase()];
  setStoredItem(PASSWORDS_KEY, overrides);
}

export function resetMockAuthState() {
  removeStoredItem(ATTEMPTS_KEY);
  removeStoredItem(PASSWORDS_KEY);
  removeStoredItem(RESET_TOKENS_KEY);
  removeStoredItem(REGISTER_RATE_KEY);
  removeStoredItem(FORGOT_RATE_KEY);
  removeStoredItem(RESET_RATE_KEY);
}

function enforcePublicRateLimit(storageKey, message) {
  const now = Date.now();
  const timestamps = getStoredItem(storageKey, []).filter((ts) => now - ts < PUBLIC_WINDOW_MS);
  if (timestamps.length >= PUBLIC_RATE_LIMIT) {
    throwMockError(429, message, { retryAfter: 60 });
  }
  timestamps.push(now);
  setStoredItem(storageKey, timestamps);
}

function generateSecureToken() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return `${crypto.randomUUID().replace(/-/g, '')}${Date.now().toString(36)}`;
  }
  return `${Math.random().toString(36).slice(2)}${Date.now().toString(36)}`;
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

function decodeAccessToken(accessToken) {
  if (!accessToken) throwMockError(401, 'Non authentifié.');
  let decoded;
  try {
    const parts = accessToken.split('.');
    decoded = JSON.parse(atob(parts[1]));
  } catch {
    throwMockError(401, 'Jeton invalide.');
  }
  if (!decoded?.sub || (decoded.exp && decoded.exp * 1000 < Date.now())) {
    throwMockError(401, 'Session expirée, veuillez vous reconnecter.');
  }
  const db = getMockDb();
  const user = db.users.find((u) => u.id === decoded.sub);
  if (!user) throwMockError(401, 'Utilisateur introuvable.');
  if (!user.isActive) throwMockError(403, 'Compte en attente de validation ou désactivé.');
  return { db, user };
}

const DEMO_EMAIL_ALIASES = {
  'admin@yallead.ma': 'admin@crm.ma',
  'commercial@yallead.ma': 'commercial@crm.ma',
};

function resolveDemoAlias(email) {
  const normalized = String(email || '').trim().toLowerCase();
  return DEMO_EMAIL_ALIASES[normalized] || normalized;
}

export async function mockLogin({ email, password }) {
  await simulateLatency(160);
  const normalizedEmail = resolveDemoAlias(email);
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
  const expectedPassword = getMockPassword(normalizedEmail);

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
      'Compte en attente de validation ou désactivé.',
      { disabled: true },
    );
  }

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

export async function mockRegister({ firstName, lastName, email, password, confirmPassword }) {
  await simulateLatency(140);
  enforcePublicRateLimit(
    REGISTER_RATE_KEY,
    'Trop de demandes de création de compte. Merci de patienter une minute.',
  );

  const cleanFirst = String(firstName || '').trim();
  const cleanLast = String(lastName || '').trim();
  const normalizedEmail = String(email || '').trim().toLowerCase();

  if (!cleanFirst || !cleanLast) {
    throwMockError(422, 'Le prénom et le nom sont obligatoires.');
  }
  if (!isValidEmail(normalizedEmail)) {
    throwMockError(422, 'Saisissez une adresse email valide.');
  }
  const pwdCheck = validatePassword(password);
  if (!pwdCheck.valid) {
    throwMockError(422, pwdCheck.message);
  }
  if (confirmPassword !== undefined && password !== confirmPassword) {
    throwMockError(422, 'La confirmation du mot de passe ne correspond pas.');
  }

  const db = getMockDb();
  const exists = db.users.some((u) => u.email.toLowerCase() === normalizedEmail);

  // Message identique même si l'email existe déjà (aucune énumération de comptes)
  if (!exists) {
    const newUser = {
      id: `usr-${Date.now()}`,
      firstName: cleanFirst,
      lastName: cleanLast,
      email: normalizedEmail,
      role: ROLES.COMMERCIAL,
      phone: '',
      city: 'Casablanca',
      isActive: false,
      approvalStatus: 'PENDING',
      createdAt: new Date().toISOString(),
    };
    db.users.push(newUser);
    registerMockPassword(normalizedEmail, password);
    db.auditLogs.unshift({
      id: `aud-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      actorId: newUser.id,
      actorName: `${cleanFirst} ${cleanLast}`,
      action: 'INSCRIPTION_UTILISATEUR',
      entityType: 'USER',
      entityId: newUser.id,
      entityLabel: `${cleanFirst} ${cleanLast}`,
      before: null,
      after: { email: normalizedEmail, role: ROLES.COMMERCIAL, isActive: false },
      createdAt: new Date().toISOString(),
    });
    saveMockDb(db);
  }

  return {
    message: 'Votre demande doit être validée par un administrateur.',
  };
}

export async function mockForgotPassword({ email }) {
  await simulateLatency(130);
  enforcePublicRateLimit(
    FORGOT_RATE_KEY,
    'Trop de demandes de réinitialisation. Merci de patienter une minute.',
  );

  const normalizedEmail = String(email || '').trim().toLowerCase();
  if (!isValidEmail(normalizedEmail)) {
    throwMockError(422, 'Saisissez une adresse email valide.');
  }

  const db = getMockDb();
  const user = db.users.find((u) => u.email.toLowerCase() === normalizedEmail);
  let resetToken = null;

  if (user) {
    resetToken = generateSecureToken();
    const tokens = getStoredItem(RESET_TOKENS_KEY, {});
    tokens[resetToken] = {
      token: resetToken,
      userId: user.id,
      email: normalizedEmail,
      expiresAt: Date.now() + RESET_TOKEN_TTL_MS,
      used: false,
    };
    setStoredItem(RESET_TOKENS_KEY, tokens);
  }

  return {
    message: 'Si ce compte existe, un lien a été envoyé.',
    ...(resetToken
      ? {
          resetToken,
          resetUrl: `/reinitialiser?token=${resetToken}`,
        }
      : {}),
  };
}

export async function mockResetPassword({ token, password, confirmPassword }) {
  await simulateLatency(130);
  enforcePublicRateLimit(
    RESET_RATE_KEY,
    'Trop de tentatives de réinitialisation. Merci de patienter une minute.',
  );

  const cleanToken = String(token || '').trim();
  if (!cleanToken) {
    throwMockError(422, 'Ce lien de réinitialisation est invalide ou manquant.', {
      reason: 'INVALID_TOKEN',
    });
  }

  const tokens = getStoredItem(RESET_TOKENS_KEY, {});
  const entry = tokens[cleanToken];
  if (!entry) {
    throwMockError(422, 'Ce lien de réinitialisation est invalide ou a expiré.', {
      reason: 'INVALID_TOKEN',
    });
  }
  if (entry.used) {
    throwMockError(422, 'Ce lien de réinitialisation a déjà été utilisé.', {
      reason: 'ALREADY_USED',
    });
  }
  if (Date.now() > entry.expiresAt) {
    throwMockError(422, 'Ce lien de réinitialisation a expiré (validité 30 minutes).', {
      reason: 'EXPIRED',
    });
  }

  const pwdCheck = validatePassword(password);
  if (!pwdCheck.valid) {
    throwMockError(422, pwdCheck.message);
  }
  if (confirmPassword !== undefined && password !== confirmPassword) {
    throwMockError(422, 'La confirmation du mot de passe ne correspond pas.');
  }

  entry.used = true;
  entry.usedAt = Date.now();
  tokens[cleanToken] = entry;
  setStoredItem(RESET_TOKENS_KEY, tokens);

  registerMockPassword(entry.email, password);

  return {
    message: 'Votre mot de passe a été réinitialisé avec succès.',
  };
}

export async function mockUpdateProfile(accessToken, { firstName, lastName }) {
  await simulateLatency(100);
  const { db, user } = decodeAccessToken(accessToken);

  const cleanFirst = String(firstName || '').trim();
  const cleanLast = String(lastName || '').trim();
  if (!cleanFirst || !cleanLast) {
    throwMockError(422, 'Le prénom et le nom sont obligatoires.');
  }

  const idx = db.users.findIndex((u) => u.id === user.id);
  const before = { firstName: user.firstName, lastName: user.lastName };
  const updated = {
    ...db.users[idx],
    firstName: cleanFirst,
    lastName: cleanLast,
  };
  db.users[idx] = updated;
  db.auditLogs.unshift({
    id: `aud-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    actorId: user.id,
    actorName: `${updated.firstName} ${updated.lastName}`,
    action: 'MODIFICATION_PROFIL',
    entityType: 'USER',
    entityId: user.id,
    entityLabel: `${updated.firstName} ${updated.lastName}`,
    before,
    after: { firstName: cleanFirst, lastName: cleanLast },
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return updated;
}

export async function mockChangePassword(accessToken, { currentPassword, newPassword, confirmPassword }) {
  await simulateLatency(110);
  const { db, user } = decodeAccessToken(accessToken);

  const expected = getMockPassword(user.email);
  if (!currentPassword || currentPassword !== expected) {
    throwMockError(422, 'Le mot de passe actuel est incorrect.');
  }

  const pwdCheck = validatePassword(newPassword);
  if (!pwdCheck.valid) {
    throwMockError(422, pwdCheck.message);
  }
  if (confirmPassword !== undefined && newPassword !== confirmPassword) {
    throwMockError(422, 'La confirmation du mot de passe ne correspond pas.');
  }

  registerMockPassword(user.email, newPassword);
  db.auditLogs.unshift({
    id: `aud-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    actorId: user.id,
    actorName: `${user.firstName} ${user.lastName}`,
    action: 'CHANGEMENT_MOT_DE_PASSE',
    entityType: 'USER',
    entityId: user.id,
    entityLabel: `${user.firstName} ${user.lastName}`,
    before: null,
    after: null,
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return { message: 'Mot de passe mis à jour avec succès.' };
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
  const { user } = decodeAccessToken(accessToken);
  return user;
}
