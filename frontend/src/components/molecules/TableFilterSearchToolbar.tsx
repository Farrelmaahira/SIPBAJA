import { useRef, type FC, type FormEvent } from 'react';
import { Filter, Search } from 'lucide-react';
import FilterStatusPopover, { type FilterStatusOption } from './FilterStatusPopover';

export interface TableFilterSearchToolbarProps {
  selectedStatuses: string[];
  filterModalOpen: boolean;
  onOpenFilterModal: () => void;
  onCloseFilterModal: () => void;
  onApplyFilter: (statuses: string[]) => void;
  filterOptions: FilterStatusOption[];
  statusSectionTitle?: string;
  searchInput: string;
  onSearchInputChange: (val: string) => void;
  onSearchSubmit: (e: FormEvent) => void;
  searchPlaceholder?: string;
  total: number;
  totalLabel?: string;
}

export const TableFilterSearchToolbar: FC<TableFilterSearchToolbarProps> = ({
  selectedStatuses,
  filterModalOpen,
  onOpenFilterModal,
  onCloseFilterModal,
  onApplyFilter,
  filterOptions,
  statusSectionTitle = 'Status',
  searchInput,
  onSearchInputChange,
  onSearchSubmit,
  searchPlaceholder = 'Cari nomor atau judul...',
  total,
  totalLabel = 'data',
}) => {
  const filterContainerRef = useRef<HTMLDivElement>(null);

  return (
    <div className="flex flex-wrap items-center gap-3">
      <div className="relative inline-block" ref={filterContainerRef}>
        <button
          type="button"
          onClick={() => (filterModalOpen ? onCloseFilterModal() : onOpenFilterModal())}
          className={`inline-flex items-center gap-2 px-3.5 py-2 min-h-[44px] rounded-xl border text-xs font-semibold transition-all cursor-pointer ${
            selectedStatuses.length > 0
              ? 'bg-[#E8F5EF] text-[#0E7C5A] border-[#0E7C5A]'
              : 'bg-white text-[#14201C] border-[#E4EBE8] hover:bg-[#F4F7F5]'
          }`}
          aria-expanded={filterModalOpen}
          aria-label="Filter status"
        >
          <Filter className="w-3.5 h-3.5 text-[#5F6F6A]" />
          <span>Filter</span>
          {selectedStatuses.length > 0 && (
            <span className="w-4 h-4 rounded-full bg-[#0E7C5A] text-white text-[10px] font-bold flex items-center justify-center">
              {selectedStatuses.length}
            </span>
          )}
        </button>

        <FilterStatusPopover
          isOpen={filterModalOpen}
          onClose={onCloseFilterModal}
          selectedStatuses={selectedStatuses}
          onApply={onApplyFilter}
          options={filterOptions}
          statusSectionTitle={statusSectionTitle}
          containerRef={filterContainerRef}
        />
      </div>

      <form onSubmit={onSearchSubmit} className="relative">
        <Search className="w-4 h-4 text-[#8A9A95] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input
          type="text"
          value={searchInput}
          onChange={(e) => onSearchInputChange(e.target.value)}
          placeholder={searchPlaceholder}
          className="w-56 sm:w-64 pl-10 pr-3.5 py-2 min-h-[44px] rounded-xl border border-[#E4EBE8] text-xs text-[#14201C] focus:ring-2 focus:ring-[#0E7C5A] focus:border-transparent outline-none bg-white placeholder-[#8A9A95]"
        />
      </form>

      <span className="text-xs text-[#8A9A95] font-medium whitespace-nowrap pl-1">
        {total} {totalLabel}
      </span>
    </div>
  );
};

export default TableFilterSearchToolbar;
