import { normalizeApiError } from '../../../shared/api/apiError.js';
import { httpClient, isMockMode } from '../../../shared/api/httpClient.js';
import {
  mockGetNotifications,
  mockMarkAllNotificationsRead,
  mockMarkNotificationRead,
} from '../mocks/notificationsMock.js';

export const notificationsService = {
  async list(userId) {
    try {
      if (isMockMode()) return await mockGetNotifications(userId);
      const { data } = await httpClient.get('/notifications');
      return data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async markAsRead(notifId, userId) {
    try {
      if (isMockMode()) return await mockMarkNotificationRead(notifId, userId);
      const { data } = await httpClient.patch(`/notifications/${notifId}/read`);
      return data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },

  async markAllAsRead(userId) {
    try {
      if (isMockMode()) return await mockMarkAllNotificationsRead(userId);
      const { data } = await httpClient.post('/notifications/read-all');
      return data;
    } catch (err) {
      throw normalizeApiError(err);
    }
  },
};
