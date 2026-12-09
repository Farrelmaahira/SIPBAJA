import type { FC, FormEvent } from 'react';
import { PackageOpen } from 'lucide-react';
import AppLayout from '../General/AppLayout';
import HeroBanner from '../../organisms/HeroBanner';
import CrudTable, { type CrudColumn } from '../../organisms/CrudTable';
import StatusPill from '../../atoms/StatusPill';
import RowActionMenu from '../../organisms/RowActionMenu';
import type { FilterStatusOption } from '../../molecules/FilterStatusPopover';
import TableFilterSearchToolbar from '../../molecules/TableFilterSearchToolbar';
import TablePaginationFooter from '../../molecules/TablePaginationFooter';
import { PERLENGKAPAN_NAV_ITEMS } from '../../../constants/perlengkapanNav';
import { formatRupiah, formatTanggal } from '../../../utils/formatters';
import type { PerlengkapanPengadaanItem } from '../../../types/perlengkapan';

export const PERLENGKAPAN_STATUS_OPTIONS: FilterStatusOption[] = [
  {
    key: 'menunggu_dokumentasi',
    label: 'Menunggu Dokumentasi',
    pillClass: 'bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]',
    dotClass: 'bg-[#D97706]',
  },
  {
    key: 'selesai',
    label: 'Selesai',
    pillClass: 'bg-[#E4F6EC] text-[#0B7A4E] border border-[#BDE8D1]',
    dotClass: 'bg-[#0E7C5A]',
  },
];

export interface PerlengkapanPengadaanTemplateProps {
  items: PerlengkapanPengadaanItem[];
  isLoading?: boolean;
  total: number;
  currentPage: number;
  lastPage: number;
  from: number;
  to: number;
  pageNumbers: (number | string)[];
  onPageChange: (page: number) => void;
  searchInput: string;
  onSearchInputChange: (val: string) => void;
  onSearchSubmit: (e: FormEvent) => void;
  selectedStatuses: string[];
  filterModalOpen: boolean;
  onOpenFilterModal: () => void;
  onCloseFilterModal: () => void;
  onApplyFilter: (statuses: string[]) => void;
}

export const PerlengkapanPengadaanTemplate: FC<PerlengkapanPengadaanTemplateProps> = ({
  items,
  isLoading = false,
  total,
  currentPage,
  lastPage,
  from,
  to,
  pageNumbers,
  onPageChange,
  searchInput,
  onSearchInputChange,
  onSearchSubmit,
  selectedStatuses,
  filterModalOpen,
  onOpenFilterModal,
  onCloseFilterModal,
  onApplyFilter,
}) => {
  const columns: CrudColumn<PerlengkapanPengadaanItem>[] = [
    {
      key: 'nomor_pengadaan',
      header: 'No. Pengadaan / No. Permohonan',
      render: (item) => (
        <>
          <span className="font-bold text-xs text-[#0E7C5A] block tracking-tight">
            {item.nomor_pengadaan}
          </span>
          <span className="text-[11px] text-[#8A9A95] font-medium block mt-0.5">
            {item.nomor_permohonan}
          </span>
        </>
      ),
    },
    {
      key: 'judul',
      header: 'Nama Paket Pengadaan',
      className: 'font-semibold text-xs text-[#14201C] max-w-xs truncate',
      render: (item) => item.judul,
    },
    {
      key: 'diajukan_oleh',
      header: 'Diajukan Oleh',
      className: 'text-xs text-[#5F6F6A] font-medium',
      render: (item) => item.diajukan_oleh,
    },
    {
      key: 'nilai_pengajuan',
      header: 'Nilai Pengadaan',
      className: 'text-xs font-semibold text-[#14201C]',
      render: (item) => formatRupiah(item.nilai_pengajuan),
    },
    {
      key: 'tanggal_pengingat',
      header: 'Tanggal Pengingat',
      className: 'text-xs text-[#14201C] whitespace-nowrap',
      render: (item) => (item.tanggal_pengingat ? formatTanggal(item.tanggal_pengingat) : '-'),
    },
    {
      key: 'status',
      header: 'Status',
      render: (item) => (
        <StatusPill
          status={item.status}
          label={item.status_label || (item.status === 'selesai' ? 'Selesai' : 'Menunggu Input')}
        />
      ),
    },
  ];

  return (
    <AppLayout
      activeRoute="pengadaan"
      navItems={PERLENGKAPAN_NAV_ITEMS}
      roleInitials="PL"
      roleTitle="Perlengkapan"
      roleSubtitle="Unit Perlengkapan"
      basePath="/perlengkapan"
      profileHref="/perlengkapan/profil"
      notifikasiHref="/perlengkapan/notifikasi"
      breadcrumb={[
        { label: 'PERLENGKAPAN', href: '/perlengkapan/dashboard' },
        { label: 'DAFTAR PENGADAAN' },
      ]}
    >
      <div className="space-y-6">
        <HeroBanner
          eyebrow="DAFTAR PENGADAAN"
          title="List Pengadaan"
          description="Pantau pengadaan yang perlu diinput dokumentasi barang dan dokumen penerimaan barang."
        />

        <CrudTable<PerlengkapanPengadaanItem>
          title="Daftar Pengadaan"
          subtitle="Pengadaan yang ditangani Perlengkapan"
          toolbar={
            <TableFilterSearchToolbar
              selectedStatuses={selectedStatuses}
              filterModalOpen={filterModalOpen}
              onOpenFilterModal={onOpenFilterModal}
              onCloseFilterModal={onCloseFilterModal}
              onApplyFilter={onApplyFilter}
              filterOptions={PERLENGKAPAN_STATUS_OPTIONS}
              statusSectionTitle="Status Pengadaan"
              searchInput={searchInput}
              onSearchInputChange={onSearchInputChange}
              onSearchSubmit={onSearchSubmit}
              total={total}
              totalLabel="pengadaan"
            />
          }
          columns={columns}
          rows={items}
          keyOf={(item) => item.id}
          actionsAlign="center"
          renderActions={(item) => (
            <RowActionMenu
              item={item}
              viewHref={`/perlengkapan/pengadaan/${item.id}`}
              editHref={item.has_dokumen_pembayaran ? undefined : `/perlengkapan/pengadaan/${item.id}/edit`}
              showEdit={!item.has_dokumen_pembayaran}
              showDelete={false}
            />
          )}
          isLoading={isLoading}
          loadingText="Memuat data pengadaan..."
          emptyIcon={PackageOpen}
          emptyTitle="Belum Ada Pengadaan"
          emptyDescription="Tidak ditemukan pengadaan yang sesuai dengan kriteria pencarian atau filter."
          footer={
            <TablePaginationFooter
              from={from}
              to={to}
              total={total}
              currentPage={currentPage}
              lastPage={lastPage}
              pageNumbers={pageNumbers}
              onPageChange={onPageChange}
              itemLabel="pengadaan"
            />
          }
        />
      </div>
    </AppLayout>
  );
};

export default PerlengkapanPengadaanTemplate;
