import { useState, useEffect, type FC, type FormEvent } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { useAuth } from '../../../hooks/useAuth';
import usePemohonPermohonan from '../../../hooks/usePemohonPermohonan';
import pemohonService from '../../../services/pemohonService';
import { extractServerErrors } from '../../../utils/fileValidation';
import PemohonPermohonanIndexTemplate from '../../../components/templates/Pemohon/PemohonPermohonanIndexTemplate';
import type { PermohonanItem } from '../../../types/permohonan';

export const PermohonanIndex: FC = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { user } = useAuth();

  const locationState = location.state as {
    flashMessage?: string;
    flash?: { type: 'success' | 'error'; message: string };
  } | null;

  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(
    locationState?.flash ??
      (locationState?.flashMessage
        ? { type: 'success', message: locationState.flashMessage }
        : null)
  );

  useEffect(() => {
    if (locationState?.flash || locationState?.flashMessage) {
      navigate(location.pathname, { replace: true, state: null });
    }
  }, [location.pathname, locationState, navigate]);

  const {
    items,
    pagination,
    isLoading,
    hasError,
    errorMessage,
    searchQuery,
    setSearchQuery,
    selectedStatus,
    selectedTahun,
    selectedBulan,
    filterModalOpen,
    setFilterModalOpen,
    handlePageChange,
    handleSearchSubmit,
    handleApplyFilter,
    handleResetFilter,
    handleTahunChange,
    handleBulanChange,
    refetch,
  } = usePemohonPermohonan();

  const [deleteTarget, setDeleteTarget] = useState<PermohonanItem | null>(null);
  const [isDeleting, setIsDeleting] = useState(false);

  const selectedStatuses =
    selectedStatus && selectedStatus !== 'semua'
      ? selectedStatus.split(',')
      : [];

  const handleApplyFilterStatuses = (statuses: string[]) => {
    handleApplyFilter(statuses.length > 0 ? statuses.join(',') : 'semua');
  };

  const handleClearSearch = () => {
    setSearchQuery('');
    handleSearchSubmit();
  };

  const handleView = (item: PermohonanItem) => {
    navigate(`/pemohon/permohonan/${item.id}`);
  };

  const handleEdit = (item: PermohonanItem) => {
    navigate(`/pemohon/permohonan/${item.id}/edit`);
  };

  const handleAskDelete = (item: PermohonanItem) => {
    setDeleteTarget(item);
  };

  const handleCancelDelete = () => {
    setDeleteTarget(null);
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget || !deleteTarget.id) return;
    setIsDeleting(true);
    setFlash(null);
    try {
      const res = await pemohonService.deletePermohonan(deleteTarget.id);
      setDeleteTarget(null);
      setFlash({
        type: 'success',
        message: res.message || 'Permohonan pengadaan berhasil dihapus.',
      });
      void refetch();
    } catch (err: unknown) {
      console.error('Failed to delete permohonan:', err);
      const { message } = extractServerErrors(err);
      setDeleteTarget(null);
      setFlash({
        type: 'error',
        message: message || 'Gagal menghapus permohonan. Permohonan mungkin sudah diproses.',
      });
    } finally {
      setIsDeleting(false);
    }
  };

  return (
    <>
      <PemohonPermohonanIndexTemplate
        user={user}
        items={items}
        isLoading={isLoading}
        hasError={hasError}
        errorMessage={errorMessage}
        searchQuery={searchQuery}
        onSearchChange={setSearchQuery}
        onSearchSubmit={(e: FormEvent) => handleSearchSubmit(e)}
        onClearSearch={handleClearSearch}
        selectedBulan={selectedBulan}
        onBulanChange={handleBulanChange}
        selectedTahun={selectedTahun}
        onTahunChange={handleTahunChange}
        filterModalOpen={filterModalOpen}
        onToggleFilterModal={setFilterModalOpen}
        selectedStatuses={selectedStatuses}
        onApplyFilters={handleApplyFilterStatuses}
        onResetFilters={handleResetFilter}
        pagination={pagination}
        onPageChange={handlePageChange}
        onRetry={refetch}
        onCreatePermohonan={() => navigate('/pemohon/permohonan/create')}
        onView={handleView}
        onEdit={handleEdit}
        onDelete={handleAskDelete}
        deleteTarget={deleteTarget}
        onCancelDelete={handleCancelDelete}
        onConfirmDelete={handleConfirmDelete}
        isDeleting={isDeleting}
      />
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={() => setFlash(null)}
      />
    </>
  );
};

export default PermohonanIndex;
