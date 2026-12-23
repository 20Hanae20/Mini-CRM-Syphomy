import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeLeadScore, getStageMeta } from '../../../shared/utils/pipelineRules.js';
import { normalizePhoneMA } from '../../../shared/utils/validators.js';
import { pickNextAssignee } from '../../assignment/index.js';

function findDuplicateLead(db, { email, phone }, excludeId = null) {
  const normEmail = email ? email.trim().toLowerCase() : '';
  const normPhone = phone ? normalizePhoneMA(phone) : '';
  return db.leads.find((l) => {
    if (excludeId && l.id === excludeId) return false;
    const sameEmail = normEmail && l.email && l.email.toLowerCase() === normEmail;
    const samePhone = normPhone && l.phone && normalizePhoneMA(l.phone) === normPhone;
    return Boolean(sameEmail || samePhone);
  });
}

function scopeLeadsForActor(leads, actor) {
  if (!actor || actor.role === ROLES.ADMIN) return leads;
  return leads.filter((l) => l.assigneeId === actor.id);
}

function filterAndSortLeads(leads, params = {}, actor) {
  const scoped = scopeLeadsForActor(leads, actor);
  const {
    search = '',
    stageId = '',
    source = '',
    assigneeId = '',
    category = '',
    dateFrom = '',
    dateTo = '',
    minAmount = '',
    maxAmount = '',
    sortBy = 'updatedAt',
    sortDir = 'desc',
  } = params;

  const q = search.trim().toLowerCase();
  const filtered = scoped.filter((lead) => {
    if (stageId && lead.stageId !== Number(stageId)) return false;
    if (source && lead.source !== source) return false;
    if (assigneeId === 'UNASSIGNED' && lead.assigneeId !== null) return false;
    if (assigneeId && assigneeId !== 'UNASSIGNED' && lead.assigneeId !== assigneeId) return false;
    if (category && lead.scoreCategory !== category) return false;
    if (minAmount !== '' && Number(lead.estimatedAmount) < Number(minAmount)) return false;
    if (maxAmount !== '' && Number(lead.estimatedAmount) > Number(maxAmount)) return false;
    if (dateFrom && lead.createdAt < dateFrom) return false;
    if (dateTo && lead.createdAt > `${dateTo}T23:59:59Z`) return false;
    if (q) {
      const hay = `${lead.firstName} ${lead.lastName} ${lead.company} ${lead.email} ${lead.phone} ${lead.city}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  return [...filtered].sort((a, b) => {
    let va = a[sortBy];
    let vb = b[sortBy];
    if (sortBy === 'estimatedAmount' || sortBy === 'score' || sortBy === 'stageId') {
      va = Number(va || 0);
      vb = Number(vb || 0);
    } else {
      va = String(va || '').toLowerCase();
      vb = String(vb || '').toLowerCase();
    }
    if (va < vb) return sortDir === 'asc' ? -1 : 1;
    if (va > vb) return sortDir === 'asc' ? 1 : -1;
    return 0;
  });
}

export async function mockListLeads(params = {}, actor) {
  await simulateLatency(110);
  const db = getMockDb();
  const sorted = filterAndSortLeads(db.leads, params, actor);

  const { page = 1, limit = 20 } = params;
  const safeLimit = Math.min(100, Math.max(1, Number(limit) || 20));
  const safePage = Math.max(1, Number(page) || 1);
  const start = (safePage - 1) * safeLimit;
  const items = sorted.slice(start, start + safeLimit);

  return {
    items,
    total: sorted.length,
    page: safePage,
    limit: safeLimit,
    totalPages: Math.max(1, Math.ceil(sorted.length / safeLimit)),
    users: db.users,
  };
}

export async function mockExportLeads(params = {}, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  return filterAndSortLeads(db.leads, params, actor);
}

export async function mockDuplicateCheck({ email, phone }, excludeId = null) {
  await simulateLatency(60);
  const db = getMockDb();
  const duplicate = findDuplicateLead(db, { email, phone }, excludeId);
  return { duplicate: duplicate || null };
}

export async function mockGetLeadDetail(id, actor) {
  await simulateLatency(95);
  const db = getMockDb();
  const lead = db.leads.find((l) => l.id === id);
  if (!lead) throwMockError(404, 'Lead introuvable.');
  if (actor?.role !== ROLES.ADMIN && lead.assigneeId !== actor?.id) {
    throwMockError(403, 'Vous n’avez pas accès à ce lead.');
  }

  return {
    lead,
    assignee: db.users.find((u) => u.id === lead.assigneeId) || null,
    interactions: db.interactions
      .filter((i) => i.leadId === id)
      .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)),
    followUps: db.followUps
      .filter((f) => f.leadId === id)
      .sort((a, b) => new Date(a.dueAt) - new Date(b.dueAt)),
    tasks: db.tasks.filter((t) => t.leadId === id),
    stageHistory: db.stageHistory.filter((h) => h.leadId === id),
    assignmentHistory: db.assignmentHistory.filter((h) => h.leadId === id),
    users: db.users,
    settings: db.settings,
  };
}

export async function mockCreateLead(payload, actor) {
  await simulateLatency(130);
  const db = getMockDb();
  const duplicate = findDuplicateLead(db, payload);

  if (duplicate) {
    if (!payload.forceDuplicate || actor?.role !== ROLES.ADMIN) {
      throwMockError(
        409,
        `Un lead existant correspond déjà à cet email ou téléphone (${duplicate.company}).`,
        { existingLead: duplicate },
      );
    }
  }

  const now = new Date().toISOString();
  const assigneeId =
    payload.assigneeId !== undefined
      ? payload.assigneeId || null
      : actor?.role === ROLES.COMMERCIAL
        ? actor.id
        : pickNextAssignee(db, db.settings.assignmentMode);

  const baseLead = {
    id: `lead-${Date.now()}`,
    firstName: payload.firstName.trim(),
    lastName: payload.lastName.trim(),
    company: payload.company?.trim() || `${payload.firstName} ${payload.lastName}`,
    email: payload.email?.trim().toLowerCase() || '',
    phone: payload.phone ? normalizePhoneMA(payload.phone) : '',
    city: payload.city?.trim() || 'Casablanca',
    country: payload.country?.trim() || 'Maroc',
    source: payload.source || 'Site web',
    estimatedAmount: Number(payload.estimatedAmount || 0),
    stageId: STAGE_IDS.NOUVEAU,
    lostReason: null,
    notes: payload.notes || '',
    assigneeId,
    version: 1,
    createdAt: now,
    updatedAt: now,
    lastActivityAt: now,
    firstContactedAt: null,
    outboundCount: 0,
    isAnonymized: false,
  };

  const scoreRes = computeLeadScore(baseLead, 0, {
    amountThreshold: db.settings.scoreAmountThreshold,
  });
  const created = {
    ...baseLead,
    score: scoreRes.score,
    scoreCategory: scoreRes.category,
  };

  db.leads.unshift(created);
  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Utilisateur',
    action: duplicate ? 'CREATION_LEAD_FORCEE' : 'CREATION_LEAD',
    entityType: 'LEAD',
    entityId: created.id,
    entityLabel: created.company,
    before: null,
    after: { company: created.company, estimatedAmount: created.estimatedAmount },
    createdAt: now,
  });
  saveMockDb(db);
  return created;
}

export async function mockUpdateLead(id, payload, actor) {
  await simulateLatency(110);
  const db = getMockDb();
  const idx = db.leads.findIndex((l) => l.id === id);
  if (idx === -1) throwMockError(404, 'Lead introuvable.');
  const current = db.leads[idx];

  if (actor?.role !== ROLES.ADMIN && current.assigneeId !== actor?.id) {
    throwMockError(403, 'Modification non autorisée.');
  }
  if (payload.version !== undefined && Number(payload.version) !== current.version) {
    throwMockError(
      409,
      'Ce lead a été modifié entre-temps par un autre utilisateur. Rechargez la fiche pour continuer.',
      { conflictVersion: current.version },
    );
  }

  const nextEmail =
    payload.email !== undefined ? payload.email.trim().toLowerCase() : current.email;
  const nextPhone =
    payload.phone !== undefined
      ? payload.phone
        ? normalizePhoneMA(payload.phone)
        : ''
      : current.phone;

  const duplicate = findDuplicateLead(db, { email: nextEmail, phone: nextPhone }, id);
  if (duplicate) {
    if (!payload.forceDuplicate || actor?.role !== ROLES.ADMIN) {
      throwMockError(
        409,
        `Un lead existant correspond déjà à cet email ou téléphone (${duplicate.company}).`,
        { existingLead: duplicate },
      );
    }
  }

  const nextLead = {
    ...current,
    firstName: payload.firstName ?? current.firstName,
    lastName: payload.lastName ?? current.lastName,
    assigneeId:
      payload.assigneeId !== undefined ? payload.assigneeId || null : current.assigneeId,
    company: payload.company ?? current.company,
    email: nextEmail,
    phone: nextPhone,
    city: payload.city ?? current.city,
    country: payload.country ?? current.country,
    source: payload.source ?? current.source,
    estimatedAmount:
      payload.estimatedAmount !== undefined
        ? Number(payload.estimatedAmount)
        : current.estimatedAmount,
    notes: payload.notes ?? current.notes,
    version: current.version + 1,
    updatedAt: new Date().toISOString(),
  };

  const scoreRes = computeLeadScore(nextLead, nextLead.outboundCount || 0, {
    amountThreshold: db.settings.scoreAmountThreshold,
  });
  nextLead.score = scoreRes.score;
  nextLead.scoreCategory = scoreRes.category;
  db.leads[idx] = nextLead;

  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Utilisateur',
    action: duplicate ? 'MODIFICATION_LEAD_FORCEE' : 'MODIFICATION_LEAD',
    entityType: 'LEAD',
    entityId: id,
    entityLabel: nextLead.company,
    before: { company: current.company, estimatedAmount: current.estimatedAmount },
    after: { company: nextLead.company, estimatedAmount: nextLead.estimatedAmount },
    createdAt: nextLead.updatedAt,
  });

  saveMockDb(db);
  return nextLead;
}

export async function mockAnonymizeLead(id, actor) {
  await simulateLatency(120);
  if (actor?.role !== ROLES.ADMIN) {
    throwMockError(403, 'Seul un administrateur peut anonymiser un lead.');
  }
  const db = getMockDb();
  const idx = db.leads.findIndex((l) => l.id === id);
  if (idx === -1) throwMockError(404, 'Lead introuvable.');
  const current = db.leads[idx];
  const now = new Date().toISOString();

  db.leads[idx] = {
    ...current,
    firstName: 'Contact',
    lastName: 'Anonymisé',
    email: `anon-${id}@anonymise.local`,
    phone: '',
    notes: 'Données personnelles anonymisées par un administrateur.',
    isAnonymized: true,
    version: current.version + 1,
    updatedAt: now,
  };
  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor.id,
    actorName: `${actor.firstName} ${actor.lastName}`,
    action: 'ANONYMISATION_CNDP',
    entityType: 'LEAD',
    entityId: id,
    entityLabel: current.company,
    before: { email: current.email, phone: current.phone },
    after: { isAnonymized: true },
    createdAt: now,
  });
  saveMockDb(db);
  return db.leads[idx];
}

export async function mockDeleteLead(id, actor) {
  await simulateLatency(100);
  if (actor?.role !== ROLES.ADMIN) {
    throwMockError(403, 'Seul un administrateur peut supprimer un lead.');
  }
  const db = getMockDb();
  const idx = db.leads.findIndex((l) => l.id === id);
  if (idx === -1) throwMockError(404, 'Lead introuvable.');
  const current = db.leads[idx];
  db.leads.splice(idx, 1);
  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Utilisateur',
    action: 'SUPPRESSION_LEAD',
    entityType: 'LEAD',
    entityId: id,
    entityLabel: current.company,
    before: { company: current.company, stage: getStageMeta(current.stageId).label },
    after: null,
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return { deleted: true };
}
