import type { FC, FormEvent } from 'react';
import { Link } from 'react-router-dom';
import AppLayout, { type AppNavItem } from '../General/AppLayout';
import HeroBanner from '../../organisms/HeroBanner';
import CrudTable, { type CrudColumn } from '../../organisms/CrudTable';
import { FilterStatusToolbar } from '../../molecules/FilterStatusToolbar';
import TablePaginationFooter from '../../molecules/TablePaginationFooter';
import StatusPill from '../../atoms/StatusPill';
import { PPK_PENGADAAN_STATUS_OPTIONS } from '../../../constants/statusFilters';
import { formatRupiah, formatTanggal } from '../../../utils/formatters';
import type { PpPengadaanItem } from '../../../types/pp';
import type { NotificationItem } from '../../../types/notification';
import { PPK_NAV_ITEMS } from '@/constants/ppkNav';

export interface PpkPengadaanIndexTemplateProps {
  items: PpPengadaanItem[];
  totalCount: number;
  searchQuery: string;
  selectedStatuses: string[];
  selectedBulan?: string;
  selectedTahun?: string;
  currentPage?: number;
  lastPage?: number;
  isLoading?: boolean;
  errorMessage?: string;
  filterModalOpen: boolean;
  recentNotifications?: NotificationItem[];
  unreadNotificationsCount?: number;
  navItems?: AppNavItem[];
  onSearchChange: (val: string) => void;
  onSearchSubmit: (e: FormEvent) => void;
  onBulanChange?: (bulan: string) => void;
  onTahunChange?: (tahun: string) => void;
  onPageChange?: (page: number) => void;
  onOpenFilterModal: () => void;
  onCloseFilterModal: () => void;
  onApplyFilter: (statuses: string[]) => void;
}

