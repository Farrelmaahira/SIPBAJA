import { FC, FormEvent } from "react";
import { Link } from "react-router-dom";
import { PpbjPengadaanItem } from "@/types/ppbj";
import AppLayout, { AppTopbarUser } from "../General/AppLayout";
import CrudTable, { CrudColumn } from "@/components/organisms/CrudTable";
import StatusPill from "@/components/atoms/StatusPill";
import { formatRupiah } from "@/utils/formatPermohonan";
import { formatTanggal } from "@/utils/formatters";
import { PPBJ_NAV_ITEMS } from "@/constants/ppbjNav";
import HeroBanner from "@/components/organisms/HeroBanner";
import { FilterStatusToolbar } from "@/components/molecules/FilterStatusToolbar";
import TablePaginationFooter from "@/components/molecules/TablePaginationFooter";
import { PPBJ_PENGADAAN_STATUS_OPTIONS } from "@/constants/statusFilters";


interface PpbjPengadaanIndexTemplateProps {
    user?: AppTopbarUser | null;
    items?: PpbjPengadaanItem[];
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
    onResetFilters?: () => void;
}

export const PpbjPengadaanIndexTemplate: FC<PpbjPengadaanIndexTemplateProps> = ({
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
    errorMessage: _errorMessage = '',
    filterModalOpen = false,
    onSearchChange,
    onSearchSubmit,
    onBulanChange,
    onTahunChange,
    onPageChange,
    onOpenFilterModal,
    onCloseFilterModal,
    onApplyFilter,
    onResetFilters,
}) => {

    const columns: CrudColumn<PpbjPengadaanItem>[] = [
        {
            key: 'nomor_pengadaan',
            header: 'No. Pengadaan / No. Permohonan',
            className: 'whitespace-nowrap',
            render: (item) => (
                <div>
                    <Link
                        to={`/ppbj/pengadaan/${item.id}`}
                        className="font-bold text-[#0E7C5A] hover:underline"
                    >
                        {item.nomor_pengadaan || `PGD-${String(item.id).padStart(4, '0')}`}
                    </Link>
                    <p className="text-[11px] text-[#8A9A95] mt-0.5">
                        {item.nomor_permohonan || item.permohonan?.nomor_surat || `Permohonan #${item.id}`}
                    </p>
                </div>
            ),
        },
        {
            key: 'judul',
            header: 'Nama Paket Pengadaan',
            render: (item) => {
                const judul = item.judul || item.permohonan?.judul || 'Tanpa Judul Pengadaan';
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
            render: (item) => item.unit_nama || item.permohonan?.unit?.nama || item.permohonan?.unit_nama || 'Unit Kampus',
        },
        {
            key: 'nominal',
            header: 'Nilai Pengadaan',
            className: 'font-bold text-[#14201C] whitespace-nowrap',
            render: (item) => {
                const nominal = item.nominal ?? item.kontrak?.nominal_kontrak ?? item.estimasi_anggaran ?? 0;
                return formatRupiah(Number(nominal));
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
            render: (item) => (
                <StatusPill
                    status={item.status}
                    label={item.status_label}
                />
            ),
        },
    ]

    return (
        <>
            <AppLayout
                user={user}
                activeRoute="pengadaan"
                navItems={PPBJ_NAV_ITEMS}
                basePath="/ppbj"
                notifikasiHref="/ppbj/notifikasi"
                roleInitials="PB"
                roleTitle="PPBJ"
                roleSubtitle="Penyelenggara Pengadaan Barang & Jasa"
                breadcrumb={[
                    { label: 'PPBJ', href: '/ppbj/dashboard' },
                    { label: 'DAFTAR PENGADAAN' }
                ]}
            >
                <div className="space-y-6">
                    <HeroBanner
                        eyebrow="DAFTAR PENGADAAN"
                        title="List Pengadaan"
                        description="Kelola seluruh pengadaan yang ditangani PPBJ"
                    />
                    <CrudTable<PpbjPengadaanItem>
                        title="Daftar Pengadaan"
                        subtitle="Seluruh pengadaan yang dibuat"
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
                                options={PPBJ_PENGADAAN_STATUS_OPTIONS}
                                statusSectionTitle="STATUS PENGADAAN"
                                selectedBulan={selectedBulan}
                                onBulanChange={onBulanChange}
                                selectedTahun={selectedTahun}
                                onTahunChange={onTahunChange}
                                onResetFilters={() => {
                                    if (onResetFilters) {
                                        onResetFilters();
                                    } else {
                                        onSearchChange?.('');
                                        onBulanChange?.('');
                                        onTahunChange?.('');
                                        onApplyFilter?.([]);
                                    }
                                }}
                                total={totalCount > 0 ? `${totalCount} pengadaan` : undefined}
                            />
                        }
                        actions={[
                            {
                                key: 'view',
                                label: 'Detail',
                                href: row => `/ppbj/pengadaan/${row.id}`
                            }
                        ]}
                        footer={
                            <TablePaginationFooter
                                total={totalCount}
                                currentPage={currentPage}
                                lastPage={lastPage}
                                isLoading={isLoading}
                                onPageChange={onPageChange}
                                itemLabel="pengadaan"
                            />
                        }
                    />
                </div>

            </AppLayout>
        </>
    )
}