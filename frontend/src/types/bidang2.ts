import type { ApiEnvelope, PaginatedApiResponse } from './api';

export interface Bidang2PermohonanMakItem {
  id: number | string;
  kode: string;
  nama: string;
  ppk_nama?: string | null;
  [key: string]: unknown;
}

export interface Bidang2DokumenItem {
  id: number | string;
  nama_asli: string;
  ukuran_bytes: number;
  mime_type: string;
  download_url: string;
  [key: string]: unknown;
}

export interface CatatanPerencanaanData {
  pemeriksa_nama?: string | null;
  pemeriksa_peran?: string | null;
  tanggal?: string | null;
  created_at?: string | null;
  catatan?: string | null;
  [key: string]: unknown;
}

export interface RkaklAktifInfo {
  versi: number;
  nama_asli: string;
  updated_at: string;
  download_url: string;
  [key: string]: unknown;
}

export interface KeputusanBidang2Data {
  id?: number | string;
  keputusan: 'disetujui' | 'ditolak' | string;
  alasan?: string | null;
  memo?: Bidang2DokumenItem | null;
  decided_at?: string | null;
  [key: string]: unknown;
}

export interface Bidang2DetailPengajuan {
  id: number | string;
  nomor_surat: string;
  judul: string;
  ringkasan_tujuan: string;
  unit_nama: string;
  estimasi_anggaran: number;
  revisi_ke: number;
  status: string;
  tanggal_pengajuan: string;
  created_at?: string | null;
  is_mak_determined?: boolean;
  mak_list: Bidang2PermohonanMakItem[];
  dokumen: Bidang2DokumenItem | null;
  catatan_perencanaan: CatatanPerencanaanData;
  rkakl_aktif: RkaklAktifInfo;
  keputusan_bidang2?: KeputusanBidang2Data | null;
  [key: string]: unknown;
}

export type Bidang2DetailApiResponse = ApiEnvelope<Bidang2DetailPengajuan>;

export interface Bidang2PengajuanListItem {
  id: number | string;
  nomor_surat?: string | null;
  judul?: string | null;
  unit_id?: number | string;
  unit_nama?: string;
  created_at?: string | null;
  tanggal_pengajuan?: string | null;
  estimasi_anggaran?: number | string | null;
  status?: string | null;
  catatan_perencanaan?: CatatanPerencanaanData | null;
  dokumen?: Bidang2DokumenItem | null;
  [key: string]: unknown;
}

export interface Bidang2PengajuanListFilters {
  status: string;
  search: string;
}

export type Bidang2PengajuanListResponse = PaginatedApiResponse<Bidang2PengajuanListItem> & {
  filters?: Bidang2PengajuanListFilters;
};

export interface Bidang2PengadaanListItem {
  id: number;
  nomor_pengadaan: string;
  nomor_permohonan: string;
  judul: string;
  unit_nama: string;
  nominal: number;
  status: string;
  status_label?: string;
  created_at?: string | null;
  [key: string]: unknown;
}

export interface Bidang2PengadaanListFilters {
  search: string;
  status: string;
  statuses: string[];
}

export type Bidang2PengadaanListResponse = PaginatedApiResponse<Bidang2PengadaanListItem> & {
  filters?: Bidang2PengadaanListFilters;
};

export type Bidang2MutationResponse = ApiEnvelope<unknown>;

export interface Bidang2RkaklActiveDoc {
  id: number;
  nama_asli: string;
  ukuran_bytes: number;
  versi: number;
  tahun_anggaran: number;
  nomor_dokumen: string;
  perihal: string;
  tanggal?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  diperbarui_oleh: string;
  status: string;
  total_halaman: number;
  download_url: string;
  view_url: string;
}

export interface Bidang2RkaklData {
  active_doc: Bidang2RkaklActiveDoc | null;
  history: unknown[];
}

export type Bidang2RkaklApiResponse = ApiEnvelope<Bidang2RkaklData>;

