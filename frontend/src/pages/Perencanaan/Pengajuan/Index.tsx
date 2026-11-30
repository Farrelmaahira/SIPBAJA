import { useState, useEffect, type FC, type FormEvent } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import PerencanaanPengajuanIndexTemplate from '../../../components/templates/Perencanaan/PerencanaanPengajuanIndexTemplate';
import perencanaanService from '../../../services/perencanaanService';
import type { PermohonanTerbaruItem } from '../../../types/perencanaan';

export const PerencanaanPengajuanIndex: FC = () => {
  const location = useLocation();
  const navigate = useNavigate();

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

  const [filterModalOpen, setFilterModalOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedStatuses, setSelectedStatuses] = useState<string[]>([]);
  const [selectedBulan, setSelectedBulan] = useState<string>('');
  const [selectedTahun, setSelectedTahun] = useState<string>('');
  const [currentPage, setCurrentPage] = useState<number>(1);
  const [lastPage, setLastPage] = useState<number>(1);
  const [items, setItems] = useState<PermohonanTerbaruItem[]>([]);
  const [totalCount, setTotalCount] = useState<number>(0);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string>('');

  const fetchPengajuan = async (
    q = searchQuery,
    statuses = selectedStatuses,
    bulan = selectedBulan,
    tahun = selectedTahun,
    page = currentPage,
    signal?: AbortSignal
  ) => {
    setIsLoading(true);
    setErrorMessage('');
    try {
      const res = await perencanaanService.getPengajuanList(
        {
          q,
          statuses,
          bulan: bulan || undefined,
          tahun: tahun || undefined,
          page,
        },
        signal
      );

      if (Array.isArray(res.data)) {
        setItems(res.data);
        setTotalCount(res.meta?.total ?? res.data.length);
        setCurrentPage(res.meta?.current_page ?? page);
        setLastPage(res.meta?.last_page ?? 1);
      } else {
        setItems([]);
        setTotalCount(0);
      }
    } catch (err: unknown) {
      if (!signal?.aborted) {
        console.error('Failed to fetch Perencanaan pengajuan:', err);
        setErrorMessage('Gagal memuat daftar permohonan.');
      }
    } finally {
      if (!signal?.aborted) {
        setIsLoading(false);
      }
    }
  };

  useEffect(() => {
    const controller = new AbortController();
    const timer = setTimeout(() => {
      void fetchPengajuan(
        searchQuery,
        selectedStatuses,
        selectedBulan,
        selectedTahun,
        currentPage,
        controller.signal
      );
    }, 300);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [searchQuery, selectedStatuses, selectedBulan, selectedTahun, currentPage]);

  const handleSearchChange = (value: string) => {
    setCurrentPage(1);
    setSearchQuery(value);
  };

  const handleSearchSubmit = (e: FormEvent) => {
    e.preventDefault();
    setCurrentPage(1);
    void fetchPengajuan(searchQuery, selectedStatuses, selectedBulan, selectedTahun, 1);
  };

  const handleApplyFilter = (statuses: string[]) => {
    setCurrentPage(1);
    setSelectedStatuses(statuses);
  };

  const handleBulanChange = (bulan: string) => {
    setCurrentPage(1);
    setSelectedBulan(bulan);
  };

  const handleTahunChange = (tahun: string) => {
    setCurrentPage(1);
    setSelectedTahun(tahun);
  };

  return (
    <>
      <PerencanaanPengajuanIndexTemplate
        items={items}
        totalCount={totalCount}
        searchQuery={searchQuery}
        selectedStatuses={selectedStatuses}
        selectedBulan={selectedBulan}
        selectedTahun={selectedTahun}
        currentPage={currentPage}
        lastPage={lastPage}
        isLoading={isLoading}
        errorMessage={errorMessage}
        filterModalOpen={filterModalOpen}
        onSearchChange={handleSearchChange}
        onSearchSubmit={handleSearchSubmit}
        onBulanChange={handleBulanChange}
        onTahunChange={handleTahunChange}
        onPageChange={setCurrentPage}
        onOpenFilterModal={() => setFilterModalOpen(true)}
        onCloseFilterModal={() => setFilterModalOpen(false)}
        onApplyFilter={handleApplyFilter}
      />
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={() => setFlash(null)}
      />
    </>
  );
};

export default PerencanaanPengajuanIndex;
