import { useState, type FC } from 'react';
import { ArrowLeft, Info, Loader2, CheckCircle2, Edit3 } from 'lucide-react';
import AppLayout, { type AppTopbarUser } from '../General/AppLayout';
import StatusPill from '../../atoms/StatusPill';
import HeroBanner from '../../organisms/HeroBanner';
import TrackingPengadaanCard, {
  type TrackingStepItem,
  type TrackingTimelineEvent,
} from '../../organisms/TrackingPengadaanCard';
import DocumentPreviewModal from '../../organisms/DocumentPreviewModal';
import KonfirmasiPenerimaanModal from '../../organisms/Perlengkapan/KonfirmasiPenerimaanModal';
import PerlengkapanInformasiCard from '../../organisms/Perlengkapan/PerlengkapanInformasiCard';
import PerlengkapanVendorDokumenCard from '../../organisms/Perlengkapan/PerlengkapanVendorDokumenCard';
import PerlengkapanDokumenBarangCard from '../../organisms/Perlengkapan/PerlengkapanDokumenBarangCard';
import PerlengkapanDokumentasiCard from '../../organisms/Perlengkapan/PerlengkapanDokumentasiCard';
import { PERLENGKAPAN_NAV_ITEMS } from '../../../constants/perlengkapanNav';
import { formatIsoDate } from '../../../utils/formatDate';
import type {
  PerlengkapanPengadaanDetail,
  PerlengkapanDokumenItem,
} from '../../../types/perlengkapan';

export interface PerlengkapanPengadaanShowTemplateProps {
  user?: AppTopbarUser | null;
  detail: PerlengkapanPengadaanDetail | null;
  isLoading?: boolean;
  isSubmitting?: boolean;
  dokumenBarangFiles: File[];
  onAddDokumenBarang: (files: File[]) => void;
  onRemoveDokumenBarang: (index: number) => void;
  dokumentasiFotoFiles: File[];
  onAddDokumentasiFoto: (files: File[]) => void;
  onRemoveDokumentasiFoto: (index: number) => void;
  onSubmitPenerimaan: () => void;
  onBack: () => void;
  onEdit?: () => void;
  onViewDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onDownloadDokumen?: (doc: PerlengkapanDokumenItem) => void;
  onViewDokumentasi?: (foto: PerlengkapanDokumenItem) => void;
  onDownloadDokumentasi?: (foto: PerlengkapanDokumenItem) => void;
  onViewNewDokumen?: (file: File) => void;
  onDownloadNewDokumen?: (file: File) => void;
  onViewNewFoto?: (file: File) => void;
  onDownloadNewFoto?: (file: File) => void;
  previewBlobUrl?: string | null;
  previewDocName?: string | null;
  previewDocSize?: string | null;
  onDownloadPreview?: () => void;
  onClosePreview?: () => void;
  isConfirmOpen?: boolean;
  onOpenConfirm?: () => void;
  onCloseConfirm?: () => void;
}

const formatFileSize = (bytes: number): string => {
  if (bytes >= 1048576) {
    return `${(bytes / 1048576).toFixed(1)} MB`;
  }
  if (bytes >= 1024) {
    return `${Math.round(bytes / 1024)} KB`;
  }
  return `${bytes} B`;
};

