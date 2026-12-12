import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ASSIGNMENT_MODES, STAGE_IDS } from '../../../shared/theme/tokens.js';

export function pickNextAssignee(db, mode) {
  const activeCommercials = db.users.filter(
    (u) => u.role === 'ROLE_COMMERCIAL' && u.isActive,
  );
  if (activeCommercials.length === 0) return null;

  if (mode === ASSIGNMENT_MODES.ROUND_ROBIN) {
    const idx = (db.settings.roundRobinCursor || 0) % activeCommercials.length;
    const chosen = activeCommercials[idx];
    db.settings.roundRobinCursor = (idx + 1) % activeCommercials.length;
    return chosen.id;
  }

  if (mode === ASSIGNMENT_MODES.LOAD_BALANCING) {
    const counts = activeCommercials.map((u) => ({
      id: u.id,
      activeCount: db.leads.filter(
        (l) => l.assigneeId === u.id && l.stageId <= STAGE_IDS.PROPOSITION,
      ).length,
    }));
    counts.sort((a, b) => a.activeCount - b.activeCount);
    return counts[0].id;
  }

  return null;
}

export async function mockGetAssignmentOverview() {
  await simulateLatency(90);
  const db = getMockDb();
  const commercials = db.users
    .filter((u) => u.role === 'ROLE_COMMERCIAL')
    .map((u) => ({
      ...u,
      activeLeads: db.leads.filter(
        (l) => l.assigneeId === u.id && l.stageId <= STAGE_IDS.PROPOSITION,
      ).length,
      totalLeads: db.leads.filter((l) => l.assigneeId === u.id).length,
    }));
  const unassignedLeads = db.leads.filter((l) => !l.assigneeId);

  return {
    mode: db.settings.assignmentMode || ASSIGNMENT_MODES.ROUND_ROBIN,
    commercials,
    unassignedLeads,
  };
}

export async function mockUpdateAssignmentMode(mode, actor) {
  await simulateLatency(100);
  if (!Object.values(ASSIGNMENT_MODES).includes(mode)) {
    throwMockError(422, 'Mode d’assignation invalide.');
  }
  const db = getMockDb();
  const before = { assignmentMode: db.settings.assignmentMode };
  db.settings.assignmentMode = mode;
  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Administrateur',
    action: 'CHANGEMENT_MODE_ASSIGNATION',
    entityType: 'SETTINGS',
    entityId: 'assignment',
    entityLabel: 'Règles d’assignation',
    before,
    after: { assignmentMode: mode },
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return { assignmentMode: mode };
}

export async function mockAssignLead(leadId, assigneeId, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  const idx = db.leads.findIndex((l) => l.id === leadId);
  if (idx === -1) throwMockError(404, 'Lead introuvable.');
  const targetUser = db.users.find((u) => u.id === assigneeId && u.isActive);
  if (!targetUser) throwMockError(422, 'Le commercial sélectionné est inactif ou introuvable.');

  const prevAssignee = db.leads[idx].assigneeId;
  db.leads[idx] = {
    ...db.leads[idx],
    assigneeId,
    updatedAt: new Date().toISOString(),
  };
  db.assignmentHistory.unshift({
    id: `ah-${Date.now()}-${leadId}`,
    leadId,
    fromUserId: prevAssignee,
    toUserId: assigneeId,
    assignedBy: actor?.id || 'usr-1',
    mode: 'MANUAL',
    createdAt: new Date().toISOString(),
  });
  db.notifications.unshift({
    id: `notif-${Date.now()}-${leadId}`,
    userId: assigneeId,
    type: 'LEAD_ASSIGNED',
    title: 'Nouveau lead assigné',
    message: `${db.leads[idx].company} vous a été attribué.`,
    leadId,
    read: false,
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return db.leads[idx];
}

export async function mockBulkAssign(leadIds, assigneeId, modeOverride, actor) {
  await simulateLatency(130);
  const db = getMockDb();
  if (!Array.isArray(leadIds) || leadIds.length === 0) {
    throwMockError(422, 'Sélectionnez au moins un lead à assigner.');
  }

  let count = 0;
  leadIds.forEach((leadId) => {
    const idx = db.leads.findIndex((l) => l.id === leadId);
    if (idx === -1) return;
    const chosenId =
      modeOverride && modeOverride !== ASSIGNMENT_MODES.MANUAL
        ? pickNextAssignee(db, modeOverride)
        : assigneeId;
    if (!chosenId) return;
    const prev = db.leads[idx].assigneeId;
    db.leads[idx] = {
      ...db.leads[idx],
      assigneeId: chosenId,
      updatedAt: new Date().toISOString(),
    };
    db.assignmentHistory.unshift({
      id: `ah-${Date.now()}-${leadId}`,
      leadId,
      fromUserId: prev,
      toUserId: chosenId,
      assignedBy: actor?.id || 'usr-1',
      mode: modeOverride || 'MANUAL_BULK',
      createdAt: new Date().toISOString(),
    });
    count += 1;
  });

  db.auditLogs.unshift({
    id: `aud-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Administrateur',
    action: 'ASSIGNATION_MASSE',
    entityType: 'LEAD',
    entityId: 'bulk',
    entityLabel: `${count} leads`,
    before: { unassigned: count },
    after: { mode: modeOverride || 'MANUAL', assigneeId: assigneeId || 'AUTO' },
    createdAt: new Date().toISOString(),
  });
  saveMockDb(db);
  return { assignedCount: count };
}
