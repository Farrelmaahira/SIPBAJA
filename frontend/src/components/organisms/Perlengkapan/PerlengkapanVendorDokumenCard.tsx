import type { FC } from 'react';
import { Building2, FileText } from 'lucide-react';
import type { PerlengkapanDokumenItem } from '../../../types/perlengkapan';
import DocumentCard from '../DocumentCard';

export interface PerlengkapanVendorDokumenCardProps {
  vendorNama?: string;
  dokumen?: PerlengkapanDokumenItem[];
  onViewDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onDownloadDokumen?: (doc: PerlengkapanDokumenItem) => void;
}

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
            <div className="grid grid-cols-1 gap-3 max-h-[360px] overflow-y-auto pr-1">
              {dokumen.map((doc) => (
                <DocumentCard
                  key={doc.id}
                  category={doc.label || 'Dokumen Pengadaan'}
                  filename={doc.nama}
                  size={`${doc.tipe} • ${doc.ukuran}`}
                  onView={onViewDokumen ? () => onViewDokumen(doc) : undefined}
                  onDownload={onDownloadDokumen ? () => onDownloadDokumen(doc) : undefined}
                />
              ))}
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
