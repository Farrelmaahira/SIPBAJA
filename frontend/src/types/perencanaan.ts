import type { ApiEnvelope, PaginatedApiResponse } from './api';
import type { CatatanPenolakanData, PermohonanItem } from './permohonan';
import type { DokumenItem } from './dokumen';
import type { NotificationItem } from './notification';

export type { DokumenItem, NotificationItem };

export interface PpkOption {
  id: number;
  nama: string;
  email: string;
}

export interface PerencanaanMakItem {
  id: number;
  nama: string;
  kode?: string | null;
  ppk_user_id?: number | null;
  permohonan_mak_count?: number;
  is_active?: boolean;
  ppk?: PpkOption | null;
}

export type PerencanaanMakRawItem = PerencanaanMakItem;

export type DokumenPermohonanDetail = DokumenItem;

export interface ApprovalHistoryItem {
  id: number | string;
  tahap?: string;
  keputusan?: string;
  status_sebelum?: string | null;
  status_sesudah?: string | null;
  alasan?: string | null;
  catatan?: string | null;
  created_at?: string | null;
  actor?: {
    id: number;
    nama: string;
  } | null;
  Actor?: {
    id: number;
    nama: string;
    Role?: {
      id: number;
      nama: string;
    } | null;
  } | null;
}

export interface OpsiPermohonanMakItem {
  permohonan_mak_id: number;
  mak_id: number;
  kode: string;
  nama: string;
  ppk_user_id: number;
  ppk_nama: string;
}

export interface PerencanaanPengadaanChildItem {
  id: number;
  permohonan_id: number;
  permohonan_mak_id?: number;
  mak_id?: number | null;
  ppk_id?: number | null;
  pp_user_id?: number | null;
  judul?: string | null;
  nilai?: number | string | null;
  nominal?: number | null;
  status: string;
  revisi_ke?: number;
  bisa_ubah_mak?: boolean;
  mak?: PerencanaanMakItem | null;
  Ppk?: PpkOption | null;
  PermohonanMak?: {
    id: number;
    mak_id: number;
    Mak?: PerencanaanMakItem | null;
  } | null;
}

export type PerencanaanPengadaanPaketItem = PerencanaanPengadaanChildItem;

export interface PerencanaanPermohonanMakPivot {
  id: number;
  permohonan_id?: number;
  mak_id: number;
  mak?: PerencanaanMakItem | null;
}

export interface PerencanaanPengajuanDetail {
  permohonan: PermohonanItem & {
    estimasi_anggaran?: number | string | null;
    Approvals?: ApprovalHistoryItem[];
    status_histories?: ApprovalHistoryItem[];
    Pengadaan?: PerencanaanPengadaanChildItem[];
    pengadaan?: PerencanaanPengadaanChildItem[];
    permohonan_mak?: PerencanaanPermohonanMakPivot[];
    unit_nama?: string;
    unit?: {
      id: number;
      nama: string;
    } | null;
    creator?: {
      id: number;
      nama: string;
      email?: string;
      unit?: {
        id: number;
        nama: string;
      } | null;
    } | null;
    Unit?: {
      id: number;
      nama: string;
    } | null;
    unit_kerja?: {
      id: number;
      nama: string;
    } | null;
    Creator?: {
      id: number;
      nama: string;
    } | null;
    pemohon?: {
      id: number;
      nama: string;
    } | null;
    pemohon_user?: {
      id: number;
      nama: string;
      email?: string;
      unit_kerja?: {
        id: number;
        nama: string;
      } | null;
    } | null;
  };
  maks: PerencanaanMakItem[];
  selected_mak_ids: number[];
  approval_perencanaan?: {
    alasan: string | null;
    created_at?: string | null;
  } | null;
  catatan_penolakan?: CatatanPenolakanData | null;
  dokumen?: DokumenPermohonanDetail | null;
  dokumen_permohonan?: DokumenPermohonanDetail[];
  rkakl_active?: DokumenPermohonanDetail | null;
  timeline_stages?: Array<{
    tahap: string;
    label: string;
    status: 'completed' | 'active' | 'rejected' | 'pending';
    keterangan: string;
  }>;
  history?: Array<{
    id: number;
    status_lama?: string | null;
    status_baru: string;
    deskripsi: string;
    actor_nama?: string | null;
    actor_role?: string | null;
    created_at?: string | null;
  }>;
  pengadaan?: PerencanaanPengadaanChildItem[];
  tracking?: {
    id: number;
    nomor_pengadaan: string;
    judul?: string;
    status: string;
    status_label?: string;
    stepper: Array<{
      key: string;
      label: string;
      status: 'selesai' | 'sedang_berlangsung' | 'belum_dimulai';
    }>;
    timeline: Array<{
      id?: number | string;
      tanggal: string;
      keterangan: string;
      actor_nama?: string;
      aktif?: boolean;
    }>;
  } | null;
}

