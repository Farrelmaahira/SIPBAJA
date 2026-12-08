import type { FC } from 'react';
import TablePaginationFooter from './TablePaginationFooter';

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  total: number;
  from?: number | null;
  to?: number | null;
  per_page?: number;
}

export interface PaginationProps {
  meta?: PaginationMeta | null;
  currentPage?: number;
  lastPage?: number;
  total?: number;
  from?: number | null;
  to?: number | null;
  onPageChange: (page: number) => void;
  itemLabel?: string;
}

export const Pagination: FC<PaginationProps> = ({
  meta,
  currentPage: propCurrentPage,
  lastPage: propLastPage,
  total: propTotal,
  from: propFrom,
  to: propTo,
  onPageChange,
  itemLabel = 'data',
}) => {
  const current = meta?.current_page ?? propCurrentPage ?? 1;
  const last = meta?.last_page ?? propLastPage ?? 1;
  const total = meta?.total ?? propTotal ?? 0;
  const perPage = meta?.per_page ?? 10;

  return (
    <TablePaginationFooter
      from={meta?.from ?? propFrom}
      to={meta?.to ?? propTo}
      total={total}
      currentPage={current}
      lastPage={last}
      perPage={perPage}
      onPageChange={onPageChange}
      itemLabel={itemLabel}
    />
  );
};

export default Pagination;
