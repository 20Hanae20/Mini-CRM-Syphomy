import { beforeEach, test } from 'vitest';
import assert from 'node:assert/strict';
import { getMockDb, resetMockDb } from '../../../shared/mocks/crmStore.js';
import {
  mockChangePassword,
  mockFetchMe,
  mockForgotPassword,
  mockLogin,
  mockRefreshToken,
  mockRegister,
  mockResetPassword,
  mockUpdateProfile,
  resetMockAuthState,
} from './authMock.js';
import { mockRejectPendingUser, mockToggleUserStatus } from '../../users/mocks/usersMock.js';

beforeEach(() => {
  resetMockDb();
  resetMockAuthState();
});

test('authMock valide connexion Admin, refus compte désactivé et blocage 429 après 5 tentatives', async () => {
  const adminSession = await mockLogin({ email: 'admin@crm.ma', password: 'Admin123' });
  assert.equal(adminSession.user.role, 'ROLE_ADMIN');
  assert.ok(adminSession.accessToken.startsWith('mock.'));

  const refreshed = await mockRefreshToken(adminSession.refreshToken);
  assert.ok(refreshed.accessToken.startsWith('mock.'));
  const me = await mockFetchMe(refreshed.accessToken);
  assert.equal(me.email, 'admin@crm.ma');

  await assert.rejects(
    () => mockLogin({ email: 'karim.bennani@crm.ma', password: 'Commercial123' }),
    (err) => err.status === 403 && err.message === 'Compte en attente de validation ou désactivé.',
  );

  const testEmail = 'commercial@crm.ma';
  for (let i = 1; i <= 4; i += 1) {
    await assert.rejects(
      () => mockLogin({ email: testEmail, password: 'WrongPass1' }),
      (err) => err.status === 401,
    );
  }
  await assert.rejects(
    () => mockLogin({ email: testEmail, password: 'WrongPass1' }),
    (err) => err.status === 429,
  );
});

test('inscription crée un compte commercial inactif et renvoie le même message si email existe déjà', async () => {
  const res1 = await mockRegister({
    firstName: 'Salma',
    lastName: 'El Fassi',
    email: 'salma.elfassi@crm.ma',
    password: 'Password1',
    confirmPassword: 'Password1',
  });
  assert.equal(res1.message, 'Votre demande doit être validée par un administrateur.');

  const db = getMockDb();
  const created = db.users.find((u) => u.email === 'salma.elfassi@crm.ma');
  assert.ok(created);
  assert.equal(created.role, 'ROLE_COMMERCIAL');
  assert.equal(created.isActive, false);
  assert.equal(created.approvalStatus, 'PENDING');

  // Connexion impossible tant que non validé
  await assert.rejects(
    () => mockLogin({ email: 'salma.elfassi@crm.ma', password: 'Password1' }),
    (err) => err.status === 403 && err.message === 'Compte en attente de validation ou désactivé.',
  );

  // Email déjà existant -> même message exact sans fuite
  const resDuplicate = await mockRegister({
    firstName: 'Autre',
    lastName: 'Personne',
    email: 'salma.elfassi@crm.ma',
    password: 'Password2',
    confirmPassword: 'Password2',
  });
  assert.equal(resDuplicate.message, 'Votre demande doit être validée par un administrateur.');

  // Activation par l'admin puis connexion réussie
  const admin = db.users.find((u) => u.role === 'ROLE_ADMIN');
  await mockToggleUserStatus(created.id, true, admin);
  const loginRes = await mockLogin({ email: 'salma.elfassi@crm.ma', password: 'Password1' });
  assert.equal(loginRes.user.isActive, true);
});

