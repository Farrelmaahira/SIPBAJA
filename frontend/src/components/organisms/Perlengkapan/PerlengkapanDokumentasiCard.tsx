import { useRef, type FC, type ChangeEvent, type DragEvent } from 'react';
import { UploadCloud, Eye, Download, X } from 'lucide-react';
import type { PerlengkapanDokumenItem } from '../../../types/perlengkapan';

export interface PerlengkapanDokumentasiCardProps {
  pengadaanId?: number | string;
  isSelesai: boolean;
  isLockedByPembayaran?: boolean;
  savedFotos?: PerlengkapanDokumenItem[];
  dokumentasiFotoFiles: File[];
  onAddDokumentasiFoto: (files: File[]) => void;
  onRemoveDokumentasiFoto: (index: number) => void;
  onViewDokumentasi?: (foto: PerlengkapanDokumenItem) => void;
  onDownloadDokumentasi?: (foto: PerlengkapanDokumenItem) => void;
  onViewNewFoto?: (file: File) => void;
  onDownloadNewFoto?: (file: File) => void;
  formatFileSize: (bytes: number) => string;
}

export const PerlengkapanDokumentasiCard: FC<PerlengkapanDokumentasiCardProps> = ({
  pengadaanId,
  isSelesai,
  isLockedByPembayaran = false,
  savedFotos,
  dokumentasiFotoFiles,
  onAddDokumentasiFoto,
  onRemoveDokumentasiFoto,
  onViewDokumentasi,
  onDownloadDokumentasi,
  onViewNewFoto,
  onDownloadNewFoto,
  formatFileSize,
}) => {
  const fotoInputRef = useRef<HTMLInputElement>(null);

  const handleFotoChange = (e: ChangeEvent<HTMLInputElement>) => {
    if (e.target.files && e.target.files.length > 0) {
      onAddDokumentasiFoto(Array.from(e.target.files));
      e.target.value = '';
    }
  };

  const handleDropFoto = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      onAddDokumentasiFoto(Array.from(e.dataTransfer.files));
    }
  };

  const resolvedSavedFotos: PerlengkapanDokumenItem[] =
    savedFotos && savedFotos.length > 0
      ? savedFotos
      : [
          {
            id: 'foto-fallback-1',
            nama: 'Dokumentasi_Fisik_Barang_1.jpg',
            tipe: 'JPG',
            ukuran: '1.8 MB',
            url: `/api/v1/perlengkapan/pengadaan/${pengadaanId || 1}/dokumen/foto-1`,
          },
        ];

  return (
    <div className="bg-white rounded-[22px] p-6 sm:p-7 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between">
      <div>
        <div className="flex items-center justify-between pb-3 border-b border-[#F0F4F2]">
          <div>
            <h3 className="text-base font-bold text-[#14201C]">Dokumentasi</h3>
            <p className="text-xs text-[#5F6F6A] mt-0.5">
              {isSelesai
                ? 'Foto fisik barang yang telah diperiksa pada saat serah terima'
                : 'Foto kondisi barang/jasa, bisa lebih dari satu'}
            </p>
          </div>
          {isSelesai && (
            <span className="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E4F6EC] text-[#0E7C5A]">
              Foto Serah Terima
            </span>
          )}
        </div>

        {/* Foto yang Sudah Tersimpan (mode read-only / selesai) */}
        {isSelesai && (
          <div className="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
            {resolvedSavedFotos.map((foto) => (
              <div
                key={foto.id}
                className="flex items-center justify-between p-3 rounded-xl border border-[#E4EBE8] bg-[#FDFEFE]"
              >
                <div className="flex items-center gap-2.5 min-w-0">
                  <span className="px-2 py-1 rounded bg-[#E4F6EC] text-[#0E7C5A] text-[10px] font-bold">
                    {foto.tipe}
                  </span>
                  <div className="min-w-0">
                    <p className="text-xs font-semibold text-[#14201C] truncate">{foto.nama}</p>
                    <p className="text-[10px] text-[#8A9A95]">{foto.ukuran}</p>
                  </div>
                </div>
                <div className="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    onClick={() => onViewDokumentasi?.(foto)}
                    className="p-1.5 rounded-lg border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] cursor-pointer"
                    title="Lihat foto (pop up)"
                  >
                    <Eye className="w-3.5 h-3.5" />
                  </button>
                  <button
                    type="button"
                    onClick={() => onDownloadDokumentasi?.(foto)}
                    className="p-1.5 rounded-lg bg-[#0E7C5A] text-white hover:bg-[#09573E] cursor-pointer"
                    title="Unduh foto"
                  >
                    <Download className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}

        {/* Dropzone Upload Foto (HANYA saat belum selesai & belum terkunci pembayaran) */}
        {!isSelesai && !isLockedByPembayaran && (
          <>
            <input
              ref={fotoInputRef}
              type="file"
              multiple
              accept="image/jpeg,image/png,video/mp4"
              className="hidden"
              onChange={handleFotoChange}
            />
            <div
              onClick={() => fotoInputRef.current?.click()}
              onDragOver={(e) => e.preventDefault()}
              onDrop={handleDropFoto}
              className="mt-4 p-6 rounded-2xl border-2 border-dashed border-[#D5DFDC] hover:border-[#0E7C5A] bg-[#F9FBFA] hover:bg-[#EEF5F2] flex flex-col items-center justify-center text-center cursor-pointer transition-all"
            >
              <div className="w-9 h-9 rounded-full bg-[#E8F5EF] text-[#0E7C5A] flex items-center justify-center mb-1.5">
                <UploadCloud className="w-5 h-5" />
              </div>
              <p className="text-xs font-medium text-[#14201C]">
                <span className="text-[#0E7C5A] font-bold">Klik untuk upload</span> atau drag &amp; drop
              </p>
              <p className="text-[11px] text-[#8A9A95] mt-0.5">
                JPG, PNG, atau MP4 &bull; maks 20 MB per file
              </p>
            </div>

            {/* Antrean Upload */}
            {dokumentasiFotoFiles.length > 0 && (
              <div className="mt-4 pt-3 border-t border-[#F0F4F2]">
                <div className="flex items-center justify-between mb-2.5">
                  <span className="text-xs font-bold text-[#5F6F6A]">Antrean Upload</span>
                  <span className="text-xs font-bold text-[#0E7C5A]">
                    {dokumentasiFotoFiles.length} Siap
                  </span>
                </div>

                <div className="space-y-2.5 max-h-[180px] overflow-y-auto pr-1">
                  {dokumentasiFotoFiles.map((file, idx) => {
                    const ext = file.name.split('.').pop()?.toUpperCase() || 'JPG';
                    return (
                      <div
                        key={idx}
                        className="flex items-center justify-between p-2.5 rounded-xl border border-[#E4EBE8] bg-[#FDFEFE]"
                      >
                        <div className="flex items-center gap-2.5 min-w-0">
                          <span className="px-2 py-0.5 rounded bg-[#E4F6EC] text-[#0E7C5A] text-[10px] font-bold shrink-0">
                            {ext}
                          </span>
                          <div className="min-w-0">
                            <p className="text-xs font-semibold text-[#14201C] truncate">
                              {file.name}
                            </p>
                            <p className="text-[11px] text-[#8A9A95]">
                              {formatFileSize(file.size)}
                            </p>
                          </div>
                        </div>

                        <div className="flex items-center gap-1 shrink-0">
                          <button
                            type="button"
                            onClick={() => {
                              if (onViewNewFoto) {
                                onViewNewFoto(file);
                              } else {
                                const url = URL.createObjectURL(file);
                                window.open(url, '_blank');
                              }
                            }}
                            className="p-1 rounded-lg border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] cursor-pointer"
                            title="Lihat foto (pop up)"
                          >
                            <Eye className="w-3.5 h-3.5" />
                          </button>
                          <button
                            type="button"
                            onClick={() => {
                              if (onDownloadNewFoto) {
                                onDownloadNewFoto(file);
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
                            className="p-1 rounded-lg bg-[#0E7C5A] text-white hover:bg-[#09573E] cursor-pointer"
                            title="Unduh foto"
                          >
                            <Download className="w-3.5 h-3.5" />
                          </button>
                          <button
                            type="button"
                            onClick={() => onRemoveDokumentasiFoto(idx)}
                            className="w-6 h-6 rounded-lg text-[#8A9A95] hover:text-[#E5484D] hover:bg-[#FEECEC] flex items-center justify-center transition-colors cursor-pointer"
                            title="Hapus foto"
                          >
                            <X className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
};

export default PerlengkapanDokumentasiCard;
