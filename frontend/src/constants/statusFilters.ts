import type { FilterStatusOption } from '../components/molecules/FilterStatusPopover';

export const ACTIVE_STATUS_FILTER_OPTIONS: FilterStatusOption[] = [
  { key: 'aktif', label: 'Aktif' },
  { key: 'nonaktif', label: 'Nonaktif' },
];

export const PEMOHON_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan' },
  { key: 'sedang_dalam_proses', label: 'Sedang Dalam Proses' },
  { key: 'selesai', label: 'Selesai' },
  { key: 'ditolak', label: 'Ditolak' },
];

export const PERENCANAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan' },
  { key: 'selesai', label: 'Selesai' },
  { key: 'ditolak', label: 'Ditolak' },
];

export const BIDANG2_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_jenis_mak', label: 'Menunggu Jenis MAK' },
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval' },
  { key: 'ditolak', label: 'Ditolak' },
  { key: 'selesai', label: 'Selesai' },
];

export const BIDANG2_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diproses', label: 'Diproses' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran' },
  { key: 'ditolak', label: 'Ditolak' },
  { key: 'revisi', label: 'Revisi' },
];

export const PPK_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_jenis_mak', label: 'Menunggu Jenis MAK' },
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval' },
  { key: 'ditolak', label: 'Ditolak' },
  { key: 'selesai', label: 'Selesai' },
];

export const PPK_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval' },
  { key: 'menunggu_approval_pp', label: 'Menunggu Approval PP' },
  { key: 'diproses', label: 'Diproses' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran' },
  { key: 'ditolak', label: 'Ditolak' },
  { key: 'revisi', label: 'Revisi' },
];

export const PP_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval' },
  { key: 'ditolak', label: 'Ditolak' },
  { key: 'diproses', label: 'Diproses' },
  { key: 'selesai', label: 'Selesai' },
];

export const PPBJ_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan' },
  { key: 'selesai', label: 'Selesai' },
];

export const PPBJ_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_pp', label: 'Menunggu PP' },
  { key: 'menunggu_ppk', label: 'Menunggu PPK' },
  { key: 'sedang_diproses', label: 'Sedang Diproses' },
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran' },
  { key: 'revisi_pembayaran', label: 'Revisi Pembayaran' },
  { key: 'proses_pembayaran', label: 'Proses Pembayaran' },
  { key: 'selesai', label: 'Selesai' },
];

export const KEUANGAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi' },
  { key: 'selesai', label: 'Selesai' },
];

export const PERLENGKAPAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi' },
  { key: 'selesai', label: 'Selesai' },
];
