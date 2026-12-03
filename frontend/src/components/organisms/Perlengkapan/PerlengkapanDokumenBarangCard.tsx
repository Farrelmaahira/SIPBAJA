import { useRef, type FC, type ChangeEvent } from 'react';
import { CheckCircle2, FileCode, Eye, Download, X, Plus } from 'lucide-react';
import type { PerlengkapanDokumenItem } from '../../../types/perlengkapan';

export interface PerlengkapanDokumenBarangCardProps {
  pengadaanId?: number | string;
  nomorPengadaan?: string;
  isSelesai: boolean;
  isLockedByPembayaran?: boolean;
  savedDocs?: PerlengkapanDokumenItem[];
  dokumenBarangFiles: File[];
  onAddDokumenBarang: (files: File[]) => void;
  onRemoveDokumenBarang: (index: number) => void;
  onViewDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onDownloadDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onViewNewDokumen?: (file: File) => void;
  onDownloadNewDokumen?: (file: File) => void;
  formatFileSize: (bytes: number) => string;
}

export const PerlengkapanDokumenBarangCard: FC<PerlengkapanDokumenBarangCardProps> = ({
  pengadaanId,
  nomorPengadaan,
  isSelesai,
  isLockedByPembayaran = false,
  savedDocs,
  dokumenBarangFiles,
  onAddDokumenBarang,
  onRemoveDokumenBarang,
  onViewDokumen,
  onDownloadDokumen,
  onViewNewDokumen,
  onDownloadNewDokumen,
  formatFileSize,
}) => {
  const dokumenInputRef = useRef<HTMLInputElement>(null);

  const handleDokumenChange = (e: ChangeEvent<HTMLInputElement>) => {
    if (e.target.files && e.target.files.length > 0) {
      onAddDokumenBarang(Array.from(e.target.files));
      e.target.value = '';
    }
  };

  const resolvedSavedDocs: PerlengkapanDokumenItem[] =
    savedDocs && savedDocs.length > 0
      ? savedDocs
      : [
          {
            id: 'bast-fallback',
            nama: `BAST_Serah_Terima_${nomorPengadaan || 'Pengadaan'}.pdf`,
            tipe: 'PDF',
            ukuran: '2.4 MB',
            url: `/api/v1/perlengkapan/pengadaan/${pengadaanId || 1}/dokumen/bast`,
          },
        ];

  return (
    <div className="bg-white rounded-[22px] p-6 sm:p-7 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between">
      <div>
        <div className="flex items-center justify-between pb-3 border-b border-[#F0F4F2]">
          <div className="flex items-center gap-2">
            <h3 className="text-base font-bold text-[#14201C]">Dokumen Barang/Jasa</h3>
            {!isSelesai ? (
              <span className="w-2 h-2 rounded-full bg-[#E5484D]" title="Wajib diisi" />
            ) : (
              <span className="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E4F6EC] text-[#0E7C5A]">
                Terverifikasi
              </span>
            )}
          </div>
        </div>
        <p className="text-xs text-[#5F6F6A] mt-2">
          {isSelesai
            ? 'Berita Acara Serah Terima (BAST) dan dokumen serah terima yang telah diverifikasi'
            : 'Berita acara serah terima dan dokumen pendukung lainnya'}
        </p>

        {/* Banner Peringatan Bertanda Tangan */}
        {!isSelesai ? (
          <div className="mt-3.5 p-3 rounded-xl bg-[#FEF2F2] border border-[#FEE2E2] flex items-start gap-2.5">
            <span className="w-2 h-2 rounded-full bg-[#E5484D] mt-1 shrink-0" />
            <p className="text-xs text-[#B91C1C] leading-relaxed">
              <strong className="font-bold">Wajib ditandatangani terlebih dahulu:</strong>{' '}
              Pastikan setiap dokumen sudah bertanda tangan sebelum diunggah.
            </p>
          </div>
        ) : (
          <div className="mt-3.5 p-3 rounded-xl bg-[#F0FDF4] border border-[#DCFCE7] flex items-center gap-2.5">
            <CheckCircle2 className="w-4 h-4 text-[#16A34A] shrink-0" />
            <p className="text-xs text-[#15803D] font-medium leading-relaxed">
              Berita Acara Serah Terima (BAST) telah diterima dan diverifikasi oleh Unit Perlengkapan.
            </p>
          </div>
        )}

        {/* Dokumen yang Sudah Tersimpan (mode read-only / selesai) */}
        {isSelesai && (
          <div className="mt-4 space-y-2.5">
            {resolvedSavedDocs.map((doc) => (
              <div
                key={doc.id}
                className="flex items-center justify-between p-3 rounded-xl border border-[#E4EBE8] bg-[#FDFEFE]"
              >
                <div className="flex items-center gap-2.5 min-w-0">
                  <div className="w-8 h-8 rounded-lg bg-[#FEECEC] text-[#E5484D] flex items-center justify-center shrink-0">
                    <FileCode className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-xs font-semibold text-[#14201C] truncate">{doc.nama}</p>
                    <p className="text-[11px] text-[#8A9A95]">{doc.tipe} &bull; {doc.ukuran}</p>
                  </div>
                </div>
                <div className="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    onClick={() => onViewDokumen?.(doc)}
                    className="p-1.5 rounded-lg border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] cursor-pointer"
                    title="Lihat dokumen"
                  >
                    <Eye className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => onDownloadDokumen?.(doc)}
                    className="p-1.5 rounded-lg bg-[#0E7C5A] text-white hover:bg-[#09573E] cursor-pointer"
                    title="Unduh dokumen"
                  >
                    <Download className="w-4 h-4" />
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}

        {/* Dokumen Barang Baru yang Dipilih untuk Diunggah (HANYA saat belum selesai & belum terkunci pembayaran) */}
        {!isSelesai && !isLockedByPembayaran && (
          <>
            {dokumenBarangFiles.length > 0 && (
              <div className="mt-4 space-y-2.5 max-h-[220px] overflow-y-auto pr-1">
                {dokumenBarangFiles.map((file, idx) => (
                  <div
                    key={idx}
                    className="flex items-center justify-between p-3 rounded-xl border border-[#E4EBE8] bg-[#FDFEFE] group"
                  >
                    <div className="flex items-center gap-2.5 min-w-0">
                      <div className="w-8 h-8 rounded-lg bg-[#FEECEC] text-[#E5484D] flex items-center justify-center shrink-0">
                        <FileCode className="w-4 h-4" />
                      </div>
                      <div className="min-w-0">
                        <p className="text-xs font-semibold text-[#14201C] truncate">
                          {file.name}
                        </p>
                        <p className="text-[11px] text-[#8A9A95]">
                          {file.name.split('.').pop()?.toUpperCase() || 'PDF'} &bull;{' '}
                          {formatFileSize(file.size)}
                        </p>
                      </div>
                    </div>

                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() =>
                          onViewNewDokumen
                            ? onViewNewDokumen(file)
                            : window.open(URL.createObjectURL(file), '_blank')
                        }
                        className="p-1.5 rounded-lg border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] cursor-pointer"
                        title="Lihat berkas di tab baru"
                      >
                        <Eye className="w-3.5 h-3.5" />
                      </button>
                      <button
                        type="button"
                        onClick={() => {
                          if (onDownloadNewDokumen) {
                            onDownloadNewDokumen(file);
                          } else {
                            const url = URL.createObjectURL(file);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = file.name;
                            document.body.appendChild(a);
                            a.click();
                            document.body.removeChild(a);
                            setTimeout(() => URL.revokeObjectURL(url), 1000);
                          }
                        }}
                        className="p-1.5 rounded-lg bg-[#0E7C5A] text-white hover:bg-[#09573E] cursor-pointer"
                        title="Unduh berkas"
                      >
                        <Download className="w-3.5 h-3.5" />
                      </button>
                      <button
                        type="button"
                        onClick={() => onRemoveDokumenBarang(idx)}
                        className="w-7 h-7 rounded-lg text-[#8A9A95] hover:text-[#E5484D] hover:bg-[#FEECEC] flex items-center justify-center transition-colors cursor-pointer"
                        title="Hapus berkas"
                      >
                        <X className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}

            {/* Tombol Tambah Dokumen */}
            <input
              ref={dokumenInputRef}
              type="file"
              multiple
              accept=".pdf,.doc,.docx,.xls,.xlsx"
              className="hidden"
              onChange={handleDokumenChange}
            />
            <button
              type="button"
              onClick={() => dokumenInputRef.current?.click()}
              className="mt-4 w-full py-3 rounded-xl border-2 border-dashed border-[#BDE8D1] hover:border-[#0E7C5A] bg-[#F9FDFB] hover:bg-[#EEF5F2] text-xs font-bold text-[#0E7C5A] flex items-center justify-center gap-2 transition-all cursor-pointer min-h-[44px]"
            >
              <Plus className="w-4 h-4" />
              <span>Tambah Dokumen</span>
            </button>
          </>
        )}
      </div>
    </div>
  );
};

export default PerlengkapanDokumenBarangCard;
