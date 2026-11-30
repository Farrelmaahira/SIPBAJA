import { useState, useEffect, useCallback, type FC, type FormEvent } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import ppkService from '../../../services/ppkService';
import PpkPembayaranTemplate from '../../../components/templates/PPK/PpkPembayaranTemplate';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { extractServerErrors, validateUploadFile } from '../../../utils/fileValidation';
import type { NotificationItem } from '../../../types/notification';
import type { PpDocumentPreviewInfo, PpPengadaanDetailPayload } from '../../../types/pp';
import { PPK_NAV_ITEMS } from '@/constants/ppkNav';

export interface PpkPembayaranProps {
  detail?: PpPengadaanDetailPayload;
  recentNotifications?: NotificationItem[];
  unreadNotificationsCount?: number;
}

export const PpkPengajuanPembayaran: FC<PpkPembayaranProps> = ({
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

  const [galleryOpen, setGalleryOpen] = useState<boolean>(false);
  const [previewDoc, setPreviewDoc] = useState<PpDocumentPreviewInfo | null>(null);
  const [approveModalOpen, setApproveModalOpen] = useState<boolean>(false);
  const [rejectModalOpen, setRejectModalOpen] = useState<boolean>(false);

  const [selectedMemoFile, setSelectedMemoFile] = useState<File | null>(null);
  const [memoFileError, setMemoFileError] = useState<string>('');
  const [catatanApprove, setCatatanApprove] = useState<string>('');

  const [alasanTolak, setAlasanTolak] = useState<string>('');
  const [alasanError, setAlasanError] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

  const handleCloseFlash = useCallback(() => setFlash(null), []);

  useEffect(() => {
    if (!initialDetail && id) {
      let isMounted = true;
      ppkService
        .getPembayaranDetail(id)
        .then((res) => {
          if (!isMounted) return;
          const payload = res.data ?? {};
          setDetail(payload);
          if (payload.recent_notifications) setRecentNotifications(payload.recent_notifications);
          if (payload.unread_notifications_count !== undefined) {
            setUnreadNotificationsCount(payload.unread_notifications_count);
          }
        })
        .catch((err) => {
          console.error('Failed to fetch PPK pembayaran:', err);
          if (isMounted) {
            setFlash({ type: 'error', message: 'Gagal memuat detail pembayaran.' });
          }
        });

      return () => {
        isMounted = false;
      };
    }
  }, [id, initialDetail]);

  const handleSelectMemoFile = (file: File | null) => {
    setSelectedMemoFile(file);
    if (!file) {
      setMemoFileError('Berkas Memo Persetujuan Pembayaran wajib dipilih.');
      return;
    }
    const validationErr = validateUploadFile(file);
    setMemoFileError(validationErr || '');
  };

  const handleApproveSubmit = async (e: FormEvent) => {
    e.preventDefault();
    const validationErr = validateUploadFile(selectedMemoFile);
    if (validationErr || !selectedMemoFile) {
      setMemoFileError(validationErr || 'Berkas Memo Persetujuan Pembayaran wajib dipilih.');
      return;
    }

    const targetId = detail.pengadaan?.id || id;
    if (!targetId) return;

    setSubmitting(true);
    setMemoFileError('');
    setFlash(null);
    try {
      const res = await ppkService.approvePembayaran(targetId, selectedMemoFile, catatanApprove);
      setApproveModalOpen(false);
      navigate('/ppk/pengadaan', {
        state: {
          flash: {
            type: 'success',
            message: res.message || 'Persetujuan pembayaran berhasil dikirim.',
          },
        },
      });
    } catch (err) {
      const { fieldErrors, message } = extractServerErrors(err);
      const errMsg = fieldErrors.memo || message || 'Gagal menyetujui pembayaran.';
      setMemoFileError(errMsg);
      setFlash({ type: 'error', message: errMsg });
    } finally {
      setSubmitting(false);
    }
  };

  const handleRejectSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!alasanTolak || alasanTolak.trim().length < 5) {
      setAlasanError('Catatan penolakan wajib diisi minimal 5 karakter.');
      return;
    }

    const targetId = detail.pengadaan?.id || id;
    if (!targetId) return;

    setAlasanError('');
    setSubmitting(true);
    setFlash(null);
    try {
      const res = await ppkService.rejectPembayaran(targetId, alasanTolak.trim());
      setRejectModalOpen(false);
      navigate('/ppk/pengadaan', {
        state: {
          flash: {
            type: 'success',
            message: res.message || 'Penolakan pembayaran berhasil dikirim.',
          },
        },
      });
    } catch (err) {
      const { fieldErrors, message } = extractServerErrors(err);
      const errMsg = fieldErrors.alasan || message || 'Gagal menolak pembayaran.';
      setAlasanError(errMsg);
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
      <PpkPembayaranTemplate
        navItems={PPK_NAV_ITEMS}
        detail={detail}
        galleryOpen={galleryOpen}
        onOpenGallery={() => setGalleryOpen(true)}
        onCloseGallery={() => setGalleryOpen(false)}
        previewDoc={previewDoc}
        onOpenPreviewDoc={setPreviewDoc}
        onClosePreviewDoc={() => setPreviewDoc(null)}
        approveModalOpen={approveModalOpen}
        onOpenApproveModal={() => setApproveModalOpen(true)}
        onCloseApproveModal={() => setApproveModalOpen(false)}
        selectedMemoFile={selectedMemoFile}
        memoFileError={memoFileError}
        catatanApprove={catatanApprove}
        onSelectMemoFile={handleSelectMemoFile}
        onCatatanApproveChange={setCatatanApprove}
        onApproveSubmit={handleApproveSubmit}
        rejectModalOpen={rejectModalOpen}
        onOpenRejectModal={() => setRejectModalOpen(true)}
        onCloseRejectModal={() => setRejectModalOpen(false)}
        alasanTolak={alasanTolak}
        alasanError={alasanError}
        onAlasanTolakChange={setAlasanTolak}
        onRejectSubmit={handleRejectSubmit}
        submitting={submitting}
        recentNotifications={recentNotifications}
        unreadNotificationsCount={unreadNotificationsCount}
      />
    </>
  );
};

export default PpkPengajuanPembayaran;
