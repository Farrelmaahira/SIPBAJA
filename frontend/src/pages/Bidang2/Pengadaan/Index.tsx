import { useState, useEffect, type FC, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../../hooks/useAuth';
import bidang2Service from '../../../services/bidang2Service';
import Bidang2PengadaanIndexTemplate from '../../../components/templates/Bidang2/Bidang2PengadaanIndexTemplate';
import type { Bidang2TableItem } from '../../../components/organisms/Bidang2PermohonanTable';

export const Bidang2PengadaanIndex: FC = () => {
  const { user } = useAuth();
  const navigate = useNavigate();

  const [items, setItems] = useState<Bidang2TableItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [hasError, setHasError] = useState(false);

  const [searchQuery, setSearchQuery] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [selectedStatuses, setSelectedStatuses] = useState<string[]>([]);
  const [currentPage, setCurrentPage] = useState(1);
  const [refreshTrigger, setRefreshTrigger] = useState(0);
  const perPage = 10;

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const trimmed = searchQuery.trim();
      setAppliedSearch((prev) => {
        if (prev === trimmed) return prev;
        setCurrentPage(1);
        return trimmed;
      });
    }, 350);
    return () => window.clearTimeout(timer);
  }, [searchQuery]);

  const [pagination, setPagination] = useState({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  });

  useEffect(() => {
    let isMounted = true;
    const controller = new AbortController();

    setIsLoading(true);
    setHasError(false);

    bidang2Service
      .getPengadaanList(
        {
          search: appliedSearch || undefined,
          statuses: selectedStatuses.length > 0 ? selectedStatuses : undefined,
          page: currentPage,
          per_page: perPage,
        },
        controller.signal
      )
      .then((res) => {
        if (!isMounted) return;
        const rows = (res.data ?? []) as Bidang2TableItem[];
        setItems(rows);
        setPagination({
          currentPage: res.meta?.current_page ?? currentPage,
          lastPage: res.meta?.last_page ?? 1,
          total: res.meta?.total ?? rows.length,
          from: res.meta?.from ?? (rows.length > 0 ? 1 : 0),
          to: res.meta?.to ?? rows.length,
        });
      })
      .catch((err: unknown) => {
        if (!isMounted || controller.signal.aborted) return;
        setHasError(true);
        setItems([]);
        setPagination({
          currentPage: 1,
          lastPage: 1,
          total: 0,
          from: 0,
          to: 0,
        });
        console.error('Failed to fetch Bidang 2 pengadaan list:', err);
      })
      .finally(() => {
        if (isMounted) {
          setIsLoading(false);
        }
      });

    return () => {
      isMounted = false;
      controller.abort();
    };
  }, [appliedSearch, selectedStatuses, currentPage, refreshTrigger]);

  const handleSearchSubmit = (e?: FormEvent) => {
    if (e) e.preventDefault();
    setAppliedSearch(searchQuery.trim());
    setCurrentPage(1);
  };

  const handleApplyFilter = (statuses: string[]) => {
    setSelectedStatuses(statuses);
    setCurrentPage(1);
  };

  return (
    <Bidang2PengadaanIndexTemplate
      user={user}
      items={items}
      isLoading={isLoading}
      hasError={hasError}
      searchQuery={searchQuery}
      onSearchChange={setSearchQuery}
      onSearchSubmit={handleSearchSubmit}
      selectedStatuses={selectedStatuses}
      onApplyFilter={handleApplyFilter}
      pagination={pagination}
      onPageChange={setCurrentPage}
      onViewDetail={(id) => navigate(`/bidang-2/pengadaan/${id}`)}
      onRetry={() => setRefreshTrigger((prev) => prev + 1)}
    />
  );
};

export default Bidang2PengadaanIndex;
