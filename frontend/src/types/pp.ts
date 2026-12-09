import type { ApiEnvelope, PaginatedApiResponse } from './api';
import type { DokumenItem } from './dokumen';
import type { NotificationItem } from './notification';

export type { DokumenItem, NotificationItem };
export type PpDokumenItem = DokumenItem;

export interface PpApprovalItem {
  id: number;
  permohonan_id?: number;
  user_id?: number;
  role?: string;
  status: string;
  catatan?: string | null;
  created_at?: string;
  [key: string]: unknown;
}

export interface PpPaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface PpDashboardStats {
  total?: number;
  menunggu?: number;
  disetujui?: number;
  ditolak?: number;
}

export interface PpChartMonthlyItem {
  bulan: string;
  bulan_angka?: number;
  disetujui: number;
  ditolak: number;
}

export interface PpChartData {
  tahun?: number;
  data?: PpChartMonthlyItem[];
  total_disetujui?: number;
  total_ditolak?: number;
}

export interface PpUnitInfo {
  id?: number;
  nama?: string;
}

export interface PpPermohonanInfo {
  id?: number;
  nomor_surat?: string;
  judul?: string;
  deskripsi?: string;
  estimasi_anggaran?: number | string;
  nominal?: number | string;
  created_at?: string;
  unit?: PpUnitInfo | null;
  Unit?: PpUnitInfo | null;
}

export interface PpMakItem {
  id: number;
  kode?: string | null;
  nama: string;
}

export interface PpPengadaanItem {
  id: number;
  nomor_pengadaan?: string;
  nomor_permohonan?: string;
  judul?: string;
  unit_nama?: string;
  estimasi_anggaran?: number | null;
  tanggal_pengingat?: string | null;
  status_label?: string;
  permohonan_id?: number;
  permohonan_mak_id?: number;
  nominal?: number | string;
  status?: string;
  revisi_ke?: number;
  created_at?: string;
  permohonan?: PpPermohonanInfo | null;
  Permohonan?: PpPermohonanInfo | null;
  ppk?: {
    id?: number;
    nama?: string;
    email?: string;
  } | null;
  Ppk?: {
    id?: number;
    nama?: string;
    email?: string;
  } | null;
  jenis?: {
    id?: number;
    nama?: string;
  } | null;
  Jenis?: {
    id?: number;
    nama?: string;
  } | null;
  metode?: {
    id?: number;
    nama?: string;
  } | null;
  Metode?: {
    id?: number;
    nama?: string;
  } | null;
  level?: {
    id?: number;
    nama?: string;
    perlu_review_pp?: boolean;
  } | null;
  Level?: {
    id?: number;
    nama?: string;
    perlu_review_pp?: boolean;
  } | null;
  kontrak?: {
    id?: number;
    tanggal?: string;
    nomor_kontrak?: string;
    nominal_kontrak?: number | string | null;
  } | null;
  Kontrak?: {
    id?: number;
    tanggal?: string;
    nomor_kontrak?: string;
    nominal_kontrak?: number | string | null;
  } | null;
  penerimaan?: {
    id?: number;
    tanggal_terima?: string;
  } | null;
  Penerimaan?: {
    id?: number;
    tanggal_terima?: string;
  } | null;
  [key: string]: unknown;
}

export interface PpDashboardData {
  stats?: PpDashboardStats;
  chart?: PpChartData;
  pengadaan_perlu_review?: PpPengadaanItem[];
  recent_notifications?: NotificationItem[];
  unread_notifications_count?: number;
}

export type PpDashboardResponse = ApiEnvelope<PpDashboardData>;

export interface PpPengajuanFilterParams {
  q?: string;
  search?: string;
  status?: string;
  statuses?: string[];
  bulan?: string | number;
  tahun?: string | number;
  unit_id?: string | number;
  page?: number;
}

export interface PpPengajuanListResponse extends PaginatedApiResponse<PpPengadaanItem> {
  filters?: PpPengajuanFilterParams;
  recent_notifications?: NotificationItem[];
  unread_notifications_count?: number;
}

export interface PpMemoPermohonanItem extends DokumenItem {
  tahap?: string;
}

export interface PpPengadaanDetailPayload {
  pengadaan?: PpPengadaanItem;
  dokumen_permohonan?: DokumenItem[];
  dokumen_pengadaan?: DokumenItem[];
  memo_permohonan?: PpMemoPermohonanItem[];
  mak_list?: PpMakItem[];
  tracking?: {
    stepper?: Array<{
      key: string;
      label: string;
      status: 'selesai' | 'sedang_berlangsung' | 'belum_dimulai';
    }>;
    timeline?: Array<{
      id?: number | string;
      tanggal: string;
      keterangan: string;
      actor_nama?: string;
      aktif?: boolean;
    }>;
  };
  recent_notifications?: NotificationItem[];
  unread_notifications_count?: number;
}

export type PpPengadaanDetailResponse = ApiEnvelope<PpPengadaanDetailPayload>;

export interface PpDocumentPreviewInfo {
  label?: string;
  category: string;
  filename: string;
  size: string;
  fileUrl?: string;
  downloadUrl?: string;
  download_url?: string;
}
