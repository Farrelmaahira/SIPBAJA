import { useMemo, type FC } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export interface TablePaginationFooterProps {
  from?: number | null;
  to?: number | null;
  total?: number;
  currentPage: number;
  lastPage: number;
  perPage?: number;
  pageNumbers?: (number | string)[];
  onPageChange?: (page: number) => void;
  itemLabel?: string;
  isLoading?: boolean;
}

function buildPageNumbers(currentPage: number, lastPage: number): (number | string)[] {
  if (lastPage <= 7) {
    return Array.from({ length: lastPage }, (_, i) => i + 1);
  }

  if (currentPage <= 4) {
    return [1, 2, 3, 4, 5, '...', lastPage];
  }

  if (currentPage >= lastPage - 3) {
    return [1, '...', lastPage - 4, lastPage - 3, lastPage - 2, lastPage - 1, lastPage];
  }

  return [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', lastPage];
}

export const TablePaginationFooter: FC<TablePaginationFooterProps> = ({
  from,
  to,
  total,
  currentPage,
  lastPage,
  perPage = 10,
  pageNumbers,
  onPageChange,
  itemLabel = 'data',
  isLoading = false,
}) => {
  const safeLastPage = Math.max(1, lastPage);
  const resolvedPageNumbers = useMemo(
    () => pageNumbers ?? buildPageNumbers(currentPage, safeLastPage),
    [pageNumbers, currentPage, safeLastPage]
  );

  if (total !== undefined && total <= 0) {
    return null;
  }

  if (total === undefined && safeLastPage <= 1) {
    return null;
  }

  const computedFrom =
    from ?? (total !== undefined && total > 0 ? (currentPage - 1) * perPage + 1 : 0);
  const computedTo =
    to ?? (total !== undefined ? Math.min(currentPage * perPage, total) : 0);

  return (
    <div className="mt-4 pt-4 border-t border-[#F0F4F2] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      {total !== undefined ? (
        <p className="text-xs text-[#5F6F6A]">
          Menampilkan <span className="font-bold text-[#14201C]">{computedFrom}</span>–
          <span className="font-bold text-[#14201C]">{computedTo}</span> dari{' '}
          <span className="font-bold text-[#14201C]">{total}</span> {itemLabel}
        </p>
      ) : (
        <p className="text-xs text-[#5F6F6A]">
          Halaman <span className="font-bold text-[#14201C]">{currentPage}</span> dari{' '}
          <span className="font-bold text-[#14201C]">{safeLastPage}</span>
        </p>
      )}

      <div className="flex items-center gap-1.5 self-end sm:self-auto" aria-label="Navigasi Halaman">
        <button
          type="button"
          disabled={currentPage <= 1 || isLoading || !onPageChange}
          onClick={() => onPageChange?.(currentPage - 1)}
          className="p-2 min-w-[36px] min-h-[36px] rounded-xl border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer flex items-center justify-center"
          aria-label="Halaman sebelumnya"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>

        {resolvedPageNumbers.map((pg, idx) =>
          pg === '...' ? (
            <span key={`dots-${idx}`} className="px-2 text-xs text-[#8A9A95]">
              ...
            </span>
          ) : (
            <button
              key={pg}
              type="button"
              disabled={isLoading || !onPageChange}
              onClick={() => onPageChange?.(Number(pg))}
              className={`min-w-[36px] min-h-[36px] px-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer disabled:opacity-60 ${
                currentPage === pg
                  ? 'bg-[#0E7C5A] text-white shadow-xs'
                  : 'border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5]'
              }`}
              aria-current={currentPage === pg ? 'page' : undefined}
            >
              {pg}
            </button>
          )
        )}

        <button
          type="button"
          disabled={currentPage >= safeLastPage || isLoading || !onPageChange}
          onClick={() => onPageChange?.(Math.min(currentPage + 1, safeLastPage))}
          className="p-2 min-w-[36px] min-h-[36px] rounded-xl border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer flex items-center justify-center"
          aria-label="Halaman selanjutnya"
        >
          <ChevronRight className="w-4 h-4" />
        </button>
      </div>
    </div>
  );
};

export default TablePaginationFooter;
