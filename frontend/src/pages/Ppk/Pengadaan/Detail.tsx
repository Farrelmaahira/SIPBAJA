import { useState, useEffect, useCallback, type FC } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import ppkService from '../../../services/ppkService';
import { usePengadaanDokumen } from '../../../hooks/usePengadaanDokumen';
import PpkPengadaanDetailTemplate from '../../../components/templates/PPK/PpkPengadaanDetailTemplate';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { extractServerErrors } from '../../../utils/fileValidation';
import { PPK_NAV_ITEMS } from '@/constants/ppkNav';
import type { NotificationItem } from '../../../types/notification';
import type { PpPengadaanDetailPayload } from '../../../types/pp';

export interface PpkPengadaanDetailProps {
  detail?: PpPengadaanDetailPayload;
  recentNotifications?: NotificationItem[];
  unreadNotificationsCount?: number;
}

export const PpkPengadaanDetail: FC<PpkPengadaanDetailProps> = ({
  detail: initialDetail,
  recentNotifications: initialNotifs = [],
  unreadNotificationsCount: initialUnreadCount = 0,
}) => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();

  const [detail, setDetail] = useState<PpPengadaanDetailPayload>(initialDetail || {});
  const [recentNotifications, setRecentNotifications] = useState<NotificationItem[]>(initialNotifs);
  const [unreadNotificationsCount, setUnreadNotificationsCount] =
    useState<number>(initialUnreadCount);

  const [confirmApproveOpen, setConfirmApproveOpen] = useState<boolean>(false);
  const [rejectOpen, setRejectOpen] = useState<boolean>(false);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [rejectError, setRejectError] = useState<string>('');
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

  const handleCloseFlash = useCallback(() => setFlash(null), []);

  const [pembayaranContext, setPembayaranContext] = useState<any>(null);
  const [isLoadingPembayaran, setIsLoadingPembayaran] = useState<boolean>(false);

  const dokumenPengadaan = usePengadaanDokumen(detail);

  const fetchPembayaran = (signal?: AbortSignal) => {
    if (!id) return;
    setIsLoadingPembayaran(true);
    ppkService
      .getPembayaranReview(id, signal)
      .then((data) => setPembayaranContext(data))
      .catch((err) => {
        if (err?.name !== 'CanceledError') {
          // ignore
        }
      })
      .finally(() => setIsLoadingPembayaran(false));
  };

  useEffect(() => {
    if (!id || initialDetail) {
      return;
    }

    const controller = new AbortController();

    ppkService
      .getPengajuanShow(id, controller.signal)
      .then((res) => {
        if (controller.signal.aborted) {
          return;
        }

        const payload = res.data ?? {};
        setDetail(payload);
        if (payload.recent_notifications) setRecentNotifications(payload.recent_notifications);
        if (payload.unread_notifications_count !== undefined) {
          setUnreadNotificationsCount(payload.unread_notifications_count);
        }
      })
      .catch((err: unknown) => {
        if (!controller.signal.aborted) {
          console.error('Gagal memuat detail pengadaan PPK:', err);
          setFlash({ type: 'error', message: 'Gagal memuat data pengadaan.' });
        }
      });

    fetchPembayaran(controller.signal);

    return () => controller.abort();
  }, [id, initialDetail]);

  const targetId = detail.pengadaan?.id || id;

  const handleApprovePembayaran = async (memo: File, catatan?: string) => {
    if (!targetId) return;
    try {
      const res = await ppkService.approvePembayaran(targetId, memo, catatan);
      setFlash({
        type: 'success',
        message: res.message || 'Persetujuan pembayaran berhasil dikirim.',
      });
      fetchPembayaran();
    } catch (err) {
      const { message } = extractServerErrors(err);
      setFlash({
        type: 'error',
        message: message || 'Gagal menyetujui pembayaran.',
      });
      throw err;
    }
  };

  const handleRejectPembayaran = async (alasan: string) => {
    if (!targetId) return;
    try {
      const res = await ppkService.rejectPembayaran(targetId, alasan);
      setFlash({
        type: 'success',
        message: res.message || 'Penolakan pembayaran berhasil dikirim.',
      });
      fetchPembayaran();
    } catch (err) {
      const { message } = extractServerErrors(err);
      setFlash({
        type: 'error',
        message: message || 'Gagal menolak pembayaran.',
      });
      throw err;
    }
  };

  const handleConfirmApprovePengadaan = async () => {
    if (!targetId) {
      return;
    }

    setSubmitting(true);
    setFlash(null);

    try {
      const res = await ppkService.approvePengadaan(targetId);
      setConfirmApproveOpen(false);
      navigate('/ppk/pengadaan', {
        state: {
          flash: {
            type: 'success',
            message: res.message || 'Dokumen pengadaan berhasil disetujui.',
          },
        },
      });
    } catch (err) {
      const { message } = extractServerErrors(err);
      setFlash({
        type: 'error',
        message: message || 'Gagal menyetujui dokumen pengadaan.',
      });
      setConfirmApproveOpen(false);
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirmRejectPengadaan = async (alasan: string) => {
    if (!alasan || alasan.trim().length < 5) {
      setRejectError('Alasan penolakan wajib diisi minimal 5 karakter.');
      return;
    }

    if (!targetId) {
      return;
    }

    setRejectError('');
    setSubmitting(true);

    try {
      const res = await ppkService.rejectPengadaan(targetId, alasan.trim());
      setRejectOpen(false);
      navigate('/ppk/pengadaan', {
        state: {
          flash: {
            type: 'success',
            message: res.message || 'Dokumen pengadaan berhasil ditolak.',
          },
        },
      });
    } catch (err) {
      const { fieldErrors, message } = extractServerErrors(err);
      const errMsg =
        fieldErrors.alasan || fieldErrors.catatan || message || 'Gagal menolak dokumen pengadaan.';
      setRejectError(errMsg);
      setFlash({ type: 'error', message: errMsg });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <>
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={handleCloseFlash}
      />
      <PpkPengadaanDetailTemplate
        detail={detail}
        recentNotifications={recentNotifications}
        unreadNotificationsCount={unreadNotificationsCount}
        navItems={PPK_NAV_ITEMS}
        primaryDokumenPengadaan={dokumenPengadaan.primaryDokumenPengadaan}
        previewBlobUrl={dokumenPengadaan.previewBlobUrl}
        isLoadingPreview={dokumenPengadaan.isLoadingPreview}
        downloadingDocId={dokumenPengadaan.downloadingDocId}
        onDownloadDokumen={dokumenPengadaan.handleDownload}
        onViewDokumen={dokumenPengadaan.handleViewNewTab}
        confirmApproveOpen={confirmApproveOpen}
        rejectOpen={rejectOpen}
        submitting={submitting}
        rejectError={rejectError}
        onOpenConfirmApprove={() => setConfirmApproveOpen(true)}
        onCloseConfirmApprove={() => setConfirmApproveOpen(false)}
        onConfirmApprove={handleConfirmApprovePengadaan}
        onOpenReject={() => {
          setRejectError('');
          setRejectOpen(true);
        }}
        onCloseReject={() => setRejectOpen(false)}
        onConfirmReject={handleConfirmRejectPengadaan}
        pembayaranContext={pembayaranContext}
        isLoadingPembayaran={isLoadingPembayaran}
        onApprovePembayaran={handleApprovePembayaran}
        onRejectPembayaran={handleRejectPembayaran}
      />
    </>
  );
};

export default PpkPengadaanDetail;
