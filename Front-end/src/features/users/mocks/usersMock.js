import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeLeadScore } from '../../../shared/utils/pipelineRules.js';
import { normalizePhoneMA, validatePassword } from '../../../shared/utils/validators.js';
import { registerMockPassword, removeMockPassword } from '../../auth/mocks/authMock.js';

function appendAudit(db, actor, action, entityType, entityId, entityLabel, before, after) {
  db.auditLogs.unshift({
    id: `aud-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Administrateur',
    action,
    entityType,
    entityId,
    entityLabel,
    before,
    after,
    createdAt: new Date().toISOString(),
  });
}

export async function mockListUsers() {
  await simulateLatency(90);
  const db = getMockDb();
  return db.users.map((u) => {
    const leadsCount = db.leads.filter((l) => l.assigneeId === u.id).length;
    const activeLeadsCount = db.leads.filter(
      (l) => l.assigneeId === u.id && l.stageId <= STAGE_IDS.PROPOSITION,
    ).length;
    return { ...u, leadsCount, activeLeadsCount };
  });
}

export async function mockCreateUser(payload, actor) {
  await simulateLatency(120);
  const db = getMockDb();
  const normalizedEmail = String(payload.email || '').trim().toLowerCase();
  if (db.users.some((u) => u.email.toLowerCase() === normalizedEmail)) {
    throwMockError(409, 'Un utilisateur avec cet email existe déjà.');
  }
  const pwdCheck = validatePassword(payload.password);
  if (!pwdCheck.valid) {
    throwMockError(422, pwdCheck.message);
  }

  const newUser = {
    id: `usr-${Date.now()}`,
    firstName: payload.firstName.trim(),
    lastName: payload.lastName.trim(),
    email: normalizedEmail,
    role: payload.role || ROLES.COMMERCIAL,
    phone: payload.phone ? normalizePhoneMA(payload.phone) : '',
    city: payload.city || 'Casablanca',
    isActive: true,
    createdAt: new Date().toISOString(),
  };
  db.users.push(newUser);
  registerMockPassword(normalizedEmail, payload.password);
  appendAudit(db, actor, 'CREATION_UTILISATEUR', 'USER', newUser.id, `${newUser.firstName} ${newUser.lastName}`, null, {
    email: newUser.email,
    role: newUser.role,
  });
  saveMockDb(db);
  return newUser;
}

export async function mockUpdateUser(id, payload, actor) {
  await simulateLatency(110);
  const db = getMockDb();
  const idx = db.users.findIndex((u) => u.id === id);
  if (idx === -1) throwMockError(404, 'Utilisateur introuvable.');

  const current = db.users[idx];
  const before = {
    firstName: current.firstName,
    lastName: current.lastName,
    role: current.role,
    city: current.city,
    phone: current.phone,
  };
  const updated = {
    ...current,
    firstName: payload.firstName ?? current.firstName,
    lastName: payload.lastName ?? current.lastName,
    role: payload.role ?? current.role,
    city: payload.city ?? current.city,
    phone:
      payload.phone !== undefined
        ? payload.phone
          ? normalizePhoneMA(payload.phone)
          : ''
        : current.phone,
  };
  db.users[idx] = updated;
  appendAudit(db, actor, 'MODIFICATION_UTILISATEUR', 'USER', id, `${updated.firstName} ${updated.lastName}`, before, {
    firstName: updated.firstName,
    lastName: updated.lastName,
    role: updated.role,
    city: updated.city,
    phone: updated.phone,
  });
  saveMockDb(db);
  return updated;
}

export async function mockToggleUserStatus(id, isActive, actor) {
  await simulateLatency(100);
  const db = getMockDb();
  const idx = db.users.findIndex((u) => u.id === id);
  if (idx === -1) throwMockError(404, 'Utilisateur introuvable.');
  if (actor?.id === id && !isActive) {
    throwMockError(422, 'Vous ne pouvez pas désactiver votre propre compte administrateur.');
  }
  const before = {
    isActive: db.users[idx].isActive,
    approvalStatus: db.users[idx].approvalStatus || null,
  };
  const nextApprovalStatus = isActive ? 'ACTIVE' : 'DISABLED';
  db.users[idx] = {
    ...db.users[idx],
    isActive,
    approvalStatus: nextApprovalStatus,
  };
  appendAudit(
    db,
    actor,
    isActive ? 'ACTIVATION_UTILISATEUR' : 'DESACTIVATION_UTILISATEUR',
    'USER',
    id,
    `${db.users[idx].firstName} ${db.users[idx].lastName}`,
    before,
    { isActive, approvalStatus: nextApprovalStatus },
  );
  saveMockDb(db);
  return db.users[idx];
}

export async function mockRejectPendingUser(id, actor) {
  await simulateLatency(110);
  if (actor && actor.role !== ROLES.ADMIN) {
    throwMockError(403, 'Action réservée aux administrateurs.');
  }
  const db = getMockDb();
  const idx = db.users.findIndex((u) => u.id === id);
  if (idx === -1) throwMockError(404, 'Utilisateur introuvable.');

  const target = db.users[idx];
  const isPending = !target.isActive && (target.approvalStatus === 'PENDING' || target.status === 'PENDING');
  if (!isPending) {
    throwMockError(422, 'Seule une demande d’inscription en attente peut être refusée.');
  }

  db.users.splice(idx, 1);
  removeMockPassword(target.email);
  appendAudit(
    db,
    actor,
    'REFUS_INSCRIPTION',
    'USER',
    target.id,
    `${target.firstName} ${target.lastName}`,
    { email: target.email, approvalStatus: 'PENDING' },
    null,
  );
  saveMockDb(db);
  return { rejected: true, id };
}

export async function mockReassignUserLeads(fromUserId, toUserId, actor) {
  await simulateLatency(140);
  const db = getMockDb();
  const targetUser = db.users.find((u) => u.id === toUserId && u.isActive);
  if (!targetUser) throwMockError(422, 'Le commercial cible doit être actif.');

  const impacted = db.leads.filter((l) => l.assigneeId === fromUserId);
  db.leads = db.leads.map((l) => {
    if (l.assigneeId !== fromUserId) return l;
    db.assignmentHistory.unshift({
      id: `ah-${Date.now()}-${l.id}`,
      leadId: l.id,
      fromUserId,
      toUserId,
      assignedBy: actor?.id || 'usr-1',
      mode: 'MANUAL_BULK_USER',
      createdAt: new Date().toISOString(),
    });
    return { ...l, assigneeId: toUserId, updatedAt: new Date().toISOString() };
  });

  const sourceUser = db.users.find((u) => u.id === fromUserId);
  appendAudit(
    db,
    actor,
    'REASSIGNATION_PORTEFEUILLE',
    'USER',
    fromUserId,
    sourceUser ? `${sourceUser.firstName} ${sourceUser.lastName}` : fromUserId,
    { assigneeId: fromUserId, count: impacted.length },
    { assigneeId: toUserId, targetName: `${targetUser.firstName} ${targetUser.lastName}` },
  );
  saveMockDb(db);
  return { reassignedCount: impacted.length };
}

export async function mockGetCrmSettings() {
  await simulateLatency(70);
  const db = getMockDb();
  return { ...db.settings };
}

export async function mockUpdateCrmSettings(payload, actor) {
  await simulateLatency(120);
  const db = getMockDb();
  const before = { ...db.settings };
  const threshold = Number(payload.scoreAmountThreshold);
  const retention = Number(payload.retentionMonths);
  if (!Number.isFinite(threshold) || threshold < 0) {
    throwMockError(422, 'Le seuil de montant doit être un nombre positif.');
  }
  if (!Number.isFinite(retention) || retention < 1 || retention > 120) {
    throwMockError(422, 'La durée de conservation doit être comprise entre 1 et 120 mois.');
  }
  db.settings = {
    ...db.settings,
    scoreAmountThreshold: threshold,
    retentionMonths: retention,
  };
  // Recalcule le score des 80 leads selon le nouveau seuil
  db.leads = db.leads.map((lead) => {
    const res = computeLeadScore(lead, lead.outboundCount || 0, {
      amountThreshold: threshold,
    });
    return { ...lead, score: res.score, scoreCategory: res.category };
  });
  appendAudit(db, actor, 'MODIFICATION_PARAMETRES', 'SETTINGS', 'global', 'Paramètres CRM', before, {
    scoreAmountThreshold: threshold,
    retentionMonths: retention,
  });
  saveMockDb(db);
  return { ...db.settings };
}
