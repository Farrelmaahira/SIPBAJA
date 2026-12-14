import type { PaginatedApiResponse } from './api';

export interface PerlengkapanPengadaanItem {
  id: number | string;
  nomor_pengadaan: string;
  nomor_permohonan: string;
  judul: string;
  diajukan_oleh: string;
  nilai_pengajuan: number;
  tanggal_pengingat?: string | null;
  status: string;
  status_label?: string;
  has_dokumen_pembayaran?: boolean;
  has_penerimaan?: boolean;
  [key: string]: unknown;
}

export interface PerlengkapanDashboardSummary {
  total_pengadaan_masuk: number;
}

export interface PerlengkapanDashboardData {
  summary: PerlengkapanDashboardSummary;
  pengadaan_masuk: PerlengkapanPengadaanItem[];
}

export type PerlengkapanPengadaanListResponse = PaginatedApiResponse<PerlengkapanPengadaanItem>;

export interface PerlengkapanTrackingStep {
  key: string;
  label: string;
  status: 'selesai' | 'sedang_berlangsung' | 'belum_dimulai';
}

export interface PerlengkapanTimelineItem {
  id?: number | string;
  tanggal: string;
  keterangan: string;
  actor_nama?: string;
  aktif?: boolean;
}

export interface PerlengkapanDokumenItem {
  id: number | string;
  nama: string;
  label?: string;
  tipe: string;
  ukuran: string;
  ukuran_bytes?: number;
  url: string;
}

export interface PerlengkapanVendorInfo {
  nama: string;
  dokumen: PerlengkapanDokumenItem[];
}

export interface PerlengkapanPenerimaanInfo {
  id: number | string;
  tanggal_terima: string | null;
  diterima_oleh: string;
  dokumen_barang: PerlengkapanDokumenItem[];
  dokumentasi_foto: PerlengkapanDokumenItem[];
}

export interface PerlengkapanPengadaanDetail {
  id: number | string;
  nomor_pengadaan: string;
  nomor_permohonan: string;
  tanggal_pengajuan: string | null;
  judul: string;
  diajukan_oleh: string;
  nominal: number;
  nominal_kontrak?: number | null;
  status: string;
  status_label?: string;
  vendor: PerlengkapanVendorInfo;
  tracking: {
    stepper: PerlengkapanTrackingStep[];
    timeline: PerlengkapanTimelineItem[];
  };
  penerimaan?: PerlengkapanPenerimaanInfo | null;
  has_dokumen_pembayaran?: boolean;
}