test('refus d’une demande en attente par l’admin supprime le compte en attente', async () => {
  await mockRegister({
    firstName: 'Mehdi',
    lastName: 'Alaoui',
    email: 'mehdi.alaoui@crm.ma',
    password: 'Password1',
    confirmPassword: 'Password1',
  });
  const dbBefore = getMockDb();
  const pending = dbBefore.users.find((u) => u.email === 'mehdi.alaoui@crm.ma');
  const admin = dbBefore.users.find((u) => u.role === 'ROLE_ADMIN');

  await mockRejectPendingUser(pending.id, admin);
  const dbAfter = getMockDb();
  assert.equal(
    dbAfter.users.some((u) => u.email === 'mehdi.alaoui@crm.ma'),
    false,
  );
});

test('mot de passe oublié renvoie le même message pour un email inconnu et gère expiration/usage unique', async () => {
  const unknown = await mockForgotPassword({ email: 'inconnu@entreprise.ma' });
  const known = await mockForgotPassword({ email: 'commercial@crm.ma' });

  assert.equal(unknown.message, 'Si ce compte existe, un lien a été envoyé.');
  assert.equal(known.message, 'Si ce compte existe, un lien a été envoyé.');
  assert.equal(unknown.resetUrl, undefined);
  assert.ok(known.resetToken);
  assert.ok(known.resetUrl.includes(known.resetToken));

  // Réinitialisation valide (usage unique)
  const resetOk = await mockResetPassword({
    token: known.resetToken,
    password: 'NewPassword1',
    confirmPassword: 'NewPassword1',
  });
  assert.ok(resetOk.message);

  // Réutilisation du même jeton refusée (422)
  await assert.rejects(
    () =>
      mockResetPassword({
        token: known.resetToken,
        password: 'NewPassword2',
        confirmPassword: 'NewPassword2',
      }),
    (err) => err.status === 422 && /déjà été utilisé/i.test(err.message),
  );

  // Jeton expiré (> 30 min) refusé (422)
  const secondForgot = await mockForgotPassword({ email: 'commercial@crm.ma' });
  const tokensMap = JSON.parse(localStorage.getItem('atlascrm_reset_tokens_v1'));
  tokensMap[secondForgot.resetToken].expiresAt = Date.now() - 1000;
  localStorage.setItem('atlascrm_reset_tokens_v1', JSON.stringify(tokensMap));

  await assert.rejects(
    () =>
      mockResetPassword({
        token: secondForgot.resetToken,
        password: 'NewPassword3',
        confirmPassword: 'NewPassword3',
      }),
    (err) => err.status === 422 && /expiré/i.test(err.message),
  );
});

test('profil : modification prénom/nom et rejet 422 si mauvais mot de passe actuel', async () => {
  const session = await mockLogin({ email: 'commercial@crm.ma', password: 'Commercial123' });

  const updated = await mockUpdateProfile(session.accessToken, {
    firstName: 'Youssef',
    lastName: 'Mansouri',
  });
  assert.equal(updated.firstName, 'Youssef');
  assert.equal(updated.lastName, 'Mansouri');
  assert.equal(updated.email, 'commercial@crm.ma');
  assert.equal(updated.role, 'ROLE_COMMERCIAL');

  // Mauvais mot de passe actuel -> 422
  await assert.rejects(
    () =>
      mockChangePassword(session.accessToken, {
        currentPassword: 'Mauvais123',
        newPassword: 'Nouveau123',
        confirmPassword: 'Nouveau123',
      }),
    (err) => err.status === 422 && /actuel est incorrect/i.test(err.message),
  );

  // Non authentifié -> 401
  await assert.rejects(
    () => mockUpdateProfile(null, { firstName: 'Test', lastName: 'User' }),
    (err) => err.status === 401,
  );

  // Bon mot de passe actuel -> succès et connexion avec nouveau mot de passe
  await mockChangePassword(session.accessToken, {
    currentPassword: 'Commercial123',
    newPassword: 'Nouveau123',
    confirmPassword: 'Nouveau123',
  });
  const relogin = await mockLogin({ email: 'commercial@crm.ma', password: 'Nouveau123' });
  assert.equal(relogin.user.lastName, 'Mansouri');
});
