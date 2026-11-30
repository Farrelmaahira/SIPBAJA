/**
 * Notification Domain Type Definitions for SIPBAJA
 */

import type { PaginatedApiResponse } from './api';

export interface NotificationItem {
  id: number;
  user_id?: number;
  judul: string;
  pesan: string;
  channel?: string;
  ref_type?: string | null;
  ref_id?: number | null;
  read_at?: string | null;
  created_at: string;
  waktu_relatif?: string;
  waktu?: string;
  [key: string]: unknown;
}

export type NotificationTab = 'semua' | 'pengingat' | 'status';

export interface NotificationSummaryResponse {
  recent_notifications: NotificationItem[];
  unread_notifications_count: number;
  unread_count: number;
}

export interface NotificationUnreadCountResponse {
  unread_count: number;
}

export interface NotificationListResponse extends PaginatedApiResponse<NotificationItem> {
  unread_count: number;
  unread_notifications_count?: number;
  active_tab: string;
}

export interface NotificationMarkReadResponse {
  id: number;
  read_at: string | null;
}

export interface NotificationMarkAllReadResponse {
  affected: number;
}

export interface SendNotificationPayload {
  user_id: number;
  judul: string;
  pesan: string;
  channel?: string;
  ref_type?: string;
  ref_id?: number;
}
