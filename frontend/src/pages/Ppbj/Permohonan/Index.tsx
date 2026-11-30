import { useEffect, useState, useMemo, type FC, type FormEvent } from 'react';
import ppbjService from '../../../services/ppbjService';
import { useAuth } from '../../../hooks/useAuth';
import PpbjPermohonanIndexTemplate from '../../../components/templates/PPBJ/PpbjPermohonanIndexTemplate';
import type { PpbjPermohonanItem } from '../../../types/ppbj';
import type { AppTopbarUser } from '../../../components/organisms/AppTopbar';

export const PpbjPermohonanIndex: FC = () => {
  const { user } = useAuth();
  const [filterModalOpen, setFilterModalOpen] = useState<boolean>(false);
  const [items, setItems] = useState<PpbjPermohonanItem[]>([]);
  const [totalCount, setTotalCount] = useState<number>(0);
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [submittedSearch, setSubmittedSearch] = useState<string>('');
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [selectedStatuses, setSelectedStatuses] = useState<string[]>([]);
  const [selectedBulan, setSelectedBulan] = useState<string>('');
  const [selectedTahun, setSelectedTahun] = useState<string>('');
  const [currentPage, setCurrentPage] = useState<number>(1);
  const [lastPage, setLastPage] = useState<number>(1);
  const [errorMessage, setErrorMessage] = useState<string>('');

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const trimmed = searchQuery.trim();
      setSubmittedSearch((prev) => {
        if (prev === trimmed) return prev;
        setCurrentPage(1);
        return trimmed;
      });
    }, 350);
    return () => window.clearTimeout(timer);
  }, [searchQuery]);

  useEffect(() => {
    let isMounted = true;
    const controller = new AbortController();
    setIsLoading(true);
    setErrorMessage('');

    ppbjService
      .getPermohonanList(
        {
          page: currentPage,
          q: submittedSearch,
          statuses: selectedStatuses,
          bulan: selectedBulan,
          tahun: selectedTahun,
        },
        controller.signal
      )
      .then((res) => {
        if (!isMounted) return;
        setItems(res.data || []);
        setCurrentPage(res.meta?.current_page || 1);
        setLastPage(res.meta?.last_page || 1);
        setTotalCount(res.meta?.total || 0);
      })
      .catch((err) => {
        if (!controller.signal.aborted) {
          console.error('Failed to fetch PPBJ permohonan:', err);
          setErrorMessage('Gagal memuat daftar permohonan pengadaan.');
        }
      })
      .finally(() => {
        if (isMounted) setIsLoading(false);
      });

    return () => {
      isMounted = false;
      controller.abort();
    };
  }, [currentPage, submittedSearch, selectedStatuses, selectedBulan, selectedTahun]);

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

  const handleSearchSubmit = (e: FormEvent) => {
    e.preventDefault();
    setSubmittedSearch(searchQuery.trim());
    setCurrentPage(1);
  };

  const filteredItems = useMemo(() => items, [items]);

  return (
    <PpbjPermohonanIndexTemplate
      user={user as AppTopbarUser | null}
      items={filteredItems}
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
      onSearchChange={setSearchQuery}
      onSearchSubmit={handleSearchSubmit}
      onBulanChange={handleBulanChange}
      onTahunChange={handleTahunChange}
      onPageChange={setCurrentPage}
      onOpenFilterModal={() => setFilterModalOpen(true)}
      onCloseFilterModal={() => setFilterModalOpen(false)}
      onApplyFilter={handleApplyFilter}
    />
  );
};

export default PpbjPermohonanIndex;
