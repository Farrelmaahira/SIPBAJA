import type { FC } from 'react';
import { Building2, FileCode, Eye, Download, FileText } from 'lucide-react';
import type { PerlengkapanDokumenItem } from '../../../types/perlengkapan';

export interface PerlengkapanVendorDokumenCardProps {
  vendorNama?: string;
  dokumen?: PerlengkapanDokumenItem[];
  onViewDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onDownloadDokumen?: (doc: PerlengkapanDokumenItem) => void;
}

const getDokumenBadge = (label?: string) => {
  const norm = (label || '').toLowerCase();
  if (norm.includes('kontrak')) {
    return { bg: 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]', label: label || 'Surat Kontrak' };
  }
  if (norm.includes('spk')) {
    return { bg: 'bg-[#F5F3FF] text-[#6D28D9] border-[#DDD6FE]', label: label || 'SPK' };
  }
  if (norm.includes('kwitansi')) {
    return { bg: 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]', label: label || 'Kwitansi' };
  }
  if (norm.includes('invoice')) {
    return { bg: 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]', label: label || 'Invoice' };
  }
  if (norm.includes('pembelian')) {
    return { bg: 'bg-[#F0FDFA] text-[#0F766E] border-[#99F6E4]', label: label || 'Surat Pembelian' };
  }
  return { bg: 'bg-[#F0F4F2] text-[#2C4039] border-[#E4EBE8]', label: label || 'Dokumen' };
};

export const PerlengkapanVendorDokumenCard: FC<PerlengkapanVendorDokumenCardProps> = ({
  vendorNama,
  dokumen = [],
  onViewDokumen,
  onDownloadDokumen,
}) => {
  return (
    <div className="bg-white rounded-[22px] p-6 sm:p-7 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between">
      <div>
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#F0F4F2]">
          <div>
            <h3 className="text-base font-bold text-[#14201C]">Vendor &amp; Dokumen Pengadaan</h3>
            <p className="text-xs text-[#5F6F6A] mt-0.5">
              Data vendor dan lampiran dokumen dari PPBJ
            </p>
          </div>

          <div className="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-[#E4EBE8] bg-[#F9FBFA] text-xs font-bold text-[#14201C] shrink-0 self-start sm:self-auto">
            <Building2 className="w-4 h-4 text-[#0E7C5A]" />
            <span>{vendorNama || 'PT PNJ PPBJ JAYA ABADI'}</span>
          </div>
        </div>

        <div className="mt-4">
          <div className="flex items-center justify-between mb-2.5">
            <h4 className="text-xs font-bold uppercase tracking-wider text-[#8A9A95]">
              Dokumen Pengadaan ({dokumen.length})
            </h4>
            <span className="text-[11px] text-[#8A9A95]">Lampiran PPBJ</span>
          </div>

          {dokumen.length > 0 ? (
            <div className="space-y-2.5 max-h-[260px] overflow-y-auto pr-1">
              {dokumen.map((doc) => {
                const badgeInfo = getDokumenBadge(doc.label);
                return (
                  <div
                    key={doc.id}
                    className="flex items-center justify-between gap-3 p-3 rounded-xl border border-[#E4EBE8] bg-[#FDFEFE] hover:bg-[#F9FBFA] transition-colors"
                  >
                    <div className="flex items-center gap-3 min-w-0">
                      <div className="w-9 h-9 rounded-xl bg-[#FEECEC] text-[#E5484D] flex items-center justify-center shrink-0">
                        <FileCode className="w-4 h-4" />
                      </div>
                      <div className="min-w-0">
                        <div className="flex items-center gap-1.5 flex-wrap">
                          <span className={`text-[10px] font-semibold px-2 py-0.5 rounded-md border ${badgeInfo.bg}`}>
                            {badgeInfo.label}
                          </span>
                          <p className="text-xs font-bold text-[#14201C] truncate max-w-[160px] sm:max-w-[220px]">
                            {doc.nama}
                          </p>
                        </div>
                        <p className="text-[11px] text-[#8A9A95] font-medium mt-0.5">
                          {doc.tipe} &bull; {doc.ukuran}
                        </p>
                      </div>
                    </div>

                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() => onViewDokumen?.(doc)}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 min-h-[32px] rounded-lg border border-[#E4EBE8] bg-white text-[#14201C] hover:bg-[#F4F7F5] text-xs font-semibold transition-colors cursor-pointer"
                        title="Lihat Dokumen"
                      >
                        <Eye className="w-3.5 h-3.5 text-[#5F6F6A]" />
                        <span className="hidden sm:inline">Lihat</span>
                      </button>
                      <button
                        type="button"
                        onClick={() => onDownloadDokumen?.(doc)}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 min-h-[32px] rounded-lg bg-[#0E7C5A] hover:bg-[#09573E] text-white text-xs font-semibold transition-colors cursor-pointer"
                        title="Unduh Dokumen"
                      >
                        <Download className="w-3.5 h-3.5" />
                        <span className="hidden sm:inline">Unduh</span>
                      </button>
                    </div>
                  </div>
                );
              })}
            </div>
          ) : (
            <div className="p-6 rounded-xl border border-dashed border-[#D5DFDC] bg-[#F9FBFA] text-center">
              <FileText className="w-7 h-7 text-[#8A9A95] mx-auto mb-1.5" />
              <p className="text-xs font-bold text-[#14201C]">Belum Ada Dokumen Terlampir</p>
              <p className="text-[11px] text-[#5F6F6A] mt-0.5 max-w-sm mx-auto">
                PPBJ belum melampirkan berkas (seperti Surat Kontrak, SPK, Kwitansi, Invoice, atau Surat Pembelian) untuk pengadaan ini.
              </p>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default PerlengkapanVendorDokumenCard;
