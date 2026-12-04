import { useEffect, useState, type FC } from 'react';
import {
  Eye,
  Download,
  FileCode,
  Info,
  CheckCircle2,
  ShieldCheck,
  Image as ImageIcon,
} from 'lucide-react';
import api from '../../../services/api';
import DokumenListCard from '../DokumenListCard';
import DocumentCard from '../DocumentCard';
import type { KeuanganDokumenItem } from '../../../types/keuangan';
import type { DokumenItem } from '../../../types/dokumen';

export interface KeuanganDokumenSectionProps {
  allDocs: KeuanganDokumenItem[];
  verifikasiPp?: string;
  persetujuanPpk?: string;
  onViewDokumen?: (doc: KeuanganDokumenItem) => void;
  onDownloadDokumen?: (doc: KeuanganDokumenItem) => void;
}

const toDokumenItem = (doc: KeuanganDokumenItem): DokumenItem => ({
  id: doc.id,
  nama_asli: doc.nama,
  tipe_dokumen: doc.tipe,
  ukuran_bytes: doc.ukuran_bytes ?? 0,
  mime_type: doc.is_image ? 'image/jpeg' : 'application/pdf',
  download_url: doc.url,
});

interface KeuanganDokumenListWithPreviewProps {
  title: string;
  docs: KeuanganDokumenItem[];
  onViewNewTab?: (dokumen: DokumenItem) => void;
  onDownload?: (dokumen: DokumenItem) => void;
  emptyTitle: string;
  emptyDescription: string;
  autoExpand?: boolean;
}

const KeuanganDokumenListWithPreview: FC<KeuanganDokumenListWithPreviewProps> = ({
  title,
  docs,
  onViewNewTab,
  onDownload,
  emptyTitle,
  emptyDescription,
  autoExpand = false,
}) => {
  const [previewBlobUrl, setPreviewBlobUrl] = useState<string | null>(null);
  const [isLoadingPreview, setIsLoadingPreview] = useState<boolean>(false);

  const primaryDoc = docs[0] ?? null;

  useEffect(() => {
    if (!primaryDoc?.url) {
      setPreviewBlobUrl(null);
      return;
    }

    let cancelled = false;
    let createdUrl: string | null = null;
    setIsLoadingPreview(true);

    const requestUrl = primaryDoc.url.replace(/^\/api(?=\/)/, '');

    api
      .get(requestUrl, {
        params: { disposition: 'inline' },
        responseType: 'blob',
      })
      .then((res) => {
        if (cancelled) return;
        const contentType =
          typeof res.headers['content-type'] === 'string'
            ? res.headers['content-type']
            : primaryDoc.is_image
            ? 'image/jpeg'
            : 'application/pdf';
        const blob = new Blob([res.data], { type: contentType });
        createdUrl = URL.createObjectURL(blob);
        setPreviewBlobUrl(createdUrl);
      })
      .catch(() => {
        if (!cancelled) {
          setPreviewBlobUrl(null);
        }
      })
      .finally(() => {
        if (!cancelled) {
          setIsLoadingPreview(false);
        }
      });

    return () => {
      cancelled = true;
      if (createdUrl) {
        URL.revokeObjectURL(createdUrl);
      }
    };
  }, [primaryDoc?.id, primaryDoc?.url, primaryDoc?.is_image]);

  return (
    <DokumenListCard
      title={title}
      dokumenList={docs.map(toDokumenItem)}
      onViewNewTab={onViewNewTab}
      onDownload={onDownload}
      previewBlobUrl={previewBlobUrl}
      previewDocId={primaryDoc?.id}
      isLoadingPreview={isLoadingPreview}
      emptyTitle={emptyTitle}
      emptyDescription={emptyDescription}
      autoExpand={autoExpand}
    />
  );
};

