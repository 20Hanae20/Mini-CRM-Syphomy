import { test } from 'vitest';
import assert from 'node:assert/strict';
import { mockLogin, mockRefreshToken, mockFetchMe } from './authMock.js';

test('authMock valide connexion Admin, refus compte désactivé et blocage 429 après 5 tentatives', async () => {
  // Connexion Admin valide
  const adminSession = await mockLogin({ email: 'admin@crm.ma', password: 'Admin123' });
  assert.equal(adminSession.user.role, 'ROLE_ADMIN');
  assert.ok(adminSession.accessToken.startsWith('mock.'));

  // Refresh & me
  const refreshed = await mockRefreshToken(adminSession.refreshToken);
  assert.ok(refreshed.accessToken.startsWith('mock.'));
  const me = await mockFetchMe(refreshed.accessToken);
  assert.equal(me.email, 'admin@crm.ma');

  // Compte désactivé -> 403
  await assert.rejects(
    () => mockLogin({ email: 'karim.bennani@crm.ma', password: 'Commercial123' }),
    (err) => err.status === 403,
  );

  // 4 échecs -> 401, 5ème -> 429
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