export type PerencanaanPengajuanDetailResponse = ApiEnvelope<PerencanaanPengajuanDetail>;

export interface PerencanaanPengadaanDetail {
  pengadaan: PerencanaanPengadaanChildItem & {
    Permohonan?: PermohonanItem & {
      Unit?: { id: number; nama: string } | null;
    };
  };
  dokumen_pengadaan?: DokumenItem[];
  bisa_ubah_mak: boolean;
  opsi_permohonan_mak: OpsiPermohonanMakItem[];
}

export type PerencanaanPengadaanDetailResponse = ApiEnvelope<PerencanaanPengadaanDetail>;

export interface PerencanaanPengajuanListResponse extends PaginatedApiResponse<PermohonanTerbaruItem> {
  filters?: {
    q?: string;
    search?: string;
    status?: string;
    statuses?: string[];
    bulan?: string | number;
    tahun?: string | number;
    unit_id?: string | number;
  };
}

export interface JenisMakRow {
  id: number;
  kode: string;
  nama: string;
  penanggung_jawab: string;
  digunakan: number;
  updated?: string;
  ppk_user_id: number;
  isActive?: boolean;
}

export interface JenisMakResponse extends PaginatedApiResponse<PerencanaanMakRawItem> {
  ppk_options?: PpkOption[];
  filters?: {
    q?: string;
    status?: string;
  };
}

export interface RkaklActiveDoc {
  id?: number | string;
  nama_asli?: string;
  path?: string;
  versi?: number;
  ukuran_bytes?: number;
  tahun_anggaran?: string | number;
  download_url?: string;
  updated_at?: string;
  created_at?: string;
}

export interface RkaklHistoryItem {
  id: number | string;
  nama_asli?: string;
  filename?: string;
  path?: string;
  meta?: string;
  versi?: number;
  ukuran_bytes?: number;
  tahun_anggaran?: string | number;
  download_url?: string;
  updated_at?: string;
  created_at?: string;
}

export interface RkaklData {
  active_doc?: RkaklActiveDoc | null;
  history?: RkaklHistoryItem[];
  items?: RkaklHistoryItem[];
  tahun?: string | number | null;
}

export type RkaklResponse = ApiEnvelope<RkaklData>;

export interface PerencanaanProfilUser {
  id: number;
  nama: string;
  email: string;
  role_id?: number;
  unit_id?: number | null;
  is_active?: boolean;
  role?: {
    id: number;
    nama: string;
  } | null;
  unit?: {
    id: number;
    nama: string;
  } | null;
  created_at?: string | null;
  updated_at?: string | null;
}

export type PerencanaanProfilResponse = ApiEnvelope<PerencanaanProfilUser>;

export interface PerencanaanDashboardStats {
  total?: number;
  diajukan?: number;
  selesai?: number;
  ditolak?: number;
  tambahan_bulan_ini?: number;
  selesai_bulan_ini?: number;
}

export interface PermohonanTerbaruItem {
  id: number;
  nomor_surat?: string;
  judul?: string;
  created_at?: string;
  estimasi_anggaran?: number;
  status?: string;
  status_label?: string;
  unit_nama?: string;
  unit?: {
    id: number;
    nama: string;
  } | null;
  Unit?: {
    id: number;
    nama: string;
  } | null;
  [key: string]: unknown;
}

export interface StatistikBulananItem {
  bulan: number;
  disetujui: number;
  ditolak: number;
}

export interface StatistikTahunanItem {
  tahun: number;
  disetujui: number;
  ditolak: number;
}

export interface PerencanaanDashboardData {
  stats?: PerencanaanDashboardStats;
  permohonan_terbaru?: PermohonanTerbaruItem[];
  statistik_bulanan?: StatistikBulananItem[];
  statistik_tahunan?: StatistikTahunanItem[];
}

export type PerencanaanDashboardResponse = ApiEnvelope<PerencanaanDashboardData>;
