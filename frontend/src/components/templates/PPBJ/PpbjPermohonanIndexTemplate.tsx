import type { FC, FormEvent } from 'react';
import { Link } from 'react-router-dom';
import AppLayout from '../General/AppLayout';
import HeroBanner from '../../organisms/HeroBanner';
import { CrudTable, type CrudColumn } from '../../organisms/CrudTable';
import { FilterStatusToolbar } from '../../molecules/FilterStatusToolbar';
import { PPBJ_PERMOHONAN_STATUS_OPTIONS } from '../../../constants/statusFilters';
import TablePaginationFooter from '../../molecules/TablePaginationFooter';
import StatusPill from '../../atoms/StatusPill';
import { PPBJ_NAV_ITEMS } from '../../../constants/ppbjNav';
import { formatRupiah, formatTanggal } from '../../../utils/formatters';
import type { PpbjPermohonanItem } from '../../../types/ppbj';
import type { AppTopbarUser } from '../../organisms/AppTopbar';

export interface PpbjPermohonanIndexTemplateProps {
  user?: AppTopbarUser | null;
  items?: PpbjPermohonanItem[];
  totalCount?: number;
  searchQuery?: string;
  selectedStatuses?: string[];
  selectedBulan?: string;
  selectedTahun?: string;
  currentPage?: number;
  lastPage?: number;
  isLoading?: boolean;
  errorMessage?: string;
  filterModalOpen?: boolean;
  onSearchChange?: (val: string) => void;
  onSearchSubmit?: (e: FormEvent) => void;
  onBulanChange?: (bulan: string) => void;
  onTahunChange?: (tahun: string) => void;
  onPageChange?: (page: number) => void;
  onOpenFilterModal?: () => void;
  onCloseFilterModal?: () => void;
  onApplyFilter?: (statuses: string[]) => void;
}

export const PpbjPermohonanIndexTemplate: FC<PpbjPermohonanIndexTemplateProps> = ({
  user = null,
  items = [],
  totalCount = 0,
  searchQuery = '',
  selectedStatuses = [],
  selectedBulan = '',
  selectedTahun = '',
  currentPage = 1,
  lastPage = 1,
  isLoading = false,
  errorMessage = '',
  filterModalOpen = false,
  onSearchChange,
  onSearchSubmit,
  onBulanChange,
  onTahunChange,
  onPageChange,
  onOpenFilterModal,
  onCloseFilterModal,
  onApplyFilter,
}) => {
  const columns: CrudColumn<PpbjPermohonanItem>[] = [
    {
      key: 'nomor_surat',
      header: 'No Permohonan',
      className: 'font-bold text-[#0E7C5A] whitespace-nowrap',
      render: (item) => (
        <Link
          to={`/ppbj/permohonan/${item.id}`}
          className="hover:underline font-bold"
        >
          {item.nomor_surat || '-'}
        </Link>
      ),
    },
    {
      key: 'judul',
      header: 'Judul Permohonan',
      render: (item) => (
        <span className="font-bold text-[#14201C] line-clamp-1" title={item.judul || undefined}>
          {item.judul || 'Tanpa Judul'}
        </span>
      ),
    },
    {
      key: 'unit_nama',
      header: 'Diajukan Oleh',
      className: 'whitespace-nowrap text-[#14201C]',
      render: (item) => item.unit_nama || 'Unit Kampus',
    },
    {
      key: 'created_at',
      header: 'Tanggal Permohonan',
      className: 'text-[#5F6F6A] whitespace-nowrap',
      render: (item) => formatTanggal(item.created_at || item.tanggal_pengajuan),
    },
    {
      key: 'estimasi_anggaran',
      header: 'Nilai Permohonan',
      className: 'font-bold text-[#14201C] whitespace-nowrap',
      render: (item) => formatRupiah(Number(item.estimasi_anggaran ?? 0)),
    },
    {
      key: 'status',
      header: 'Status',
      className: 'whitespace-nowrap',
      render: (item) => <StatusPill status={item.status} label={item.status_label} />,
    },
  ];

  return (
    <AppLayout
      activeRoute="permohonan"
      navItems={PPBJ_NAV_ITEMS}
      basePath="/ppbj"
      notifikasiHref="/ppbj/notifikasi"
      roleInitials="PB"
      roleTitle="PPBJ"
      roleSubtitle="Pengadaan Barang & Jasa"
      user={user}
      breadcrumb={[
        { label: 'PPBJ', href: '/ppbj/dashboard' },
        { label: 'DAFTAR PERMOHONAN' },
      ]}
    >
      <div className="space-y-6">
        <HeroBanner
          eyebrow="DAFTAR PERMOHONAN"
          title="List Permohonan"
          description="Pantau dan kelola seluruh permohonan pengadaan yang ditangani PPBJ."
        />

        {errorMessage && (
          <div className="p-4 rounded-xl bg-[#FEF3F2] border border-[#FECDCA] text-xs font-medium text-[#B42318]">
            {errorMessage}
          </div>
        )}

        <CrudTable<PpbjPermohonanItem>
          title="Daftar Permohonan"
          subtitle="Seluruh permohonan yang masuk untuk ditinjau"
          columns={columns}
          rows={items}
          isLoading={isLoading}
          emptyTitle="Tidak ada permohonan ditemukan"
          emptyDescription="Belum ada permohonan pengadaan yang sesuai dengan pencarian Anda."
          className="border-none shadow-none rounded-xl"
          toolbar={
            <FilterStatusToolbar
              searchValue={searchQuery}
              onSearchChange={(val) => onSearchChange?.(val)}
              onSearchSubmit={onSearchSubmit}
              selectedStatuses={selectedStatuses}
              filterOpen={filterModalOpen}
              onToggleFilter={(open) => (open ? onOpenFilterModal?.() : onCloseFilterModal?.())}
              onApplyFilters={(statuses) => onApplyFilter?.(statuses)}
              options={PPBJ_PERMOHONAN_STATUS_OPTIONS}
              statusSectionTitle="STATUS PERMOHONAN"
              selectedBulan={selectedBulan}
              onBulanChange={onBulanChange}
              selectedTahun={selectedTahun}
              onTahunChange={onTahunChange}
              onResetFilters={() => {
                onSearchChange?.('');
                onBulanChange?.('');
                onTahunChange?.('');
                onApplyFilter?.([]);
              }}
              total={totalCount > 0 ? `${totalCount} permohonan` : undefined}
            />
          }
          actions={[
            {
              key: 'view',
              label: 'Detail',
              href: (row) => `/ppbj/permohonan/${row.id}`,
            },
          ]}
          footer={
            <TablePaginationFooter
              total={totalCount}
              currentPage={currentPage}
              lastPage={lastPage}
              isLoading={isLoading}
              onPageChange={onPageChange}
              itemLabel="permohonan"
            />
          }
        />
      </div>
    </AppLayout>
  );
};

export default PpbjPermohonanIndexTemplate;
