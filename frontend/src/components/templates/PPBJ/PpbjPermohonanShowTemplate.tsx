import type { FC } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  ArrowLeft,
  Lock,
  Info,
  AlertCircle,
} from 'lucide-react';
import AppLayout from '../General/AppLayout';
import HeroBanner from '../../organisms/HeroBanner';
import StatusPill from '../../atoms/StatusPill';
import DokumenListCard from '../../organisms/DokumenListCard';
import DocumentCard from '../../organisms/DocumentCard';
import { PermohonanInfoSection } from '../../organisms/PermohonanInfoSection';
import CatatanPerencanaanCard from '../../organisms/Bidang2/CatatanPerencanaanCard';
import PermohonanShowPaketList from '../../molecules/PermohonanShowPaketList';
import PengadaanSplitForm from '../../organisms/PengadaanSplitForm';
import { PPBJ_NAV_ITEMS } from '../../../constants/ppbjNav';
import { formatTanggalIndo, formatBytes } from '../../../utils/formatters';
import type { PpbjPermohonanDetail } from '../../../types/ppbj';
import type { DokumenItem } from '../../../types/dokumen';
import type { AppTopbarUser } from '../../organisms/AppTopbar';

export interface PpbjPermohonanShowTemplateProps {
  user?: AppTopbarUser | null;
  permohonan?: PpbjPermohonanDetail | null;
  dokumenList?: DokumenItem[];
  isLoading?: boolean;
  flash?: {
    success?: string;
    error?: string;
  };
  errors?: Record<string, string>;
  onSaveDraft?: (data: { items: any[] }) => Promise<void> | void;
  onDeleteDraft?: (paketId: number | string) => Promise<void> | void;
  onSubmitToReviewer?: () => Promise<void> | void;
  onViewDokumen?: (doc: DokumenItem) => void;
  onDownloadDokumen?: (doc: DokumenItem) => void;
  previewBlobUrl?: string | null;
  previewDocId?: number | string | null;
  isLoadingPreview?: boolean;
  isViewingId?: number | string | null;
  isDownloadingId?: number | string | null;
}

