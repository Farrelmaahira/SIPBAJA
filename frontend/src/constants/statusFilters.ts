import type { FilterStatusOption } from '../components/molecules/FilterStatusPopover';

export const ACTIVE_STATUS_FILTER_OPTIONS: FilterStatusOption[] = [
  {
    key: 'aktif',
    label: 'Aktif',
    pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]',
    dotClass: 'bg-[#12A06B]',
  },
  {
    key: 'nonaktif',
    label: 'Nonaktif',
    pillClass: 'bg-[#FDECEC] text-[#B42318]',
    dotClass: 'bg-[#E5484D]',
  },
];

export const PEMOHON_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'sedang_dalam_proses', label: 'Sedang Dalam Proses', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const PERENCANAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
];

export const BIDANG2_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_jenis_mak', label: 'Menunggu Jenis MAK', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const BIDANG2_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diproses', label: 'Diproses', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'revisi', label: 'Revisi', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
];

export const PPK_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_jenis_mak', label: 'Menunggu Jenis MAK', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const PPK_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'menunggu_approval_pp', label: 'Menunggu Approval PP', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'diproses', label: 'Diproses', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'revisi', label: 'Revisi', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
];

export const PP_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'membutuhkan_approval', label: 'Membutuhkan Approval', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'ditolak', label: 'Ditolak', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'diproses', label: 'Diproses', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const PPBJ_PERMOHONAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'diajukan', label: 'Diajukan', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const PPBJ_PENGADAAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_pp', label: 'Menunggu PP', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'menunggu_ppk', label: 'Menunggu PPK', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'sedang_diproses', label: 'Sedang Diproses', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'menunggu_approval_pembayaran', label: 'Menunggu Approval Pembayaran', pillClass: 'bg-[#EFF8FF] text-[#175CD3]', dotClass: 'bg-[#2E90FA]' },
  { key: 'revisi_pembayaran', label: 'Revisi Pembayaran', pillClass: 'bg-[#FDECEC] text-[#B42318]', dotClass: 'bg-[#E5484D]' },
  { key: 'proses_pembayaran', label: 'Proses Pembayaran', pillClass: 'bg-[#EBF7F3] text-[#0E7C5A]', dotClass: 'bg-[#0E7C5A]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const KEUANGAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];

export const PERLENGKAPAN_STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_dokumentasi', label: 'Menunggu Dokumentasi', pillClass: 'bg-[#FEF6EE] text-[#B54708]', dotClass: 'bg-[#F79009]' },
  { key: 'selesai', label: 'Selesai', pillClass: 'bg-[#E4F6EC] text-[#0B7A4E]', dotClass: 'bg-[#12A06B]' },
];
