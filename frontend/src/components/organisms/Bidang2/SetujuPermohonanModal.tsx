import { useState, type FC } from 'react';
import FileUploadModal from '../FileUploadModal';

export interface SetujuPermohonanModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: (file: File) => Promise<void>;
  nomorSurat?: string;
}

export const SetujuPermohonanModal: FC<SetujuPermohonanModalProps> = ({
  isOpen,
  onClose,
  onConfirm,
  nomorSurat,
}) => {
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);

  const handleClose = () => {
    setSelectedFile(null);
    setErrorMessage(null);
    onClose();
  };

  const handleSubmit = async (file: File) => {
    setIsSubmitting(true);
    setErrorMessage(null);

    try {
      await onConfirm(file);
      setSelectedFile(null);
      onClose();
    } catch (err: unknown) {
      const serverMsg =
        typeof err === 'object' &&
        err !== null &&
        'response' in err &&
        typeof (err as { response?: { data?: { message?: unknown } } }).response?.data?.message ===
          'string'
          ? ((err as { response?: { data?: { message?: string } } }).response?.data?.message ?? '')
          : '';
      setErrorMessage(serverMsg || 'Gagal menyetujui permohonan. Silakan coba lagi.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <FileUploadModal
      isOpen={isOpen}
      onClose={handleClose}
      title="Unggah Memo Persetujuan"
      subtitle={`${nomorSurat ? `Nomor ${nomorSurat} · ` : ''}Lampirkan memo untuk menyetujui permohonan pengadaan`}
      file={selectedFile}
      onFileChange={(file) => {
        setSelectedFile(file);
        setErrorMessage(null);
      }}
      onSubmit={handleSubmit}
      accept="application/pdf,.pdf"
      allowedExtensions={['pdf']}
      allowedMimes={['application/pdf']}
      maxSizeMb={20}
      formatLabel="PDF"
      dropzoneLabel="Seret & lepas memo persetujuan di sini"
      submitLabel="Setujui Permohonan"
      isSubmitting={isSubmitting}
      errorMessage={errorMessage}
    />
  );
};

export default SetujuPermohonanModal;
