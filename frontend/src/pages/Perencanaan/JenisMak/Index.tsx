import { useState, useEffect, type FC, type FormEvent } from 'react';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import PerencanaanJenisMakTemplate from '../../../components/templates/Perencanaan/PerencanaanJenisMakTemplate';
import perencanaanService from '../../../services/perencanaanService';
import { extractServerErrors } from '../../../utils/fileValidation';
import type {
  JenisMakRow,
  PpkOption,
  PerencanaanMakRawItem,
} from '../../../types/perencanaan';

function parseMakRow(item: PerencanaanMakRawItem): JenisMakRow {
  const raw = item.nama || '';
  const parts = raw.split(' - ');
  const kode =
    item.kode ||
    (parts.length > 1 && /^\d+$/.test(parts[0].trim()) ? parts[0].trim() : '-');
  const namaBersih = parts.length > 1 ? parts.slice(1).join(' - ').trim() : raw;
  const ppkNama = item.ppk?.nama || 'Belum Ditugaskan';

  return {
    id: item.id,
    kode,
    nama: namaBersih,
    penanggung_jawab: ppkNama,
    digunakan: item.permohonan_mak_count || 0,
    ppk_user_id: item.ppk_user_id || 1,
    isActive: item.is_active ?? true,
  };
}

export const PerencanaanJenisMakIndex: FC = () => {
  const [search, setSearch] = useState('');
  const [rawMaks, setRawMaks] = useState<PerencanaanMakRawItem[]>([]);
  const [ppkOptions, setPpkOptions] = useState<PpkOption[]>([]);
  const [currentPage, setCurrentPage] = useState<number>(1);
  const [lastPage, setLastPage] = useState<number>(1);
  const [isLoading, setIsLoading] = useState(true);
  const [processing, setProcessing] = useState(false);
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

  // Modals state
  const [formModalOpen, setFormModalOpen] = useState(false);
  const [isEdit, setIsEdit] = useState(false);
  const [editId, setEditId] = useState<number | null>(null);
  const [formKode, setFormKode] = useState('');
  const [formNama, setFormNama] = useState('');
  const [formPpkId, setFormPpkId] = useState<number>(1);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState('');

  const [deleteModalOpen, setDeleteModalOpen] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState<JenisMakRow | null>(null);
  const [deleteError, setDeleteError] = useState('');

  const fetchJenisMak = async (
    q = search,
    page = currentPage,
    signal?: AbortSignal
  ) => {
    setIsLoading(true);
    try {
      const res = await perencanaanService.getJenisMakList(q, signal, page);
      if (Array.isArray(res.data)) {
        setRawMaks(res.data);
        setCurrentPage(res.meta?.current_page ?? page);
        setLastPage(res.meta?.last_page ?? 1);
      } else {
        setRawMaks([]);
      }

      if (res.ppk_options && Array.isArray(res.ppk_options)) {
        setPpkOptions(res.ppk_options);
        if (res.ppk_options.length > 0 && formPpkId === 1) {
          setFormPpkId(res.ppk_options[0].id);
        }
      }
    } catch (err: unknown) {
      if (!signal?.aborted) {
        console.error('Failed to fetch Jenis MAK:', err);
        setFlash({ type: 'error', message: 'Gagal memuat daftar Jenis MAK.' });
      }
    } finally {
      if (!signal?.aborted) {
        setIsLoading(false);
      }
    }
  };

  useEffect(() => {
    const controller = new AbortController();
    const timer = setTimeout(() => {
      void fetchJenisMak(search, currentPage, controller.signal);
    }, 300);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [search, currentPage]);

  const handleSearchSubmit = (e: FormEvent) => {
    e.preventDefault();
    setCurrentPage(1);
    void fetchJenisMak(search, 1);
  };

  const handleOpenAdd = () => {
    setIsEdit(false);
    setEditId(null);
    setFormKode('');
    setFormNama('');
    setFieldErrors({});
    setFormError('');
    if (ppkOptions.length > 0) {
      setFormPpkId(ppkOptions[0].id);
    }
    setFormModalOpen(true);
  };

  const handleOpenEdit = (row: JenisMakRow) => {
    setIsEdit(true);
    setEditId(row.id);
    setFormKode(row.kode === '-' ? '' : row.kode);
    setFormNama(row.nama);
    setFormPpkId(row.ppk_user_id || (ppkOptions[0]?.id ?? 1));
    setFieldErrors({});
    setFormError('');
    setFormModalOpen(true);
  };

  const handleOpenDelete = (row: JenisMakRow) => {
    setDeleteTarget(row);
    setDeleteError('');
    setDeleteModalOpen(true);
  };

  const handleFormSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!formKode.trim() || !formNama.trim()) return;

    setProcessing(true);
    setFieldErrors({});
    setFormError('');
    setFlash(null);
    try {
      const payload = {
        kode: formKode.trim(),
        nama: `${formKode.trim()} - ${formNama.trim()}`,
        ppk_user_id: formPpkId,
      };

      if (isEdit && editId) {
        const res = await perencanaanService.updateJenisMak(editId, payload);
        setFlash({ type: 'success', message: res.message || 'Jenis MAK berhasil diperbarui.' });
      } else {
        const res = await perencanaanService.storeJenisMak(payload);
        setFlash({ type: 'success', message: res.message || 'Jenis MAK berhasil ditambahkan.' });
      }

      setFormModalOpen(false);
      await fetchJenisMak(search, currentPage);
    } catch (err: unknown) {
      const serverErr = extractServerErrors(err);
      setFieldErrors(serverErr.fieldErrors);
      setFormError(serverErr.message);
      setFlash({
        type: 'error',
        message: serverErr.message || 'Gagal menyimpan Jenis MAK.',
      });
    } finally {
      setProcessing(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;

    setProcessing(true);
    setDeleteError('');
    setFlash(null);
    try {
      const res = await perencanaanService.deleteJenisMak(deleteTarget.id);
      setFlash({ type: 'success', message: res.message || 'Jenis MAK berhasil dihapus.' });
      setDeleteModalOpen(false);
      setDeleteTarget(null);
      await fetchJenisMak(search, currentPage);
    } catch (err: unknown) {
      const serverErr = extractServerErrors(err);
      const errMsg =
        serverErr.fieldErrors.mak_id ||
        serverErr.message ||
        'Jenis MAK tidak dapat dihapus karena sedang digunakan pada pengadaan aktif.';
      setDeleteError(errMsg);
      setFlash({ type: 'error', message: errMsg });
    } finally {
      setProcessing(false);
    }
  };

  const handleToggleStatus = async (row: JenisMakRow) => {
    setProcessing(true);
    setFlash(null);
    try {
      const res = await perencanaanService.toggleStatusJenisMak(row.id);
      setFlash({
        type: 'success',
        message: res.message || 'Status Jenis MAK berhasil diperbarui.',
      });
      await fetchJenisMak(search, currentPage);
    } catch (err: unknown) {
      const serverErr = extractServerErrors(err);
      setFlash({
        type: 'error',
        message: serverErr.message || 'Gagal mengubah status Jenis MAK.',
      });
    } finally {
      setProcessing(false);
    }
  };

  const rows: JenisMakRow[] = rawMaks.map(parseMakRow);

  return (
    <>
      <PerencanaanJenisMakTemplate
        rows={rows}
        searchQuery={search}
        currentPage={currentPage}
        lastPage={lastPage}
        isLoading={isLoading}
        processing={processing}
        onSearchChange={setSearch}
        onSearchSubmit={handleSearchSubmit}
        onPageChange={setCurrentPage}
        onOpenAddModal={handleOpenAdd}
        onOpenEditModal={handleOpenEdit}
        onOpenDeleteModal={handleOpenDelete}
        onToggleStatus={handleToggleStatus}
        formModalOpen={formModalOpen}
        isEdit={isEdit}
        formKode={formKode}
        formNama={formNama}
        formPpkId={formPpkId}
        ppkOptions={ppkOptions}
        fieldErrors={fieldErrors}
        formError={formError}
        onCloseFormModal={() => setFormModalOpen(false)}
        onFormKodeChange={setFormKode}
        onFormNamaChange={setFormNama}
        onFormPpkChange={setFormPpkId}
        onFormSubmit={handleFormSubmit}
        deleteModalOpen={deleteModalOpen}
        deleteTarget={deleteTarget}
        deleteError={deleteError}
        onCloseDeleteModal={() => setDeleteModalOpen(false)}
        onConfirmDelete={handleConfirmDelete}
      />
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={() => setFlash(null)}
      />
    </>
  );
};

export default PerencanaanJenisMakIndex;
