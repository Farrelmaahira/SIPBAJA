import { api } from './api';
import type { ApiEnvelope } from '../types/api';
import type {
  NotificationItem,
  NotificationListResponse,
  NotificationMarkAllReadResponse,
  NotificationMarkReadResponse,
  NotificationSummaryResponse,
  NotificationUnreadCountResponse,
  SendNotificationPayload,
} from '../types/notification';

/**
 * Service to handle all centralized notification API interactions.
 * Fully decoupled from UI components and handles HTTP requests with AbortSignal support.
 */
export const notificationService = {
  /**
   * Fetch recent notifications summary (top recent items + unread counts).
   */
  async getSummary(limit: number = 5, signal?: AbortSignal): Promise<NotificationSummaryResponse> {
    const response = await api.get<ApiEnvelope<NotificationSummaryResponse>>('/v1/notifications/summary', {
      params: { limit },
      signal,
    });
    return response.data.data;
  },

  /**
   * Fetch total unread notifications count for badge indicators.
   */
  async getUnreadCount(signal?: AbortSignal): Promise<number> {
    const response = await api.get<ApiEnvelope<NotificationUnreadCountResponse>>('/v1/notifications/unread-count', {
      signal,
    });
    return response.data.data.unread_count;
  },

  /**
   * Fetch paginated list of notifications with tab filtering.
   */
  async getNotifications(
    tab: string = 'semua',
    page: number = 1,
    perPage: number = 10,
    signal?: AbortSignal
  ): Promise<NotificationListResponse> {
    const response = await api.get<NotificationListResponse>('/v1/notifications', {
      params: {
        tab,
        page,
        per_page: perPage,
      },
      signal,
    });
    return response.data;
  },

  /**
   * Mark a single notification as read.
   */
  async markAsRead(id: number | string): Promise<{ message: string; data: NotificationMarkReadResponse }> {
    const response = await api.post<ApiEnvelope<NotificationMarkReadResponse>>(`/v1/notifications/${id}/read`);
    return {
      message: response.data.message,
      data: response.data.data,
    };
  },

  /**
   * Mark all unread notifications as read.
   */
  async markAllAsRead(): Promise<{ message: string; affected: number }> {
    const response = await api.post<ApiEnvelope<NotificationMarkAllReadResponse>>('/v1/notifications/read-all');
    return {
      message: response.data.message,
      affected: response.data.data.affected,
    };
  },

  /**
   * Delete a notification item.
   */
  async deleteNotification(id: number | string): Promise<{ message: string }> {
    const response = await api.delete<ApiEnvelope<null>>(`/v1/notifications/${id}`);
    return {
      message: response.data.message,
    };
  },

  /**
   * Send a new notification (admin or programmatic notification trigger).
   */
  async sendNotification(
    payload: SendNotificationPayload
  ): Promise<{ message: string; notification: NotificationItem }> {
    const response = await api.post<ApiEnvelope<NotificationItem>>(
      '/v1/notifications',
      payload
    );
    return {
      message: response.data.message,
      notification: response.data.data,
    };
  },
};

export default notificationService;