export const KeuanganDokumenSection: FC<KeuanganDokumenSectionProps> = ({
  allDocs,
  verifikasiPp,
  persetujuanPpk,
  onViewDokumen,
  onDownloadDokumen,
}) => {
  const findOriginal = (dok: DokumenItem): KeuanganDokumenItem =>
    allDocs.find((d) => String(d.id) === String(dok.id)) ?? {
      id: dok.id,
      tipe: dok.tipe_dokumen || 'Dokumen',
      nama: dok.nama_asli,
      ukuran: '-',
      ukuran_bytes: dok.ukuran_bytes,
      url: dok.download_url || '',
    };

  const handleViewFromList = onViewDokumen
    ? (dok: DokumenItem) => onViewDokumen(findOriginal(dok))
    : undefined;

  const handleDownloadFromList = onDownloadDokumen
    ? (dok: DokumenItem) => onDownloadDokumen(findOriginal(dok))
    : undefined;

  const permohonanDocs = allDocs.filter(
    (d) => d.kategori === 'permohonan' || d.tipe.toLowerCase().includes('permohonan')
  );

  const pengadaanDocs = allDocs.filter(
    (d) =>
      d.kategori === 'pengadaan' ||
      (d.tipe.toLowerCase().includes('pengadaan') && !d.tipe.toLowerCase().includes('penerimaan'))
  );

  const pembelianDocs = allDocs.filter(
    (d) =>
      d.kategori === 'pembelian' ||
      d.tipe.toLowerCase().includes('kontrak') ||
      d.tipe.toLowerCase().includes('spk') ||
      d.tipe.toLowerCase().includes('kwitansi') ||
      d.tipe.toLowerCase().includes('invoice') ||
      d.tipe.toLowerCase().includes('surat pembelian')
  );

  const pembayaranDocs = allDocs.filter(
    (d) =>
      d.kategori === 'pembayaran' ||
      (d.tipe.toLowerCase().includes('persetujuan') && !d.tipe.toLowerCase().includes('permohonan')) ||
      (d.tipe.toLowerCase().includes('pembayaran') && !d.tipe.toLowerCase().includes('bukti'))
  );

  const memoBidang2Doc = pembayaranDocs.find(
    (d) =>
      (d.tipe.toLowerCase().includes('memo') || d.tipe.toLowerCase().includes('persetujuan')) &&
      (d.tipe.toLowerCase().includes('bidang') || d.nama.toLowerCase().includes('bidang'))
  );

  const memoPpkDoc = pembayaranDocs.find(
    (d) =>
      (d.tipe.toLowerCase().includes('memo') || d.tipe.toLowerCase().includes('persetujuan')) &&
      (d.tipe.toLowerCase().includes('ppk') || d.nama.toLowerCase().includes('ppk'))
  );

  const tagihanDocs = pembayaranDocs.filter(
    (d) => d !== memoBidang2Doc && d !== memoPpkDoc
  );

  const vendorDocs = allDocs.filter(
    (d) =>
      d.kategori === 'vendor' ||
      d.tipe.toLowerCase().includes('legalitas') ||
      d.tipe.toLowerCase().includes('vendor')
  );

  const renderDocCard = (doc: KeuanganDokumenItem) => (
    <div
      key={doc.id}
      className="bg-[#FAFCFB] border border-[#E4EBE8] rounded-2xl p-4 flex flex-col justify-between hover:border-[#A8DAC7] transition-all"
    >
      <div className="space-y-2">
        <div className="flex items-center justify-between">
          <span className="text-[11px] font-bold text-[#5F6F6A] uppercase tracking-wider block">
            {doc.tipe}
          </span>
          {onDownloadDokumen && (
            <button
              type="button"
              onClick={() => onDownloadDokumen(doc)}
              className="text-[#8A9A95] hover:text-[#0E7C5A] transition-colors p-1"
              title="Unduh Berkas"
            >
              <Download className="w-3.5 h-3.5" />
            </button>
          )}
        </div>

        <div className="flex items-center gap-2.5">
          <div className="w-8 h-8 rounded-xl bg-[#FDECEC] text-[#E5484D] flex items-center justify-center shrink-0">
            {doc.is_image ? <ImageIcon className="w-4 h-4" /> : <FileCode className="w-4 h-4" />}
          </div>
          <div className="overflow-hidden min-w-0 flex-1">
            <span className="font-bold text-xs text-[#14201C] block truncate" title={doc.nama}>
              {doc.nama}
            </span>
            <span className="text-[10px] text-[#8A9A95] font-medium block">
              {doc.ukuran}
            </span>
          </div>
        </div>
      </div>

      <div className="pt-3 mt-3 border-t border-[#EEF3F0]">
        {onViewDokumen && (
          <button
            type="button"
            onClick={() => onViewDokumen(doc)}
            className="w-full py-1.5 px-3 rounded-lg bg-white border border-[#E2E8F0] hover:bg-[#F0F4F2] text-[#0E7C5A] text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
          >
            <Eye className="w-3.5 h-3.5" />
            <span>{doc.is_image ? 'Lihat Foto' : 'Lihat Dokumen'}</span>
          </button>
        )}
      </div>
    </div>
  );

  return (
    <>
      {/* Card 3: Dokumen Permohonan (Full Width DokumenListCard) */}
      <KeuanganDokumenListWithPreview
        title="Dokumen Permohonan"
        docs={permohonanDocs}
        onViewNewTab={handleViewFromList}
        onDownload={handleDownloadFromList}
        emptyTitle="Tidak ada dokumen permohonan"
        emptyDescription="Surat permohonan dan memo persetujuan permohonan akan muncul di sini."
      />

      {/* Card 4: Verifikasi PP & Persetujuan PPK di atas Dokumen Pengadaan */}
      <div className="space-y-4">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
          {/* Verifikasi oleh PP */}
          <div className="bg-white rounded-[22px] p-5 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between space-y-3">
            <div className="flex items-center justify-between">
              <span className="text-[11px] font-bold text-[#8A9A95] uppercase tracking-wider">
                Verifikasi oleh PP
              </span>
              <span className="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-[#DCFCE7] text-[#16A34A]">
                Terverifikasi
              </span>
            </div>

            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-xl bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0">
                <ShieldCheck className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <span className="text-[10px] font-bold text-[#16A34A] uppercase tracking-wider block">
                  PEJABAT PENGADAAN (PP)
                </span>
                <span className="font-bold text-xs text-[#14201C] block truncate">
                  {verifikasiPp || 'Diverifikasi oleh PP'}
                </span>
              </div>
            </div>

            <p className="text-[11px] text-[#5F6F6A] leading-relaxed">
              Dokumen pengadaan telah diverifikasi oleh Pejabat Pengadaan (PP) dan dinyatakan memenuhi syarat.
            </p>
          </div>

          {/* Persetujuan oleh PPK */}
          <div className="bg-white rounded-[22px] p-5 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] flex flex-col justify-between space-y-3">
            <div className="flex items-center justify-between">
              <span className="text-[11px] font-bold text-[#8A9A95] uppercase tracking-wider">
                Persetujuan oleh PPK
              </span>
              <span className="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-[#DCFCE7] text-[#16A34A]">
                Disetujui
              </span>
            </div>

            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-xl bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0">
                <CheckCircle2 className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <span className="text-[10px] font-bold text-[#16A34A] uppercase tracking-wider block">
                  PEJABAT PEMBUAT KOMITMEN (PPK)
                </span>
                <span className="font-bold text-xs text-[#14201C] block truncate">
                  {persetujuanPpk || 'Disetujui oleh PPK'}
                </span>
              </div>
            </div>

            <p className="text-[11px] text-[#5F6F6A] leading-relaxed">
              Paket pengadaan telah disetujui oleh PPK untuk dapat dilanjutkan ke tahap pembelian barang/jasa.
            </p>
          </div>
        </div>

        <KeuanganDokumenListWithPreview
          title="Dokumen Pengadaan"
          docs={pengadaanDocs}
          onViewNewTab={handleViewFromList}
          onDownload={handleDownloadFromList}
          emptyTitle="Tidak ada berkas dokumen pengadaan"
          emptyDescription="Berkas dokumen pengadaan yang diunggah oleh PPBJ akan muncul di sini."
          autoExpand={true}
        />
      </div>

      {/* Card 5: Dokumen Pembelian (oleh PPBJ) */}
      <div className="bg-white rounded-[22px] p-6 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] space-y-4">
        <div className="flex items-center justify-between">
          <div>
            <h2 className="text-base font-bold text-[#14201C]">Dokumen Pembelian (oleh PPBJ)</h2>
            <p className="text-xs text-[#5F6F6A]">
              Surat Kontrak, SPK, Kwitansi, Invoice, dan Surat Pembelian yang diunggah oleh PPBJ
            </p>
          </div>
          {pembelianDocs.length > 0 && (
            <span className="text-[10px] font-semibold px-2.5 py-1 rounded-full bg-[#EEF5F2] text-[#0E7C5A]">
              {pembelianDocs.length} Berkas
            </span>
          )}
        </div>

        {pembelianDocs.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {pembelianDocs.map(renderDocCard)}
          </div>
        ) : (
          <div className="p-4 bg-[#F8FAFC] border border-[#E2E8F0] border-dashed rounded-xl flex items-center justify-center gap-2 text-xs text-[#8A9A95]">
            <Info className="w-4 h-4 text-[#8A9A95]" />
            <span>Belum ada dokumen pembelian yang diunggah oleh PPBJ.</span>
          </div>
        )}
      </div>

      {/* Card 6: Dokumen Pembayaran (Memo Bidang 2 & PPK di atas Dokumen Tagihan) */}
      <div className="space-y-4">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {memoBidang2Doc ? (
            <DocumentCard
              category="Memo Persetujuan Pembayaran Bidang 2"
              filename={memoBidang2Doc.nama}
              size={`PDF • ${memoBidang2Doc.ukuran}`}
              onView={onViewDokumen ? () => onViewDokumen(memoBidang2Doc) : undefined}
              onDownload={onDownloadDokumen ? () => onDownloadDokumen(memoBidang2Doc) : undefined}
            />
          ) : (
            <div className="p-4 rounded-2xl border border-dashed border-[#DCE5E1] bg-[#FAFCFB] text-xs text-[#5F6F6A]">
              Belum ada memo persetujuan pembayaran dari Bidang 2.
            </div>
          )}

          {memoPpkDoc ? (
            <DocumentCard
              category="Memo Persetujuan Pembayaran PPK"
              filename={memoPpkDoc.nama}
              size={`PDF • ${memoPpkDoc.ukuran}`}
              onView={onViewDokumen ? () => onViewDokumen(memoPpkDoc) : undefined}
              onDownload={onDownloadDokumen ? () => onDownloadDokumen(memoPpkDoc) : undefined}
            />
          ) : (
            <div className="p-4 rounded-2xl border border-dashed border-[#DCE5E1] bg-[#FAFCFB] text-xs text-[#5F6F6A]">
              Belum ada memo persetujuan pembayaran dari PPK.
            </div>
          )}
        </div>

        <KeuanganDokumenListWithPreview
          title="Dokumen Tagihan Pembayaran"
          docs={tagihanDocs}
          onViewNewTab={handleViewFromList}
          onDownload={handleDownloadFromList}
          emptyTitle="Tidak ada dokumen tagihan"
          emptyDescription="Dokumen tagihan pembayaran yang diunggah oleh PPBJ akan muncul di sini."
        />
      </div>

      {/* Card 7: Dokumen Vendor (oleh PPBJ) */}
      <div className="bg-white rounded-[22px] p-6 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)] space-y-4">
        <div className="flex items-center justify-between">
          <div>
            <h2 className="text-base font-bold text-[#14201C]">Dokumen Vendor (Legalitas Vendor oleh PPBJ)</h2>
            <p className="text-xs text-[#5F6F6A]">
              Dokumen legalitas vendor yang diunggah oleh PPBJ
            </p>
          </div>
          {vendorDocs.length > 0 && (
            <span className="text-[10px] font-semibold px-2.5 py-1 rounded-full bg-[#EEF5F2] text-[#0E7C5A]">
              {vendorDocs.length} Berkas
            </span>
          )}
        </div>

        {vendorDocs.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {vendorDocs.map(renderDocCard)}
          </div>
        ) : (
          <div className="p-4 bg-[#F8FAFC] border border-[#E2E8F0] border-dashed rounded-xl flex items-center justify-center gap-2 text-xs text-[#8A9A95]">
            <Info className="w-4 h-4 text-[#8A9A95]" />
            <span>Belum ada dokumen legalitas vendor yang diunggah oleh PPBJ.</span>
          </div>
        )}
      </div>
    </>
  );
};

export default KeuanganDokumenSection;
