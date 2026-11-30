import { useState, useEffect, useCallback, type FC } from 'react';
import { useParams } from 'react-router-dom';
import ppService from '../../../services/ppService';
import PpPengadaanDetailTemplate from '../../../components/templates/PP/PpPengadaanDetailTemplate';
import FlashMessage from '@/components/molecules/FlashMessage';
import { extractServerErrors } from '../../../utils/fileValidation';
import type { AppNavItem as PpNavItem } from '../../../components/templates/General/AppLayout';
import type { PpPengadaanDetailPayload } from '../../../types/pp';
import type { NotificationItem } from '../../../types/notification';

export interface PpShowProps {
  detail?: PpPengadaanDetailPayload;
  recentNotifications?: NotificationItem[];
  unreadNotificationsCount?: number;
  basePath?: string;
  roleInitials?: string;
  roleTitle?: string | null;
  roleSubtitle?: string | null;
  navItems?: PpNavItem[] | null;
  keputusanTitle?: string;
  keputusanNote?: string;
}

export const PpPengajuanShow: FC<PpShowProps> = ({
  detail: initialDetail,
  recentNotifications = [],
  unreadNotificationsCount = 0,
  basePath = '/pp',
  roleInitials = 'PP',
  roleTitle = null,
  roleSubtitle = null,
  navItems = null,
  keputusanTitle = 'Keputusan PP',
  keputusanNote = 'Khusus pengadaan Rp50 – 200 juta. Pastikan dokumen dan data sudah sesuai.',
}) => {
  const { id } = useParams<{ id: string }>();

  const [detail, setDetail] = useState<PpPengadaanDetailPayload>(initialDetail || {});
  const [notifications, setNotifications] = useState<NotificationItem[]>(recentNotifications);
  const [unreadCount, setUnreadCount] = useState<number>(unreadNotificationsCount);
  const [confirmApproveOpen, setConfirmApproveOpen] = useState(false);
  const [rejectOpen, setRejectOpen] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [rejectError, setRejectError] = useState('');
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);
  const handleCloseFlash = useCallback(() => setFlash(null), []);

  const fetchDetail = useCallback(async (signal?: AbortSignal) => {
    if (!id) return;
    try {
      const res = await ppService.getPengajuanDetail(id, basePath, signal);
      const payload = res.data || {};
      setDetail(payload);
      if (payload.recent_notifications) setNotifications(payload.recent_notifications);
      if (payload.unread_notifications_count !== undefined) {
        setUnreadCount(payload.unread_notifications_count);
      }
    } catch (err: unknown) {
      if (!signal?.aborted) {
        console.error('Failed to fetch pengadaan detail:', err);
        setFlash({ type: 'error', message: 'Gagal memuat detail pengadaan.' });
      }
    }
  }, [id, basePath]);

  useEffect(() => {
    if (initialDetail) {
      setDetail(initialDetail);
      return;
    }
    if (!id) return;

    const controller = new AbortController();
    void fetchDetail(controller.signal);

    return () => controller.abort();
  }, [id, initialDetail, fetchDetail]);

  const targetId = detail.pengadaan?.id || id;

  const handleApprove = async () => {
    if (!targetId) return;
    setSubmitting(true);
    setFlash(null);
    try {
      const res = await ppService.approvePengadaan(targetId, basePath);
      setConfirmApproveOpen(false);
      setFlash({
        type: 'success',
        message: res.message || 'Dokumen pengadaan berhasil diverifikasi dan diteruskan ke PPK.',
      });
      await fetchDetail();
    } catch (err: unknown) {
      const serverErr = extractServerErrors(err);
      setFlash({
        type: 'error',
        message: serverErr.message || 'Gagal menyetujui dokumen pengadaan.',
      });
      setConfirmApproveOpen(false);
    } finally {
      setSubmitting(false);
    }
  };

  const handleReject = async (alasan: string) => {
    if (!alasan || !alasan.trim()) {
      setRejectError('Alasan penolakan / catatan revisi wajib diisi.');
      return;
    }
    if (!targetId) return;
    setSubmitting(true);
    setRejectError('');
    setFlash(null);
    try {
      const res = await ppService.rejectPengadaan(targetId, alasan, basePath);
      setRejectOpen(false);
      setFlash({
        type: 'success',
        message:
          res.message ||
          'Dokumen pengadaan berhasil ditolak dan dikembalikan ke PPBJ untuk direvisi.',
      });
      await fetchDetail();
    } catch (err: unknown) {
      const serverErr = extractServerErrors(err);
      const errorMessage =
        serverErr.fieldErrors.alasan ||
        serverErr.fieldErrors.catatan ||
        serverErr.message ||
        'Terjadi kesalahan saat memproses penolakan.';
      setRejectError(errorMessage);
      setFlash({ type: 'error', message: errorMessage });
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
      <PpPengadaanDetailTemplate
        detail={detail}
        recentNotifications={notifications}
        unreadNotificationsCount={unreadCount}
        basePath={basePath}
        roleInitials={roleInitials}
        roleTitle={roleTitle}
        roleSubtitle={roleSubtitle}
        navItems={navItems}
        keputusanTitle={keputusanTitle}
        keputusanNote={keputusanNote}
        confirmApproveOpen={confirmApproveOpen}
        rejectOpen={rejectOpen}
        submitting={submitting}
        rejectError={rejectError}
        onOpenConfirmApprove={() => setConfirmApproveOpen(true)}
        onCloseConfirmApprove={() => setConfirmApproveOpen(false)}
        onConfirmApprove={handleApprove}
        onOpenReject={() => {
          setRejectError('');
          setRejectOpen(true);
        }}
        onCloseReject={() => setRejectOpen(false)}
        onConfirmReject={handleReject}
      />
    </>
  );
};

export default PpPengajuanShow;
