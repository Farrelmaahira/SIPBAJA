import { useEffect, useState, type FC, type FormEvent } from 'react';
import FileUploadModal from './FileUploadModal';

export interface RkaklReplaceModalProps {
  isOpen: boolean;
  selectedFile: string;
  fileError?: string;
  isFileValid?: boolean;
  tahunAnggaran?: number;
  processing?: boolean;
  onClose: () => void;
  onFileChange: (file: File) => void;
  onTahunAnggaranChange?: (val: number) => void;
  onSubmit: (e: FormEvent) => void;
  title?: string;
  submitLabel?: string;
}

export const RkaklReplaceModal: FC<RkaklReplaceModalProps> = ({
  isOpen,
  selectedFile,
  fileError = '',
  isFileValid = true,
  processing = false,
  onClose,
  onFileChange,
  onSubmit,
  title = 'Ganti Dokumen RKAKL',
  submitLabel = 'Perbarui Dokumen',
}) => {
  const [localFile, setLocalFile] = useState<File | null>(null);

  useEffect(() => {
    if (!isOpen) {
      setLocalFile(null);
    }
  }, [isOpen]);

  return (
    <FileUploadModal
      isOpen={isOpen}
      onClose={onClose}
      title={title}
      subtitle="Unggah dokumen RKAKL dalam format PDF, JPG, atau PNG (maksimal 10 MB)"
      file={localFile}
      selectedFileName={selectedFile || null}
      onFileChange={(file) => {
        setLocalFile(file);
        if (file) {
          onFileChange(file);
        }
      }}
      onSubmit={(_file, e) => onSubmit(e)}
      accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
      allowedExtensions={['pdf', 'jpg', 'jpeg', 'png']}
      maxSizeMb={10}
      formatLabel="PDF, JPG, atau PNG"
      dropzoneLabel="Seret & lepas dokumen RKAKL di sini"
      submitLabel={submitLabel}
      submittingLabel="Menyimpan..."
      isSubmitting={processing}
      errorMessage={fileError || null}
      disableSubmit={!isFileValid}
    />
  );
};

export default RkaklReplaceModal;
