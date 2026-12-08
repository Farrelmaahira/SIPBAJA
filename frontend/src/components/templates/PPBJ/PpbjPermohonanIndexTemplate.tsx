import type { FC, FormEvent } from 'react';
import AppLayout from '../General/AppLayout';
import HeroBanner from '../../organisms/HeroBanner';
import { CrudTable, type CrudColumn } from '../../organisms/CrudTable';
import { FilterStatusToolbar } from '../../molecules/FilterStatusToolbar';
import { PPBJ_PERMOHONAN_STATUS_OPTIONS } from '../../../constants/statusFilters';
import TablePaginationFooter from '../../molecules/TablePaginationFooter';
import StatusPill from '../../atoms/StatusPill';
import { PPBJ_NAV_ITEMS } from '../../../constants/ppbjNav';
import { formatRupiah, formatTanggalIndo } from '../../../utils/formatters';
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
      render: (item) => (
        <span className="font-semibold text-xs text-[#14201C]">
          {item.nomor_surat || '-'}
        </span>
      ),
    },
    {
      key: 'judul',
      header: 'Judul Permohonan',
      render: (item) => (
        <span className="text-xs text-[#14201C] line-clamp-1 max-w-xs font-medium">
          {item.judul || '-'}
        </span>
      ),
    },
    {
      key: 'unit_nama',
      header: 'Diajukan Oleh',
      render: (item) => (
        <span className="text-xs text-[#5F6F6A]">
          {item.unit_nama || '-'}
        </span>
      ),
    },
    {
      key: 'tanggal_pengajuan',
      header: 'Tanggal',
      render: (item) => (
        <span className="text-xs text-[#5F6F6A] whitespace-nowrap">
          {formatTanggalIndo(item.tanggal_pengajuan || item.created_at)}
        </span>
      ),
    },
    {
      key: 'estimasi_anggaran',
      header: 'Nilai Permohonan',
      render: (item) => {
        const nominal = Number(item.estimasi_anggaran ?? 0);
        return (
          <span className="text-xs font-bold text-[#0E7C5A] whitespace-nowrap">
            {formatRupiah(nominal)}
          </span>
        );
      },
    },
    {
      key: 'status',
      header: 'Status',
      render: (item) => (
        <StatusPill
          status={item.status}
          label={item.status === 'disetujui' ? 'Review PPBJ' : undefined}
        />
      ),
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
