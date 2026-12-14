import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ROLES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeLeadScore } from '../../../shared/utils/pipelineRules.js';

export async function mockCreateInteraction(leadId, payload, actor) {
  await simulateLatency(110);
  const db = getMockDb();
  const leadIdx = db.leads.findIndex((l) => l.id === leadId);
  if (leadIdx === -1) throwMockError(404, 'Lead introuvable.');
  const lead = db.leads[leadIdx];

  if (actor?.role !== ROLES.ADMIN && lead.assigneeId !== actor?.id) {
    throwMockError(403, 'Action non autorisée sur ce lead.');
  }

  const now = new Date().toISOString();
  const type = payload.type || 'NOTE';
  const direction = type === 'NOTE' ? 'INTERNAL' : payload.direction || 'OUTBOUND';

  const interaction = {
    id: `int-${Date.now()}`,
    leadId,
    userId: actor?.id || 'usr-1',
    type,
    direction,
    summary: payload.summary.trim(),
    createdAt: now,
  };
  db.interactions.unshift(interaction);

  // Règle métier : un appel ou email sortant sur un lead « Nouveau » le passe à « Contacté »
  let nextStageId = lead.stageId;
  let firstContactedAt = lead.firstContactedAt;
  if (
    lead.stageId === STAGE_IDS.NOUVEAU &&
    direction === 'OUTBOUND' &&
    (type === 'CALL' || type === 'EMAIL')
  ) {
    nextStageId = STAGE_IDS.CONTACTE;
    if (!firstContactedAt) firstContactedAt = now;
    db.stageHistory.unshift({
      id: `sh-${Date.now()}`,
      leadId,
      fromStageId: STAGE_IDS.NOUVEAU,
      toStageId: STAGE_IDS.CONTACTE,
      actorId: actor?.id || 'usr-1',
      actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Commercial',
      reason: 'Transition automatique suite à une interaction sortante',
      createdAt: now,
    });
  }

  const nextOutbound = direction === 'OUTBOUND' ? (lead.outboundCount || 0) + 1 : lead.outboundCount || 0;
  const updatedBase = {
    ...lead,
    stageId: nextStageId,
    firstContactedAt,
    lastActivityAt: now,
    updatedAt: now,
    outboundCount: nextOutbound,
  };
  const scoreRes = computeLeadScore(updatedBase, nextOutbound, {
    amountThreshold: db.settings.scoreAmountThreshold,
  });
  db.leads[leadIdx] = {
    ...updatedBase,
    score: scoreRes.score,
    scoreCategory: scoreRes.category,
  };

  // Relance optionnelle associée
  if (payload.followUpDueAt) {
    db.followUps.unshift({
      id: `fu-${Date.now()}`,
      interactionId: interaction.id,
      leadId,
      userId: actor?.id || lead.assigneeId || 'usr-1',
      note: payload.followUpNote?.trim() || `Relance suite à ${type.toLowerCase()}`,
      dueAt: new Date(payload.followUpDueAt).toISOString(),
      completedAt: null,
      status: 'PENDING',
    });
  }

  saveMockDb(db);
  return { interaction, lead: db.leads[leadIdx] };
}

export async function mockDeleteInteraction(interactionId, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  const idx = db.interactions.findIndex((i) => i.id === interactionId);
  if (idx === -1) throwMockError(404, 'Interaction introuvable.');
  const target = db.interactions[idx];
  if (actor?.role !== ROLES.ADMIN && target.userId !== actor?.id) {
    throwMockError(403, 'Suppression refusée.');
  }
  db.interactions.splice(idx, 1);
  saveMockDb(db);
  return { deleted: true };
}
