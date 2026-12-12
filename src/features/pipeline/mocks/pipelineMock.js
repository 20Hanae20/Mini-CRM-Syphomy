import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { PIPELINE_STAGES, ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { getStageMeta, validateStageTransition } from '../../../shared/utils/pipelineRules.js';

export async function mockGetPipelineBoard(actor) {
  await simulateLatency(100);
  const db = getMockDb();
  const visibleLeads =
    actor?.role === ROLES.ADMIN
      ? db.leads
      : db.leads.filter((l) => l.assigneeId === actor?.id);

  const columns = PIPELINE_STAGES.map((stage) => {
    const items = visibleLeads
      .filter((l) => l.stageId === stage.id)
      .sort((a, b) => new Date(b.updatedAt) - new Date(a.updatedAt));
    const totalAmount = items.reduce((sum, l) => sum + Number(l.estimatedAmount || 0), 0);
    return {
      ...stage,
      items,
      count: items.length,
      totalAmount,
    };
  });

  return { columns, users: db.users };
}

export async function mockTransitionStage(
  leadId,
  { toStageId, lostReason = '', reopenReason = '', version },
  actor,
) {
  await simulateLatency(110);
  const db = getMockDb();
  const idx = db.leads.findIndex((l) => l.id === leadId);
  if (idx === -1) throwMockError(404, 'Lead introuvable.');
  const lead = db.leads[idx];

  if (actor?.role !== ROLES.ADMIN && lead.assigneeId !== actor?.id) {
    throwMockError(403, 'Transition non autorisée sur ce lead.');
  }

  if (version !== undefined && Number(version) !== lead.version) {
    throwMockError(
      409,
      'Conflit de version : ce lead a été modifié simultanément. Rechargez les données.',
      { conflictVersion: lead.version },
    );
  }

  const check = validateStageTransition({
    fromStageId: lead.stageId,
    toStageId,
    userRole: actor?.role,
    lostReason,
    reopenReason,
  });

  if (!check.allowed) {
    throwMockError(422, check.reason || 'Transition interdite.', {
      requiresReason: check.requiresReason,
      isReopen: check.isReopen,
    });
  }

  const now = new Date().toISOString();
  const prevStageId = lead.stageId;
  const targetId = Number(toStageId);

  const updated = {
    ...lead,
    stageId: targetId,
    lostReason: targetId === STAGE_IDS.PERDU ? lostReason.trim() : targetId < 5 ? null : lead.lostReason,
    version: lead.version + 1,
    updatedAt: now,
    lastActivityAt: now,
    firstContactedAt:
      !lead.firstContactedAt && targetId >= STAGE_IDS.CONTACTE ? now : lead.firstContactedAt,
  };
  db.leads[idx] = updated;

  db.stageHistory.unshift({
    id: `sh-${Date.now()}`,
    leadId,
    fromStageId: prevStageId,
    toStageId: targetId,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Utilisateur',
    reason: targetId === STAGE_IDS.PERDU ? lostReason.trim() : reopenReason?.trim() || '',
    createdAt: now,
  });

  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Utilisateur',
    action: check.isReopen ? 'REOUVERTURE_LEAD' : 'CHANGEMENT_ETAPE',
    entityType: 'LEAD',
    entityId: leadId,
    entityLabel: lead.company,
    before: { stage: getStageMeta(prevStageId).label },
    after: { stage: getStageMeta(targetId).label },
    createdAt: now,
  });

  saveMockDb(db);
  return updated;
}
