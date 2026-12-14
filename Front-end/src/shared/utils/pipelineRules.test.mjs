import { test } from 'vitest';
import assert from 'node:assert/strict';
import { ROLES, STAGE_IDS } from '../theme/tokens.js';
import {
  computeDashboardKpis,
  computeLeadScore,
  validateStageTransition,
} from './pipelineRules.js';
import { isValidEmail, isValidPhoneMA, validateLeadContact, validatePassword } from './validators.js';

test('validation mot de passe exige 8 caractères, 1 majuscule, 1 chiffre', () => {
  assert.equal(validatePassword('abc').valid, false);
  assert.equal(validatePassword('abcdefgh').valid, false);
  assert.equal(validatePassword('Abcdefgh').valid, false);
  assert.equal(validatePassword('Admin123').valid, true);
  assert.equal(validatePassword('Commercial123').valid, true);
});

test('validation téléphone marocain +212 et contact lead', () => {
  assert.equal(isValidPhoneMA('+212 6 12 34 56 78'), true);
  assert.equal(isValidPhoneMA('0612345678'), true);
  assert.equal(isValidPhoneMA('0123456789'), false);
  assert.equal(isValidEmail('contact@atlas-agency.ma'), true);
  assert.equal(validateLeadContact({ email: '', phone: '' }).valid, false);
  assert.equal(validateLeadContact({ email: 'a@b.ma', phone: '' }).valid, true);
});

test('règles de transition pipeline 6 étapes', () => {
  // Libre 1 -> 4
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.NOUVEAU,
      toStageId: STAGE_IDS.PROPOSITION,
      userRole: ROLES.COMMERCIAL,
    }).allowed,
    true,
  );

  // Gagné interdit depuis étape 2
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.CONTACTE,
      toStageId: STAGE_IDS.GAGNE,
      userRole: ROLES.ADMIN,
    }).allowed,
    false,
  );

  // Gagné autorisé depuis étape 4
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.PROPOSITION,
      toStageId: STAGE_IDS.GAGNE,
      userRole: ROLES.COMMERCIAL,
    }).allowed,
    true,
  );

  // Perdu exige un motif
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.QUALIFICATION,
      toStageId: STAGE_IDS.PERDU,
      userRole: ROLES.COMMERCIAL,
      lostReason: '',
    }).allowed,
    false,
  );

  // Réouverture Admin uniquement
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.GAGNE,
      toStageId: STAGE_IDS.QUALIFICATION,
      userRole: ROLES.COMMERCIAL,
      reopenReason: 'Erreur',
    }).allowed,
    false,
  );
  assert.equal(
    validateStageTransition({
      fromStageId: STAGE_IDS.GAGNE,
      toStageId: STAGE_IDS.QUALIFICATION,
      userRole: ROLES.ADMIN,
      reopenReason: 'Nouveau besoin validé',
    }).allowed,
    true,
  );
});

test('scoring par règles et division par zéro KPI', () => {
  const nowMs = Date.UTC(2026, 11, 12, 12, 0, 0);
  const hot = computeLeadScore(
    {
      phone: '+212612345678',
      company: 'Atlas Tech',
      estimatedAmount: 50000,
      stageId: 3,
      lastActivityAt: new Date(nowMs - 2 * 86400000).toISOString(),
    },
    3,
    { amountThreshold: 25000, nowMs },
  );
  assert.equal(hot.score, 85); // 20 + 15 + 20 + 30
  assert.equal(hot.category, 'CHAUD');

  const kpisEmpty = computeDashboardKpis([], []);
  assert.equal(kpisEmpty.globalConversion, 0);
  assert.equal(kpisEmpty.winRate, 0);
  assert.equal(kpisEmpty.overdueRatio, 0);
});
