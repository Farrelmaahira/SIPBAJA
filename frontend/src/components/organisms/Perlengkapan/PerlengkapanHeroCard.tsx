import type { FC } from 'react';
import { ArrowLeft, Edit3 } from 'lucide-react';
import StatusPill from '../../atoms/StatusPill';
import { formatIsoDate } from '../../../utils/formatDate';

export interface PerlengkapanHeroCardProps {
  nomorPengadaan?: string;
  tanggalPengajuan?: string;
  status?: string;
  statusLabel?: string;
  isSelesai: boolean;
  onBack: () => void;
  onEdit?: () => void;
}

export const PerlengkapanHeroCard: FC<PerlengkapanHeroCardProps> = ({
  nomorPengadaan,
  tanggalPengajuan,
  status,
  statusLabel,
  isSelesai,
  onBack,
  onEdit,
}) => {
  return (
    <div className="relative overflow-hidden rounded-[24px] bg-gradient-to-r from-[#0E7C5A] to-[#12A06B] p-6 sm:p-8 text-white shadow-[0_12px_28px_rgba(14,124,90,0.18)]">
      <div className="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-widest text-[#BDE8D1]">
            PENGADAAN
          </p>
          <div className="flex flex-wrap items-center gap-3 mt-1.5">
            <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
              Detail Pengadaan
            </h1>
            <StatusPill
              status={status || 'sedang_diproses'}
              label={statusLabel || (isSelesai ? 'Selesai' : 'Sedang Diproses')}
            />
          </div>
          <p className="text-xs sm:text-sm text-[#E4F6EC] mt-2 font-medium">
            Nomor {nomorPengadaan || '-'} &bull; Diajukan {formatIsoDate(tanggalPengajuan)}
          </p>
        </div>

        <div className="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
          {isSelesai && onEdit && (
            <button
              type="button"
              onClick={onEdit}
              className="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-white text-[#0E7C5A] hover:bg-[#EEF5F2] text-xs sm:text-sm font-bold shadow-xs transition-all cursor-pointer"
              title="Edit data penerimaan barang dan dokumen"
            >
              <Edit3 className="w-4 h-4" />
              <span>Edit Pengadaan</span>
            </button>
          )}

          <button
            type="button"
            onClick={onBack}
            className="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-xs sm:text-sm font-semibold transition-all cursor-pointer text-white"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Kembali</span>
          </button>
        </div>
      </div>
    </div>
  );
};

export default PerlengkapanHeroCard;
