import { useState, type FC, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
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

    const formData = new FormData();
    formData.append('judul', data.judul);
    formData.append('estimasi_anggaran', String(data.estimasi_anggaran || ''));
    if (data.file_dokumen) {
      formData.append('file_dokumen', data.file_dokumen);
    }

    try {
      await pemohonService.storePermohonan(formData);
      navigate('/pemohon/permohonan');
    } catch (err: unknown) {
      const { message, fieldErrors } = extractServerErrors(err);
      if (Object.keys(fieldErrors).length > 0) {
        setErrors(fieldErrors as PermohonanFormErrors);
      } else {
        setErrors({ judul: message || 'Gagal mengirim permohonan. Periksa kembali form isian.' });
      }
    } finally {
      setProcessing(false);
    }
  };

  const handleKembali = () => {
    navigate('/pemohon/permohonan');
  };

  return (
    <PemohonPermohonanCreateTemplate
      user={user}
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      onSubmit={handleSubmit}
      onKembali={handleKembali}
    />
  );
};

export default PermohonanCreate;
