import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ROLES } from '../../../shared/theme/tokens.js';
import { classifyFollowUp } from '../../../shared/utils/pipelineRules.js';

export async function mockListFollowUpsAndTasks(actor) {
  await simulateLatency(100);
  const db = getMockDb();
  const isAdmin = actor?.role === ROLES.ADMIN;
  const now = new Date();

  const followUps = db.followUps
    .filter((f) => isAdmin || f.userId === actor?.id)
    .map((f) => {
      const lead = db.leads.find((l) => l.id === f.leadId);
      const user = db.users.find((u) => u.id === f.userId);
      return {
        ...f,
        bucket: classifyFollowUp(f, now),
        leadCompany: lead?.company || 'Lead supprimé',
        leadContact: lead ? `${lead.firstName} ${lead.lastName}` : '',
        ownerName: user ? `${user.firstName} ${user.lastName}` : '—',
      };
    });

  const tasks = db.tasks
    .filter((t) => isAdmin || t.userId === actor?.id)
    .map((t) => {
      const lead = db.leads.find((l) => l.id === t.leadId);
      return {
        ...t,
        bucket: classifyFollowUp(t, now),
        leadCompany: lead?.company || 'Général',
      };
    });

  return {
    followUps,
    tasks,
    leads: (isAdmin ? db.leads : db.leads.filter((l) => l.assigneeId === actor?.id)).slice(0, 40),
  };
}

export async function mockCompleteFollowUp(id, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  const idx = db.followUps.findIndex((f) => f.id === id);
  if (idx === -1) throwMockError(404, 'Relance introuvable.');
  if (actor?.role !== ROLES.ADMIN && db.followUps[idx].userId !== actor?.id) {
    throwMockError(403, 'Action non autorisée.');
  }
  db.followUps[idx] = {
    ...db.followUps[idx],
    status: 'DONE',
    completedAt: new Date().toISOString(),
  };
  saveMockDb(db);
  return db.followUps[idx];
}

export async function mockCreateTask(payload, actor) {
  await simulateLatency(100);
  const db = getMockDb();
  if (!payload.title?.trim()) throwMockError(422, 'Le titre de la tâche est requis.');
  const task = {
    id: `task-${Date.now()}`,
    leadId: payload.leadId || db.leads[0]?.id || null,
    userId: actor?.id || 'usr-1',
    title: payload.title.trim(),
    dueAt: new Date(payload.dueAt || Date.now() + 86400000).toISOString(),
    status: 'TODO',
  };
  db.tasks.unshift(task);
  saveMockDb(db);
  return task;
}

export async function mockToggleTask(id, actor) {
  await simulateLatency(80);
  const db = getMockDb();
  const idx = db.tasks.findIndex((t) => t.id === id);
  if (idx === -1) throwMockError(404, 'Tâche introuvable.');
  if (actor?.role !== ROLES.ADMIN && db.tasks[idx].userId !== actor?.id) {
    throwMockError(403, 'Action non autorisée.');
  }
  const nextStatus = db.tasks[idx].status === 'DONE' ? 'TODO' : 'DONE';
  db.tasks[idx] = { ...db.tasks[idx], status: nextStatus };
  saveMockDb(db);
  return db.tasks[idx];
}

export async function mockRescheduleFollowUp(id, dueAt, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  const idx = db.followUps.findIndex((f) => f.id === id);
  if (idx === -1) throwMockError(404, 'Relance introuvable.');
  if (actor?.role !== ROLES.ADMIN && db.followUps[idx].userId !== actor?.id) {
    throwMockError(403, 'Action non autorisée.');
  }
  const parsed = new Date(dueAt);
  if (!dueAt || Number.isNaN(parsed.getTime())) {
    throwMockError(422, 'Veuillez saisir une date d’échéance valide.');
  }
  db.followUps[idx] = {
    ...db.followUps[idx],
    dueAt: parsed.toISOString(),
  };
  saveMockDb(db);
  return db.followUps[idx];
}

export async function mockUpdateTask(id, payload, actor) {
  await simulateLatency(90);
  const db = getMockDb();
  const idx = db.tasks.findIndex((t) => t.id === id);
  if (idx === -1) throwMockError(404, 'Tâche introuvable.');
  if (actor?.role !== ROLES.ADMIN && db.tasks[idx].userId !== actor?.id) {
    throwMockError(403, 'Action non autorisée.');
  }
  const nextTitle = payload?.title !== undefined ? String(payload.title).trim() : db.tasks[idx].title;
  if (!nextTitle) throwMockError(422, 'Le titre de la tâche est requis.');
  const nextDue =
    payload?.dueAt !== undefined && payload.dueAt !== ''
      ? new Date(payload.dueAt)
      : new Date(db.tasks[idx].dueAt);
  if (Number.isNaN(nextDue.getTime())) {
    throwMockError(422, 'Veuillez saisir une date d’échéance valide.');
  }
  db.tasks[idx] = {
    ...db.tasks[idx],
    title: nextTitle,
    leadId: payload?.leadId !== undefined ? payload.leadId : db.tasks[idx].leadId,
    dueAt: nextDue.toISOString(),
  };
  saveMockDb(db);
  return db.tasks[idx];
}

export async function mockDeleteTask(id, actor) {
  await simulateLatency(80);
  const db = getMockDb();
  const idx = db.tasks.findIndex((t) => t.id === id);
  if (idx === -1) throwMockError(404, 'Tâche introuvable.');
  if (actor?.role !== ROLES.ADMIN && db.tasks[idx].userId !== actor?.id) {
    throwMockError(403, 'Action non autorisée.');
  }
  db.tasks.splice(idx, 1);
  saveMockDb(db);
  return { deleted: true };
}
