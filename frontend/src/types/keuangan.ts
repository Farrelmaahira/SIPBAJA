import type { PaginatedApiResponse } from './api';

export interface KeuanganPengadaanItem {
  id: number | string;
  nomor_pengadaan: string;
  nomor_permohonan: string;
  judul: string;
  diajukan_oleh: string;
  nilai_pengajuan: number;
  tanggal_pengingat?: string | null;
  status: string;
  status_label: string;
  [key: string]: unknown;
}

export interface KeuanganDashboardSummary {
  total_menunggu_pembayaran: number;
}

export interface KeuanganDashboardData {
  summary: KeuanganDashboardSummary;
  pengadaan_menunggu_pembayaran: KeuanganPengadaanItem[];
}

export type KeuanganPengadaanListResponse = PaginatedApiResponse<KeuanganPengadaanItem>;

export interface KeuanganTrackingStep {
  key: string;
  label: string;
  status: 'selesai' | 'sedang_berlangsung' | 'belum_dimulai';
}

export interface KeuanganTimelineItem {
  id?: number | string;
  tanggal: string;
  keterangan: string;
  actor_nama?: string;
  aktif?: boolean;
}

export interface KeuanganDokumenItem {
  id: number | string;
  tipe: string;
  nama: string;
  ukuran: string;
  ukuran_bytes?: number;
  url: string;
  is_image?: boolean;
  kategori?: 'permohonan' | 'pengadaan' | 'pembelian' | 'pembayaran' | 'vendor' | string;
}

export interface KeuanganDokumenKategoriGroup {
  label: string;
  deskripsi: string;
  items: KeuanganDokumenItem[];
  verifikasi_pp?: string;
  persetujuan_ppk?: string;
}

export interface KeuanganDokumenKategoriMap {
  permohonan: KeuanganDokumenKategoriGroup;
  pengadaan: KeuanganDokumenKategoriGroup;
  pembelian: KeuanganDokumenKategoriGroup;
  pembayaran: KeuanganDokumenKategoriGroup;
  vendor: KeuanganDokumenKategoriGroup;
}

export interface KeuanganMakItem {
  kode: string;
  nama: string;
  penanggung_jawab: string;
}

export interface KeuanganInformasiPengadaan {
  no_pengadaan: string;
  jenis_pengadaan: string;
  nominal_estimasi: number;
  verifikasi_pp: string;
  nomor_permohonan: string;
  metode_pengadaan: string;
  biaya_riil: number;
  persetujuan_ppk: string;
  tanggal_pengajuan: string | null;
  level_pengadaan: string;
  nama_vendor: string;
  status_pengadaan: string;
  status_label: string;
}

export interface KeuanganBuktiBayarItem {
  id: number | string;
  nama: string;
  ukuran: string;
  url: string;
  tanggal_pembayaran?: string;
  tanggal_pembayaran_formatted?: string;
}

export interface BuktiBayarFormItem {
  id: string;
  tanggal_pembayaran: string;
  file: File | null;
  existing_file?: KeuanganBuktiBayarItem | null;
}

export interface KeuanganPembayaranDetail {
  status: string;
  status_label?: string;
  tanggal_pembayaran?: string | null;
  can_input_pembayaran?: boolean;
  dokumen_bukti_bayar?: KeuanganBuktiBayarItem[];
}

export interface KeuanganPengadaanDetail {
  id: number | string;
  nomor_pengadaan: string;
  nomor_permohonan: string;
  judul: string;
  unit_pemohon: string;
  tanggal_pengajuan: string | null;
  tanggal_pengingat: string | null;
  status: string;
  status_label: string;
  informasi_pengadaan: KeuanganInformasiPengadaan;
  tracking_proses: {
    stepper: KeuanganTrackingStep[];
    timeline: KeuanganTimelineItem[];
  };
  dokumen_diterima: KeuanganDokumenItem[];
  dokumen_kategori?: KeuanganDokumenKategoriMap;
  jenis_mak: KeuanganMakItem[];
  pembayaran?: KeuanganPembayaranDetail;
}
