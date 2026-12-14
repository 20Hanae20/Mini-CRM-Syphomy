import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency } from '../../../shared/api/httpClient.js';

export async function mockGetNotifications(userId) {
  await simulateLatency(50);
  const db = getMockDb();
  return db.notifications
    .filter((n) => n.userId === userId)
    .sort((a, b) => new Date(b.createdAt).getTime() - new Date(a.createdAt).getTime());
}

export async function mockMarkNotificationRead(notifId, userId) {
  await simulateLatency(40);
  const db = getMockDb();
  db.notifications = db.notifications.map((n) =>
    n.id === notifId && (!userId || n.userId === userId) ? { ...n, read: true } : n,
  );
  saveMockDb(db);
  return db.notifications.filter((n) => n.userId === userId);
}

export async function mockMarkAllNotificationsRead(userId) {
  await simulateLatency(50);
  const db = getMockDb();
  db.notifications = db.notifications.map((n) =>
    n.userId === userId ? { ...n, read: true } : n,
  );
  saveMockDb(db);
  return db.notifications.filter((n) => n.userId === userId);
}
