import type { FC } from 'react';
import {
  Hash,
  Calendar,
  Building2,
  Compass,
  BarChart2,
  Banknote,
  Store,
  ShieldCheck,
  CheckCircle2,
  Activity,
} from 'lucide-react';
import StatusPill from '../../atoms/StatusPill';
import { formatRupiah } from '../../../utils/formatters';
import { formatIsoDate } from '../../../utils/formatDate';
import type { KeuanganPengadaanDetail } from '../../../types/keuangan';

export interface KeuanganInformasiCardProps {
  detail: KeuanganPengadaanDetail;
  isSelesai: boolean;
}

export const KeuanganInformasiCard: FC<KeuanganInformasiCardProps> = ({
  detail,
  isSelesai,
}) => {
  const mak = detail.jenis_mak && detail.jenis_mak.length > 0 ? detail.jenis_mak[0] : null;

  return (
    <div className="bg-white rounded-[22px] p-6 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] space-y-5">
      <div>
        <span className="text-[10px] font-bold text-[#8A9A95] uppercase tracking-wider block">
          INFORMASI PENGADAAN
        </span>
        <h2 className="text-lg font-bold text-[#14201C] mt-0.5">
          {detail.judul || 'Pengadaan Komputer'}
        </h2>
        <p className="text-xs text-[#5F6F6A]">
          Diajukan oleh {detail.unit_pemohon || 'Jurusan Teknik Informatika & Komputer'}
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs pt-1">
        {/* Col 1 */}
        <div className="space-y-4">
          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Hash className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">No. Pengadaan</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.no_pengadaan || '-'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Hash className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Nomor Permohonan</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.nomor_permohonan || '-'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Calendar className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Tanggal Permohonan</span>
              <span className="font-bold text-[#14201C]">{formatIsoDate(detail.informasi_pengadaan?.tanggal_pengajuan)}</span>
            </div>
          </div>
        </div>

        {/* Col 2 */}
        <div className="space-y-4">
          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Building2 className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Jenis Pengadaan</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.jenis_pengadaan || 'Barang'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Compass className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Metode Pengadaan</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.metode_pengadaan || 'Non Tender'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <BarChart2 className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Level Pengadaan</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.level_pengadaan || '50-200 Juta'}</span>
            </div>
          </div>
        </div>

        {/* Col 3 */}
        <div className="space-y-4">
          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Banknote className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Nominal/Estimasi</span>
              <span className="font-bold text-[#14201C]">{formatRupiah(detail.informasi_pengadaan?.nominal_estimasi || 0)}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Banknote className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Biaya Riil</span>
              <span className="font-bold text-[#14201C]">{formatRupiah(detail.informasi_pengadaan?.biaya_riil || 0)}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Store className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Nama Vendor</span>
              <span className="font-bold text-[#14201C] truncate max-w-[150px] block" title={detail.informasi_pengadaan?.nama_vendor}>
                {detail.informasi_pengadaan?.nama_vendor || 'PT PNJ PPBJ JAYA ABADI'}
              </span>
            </div>
          </div>
        </div>

        {/* Col 4 */}
        <div className="space-y-4">
          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <ShieldCheck className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Verifikasi PP</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.verifikasi_pp || 'Diverifikasi oleh PP'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <CheckCircle2 className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Persetujuan PPK</span>
              <span className="font-bold text-[#14201C]">{detail.informasi_pengadaan?.persetujuan_ppk || 'Disetujui oleh PPK'}</span>
            </div>
          </div>

          <div className="flex items-start gap-2.5">
            <div className="w-7 h-7 rounded-lg bg-[#EEF5F2] text-[#0E7C5A] flex items-center justify-center shrink-0 mt-0.5">
              <Activity className="w-3.5 h-3.5" />
            </div>
            <div>
              <span className="text-[#8A9A95] block text-[11px] font-medium">Status Pengadaan</span>
              <div className="mt-0.5">
                <StatusPill
                  status={detail.informasi_pengadaan?.status_pengadaan || 'menunggu_input'}
                  label={detail.informasi_pengadaan?.status_label || (isSelesai ? 'Selesai' : 'Menunggu Input')}
                />
              </div>
            </div>
          </div>
        </div>

        {/* Jenis MAK dari Perencanaan (1 MAK yang Digunakan) */}
        {mak && (
          <div className="pt-5 border-t border-[#F0F4F2] space-y-2.5 sm:col-span-2 lg:col-span-4">
            <span className="text-[11px] font-bold text-[#8A9A95] uppercase tracking-wider block">
              Jenis MAK yang Digunakan (Perencanaan)
            </span>
            <div className="bg-[#FAFCFB] border border-[#D1E7DD] rounded-xl p-4 flex items-center justify-between gap-4 flex-wrap">
              <div className="flex items-center gap-3.5 min-w-0">
                <div className="w-9 h-9 rounded-xl bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0">
                  <Banknote className="w-5 h-5" />
                </div>
                <div className="space-y-0.5 min-w-0">
                  <div className="flex items-center gap-2 flex-wrap">
                    <span className="text-xs font-bold px-2 py-0.5 rounded-md bg-[#DCFCE7] text-[#16A34A]">
                      MAK {mak.kode}
                    </span>
                    <span className="font-bold text-xs text-[#14201C] truncate" title={mak.nama}>
                      {mak.nama}
                    </span>
                  </div>
                  <span className="text-[11px] text-[#5F6F6A] block">
                    Penanggung Jawab MAK: <strong className="text-[#14201C]">{mak.penanggung_jawab}</strong>
                  </span>
                </div>
              </div>
              <span className="text-[11px] font-semibold text-[#0E7C5A] bg-[#EEF5F2] px-3 py-1 rounded-full shrink-0">
                Terverifikasi Perencanaan
              </span>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default KeuanganInformasiCard;