export const PpbjPermohonanShowTemplate: FC<PpbjPermohonanShowTemplateProps> = ({
  user = null,
  permohonan = null,
  dokumenList = [],
  isLoading = false,
  flash = {},
  onSaveDraft,
  onDeleteDraft,
  onSubmitToReviewer: _onSubmitToReviewer,
  onViewDokumen,
  onDownloadDokumen,
  previewBlobUrl = null,
  previewDocId = null,
  isLoadingPreview = false,
  isViewingId = null,
  isDownloadingId = null,
}) => {
  const navigate = useNavigate();
  const isRevised = (permohonan?.revisi_ke ?? 0) > 0;
  const canSplit = Boolean(permohonan?.bisa_dipecah);
  const isLocked = Boolean(permohonan?.sudah_dikunci);
  const hasPaket = Boolean(permohonan?.paket_list && permohonan.paket_list.length > 0);
  const hasDitolak = Boolean(permohonan?.paket_list?.some((p) => p.status === 'ditolak'));

  return (
    <AppLayout
      activeRoute="permohonan"
      navItems={PPBJ_NAV_ITEMS}
      basePath="/ppbj"
      notifikasiHref="/ppbj/notifikasi"
      roleInitials="PB"
      roleTitle="PPBJ"
      roleSubtitle="Pengadaan Barang & Jasa"
      user={user}
      flash={flash}
      breadcrumb={[
        { label: 'PPBJ', href: '/ppbj/dashboard' },
        { label: 'DAFTAR PERMOHONAN', href: '/ppbj/permohonan' },
        { label: permohonan?.nomor_surat || 'DETAIL PERMOHONAN' },
      ]}
    >
      <div className="space-y-6">
        {isLoading || !permohonan ? (
          <div className="bg-white rounded-2xl border border-[#E4EBE8] p-16 text-center shadow-xs">
            <div className="flex flex-col items-center justify-center gap-3">
              <div className="w-8 h-8 border-3 border-[#0E7C5A] border-t-transparent rounded-full animate-spin" />
              <p className="text-sm font-medium text-[#5F6F6A]">Memuat detail permohonan pengadaan...</p>
            </div>
          </div>
        ) : (
          <>
            {/* Hero Banner with Status Pill & Back CTA */}
            <HeroBanner
              eyebrow="PENGADAAN"
              title={
                <div className="flex flex-wrap items-center gap-3">
                  <span className="text-xl md:text-2xl font-bold tracking-tight text-white">Detail Permohonan</span>
                  <StatusPill
                    status={(permohonan as { status_display?: string }).status_display || permohonan.status}
                    label={(permohonan as { status_label?: string }).status_label}
                  />
                  {isRevised && (
                    <span className="inline-flex items-center text-xs font-semibold text-[#B54708] bg-[#FEF6EE] border border-[#FECDCA] px-2 py-0.5 rounded-full">
                      Revisi ke-{permohonan.revisi_ke}
                    </span>
                  )}
                </div>
              }
              description={`Nomor ${permohonan.nomor_surat || '-'} · Diajukan ${formatTanggalIndo(permohonan.tanggal_pengajuan || permohonan.created_at, true)}`}
              ctaLabel="Kembali"
              ctaIcon={ArrowLeft}
              ctaVariant="translucent"
              onCta={() => navigate('/ppbj/dashboard')}
            />

            {/* Card 1: Informasi Permohonan */}
            <PermohonanInfoSection
              permohonan={{
                nomor_surat: permohonan.nomor_surat,
                created_at: permohonan.tanggal_pengajuan || permohonan.created_at,
                judul: permohonan.judul,
                unit_nama: permohonan.unit_nama,
                pembuat_nama: permohonan.pembuat_nama,
                estimasi_anggaran: permohonan.estimasi_anggaran,
                status: permohonan.status,
                status_display: (permohonan as { status_display?: string }).status_display,
                status_label: (permohonan as { status_label?: string }).status_label,
              }}
            />

            {/* Card 2: Dokumen Proses Sebelumnya */}
            <div className="space-y-4">
              <DokumenListCard
                title="Dokumen Proses Sebelumnya"
                dokumenList={dokumenList}
                nomorSurat={permohonan.nomor_surat}
                judul={permohonan.judul}
                unitNama={permohonan.unit_nama}
                tanggal={permohonan.tanggal_pengajuan || permohonan.created_at}
                onViewNewTab={onViewDokumen}
                onDownload={onDownloadDokumen}
                isViewingId={isViewingId}
                isDownloadingId={isDownloadingId}
                previewBlobUrl={previewBlobUrl}
                previewDocId={previewDocId}
                isLoadingPreview={isLoadingPreview}
              />

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {(permohonan.memo_list ?? []).length > 0 ? (
                  (permohonan.memo_list ?? []).map((memo) => {
                    const memoDoc: DokumenItem = {
                      id: memo.id,
                      nama_asli: memo.nama_asli,
                      tipe_dokumen: 'memo_persetujuan',
                      ukuran_bytes: memo.ukuran_bytes,
                      mime_type: memo.mime_type,
                      versi: memo.versi,
                      download_url: memo.download_url,
                    };
                    return (
                      <DocumentCard
                        key={memo.id}
                        category={memo.kategori}
                        filename={memo.nama_asli}
                        size={`PDF • ${formatBytes(memo.ukuran_bytes)}`}
                        onView={onViewDokumen ? () => onViewDokumen(memoDoc) : undefined}
                        onDownload={onDownloadDokumen ? () => onDownloadDokumen(memoDoc) : undefined}
                      />
                    );
                  })
                ) : (
                  <div className="md:col-span-2 p-4 rounded-2xl border border-dashed border-[#DCE5E1] bg-[#FAFCFB] text-xs text-[#5F6F6A]">
                    Belum ada memo persetujuan dari Bidang 2 atau PPK.
                  </div>
                )}
              </div>

              <CatatanPerencanaanCard
                catatan={{
                  catatan: permohonan.catatan_perencanaan ?? null,
                  pemeriksa_peran: 'Tim Perencanaan',
                }}
                makList={permohonan.mak_list.map((mak, index) => ({
                  id: `${mak.kode}-${index}`,
                  kode: mak.kode,
                  nama: mak.nama,
                  ppk_nama: mak.ppk_nama ?? null,
                }))}
              />
            </div>

            {/* Card 3: Dokumen Pengadaan */}
            <section
              className="bg-white rounded-[20px] border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.05)] p-5 space-y-4"
              aria-labelledby="heading-split"
            >
              <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3 border-b border-[#F0F4F2] gap-3">
                <div>
                  <h2 id="heading-split" className="text-base font-bold text-[#14201C]">
                    Dokumen Pengadaan
                  </h2>
                  <p className="text-xs text-[#5F6F6A] mt-0.5">
                    Unggah dokumen pengadaan, tentukan MAK, lalu submit langsung ke reviewer
                  </p>
                </div>
              </div>

              {!canSplit && (
                <div className="p-4 rounded-2xl bg-[#F8FAF9] border border-[#E4EBE8] flex items-start gap-3">
                  <Info className="w-5 h-5 text-[#5F6F6A] shrink-0 mt-0.5" />
                  <div className="text-xs text-[#5F6F6A] leading-relaxed">
                    Permohonan belum dapat diproses dokumen pengadaannya karena belum memperoleh persetujuan lengkap dari{' '}
                    <strong className="text-[#14201C]">Bidang 2</strong> dan{' '}
                    <strong className="text-[#14201C]">PPK</strong>.
                  </div>
                </div>
              )}

              {canSplit && (
                <>
                  {/* Alert jika ada paket yang ditolak */}
                  {hasDitolak && (
                    <div className="p-4 rounded-2xl bg-[#FEF3F2] border border-[#FECDCA] flex items-start gap-3 text-xs text-[#B42318]">
                      <AlertCircle className="w-5 h-5 shrink-0 mt-0.5 text-[#D92D20]" />
                      <div className="leading-relaxed">
                        <strong className="block text-sm font-bold text-[#B42318] mb-1">
                          Terdapat Paket Pengadaan yang Ditolak oleh Reviewer
                        </strong>
                        <span>
                          Reviewer mengembalikan paket dokumen pengadaan untuk diperbaiki. Silakan klik tombol{' '}
                          <strong className="font-bold underline">Revisi</strong> pada tabel paket di bawah untuk melihat alasan penolakan dan memperbarui dokumen pengadaan.
                        </span>
                      </div>
                    </div>
                  )}

                  {/* Daftar Paket Pengadaan yang Telah Dibuat */}
                  {hasPaket && (
                    <div className="space-y-3">
                      <div className="flex items-center justify-between">
                        <h3 className="text-sm font-bold text-[#14201C]">
                          Daftar Paket Pengadaan ({permohonan.paket_list?.length || 0})
                        </h3>
                      </div>
                      <PermohonanShowPaketList
                        paketList={permohonan.paket_list || []}
                        sudahDikunci={isLocked}
                        onDelete={onDeleteDraft}
                      />
                    </div>
                  )}

                  {/* Form Pembuatan Pengadaan atau Status Terkunci */}
                  {isLocked ? (
                    <div className="p-4 rounded-2xl bg-[#F0F4F2] border border-[#CFDAD6] flex items-start gap-3">
                      <Lock className="w-5 h-5 text-[#0E7C5A] shrink-0 mt-0.5" />
                      <div className="text-xs text-[#14201C] leading-relaxed">
                        <strong className="block text-[#0E7C5A] mb-0.5">
                          Paket Pengadaan Telah Terkunci
                        </strong>
                        Dokumen paket pengadaan telah disubmit ke reviewer. Permohonan ini telah dikunci sehingga penambahan paket baru tidak diperbolehkan.
                      </div>
                    </div>
                  ) : (
                    <div>
                      <PengadaanSplitForm
                        permohonanId={permohonan.id}
                        estimasiAnggaran={Number(permohonan.estimasi_anggaran) || 0}
                        sisaAnggaran={permohonan.sisa_anggaran}
                        availableMak={permohonan.available_mak || []}
                        referenceData={permohonan.reference_data || { jenis: [], metode: [], level: [] }}
                        onSubmit={onSaveDraft}
                      />
                    </div>
                  )}
                </>
              )}
            </section>
          </>
        )}
      </div>
    </AppLayout>
  );
};

export default PpbjPermohonanShowTemplate;
