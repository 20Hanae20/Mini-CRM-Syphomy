import { getMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency } from '../../../shared/api/httpClient.js';

export async function mockListAuditLogs({ entityType = '', search = '' } = {}) {
  await simulateLatency(90);
  const db = getMockDb();
  const q = search.trim().toLowerCase();
  return db.auditLogs.filter((log) => {
    if (entityType && log.entityType !== entityType) return false;
    if (!q) return true;
    return `${log.actorName} ${log.action} ${log.entityLabel}`.toLowerCase().includes(q);
  });
}
