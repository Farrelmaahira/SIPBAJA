import type { FC } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export interface TablePaginationFooterProps {
  from: number;
  to: number;
  total: number;
  currentPage: number;
  lastPage: number;
  pageNumbers: (number | string)[];
  onPageChange: (page: number) => void;
  itemLabel?: string;
}

export const TablePaginationFooter: FC<TablePaginationFooterProps> = ({
  from,
  to,
  total,
  currentPage,
  lastPage,
  pageNumbers,
  onPageChange,
  itemLabel = 'data',
}) => {
  if (total <= 0) {
    return null;
  }

  return (
    <div className="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <p className="text-xs text-[#5F6F6A]">
        Menampilkan <span className="font-bold text-[#14201C]">{from}</span>–
        <span className="font-bold text-[#14201C]">{to}</span> dari{' '}
        <span className="font-bold text-[#14201C]">{total}</span> {itemLabel}
      </p>

      <div className="flex items-center gap-1.5 self-end sm:self-auto">
        <button
          type="button"
          disabled={currentPage <= 1}
          onClick={() => onPageChange(currentPage - 1)}
          className="p-2 min-w-[36px] min-h-[36px] rounded-xl border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5] disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer flex items-center justify-center"
          aria-label="Halaman sebelumnya"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>

        {pageNumbers.map((pg, idx) =>
          pg === '...' ? (
            <span key={`dots-${idx}`} className="px-2 text-xs text-[#8A9A95]">
              ...
            </span>
          ) : (
            <button
              key={pg}
              type="button"
              onClick={() => onPageChange(Number(pg))}
              className={`min-w-[36px] min-h-[36px] px-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                currentPage === pg
                  ? 'bg-[#0E7C5A] text-white shadow-xs'
                  : 'border border-[#E4EBE8] text-[#5F6F6A] hover:bg-[#F4F7F5]'
              }`}
            >
              {pg}
            </button>
          )
        )}

        <button
          type="button"
          disabled={currentPage >= lastPage}
          onClick={() => onPageChange(Math.min(currentPage + 1, lastPage))}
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
