import { useState, type FC } from 'react';
import { ArrowLeft, Bell, Loader2 } from 'lucide-react';
import AppLayout, { type AppTopbarUser } from '../General/AppLayout';
import StatusPill from '../../atoms/StatusPill';
import HeroBanner from '../../organisms/HeroBanner';
import TrackingPengadaanCard, {
  type TrackingStepItem,
  type TrackingTimelineEvent,
} from '../../organisms/TrackingPengadaanCard';
import DocumentPreviewModal from '../../organisms/DocumentPreviewModal';
import KonfirmasiPembayaranModal from '../../organisms/Keuangan/KonfirmasiPembayaranModal';
import KeuanganInformasiCard from '../../organisms/Keuangan/KeuanganInformasiCard';
import KeuanganDokumenSection from '../../organisms/Keuangan/KeuanganDokumenSection';
import KeuanganBuktiPembayaranCard from '../../organisms/Keuangan/KeuanganBuktiPembayaranCard';
import { FlashMessage } from '../../molecules/FlashMessage';
import { KEUANGAN_NAV_ITEMS } from '../../../constants/keuanganNav';
import { formatIsoDate } from '../../../utils/formatDate';
import type {
  KeuanganPengadaanDetail,
  KeuanganDokumenItem,
  BuktiBayarFormItem,
  KeuanganBuktiBayarItem,
} from '../../../types/keuangan';

export interface KeuanganPengadaanShowTemplateProps {
  user?: AppTopbarUser | null;
  detail: KeuanganPengadaanDetail | null;
  isLoading?: boolean;
  isSubmitting?: boolean;
  buktiBayarItems: BuktiBayarFormItem[];
  onAddBuktiBayarItem: () => void;
  onRemoveBuktiBayarItem: (index: number) => void;
  onUpdateBuktiBayarItem: (
    index: number,
    field: 'tanggal_pembayaran' | 'file' | 'existing_file',
    value: string | File | KeuanganBuktiBayarItem | null
  ) => void;
  onSubmitBuktiBayar: () => void;
  onBack: () => void;
  onViewDokumen?: (doc: KeuanganDokumenItem) => void;
  onDownloadDokumen?: (doc: KeuanganDokumenItem) => void;
  previewBlobUrl?: string | null;
  previewDocName?: string | null;
  onClosePreview?: () => void;
  isConfirmOpen?: boolean;
  onOpenConfirm?: () => void;
  onCloseConfirm?: () => void;
  toast?: { type: 'success' | 'error'; message: string } | null;
  onDismissToast?: () => void;
  isEditing?: boolean;
  onStartEdit?: () => void;
  onCancelEdit?: () => void;
}

const STEP_KEYS = ['permohonan', 'pengadaan', 'pembelian_barang', 'penerimaan_barang', 'selesai'];