export const PerlengkapanPengadaanShowTemplate: FC<PerlengkapanPengadaanShowTemplateProps> = ({
  user,
  detail,
  isLoading = false,
  isSubmitting = false,
  dokumenBarangFiles,
  onAddDokumenBarang,
  onRemoveDokumenBarang,
  dokumentasiFotoFiles,
  onAddDokumentasiFoto,
  onRemoveDokumentasiFoto,
  onSubmitPenerimaan,
  onBack,
  onEdit,
  onViewDokumen,
  onDownloadDokumen,
  onViewDokumentasi,
  onDownloadDokumentasi,
  onViewNewDokumen,
  onDownloadNewDokumen,
  onViewNewFoto,
  onDownloadNewFoto,
  previewBlobUrl = null,
  previewDocName = null,
  previewDocSize = null,
  onDownloadPreview,
  onClosePreview,
  isConfirmOpen,
  onOpenConfirm,
  onCloseConfirm,
}) => {
  const [internalConfirmOpen, setInternalConfirmOpen] = useState(false);
  const confirmOpen = isConfirmOpen !== undefined ? isConfirmOpen : internalConfirmOpen;
  const handleOpenConfirm = onOpenConfirm || (() => setInternalConfirmOpen(true));
  const handleCloseConfirm = onCloseConfirm || (() => setInternalConfirmOpen(false));

  const isSelesai = detail?.status === 'selesai' || detail?.status === 'barang_diterima' || detail?.penerimaan !== null;
  const isLockedByPembayaran = Boolean(detail?.has_dokumen_pembayaran);

  if (isLoading && !detail) {
    return (
      <AppLayout
        activeRoute="pengadaan"
        navItems={PERLENGKAPAN_NAV_ITEMS}
        roleInitials="PL"
        roleTitle="Perlengkapan"
        roleSubtitle="Unit Perlengkapan"
        basePath="/perlengkapan"
        profileHref="/perlengkapan/profil"
        notifikasiHref="/perlengkapan/notifikasi"
        user={user}
      >
        <div className="flex flex-col items-center justify-center min-h-[500px] gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#0E7C5A]" />
          <p className="text-sm font-semibold text-[#5F6F6A]">Memuat detail pengadaan...</p>
        </div>
      </AppLayout>
    );
  }

  const trackingStepper: TrackingStepItem[] = (detail?.tracking?.stepper || [
    { key: 'permohonan', label: 'Permohonan', status: 'selesai' },
    { key: 'pengadaan', label: 'Pengadaan', status: 'selesai' },
    { key: 'pembelian_barang', label: 'Pembelian Barang', status: 'selesai' },
    { key: 'penerimaan_barang', label: 'Penerimaan Barang', status: isSelesai ? 'selesai' : 'sedang_diproses' },
    { key: 'selesai', label: 'Selesai', status: isSelesai ? 'selesai' : 'belum_dimulai' },
  ]).map((step) => {
    const isStepSelesai =
      step.status === 'selesai' ||
      (isSelesai && (step.key === 'penerimaan_barang' || step.key === 'selesai'));
    return {
      key: step.key,
      label: step.label,
      status: isStepSelesai
        ? 'selesai'
        : step.status === 'sedang_diproses'
        ? 'sedang_berlangsung'
        : 'belum_dimulai',
    };
  });

  const trackingTimeline: TrackingTimelineEvent[] = (detail?.tracking?.timeline || []).map(
    (t, idx) => ({
      id: idx,
      tanggal: t.tanggal,
      keterangan: t.keterangan,
      aktif: t.aktif,
    })
  );

  return (
    <AppLayout
      activeRoute="pengadaan"
      navItems={PERLENGKAPAN_NAV_ITEMS}
      roleInitials="PL"
      roleTitle="Perlengkapan"
      roleSubtitle="Unit Perlengkapan"
      basePath="/perlengkapan"
      profileHref="/perlengkapan/profil"
      notifikasiHref="/perlengkapan/notifikasi"
      user={user}
      breadcrumb={[
        { label: 'LIST PENGADAAN', href: '/perlengkapan/pengadaan' },
        { label: 'DETAIL PENGADAAN' },
      ]}
    >
      <div className="space-y-6 pb-12">
        <HeroBanner
          eyebrow="PENGADAAN"
          title="Detail Pengadaan"
          statusBadge={
            <StatusPill
              status={detail?.status || 'sedang_diproses'}
              label={detail?.status_label || (isSelesai ? 'Selesai' : 'Sedang Diproses')}
            />
          }
          description={`Nomor ${detail?.nomor_pengadaan || '-'} · Diajukan ${formatIsoDate(detail?.tanggal_pengajuan)}`}
          ctaLabel="Kembali"
          ctaIcon={ArrowLeft}
          ctaVariant="translucent"
          onCta={onBack}
        />

        <TrackingPengadaanCard
          nomorPengadaan={detail?.nomor_pengadaan}
          judulPengadaan={detail?.judul}
          nominal={detail?.nominal_kontrak ?? detail?.nominal}
          statusPengadaan={detail?.status || (isSelesai ? 'barang_diterima' : 'berjalan')}
          statusLabel={detail?.status_label || (isSelesai ? 'Selesai' : 'Sedang Diproses')}
          stepper={trackingStepper}
          timeline={trackingTimeline}
        />

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
          <PerlengkapanInformasiCard detail={detail} isSelesai={isSelesai} />
          <PerlengkapanVendorDokumenCard
            vendorNama={detail?.vendor?.nama}
            dokumen={detail?.vendor?.dokumen}
            onViewDokumen={onViewDokumen}
            onDownloadDokumen={onDownloadDokumen}
          />
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
          <PerlengkapanDokumenBarangCard
            pengadaanId={detail?.id}
            nomorPengadaan={detail?.nomor_pengadaan}
            isSelesai={isSelesai}
            isLockedByPembayaran={isLockedByPembayaran}
            savedDocs={detail?.penerimaan?.dokumen_barang}
            dokumenBarangFiles={dokumenBarangFiles}
            onAddDokumenBarang={onAddDokumenBarang}
            onRemoveDokumenBarang={onRemoveDokumenBarang}
            onViewDokumen={onViewDokumen}
            onDownloadDokumen={onDownloadDokumen}
            onViewNewDokumen={onViewNewDokumen}
            onDownloadNewDokumen={onDownloadNewDokumen}
            formatFileSize={formatFileSize}
          />
          <PerlengkapanDokumentasiCard
            pengadaanId={detail?.id}
            isSelesai={isSelesai}
            isLockedByPembayaran={isLockedByPembayaran}
            savedFotos={detail?.penerimaan?.dokumentasi_foto}
            dokumentasiFotoFiles={dokumentasiFotoFiles}
            onAddDokumentasiFoto={onAddDokumentasiFoto}
            onRemoveDokumentasiFoto={onRemoveDokumentasiFoto}
            onViewDokumentasi={onViewDokumentasi || onViewDokumen}
            onDownloadDokumentasi={onDownloadDokumentasi || onDownloadDokumen}
            onViewNewFoto={onViewNewFoto}
            onDownloadNewFoto={onDownloadNewFoto}
            formatFileSize={formatFileSize}
          />
        </div>

        {/* Footer / Action Bar */}
        <div className="bg-white rounded-2xl p-4 sm:p-5 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex items-center gap-2 text-xs text-[#5F6F6A]">
            <Info className="w-4 h-4 text-[#8A9A95] shrink-0" />
            <span>
              {isLockedByPembayaran
                ? 'Pengadaan sudah memiliki dokumen pembayaran sehingga BAST dan dokumentasi barang tidak dapat diunggah atau diubah.'
                : isSelesai
                ? 'Seluruh berkas serah terima barang telah lengkap dan tersimpan secara permanen.'
                : 'Pastikan dokumen barang/jasa dan minimal 1 foto dokumentasi sudah diunggah sebelum dikirim.'}
            </span>
          </div>

          <div className="flex flex-wrap items-center justify-end gap-3 shrink-0">
            {isSelesai && (
              <div className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4F6EC] text-[#0B7A4E] text-xs font-bold border border-[#BDE8D1]">
                <CheckCircle2 className="w-4 h-4" />
                <span>Penerimaan Barang Selesai</span>
              </div>
            )}

            <button
              type="button"
              onClick={onBack}
              disabled={isSubmitting}
              className="px-5 py-2.5 min-h-[44px] rounded-xl border border-[#E4EBE8] text-xs font-semibold text-[#5F6F6A] hover:bg-[#EEF5F2] transition-colors cursor-pointer disabled:opacity-50"
            >
              {isSelesai || isLockedByPembayaran ? 'Kembali' : 'Batal'}
            </button>

            {!isSelesai ? (
              !isLockedByPembayaran && (
                <button
                  type="button"
                  onClick={handleOpenConfirm}
                  disabled={isSubmitting || dokumenBarangFiles.length === 0 || dokumentasiFotoFiles.length === 0}
                  className="inline-flex items-center justify-center gap-2 px-6 py-2.5 min-h-[44px] rounded-xl bg-[#0E7C5A] hover:bg-[#09573E] text-white text-xs font-bold transition-all shadow-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {isSubmitting ? (
                    <>
                      <Loader2 className="w-4 h-4 animate-spin" />
                      <span>Mengirim...</span>
                    </>
                  ) : (
                    <span>Kirim</span>
                  )}
                </button>
              )
            ) : (
              onEdit &&
              !isLockedByPembayaran && (
                <button
                  type="button"
                  onClick={onEdit}
                  className="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl bg-[#0E7C5A] hover:bg-[#09573E] text-white text-xs font-bold transition-all shadow-sm cursor-pointer"
                  title="Edit dokumen atau penerimaan pengadaan ini"
                >
                  <Edit3 className="w-4 h-4" />
                  <span>Edit Pengadaan</span>
                </button>
              )
            )}
          </div>
        </div>
      </div>

      {/* Konfirmasi Kirim Penerimaan Barang Modal */}
      <KonfirmasiPenerimaanModal
        isOpen={confirmOpen}
        onClose={handleCloseConfirm}
        onConfirm={onSubmitPenerimaan}
        nomorPengadaan={detail?.nomor_pengadaan}
        judulPengadaan={detail?.judul}
        totalDokumenBarang={dokumenBarangFiles.length}
        totalDokumentasiFoto={dokumentasiFotoFiles.length}
        isSubmitting={isSubmitting}
      />

      {/* Document Preview Modal */}
      <DocumentPreviewModal
        isOpen={previewBlobUrl !== null}
        onClose={onClosePreview || (() => {})}
        blobUrl={previewBlobUrl}
        filename={previewDocName || 'Dokumentasi_Foto.jpg'}
        label="Pratinjau Dokumentasi"
        size={previewDocSize || 'Foto Dokumentasi'}
        onDownload={onDownloadPreview}
      />
    </AppLayout>
  );
};

export default PerlengkapanPengadaanShowTemplate;