export const PpkPengadaanIndexTemplate: FC<PpkPengadaanIndexTemplateProps> = ({
  items,
  totalCount,
  searchQuery,
  selectedStatuses,
  selectedBulan = '',
  selectedTahun = '',
  currentPage = 1,
  lastPage = 1,
  isLoading = false,
  errorMessage = '',
  filterModalOpen,
  recentNotifications = [],
  unreadNotificationsCount = 0,
  navItems = PPK_NAV_ITEMS,
  onSearchChange,
  onSearchSubmit,
  onBulanChange,
  onTahunChange,
  onPageChange,
  onOpenFilterModal,
  onCloseFilterModal,
  onApplyFilter,
}) => {
  const columns: CrudColumn<PpPengadaanItem>[] = [
    {
      key: 'nomor_pengadaan',
      header: 'No. Pengadaan / No. Permohonan',
      className: 'whitespace-nowrap',
      render: (item) => {
        const permohonan = item.permohonan || item.Permohonan;
        return (
          <div>
            <Link
              to={`/ppk/pengadaan/${item.id}`}
              className="font-bold text-[#0E7C5A] hover:underline"
            >
              {item.nomor_pengadaan || `PGD-${String(item.id).padStart(4, '0')}`}
            </Link>
            <p className="text-[11px] text-[#8A9A95] mt-0.5">
              {item.nomor_permohonan || permohonan?.nomor_surat || `Permohonan #${item.id}`}
            </p>
          </div>
        );
      },
    },
    {
      key: 'judul',
      header: 'Nama Paket Pengadaan',
      render: (item) => {
        const permohonan = item.permohonan || item.Permohonan;
        const judul = item.judul || permohonan?.judul || 'Tanpa Judul Pengadaan';
        return (
          <span className="font-bold text-[#14201C] line-clamp-1" title={judul}>
            {judul}
          </span>
        );
      },
    },
    {
      key: 'unit_nama',
      header: 'Diajukan Oleh',
      className: 'whitespace-nowrap text-[#14201C]',
      render: (item) => {
        const permohonan = item.permohonan || item.Permohonan;
        const unit = permohonan?.unit || permohonan?.Unit;
        return item.unit_nama || unit?.nama || 'Unit Kampus';
      },
    },
    {
      key: 'nominal',
      header: 'Nilai Pengadaan',
      className: 'font-bold text-[#14201C] whitespace-nowrap',
      render: (item) => {
        const nominal =
          item.nominal !== undefined && item.nominal !== null
            ? Number(item.nominal)
            : Number(item.estimasi_anggaran || 0);
        return formatRupiah(nominal);
      },
    },
    {
      key: 'tanggal_pengingat',
      header: 'Tanggal Pengingat',
      className: 'whitespace-nowrap text-[#14201C]',
      render: (item) => (item.tanggal_pengingat ? formatTanggal(item.tanggal_pengingat) : '-'),
    },
    {
      key: 'status',
      header: 'Status',
      className: 'whitespace-nowrap',
      render: (item) => {
        const status = (item.status || '').toLowerCase();
        const level = item.level || item.Level;
        const perluReviewPp = Boolean(level?.perlu_review_pp);

        if (perluReviewPp && (status === 'menunggu_persetujuan' || status === 'diajukan')) {
          return (
            <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#FEF3DC] text-[#B54708] border border-[#FEDF89]">
              Menunggu Verifikasi PP
            </span>
          );
        }

        if (perluReviewPp && status === 'diteruskan') {
          return (
            <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#E8F5EF] text-[#0E7C5A] border border-[#A3D9C3]">
              Siap Otorisasi PPK
            </span>
          );
        }

        return <StatusPill status={item.status} />;
      },
    },
  ];

  const toolbar = (
    <FilterStatusToolbar
      searchValue={searchQuery}
      onSearchChange={onSearchChange}
      filterStatusLabel="Status"
      selectedStatuses={selectedStatuses}
      filterOpen={filterModalOpen}
      onToggleFilter={(open) => (open ? onOpenFilterModal() : onCloseFilterModal())}
      onApplyFilters={onApplyFilter}
      options={PPK_PENGADAAN_STATUS_OPTIONS}
      statusSectionTitle="STATUS PENGADAAN"
      selectedBulan={selectedBulan}
      onBulanChange={onBulanChange}
      selectedTahun={selectedTahun}
      onTahunChange={onTahunChange}
      onResetFilters={() => {
        onSearchChange('');
        onBulanChange('');
        onTahunChange('');
        onApplyFilter([]);
      }}
    />
  );

  const footer = (
    <TablePaginationFooter
      total={totalCount}
      currentPage={currentPage}
      lastPage={lastPage}
      isLoading={isLoading}
      onPageChange={onPageChange}
      itemLabel="pengadaan"
    />
  );

  return (
    <AppLayout
      activeRoute="pengadaan"
      roleInitials="PPK"
      roleTitle="Pejabat Pembuat Komitmen"
      roleSubtitle="PPK - Pengadaan Barang/Jasa"
      navItems={navItems}
      profileHref="/ppk/profil"
      notifikasiHref="/ppk/notifikasi"
      notifications={recentNotifications}
      unreadCount={unreadNotificationsCount}
      breadcrumb={[
        { label: 'PPK', href: '/ppk/dashboard' },
        { label: 'DAFTAR PENGADAAN' },
      ]}
      flash={errorMessage ? { error: errorMessage } : undefined}
    >
      <div className="space-y-6">
        <HeroBanner
          eyebrow="DAFTAR PENGADAAN"
          title="Daftar Pengadaan PPK"
          description="Pantau dan kelola seluruh dokumen pengadaan yang menjadi tanggung jawab MAK Anda untuk otorisasi komitmen eksekusi."
        />

        <CrudTable
          title="Daftar Pengadaan Barang & Jasa"
          subtitle="Pengadaan sesuai penetapan MAK penanggung jawab PPK"
          columns={columns}
          rows={items}
          isLoading={isLoading}
          toolbar={toolbar}
          footer={footer}
          actions={[
            {
              key: 'view',
              label: 'Detail / Review',
              href: (row) => `/ppk/pengadaan/${row.id}`,
            },
          ]}
        />
      </div>
    </AppLayout>
  );
};

export default PpkPengadaanIndexTemplate;
