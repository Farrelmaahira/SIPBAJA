import type { FC } from 'react';

interface StatusTheme {
  bg: string;
  text: string;
  dot: string;
  defaultLabel: string;
}

const STATUS_CONFIG: Record<string, StatusTheme> = {
  // Approved / Success
  aktif: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Aktif',
  },
  disetujui: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Disetujui',
  },
  lunas: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Lunas',
  },
  selesai: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Selesai',
  },

  // Rejected / Danger
  nonaktif: {
    bg: 'bg-[#FDECEC]',
    text: 'text-[#B42318]',
    dot: 'bg-[#E5484D]',
    defaultLabel: 'Nonaktif',
  },
  ditolak: {
    bg: 'bg-[#FDECEC]',
    text: 'text-[#B42318]',
    dot: 'bg-[#E5484D]',
    defaultLabel: 'Ditolak',
  },
  batal: {
    bg: 'bg-[#FDECEC]',
    text: 'text-[#B42318]',
    dot: 'bg-[#E5484D]',
    defaultLabel: 'Batal',
  },

  // Pending / In Review / Info
  sedang_dalam_proses: {
    bg: 'bg-[#EBF7F3]',
    text: 'text-[#0E7C5A]',
    dot: 'bg-[#0E7C5A]',
    defaultLabel: 'Sedang Dalam Proses',
  },
  menunggu_jenis_mak: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Menunggu Jenis MAK',
  },
  membutuhkan_approval: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Membutuhkan Approval',
  },
  menunggu_approval_pp: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Menunggu Approval PP',
  },
  menunggu_approval_pembayaran: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu Approval Pembayaran',
  },
  menunggu_dokumentasi: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Menunggu Dokumentasi',
  },
  menunggu_pp: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu PP',
  },
  menunggu_ppk: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu PPK',
  },
  sedang_diproses: {
    bg: 'bg-[#EBF7F3]',
    text: 'text-[#0E7C5A]',
    dot: 'bg-[#0E7C5A]',
    defaultLabel: 'Sedang Diproses',
  },
  diproses: {
    bg: 'bg-[#EBF7F3]',
    text: 'text-[#0E7C5A]',
    dot: 'bg-[#0E7C5A]',
    defaultLabel: 'Diproses',
  },
  revisi: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Revisi',
  },
  revisi_pembayaran: {
    bg: 'bg-[#FDECEC]',
    text: 'text-[#B42318]',
    dot: 'bg-[#E5484D]',
    defaultLabel: 'Revisi Pembayaran',
  },
  proses_pembayaran: {
    bg: 'bg-[#EBF7F3]',
    text: 'text-[#0E7C5A]',
    dot: 'bg-[#0E7C5A]',
    defaultLabel: 'Proses Pembayaran',
  },
  pending: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Pending',
  },
  menunggu_persetujuan: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu Persetujuan',
  },
  menunggu_verifikasi: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu Persetujuan',
  },
  sedang_diproses: {
    bg: 'bg-[#FEF3C7]',
    text: 'text-[#B45309]',
    dot: 'bg-[#D97706]',
    defaultLabel: 'Sedang Diproses',
  },
  menunggu_input: {
    bg: 'bg-[#FEF3C7]',
    text: 'text-[#B45309]',
    dot: 'bg-[#D97706]',
    defaultLabel: 'Menunggu Input',
  },
  proses_pengadaan: {
    bg: 'bg-[#FEF3C7]',
    text: 'text-[#B45309]',
    dot: 'bg-[#D97706]',
    defaultLabel: 'Sedang Diproses',
  },
  menunggu: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu',
  },
  menunggu_ppk: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu PPK',
  },
  menunggu_bidang2: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Menunggu Bidang 2',
  },
  review_pp: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Review PP',
  },
  review_ppk: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Review PPK',
  },
  diproses_ppbj: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Diproses PPBJ',
  },
  siap_spk: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Siap SPK',
  },
  kontrak_terbit: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Kontrak Terbit',
  },
  barang_diterima: {
    bg: 'bg-[#E4F6EC]',
    text: 'text-[#0B7A4E]',
    dot: 'bg-[#12A06B]',
    defaultLabel: 'Barang Diterima',
  },
  menunggu_review: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Menunggu Review',
  },
  diteruskan: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Diteruskan ke PPK',
  },
  pembayaran: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Proses Pembayaran',
  },
  sedang_berlangsung: {
    bg: 'bg-[#FEF6EE]',
    text: 'text-[#B54708]',
    dot: 'bg-[#F79009]',
    defaultLabel: 'Sedang Berlangsung',
  },
  berjalan: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Berjalan',
  },
  review_permohonan: {
    bg: 'bg-[#E8F0FF]',
    text: 'text-[#1F55C7]',
    dot: 'bg-[#2F6FED]',
    defaultLabel: 'Review Permohonan',
  },
  review_pengajuan: {
    bg: 'bg-[#F3E8FF]',
    text: 'text-[#6D28D9]',
    dot: 'bg-[#7C3AED]',
    defaultLabel: 'Review Pengajuan',
  },
  belum_diajukan: {
    bg: 'bg-[#F3F6F5]',
    text: 'text-[#5F6F6A]',
    dot: 'bg-[#8A9A95]',
    defaultLabel: 'Belum Diajukan',
  },
};

export interface StatusPillProps {
  status?: string | null;
  label?: string | null;
}

export function getStatusTheme(status?: string | null): StatusTheme {
  const normalizedKey = String(status ?? 'aktif').toLowerCase().replace(/\s+/g, '_');

  return (
    STATUS_CONFIG[normalizedKey] || {
      bg: 'bg-[#E8F0FF]',
      text: 'text-[#1F55C7]',
      dot: 'bg-[#2F6FED]',
      defaultLabel: String(status ?? 'aktif').replace(/_/g, ' '),
    }
  );
}

export const StatusPill: FC<StatusPillProps> = ({ status = 'aktif', label }) => {
  const config = getStatusTheme(status);

  const displayLabel = label || config.defaultLabel;

  return (
    <span
      className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ${config.bg} ${config.text} shrink-0`}
    >
      <span className={`w-[7px] h-[7px] rounded-full shrink-0 ${config.dot}`} aria-hidden="true" />
      <span className="capitalize">{displayLabel}</span>
    </span>
  );
};

export default StatusPill;