export const KeuanganPengadaanShowTemplate: FC<KeuanganPengadaanShowTemplateProps> = ({
  user,
  detail,
  isLoading = false,
  isSubmitting = false,
  buktiBayarItems,
  onAddBuktiBayarItem,
  onRemoveBuktiBayarItem,
  onUpdateBuktiBayarItem,
  onSubmitBuktiBayar,
  onBack,
  onViewDokumen,
  onDownloadDokumen,
  previewBlobUrl = null,
  previewDocName = null,
  onClosePreview,
  isConfirmOpen,
  onOpenConfirm,
  onCloseConfirm,
  toast = null,
  onDismissToast,
  isEditing = false,
  onStartEdit,
  onCancelEdit,
}) => {
  const [internalConfirmOpen, setInternalConfirmOpen] = useState(false);
  const confirmOpen = isConfirmOpen !== undefined ? isConfirmOpen : internalConfirmOpen;
  const handleOpenConfirm = onOpenConfirm || (() => setInternalConfirmOpen(true));
  const handleCloseConfirm = onCloseConfirm || (() => setInternalConfirmOpen(false));

  if (isLoading || !detail) {
    return (
      <AppLayout
        activeRoute="pengadaan"
        navItems={KEUANGAN_NAV_ITEMS}
        roleInitials="KE"
        roleTitle="Keuangan"
        roleSubtitle="Unit Keuangan"
        basePath="/keuangan"
        user={user}
        profileHref="/keuangan/profil"
        notifikasiHref="/keuangan/notifikasi"
      >
        <div className="py-24 text-center">
          <Loader2 className="w-8 h-8 text-[#0E7C5A] animate-spin mx-auto mb-3" />
          <p className="text-sm font-medium text-[#5F6F6A]">Memuat detail pengadaan...</p>
        </div>
      </AppLayout>
    );
  }

  const isSelesai = detail.status === 'selesai' || detail.pembayaran?.status === 'selesai';

  const trackingStepper: TrackingStepItem[] = (detail.tracking_proses?.stepper || []).map((step, idx) => ({
    key: STEP_KEYS[idx] || step.id || `step-${idx}`,
    label: step.label,
    status: step.status === 'selesai' ? 'selesai' : step.status === 'current' ? 'sedang_berlangsung' : 'belum_dimulai',
  }));

  const trackingTimeline: TrackingTimelineEvent[] = (detail.tracking_proses?.timeline || []).map((item, idx) => ({
    id: idx,
    tanggal: item.waktu,
    keterangan: item.deskripsi,
  }));

  return (
    <AppLayout
      activeRoute="pengadaan"
      navItems={KEUANGAN_NAV_ITEMS}
      roleInitials="KE"
      roleTitle="Keuangan"
      roleSubtitle="Unit Keuangan"
      basePath="/keuangan"
      user={user}
      profileHref="/keuangan/profil"
      notifikasiHref="/keuangan/notifikasi"
    >
      <div className="space-y-6 max-w-6xl mx-auto pb-12">
        {/* Breadcrumb */}
        <nav aria-label="Breadcrumb" className="text-[11px] font-semibold text-[#8A9A95] uppercase tracking-wider flex items-center gap-1.5">
          <span>LIST PENGADAAN</span>
          <span>&gt;</span>
          <span className="text-[#0E7C5A]">DETAIL PENGADAAN</span>
        </nav>

        <HeroBanner
          eyebrow="PENGADAAN"
          title="Detail Pengadaan"
          statusBadge={
            <StatusPill
              status={detail.status || 'menunggu_input'}
              label={detail.status_label || (isSelesai ? 'Selesai' : 'Menunggu Input')}
            />
          }
          description={`No. Pengadaan ${detail.nomor_pengadaan || '-'} · Permohonan ${detail.nomor_permohonan || '-'} · Diajukan ${formatIsoDate(detail.tanggal_pengajuan)}`}
          ctaLabel="Kembali"
          ctaIcon={ArrowLeft}
          ctaVariant="translucent"
          onCta={onBack}
        />

        {/* Tanggal Pengingat Pengadaan */}
        {detail.tanggal_pengingat && (
          <div className="bg-[#FFF8EE] border border-[#FDE68A] rounded-2xl px-5 py-3.5 flex items-center justify-between text-xs text-[#B45309]">
            <div className="flex items-center gap-2 font-semibold">
              <Bell className="w-4 h-4 text-[#D97706]" />
              <span>Tanggal Pengingat Pengadaan</span>
            </div>
            <span className="font-bold text-[#14201C]">{formatIsoDate(detail.tanggal_pengingat)}</span>
          </div>
        )}

        <KeuanganInformasiCard detail={detail} isSelesai={isSelesai} />

        <TrackingPengadaanCard
          nomorPengadaan={detail.nomor_pengadaan}
          judulPengadaan={detail.judul}
          nominal={detail.informasi_pengadaan?.biaya_riil ?? detail.informasi_pengadaan?.nominal_estimasi}
          statusPengadaan={isSelesai ? 'selesai' : 'berjalan'}
          statusLabel={detail.status_label || (isSelesai ? 'Selesai' : 'Menunggu Input')}
          stepper={trackingStepper}
          timeline={trackingTimeline}
        />

        <KeuanganDokumenSection
          allDocs={detail.dokumen_diterima || []}
          verifikasiPp={detail.informasi_pengadaan?.verifikasi_pp}
          persetujuanPpk={detail.informasi_pengadaan?.persetujuan_ppk}
          onViewDokumen={onViewDokumen}
          onDownloadDokumen={onDownloadDokumen}
        />

        <KeuanganBuktiPembayaranCard
          isSelesai={isSelesai}
          isEditing={isEditing}
          isSubmitting={isSubmitting}
          canInputPembayaran={Boolean(detail.pembayaran?.can_input_pembayaran)}
          pembayaranTanggal={detail.pembayaran?.tanggal_pembayaran}
          savedDocs={detail.pembayaran?.dokumen_bukti_bayar}
          buktiBayarItems={buktiBayarItems}
          onAddBuktiBayarItem={onAddBuktiBayarItem}
          onRemoveBuktiBayarItem={onRemoveBuktiBayarItem}
          onUpdateBuktiBayarItem={onUpdateBuktiBayarItem}
          onOpenConfirm={handleOpenConfirm}
          onBack={onBack}
          onStartEdit={onStartEdit}
          onCancelEdit={onCancelEdit}
          onViewDokumen={onViewDokumen}
          onDownloadDokumen={onDownloadDokumen}
        />
      </div>

      <KonfirmasiPembayaranModal
        isOpen={confirmOpen}
        onClose={handleCloseConfirm}
        onConfirm={() => {
          handleCloseConfirm();
          onSubmitBuktiBayar();
        }}
        isSubmitting={isSubmitting}
        tanggalPembayaran={
          buktiBayarItems
            .map((item) => item.tanggal_pembayaran)
            .filter(Boolean)
            .join(', ') || '-'
        }
        totalFiles={buktiBayarItems.filter((item) => item.file !== null).length}
      />

      <FlashMessage
        type={toast?.type}
        message={toast?.message ?? null}
        onClose={onDismissToast}
      />

      {previewBlobUrl && (
        <DocumentPreviewModal
          isOpen={Boolean(previewBlobUrl)}
          onClose={onClosePreview || (() => {})}
          filename={previewDocName || 'Pratinjau Dokumen'}
          blobUrl={previewBlobUrl}
        />
      )}
    </AppLayout>
  );
};

export default KeuanganPengadaanShowTemplate;
