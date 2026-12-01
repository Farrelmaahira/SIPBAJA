import type { FC } from 'react';
import { Hash, Calendar, Banknote, Activity } from 'lucide-react';
import StatusPill from '../../atoms/StatusPill';
import { formatRupiah } from '../../../utils/formatters';
import { formatIsoDate } from '../../../utils/formatDate';
import type { PerlengkapanPengadaanDetail } from '../../../types/perlengkapan';

export interface PerlengkapanInformasiCardProps {
  detail: PerlengkapanPengadaanDetail | null;
  isSelesai: boolean;
}

export const PerlengkapanInformasiCard: FC<PerlengkapanInformasiCardProps> = ({
  detail,
  isSelesai,
}) => {
  return (
    <div className="bg-white rounded-[22px] p-6 sm:p-7 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between">
      <div>
        <div className="pb-4 border-b border-[#F0F4F2]">
          <p className="text-[11px] font-bold uppercase tracking-wider text-[#8A9A95]">
            INFORMASI PENGADAAN
          </p>
          <h2 className="text-lg sm:text-xl font-bold text-[#14201C] mt-1">
            {detail?.judul || 'Pengadaan Komputer'}
          </h2>
          <p className="text-xs sm:text-sm text-[#5F6F6A] mt-0.5 font-medium">
            Diajukan oleh {detail?.diajukan_oleh || 'Jurusan Teknik Informatika & Komputer'}
          </p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mt-5">
          {/* Box 1 */}
          <div className="flex items-center gap-3.5 p-3 rounded-xl bg-[#F9FBFA] border border-[#E4EBE8]">
            <div className="w-10 h-10 rounded-xl bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0">
              <Hash className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium text-[#8A9A95]">Nomor Pengadaan</p>
              <p className="text-xs sm:text-sm font-bold text-[#14201C] mt-0.5 truncate">
                {detail?.nomor_pengadaan || '-'}
              </p>
            </div>
          </div>

          {/* Box 2 */}
          <div className="flex items-center gap-3.5 p-3 rounded-xl bg-[#F9FBFA] border border-[#E4EBE8]">
            <div className="w-10 h-10 rounded-xl bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0">
              <Calendar className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium text-[#8A9A95]">Tanggal Pengajuan</p>
              <p className="text-xs sm:text-sm font-bold text-[#14201C] mt-0.5 truncate">
                {formatIsoDate(detail?.tanggal_pengajuan)}
              </p>
            </div>
          </div>

          {/* Box 3 */}
          <div className="flex items-center gap-3.5 p-3 rounded-xl bg-[#F9FBFA] border border-[#E4EBE8]">
            <div className="w-10 h-10 rounded-xl bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0">
              <Banknote className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium text-[#8A9A95]">Nominal Fix (PPBJ)</p>
              <p className="text-xs sm:text-sm font-bold text-[#0E7C5A] mt-0.5 truncate">
                {formatRupiah(detail?.nominal_kontrak ?? detail?.nominal ?? 98500000)}
              </p>
            </div>
          </div>

          {/* Box 4 */}
          <div className="flex items-center gap-3.5 p-3 rounded-xl bg-[#F9FBFA] border border-[#E4EBE8]">
            <div className="w-10 h-10 rounded-xl bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0">
              <Activity className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium text-[#8A9A95]">Status Pengadaan</p>
              <div className="mt-1">
                <StatusPill
                  status={detail?.status || 'sedang_diproses'}
                  label={detail?.status_label || (isSelesai ? 'Selesai' : 'Sedang Diproses')}
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default PerlengkapanInformasiCard;
