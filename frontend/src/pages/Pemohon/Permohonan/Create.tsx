import { useState, type FC, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
import { FlashMessage } from '@/components/molecules/FlashMessage';
import { useAuth } from '../../../hooks/useAuth';
import pemohonService from '../../../services/pemohonService';
import { extractServerErrors } from '../../../utils/fileValidation';
import PemohonPermohonanCreateTemplate from '../../../components/templates/Pemohon/PemohonPermohonanCreateTemplate';
import type {
  PermohonanFormData,
  PermohonanFormErrors,
} from '../../../components/organisms/PermohonanFormCard';

export const PermohonanCreate: FC = () => {
  const navigate = useNavigate();
  const { user } = useAuth();

  const [data, setDataState] = useState<PermohonanFormData>({
    judul: '',
    estimasi_anggaran: '',
    file_dokumen: null,
  });

  const [processing, setProcessing] = useState(false);
  const [errors, setErrors] = useState<PermohonanFormErrors>({});
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

  const setData = (field: keyof PermohonanFormData, value: any) => {
    setDataState((prev) => ({
      ...prev,
      [field]: value,
    }));
  };

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setProcessing(true);
    setErrors({});
    setFlash(null);

    const formData = new FormData();
    formData.append('judul', data.judul);
    formData.append('estimasi_anggaran', String(data.estimasi_anggaran || ''));
    if (data.file_dokumen) {
      formData.append('file_dokumen', data.file_dokumen);
    }

    try {
      const res = await pemohonService.storePermohonan(formData);
      navigate('/pemohon/permohonan', {
        state: {
          flash: {
            type: 'success',
            message: res.message || 'Permohonan pengadaan berhasil diajukan.',
          },
        },
      });
    } catch (err: unknown) {
      const { message, fieldErrors } = extractServerErrors(err);
      const fallbackError =
        message || 'Gagal mengirim permohonan. Periksa kembali form isian.';
      if (Object.keys(fieldErrors).length > 0) {
        setErrors(fieldErrors as PermohonanFormErrors);
      } else {
        setErrors({ judul: fallbackError });
      }
      setFlash({
        type: 'error',
        message: fallbackError,
      });
    } finally {
      setProcessing(false);
    }
  };

  const handleKembali = () => {
    navigate('/pemohon/permohonan');
  };

  return (
    <>
      <PemohonPermohonanCreateTemplate
        user={user}
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={handleSubmit}
        onKembali={handleKembali}
      />
      <FlashMessage
        type={flash?.type}
        message={flash?.message ?? null}
        onClose={() => setFlash(null)}
      />
    </>
  );
};

export default PermohonanCreate;
