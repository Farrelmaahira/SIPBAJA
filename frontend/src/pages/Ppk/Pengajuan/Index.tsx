import { useCallback, useEffect, useState, type FC } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import PpkPermohonanIndexTemplate from '../../../components/templates/PPK/PpkPermohonanIndexTemplate';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { usePpkPermohonanList } from '../../../hooks/usePpkPermohonanList';
import { useNotifications } from '../../../hooks/useNotifications';
import { PPK_NAV_ITEMS } from '@/constants/ppkNav';

interface FlashState {
  type: 'success' | 'error';
  message: string;
}

export const PpkPermohonanIndex: FC = () => {
  const location = useLocation();
  const navigate = useNavigate();
  const list = usePpkPermohonanList();
  const { recentNotifications, unreadCount } = useNotifications();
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

  return (
    <>
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={handleCloseFlash}
      />
      <PpkPermohonanIndexTemplate
        navItems={PPK_NAV_ITEMS}
        rows={list.data}
        meta={list.meta}
        search={list.search}
        onSearchChange={list.setSearch}
        onSearchSubmit={list.handleSearchSubmit}
        selectedStatuses={list.selectedStatuses}
        bulan={list.bulan}
        tahun={list.tahun}
        onBulanChange={list.setBulan}
        onTahunChange={list.setTahun}
        filterOpen={list.filterOpen}
        onOpenFilter={() => list.setFilterOpen(true)}
        onCloseFilter={() => list.setFilterOpen(false)}
        onApplyFilter={list.handleApplyFilter}
        onPageChange={list.setPage}
        isLoading={list.isLoading}
        error={list.error}
        recentNotifications={recentNotifications}
        unreadNotificationsCount={unreadCount}
      />
    </>
  );
};

export default PpkPermohonanIndex;
