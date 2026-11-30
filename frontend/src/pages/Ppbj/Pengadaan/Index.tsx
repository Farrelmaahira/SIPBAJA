import { FC, useEffect, useState, FormEvent } from "react";
import { PpbjPengadaanIndexTemplate } from "@/components/templates/PPBJ/PpbjPengadaanIndexTemplate";
import type { PpbjPengadaanItem } from "@/types/ppbj";
import ppbjService from "@/services/ppbjService";

export const PpbjPengadaanIndex: FC = () => {
    const [items, setItems] = useState<PpbjPengadaanItem[]>([]);
    const [totalCount, setTotalCount] = useState<number>(0);
    const [currentPage, setCurrentPage] = useState<number>(1);
    const [lastPage, setLastPage] = useState<number>(1);
    const [isLoading, setIsLoading] = useState<boolean>(true);
    const [searchQuery, setSearchQuery] = useState<string>('');
    const [submittedSearch, setSubmittedSearch] = useState<string>('');
    const [selectedBulan, setSelectedBulan] = useState<string>('');
    const [selectedTahun, setSelectedTahun] = useState<string>('');
    const [selectedStatuses, setSelectedStatuses] = useState<string[]>([]);
    const [filterModalOpen, setFilterModalOpen] = useState<boolean>(false);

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

    const fetchData = (page = 1, signal?: AbortSignal) => {
        setIsLoading(true);
        ppbjService.fetchPengadaaan(
            {
                page,
                q: submittedSearch,
                statuses: selectedStatuses,
                bulan: selectedBulan,
                tahun: selectedTahun,
            },
            signal
        )
            .then(res => {
                setItems(res.data || []);
                setCurrentPage(res.meta?.current_page || 1);
                setLastPage(res.meta?.last_page || 1);
                setTotalCount(res.meta?.total || 0);
            })
            .catch(err => {
                if (err instanceof Error && err.name !== 'CanceledError') {
                    console.error('Failed to fetch pengadaan:', err);
                }
            })
            .finally(() => {
                if (!signal?.aborted) {
                    setIsLoading(false);
                }
            });
    };

    useEffect(() => {
        const controller = new AbortController();
        fetchData(currentPage, controller.signal);
        return () => controller.abort();
    }, [currentPage, submittedSearch, selectedStatuses, selectedBulan, selectedTahun]);

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        setSubmittedSearch(searchQuery.trim());
        setCurrentPage(1);
    };

    const handleApplyFilter = (statuses: string[]) => {
        setCurrentPage(1);
        setSelectedStatuses(statuses);
    };

    const handleResetFilters = () => {
        setSearchQuery('');
        setSubmittedSearch('');
        setSelectedBulan('');
        setSelectedTahun('');
        setSelectedStatuses([]);
        setCurrentPage(1);
    };

    return (
        <PpbjPengadaanIndexTemplate
            items={items}
            totalCount={totalCount}
            currentPage={currentPage}
            lastPage={lastPage}
            isLoading={isLoading}
            searchQuery={searchQuery}
            selectedStatuses={selectedStatuses}
            filterModalOpen={filterModalOpen}
            onSearchChange={setSearchQuery}
            onSearchSubmit={handleSearchSubmit}
            selectedBulan={selectedBulan}
            onBulanChange={(b) => {
                setSelectedBulan(b);
                setCurrentPage(1);
            }}
            selectedTahun={selectedTahun}
            onTahunChange={(t) => {
                setSelectedTahun(t);
                setCurrentPage(1);
            }}
            onPageChange={(page) => setCurrentPage(page)}
            onOpenFilterModal={() => setFilterModalOpen(true)}
            onCloseFilterModal={() => setFilterModalOpen(false)}
            onApplyFilter={handleApplyFilter}
            onResetFilters={handleResetFilters}
        />
    );
};

export default PpbjPengadaanIndex;