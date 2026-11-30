import { useCallback, useEffect, useState, type FC } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import usePpPengajuan from '../../../hooks/usePpPengajuan';
import PpkPengadaanIndexTemplate from '../../../components/templates/PPK/PpkPengadaanIndexTemplate';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { PPK_NAV_ITEMS } from '@/constants/ppkNav';

interface FlashState {
  type: 'success' | 'error';
  message: string;
}

export const PpkPengadaanIndex: FC = () => {
  const location = useLocation();
  const navigate = useNavigate();
  const [flash, setFlash] = useState<FlashState | null>(
    () => (location.state as { flash?: FlashState } | null)?.flash ?? null
  );

  useEffect(() => {
    const state = location.state as { flash?: FlashState } | null;
    if (state?.flash) {
      setFlash(state.flash);
      navigate(location.pathname + location.search, { replace: true, state: null });
    }
  }, [location.pathname, location.search, location.state, navigate]);

  const handleCloseFlash = useCallback(() => setFlash(null), []);

  const {
    items,
    totalCount,
    currentPage,
    lastPage,
    searchQuery,
    selectedStatuses,
    selectedBulan,
    selectedTahun,
    filterModalOpen,
    isLoading,
    error,
    setSearchQuery,
    setSelectedBulan,
    setSelectedTahun,
    setCurrentPage,
    setFilterModalOpen,
    handleSearchSubmit,
    handleApplyFilter,
  } = usePpPengajuan('/ppk');

  return (
    <>
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={handleCloseFlash}
      />
      <PpkPengadaanIndexTemplate
        items={items}
        totalCount={totalCount}
        searchQuery={searchQuery}
        selectedStatuses={selectedStatuses}
        selectedBulan={selectedBulan}
        selectedTahun={selectedTahun}
        currentPage={currentPage}
        lastPage={lastPage}
        isLoading={isLoading}
        errorMessage={error || ''}
        filterModalOpen={filterModalOpen}
        navItems={PPK_NAV_ITEMS}
        onSearchChange={setSearchQuery}
        onSearchSubmit={handleSearchSubmit}
        onBulanChange={setSelectedBulan}
        onTahunChange={setSelectedTahun}
        onPageChange={setCurrentPage}
        onOpenFilterModal={() => setFilterModalOpen(true)}
        onCloseFilterModal={() => setFilterModalOpen(false)}
        onApplyFilter={handleApplyFilter}
      />
    </>
  );
};

export default PpkPengadaanIndex;
