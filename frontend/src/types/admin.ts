import type { PaginatedApiResponse } from './api';

export interface AdminStatItem {
  label: string;
  value: number;
  unit: string;
  variant?: 'primary' | 'info' | 'success' | 'warning' | 'danger';
}

export interface AdminRecentUser {
  id: number;
  nama: string;
  email: string;
  role: string;
  unit: string;
  is_active: boolean;
  status: 'aktif' | 'nonaktif';
  created_at?: string | null;
  [key: string]: unknown;
}

export interface AdminDashboardData {
  stats: AdminStatItem[];
  recent_users: AdminRecentUser[];
}

export interface AdminUserItem {
  id: number;
  nama: string;
  email: string;
  role_id: number;
  role_nama?: string | null;
  role?: {
    id: number;
    nama: string;
  } | null;
  unit_id: number | null;
  unit_nama?: string | null;
  unit?: {
    id: number;
    nama: string;
  } | null;
  is_active: boolean;
  status: 'aktif' | 'nonaktif';
  created_at?: string | null;
  updated_at?: string | null;
  [key: string]: unknown;
}

export interface AdminUnitItem {
  id: number;
  nama: string;
  kode?: string;
  users_count?: number;
  is_active: boolean;
  status?: 'aktif' | 'nonaktif' | string;
  created_at?: string | null;
  updated_at?: string | null;
  [key: string]: unknown;
}

export interface AdminMakItem {
  id: number;
  kode: string;
  nama: string;
  ppk_user_id?: number | null;
  ppk?: {
    id: number;
    nama: string;
    email: string;
  } | null;
  permohonan_mak_count?: number;
  is_active: boolean;
  status?: string;
  [key: string]: unknown;
}

export interface AdminRoleItem {
  id: number;
  nama: string;
  deskripsi?: string;
  users_count?: number;
  permissions_count?: number;
  is_active: boolean;
  status?: 'aktif' | 'nonaktif' | string;
  created_at?: string | null;
  updated_at?: string | null;
  [key: string]: unknown;
}

export interface AdminPermissionItem {
  id: number;
  kode: string;
  nama?: string;
}

export interface RolePermissionMatrixData {
  roles: Array<{ id: number; nama: string }>;
  grouped_permissions: Record<string, AdminPermissionItem[]>;
  assignments: Record<number, number[]>;
  selected_role_id: number;
}

export interface AdminPaginationMeta {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
}

export interface AdminPenggunaResponse extends PaginatedApiResponse<AdminUserItem> {
  roles: Array<{ id: number; nama: string }>;
  units: Array<{ id: number; nama: string }>;
  filters: { q: string; statuses?: string[] };
}

export interface AdminUnitKerjaResponse extends PaginatedApiResponse<AdminUnitItem> {
  filters: { q: string; statuses?: string[] };
}

export interface AdminMakResponse extends PaginatedApiResponse<AdminMakItem> {
  ppk_options: PpkOptionUser[];
  filters: { q: string; statuses?: string[] };
}

export interface AdminRoleResponse extends PaginatedApiResponse<AdminRoleItem> {
  filters: { q: string; statuses?: string[] };
}

export interface PenggunaFormData {
  nama?: string;
  email?: string;
  password?: string;
  role_id?: string | number;
  unit_id?: string | number;
  [key: string]: unknown;
}

export interface MakRowItem {
  id: number;
  nama: string;
  kode?: string;
  ppk_user_id?: number | null;
  ppk?: {
    id?: number;
    nama?: string;
    email?: string;
  } | null;
  permohonan_mak_count?: number;
  is_active?: boolean;
  status?: string;
  [key: string]: unknown;
}

export interface PpkOptionUser {
  id: number;
  nama: string;
  email: string;
  [key: string]: unknown;
}

export interface UnitKerjaItem {
  id?: number | string;
  nama: string;
  users_count?: number;
  is_active?: boolean;
  status?: 'aktif' | 'nonaktif' | string;
  [key: string]: unknown;
}

export interface UnitKerjaFormData {
  nama: string;
  [key: string]: unknown;
}

export interface UnitKerjaFormState {
  data: UnitKerjaFormData;
  setData: (key: any, value?: any) => void;
  errors: Record<string, string | undefined>;
  processing: boolean;
}

export interface RoleRowItem {
  id: number;
  nama: string;
  permissions_count?: number;
  users_count?: number;
  is_active?: boolean;
  status?: 'aktif' | 'nonaktif' | string;
  [key: string]: unknown;
}

export interface AdminMetodePengadaanItem {
  id: number;
  nama: string;
  is_active: boolean;
  status?: 'aktif' | 'nonaktif' | string;
  pengadaan_count?: number;
  [key: string]: unknown;
}

export interface AdminMetodePengadaanResponse extends PaginatedApiResponse<AdminMetodePengadaanItem> {
  filters: { q: string; statuses?: string[] };
}

export interface MetodePengadaanFormData {
  nama: string;
  is_active?: boolean;
  [key: string]: unknown;
}

export interface MetodePengadaanFormState {
  data: MetodePengadaanFormData;
  setData: (key: any, value?: any) => void;
  errors: Record<string, string | undefined>;
  processing: boolean;
}
