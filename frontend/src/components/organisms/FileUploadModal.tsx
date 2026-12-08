import { useEffect, useState, type FC, type FormEvent, type ReactNode } from 'react';
import { FileText, Loader2, X } from 'lucide-react';
import DropzoneUpload from '../atoms/DropzoneUpload';

export interface FileUploadModalProps {
  isOpen: boolean;
  onClose: () => void;
  title: string;
  subtitle?: string;
  icon?: ReactNode;
  file?: File | null;
  selectedFileName?: string | null;
  onFileChange?: (file: File | null) => void;
  onSubmit: (file: File, e: FormEvent) => Promise<void> | void;
  accept?: string;
  allowedExtensions?: string[];
  allowedMimes?: string[];
  maxSizeMb?: number;
  formatLabel?: string;
  dropzoneLabel?: string;
  buttonLabel?: string;
  submitLabel?: string;
  submittingLabel?: string;
  cancelLabel?: string;
  isSubmitting?: boolean;
  errorMessage?: string | null;
  disableSubmit?: boolean;
  children?: ReactNode;
}

export const FileUploadModal: FC<FileUploadModalProps> = ({
  isOpen,
  onClose,
  title,
  subtitle,
  icon,
  file: controlledFile,
  selectedFileName,
  onFileChange,
  onSubmit,
  accept = 'application/pdf,.pdf',
  allowedExtensions = ['pdf'],
  allowedMimes,
  maxSizeMb = 10,
  formatLabel,
  dropzoneLabel = 'Seret & lepas berkas di sini',
  buttonLabel = 'Pilih File',
  submitLabel = 'Unggah Berkas',
  submittingLabel = 'Memproses...',
  cancelLabel = 'Batal',
  isSubmitting = false,
  errorMessage = null,
  disableSubmit = false,
  children,
}) => {
  const [internalFile, setInternalFile] = useState<File | null>(null);
  const [localError, setLocalError] = useState<string | null>(null);

  const isControlled = controlledFile !== undefined;
  const activeFile = isControlled ? controlledFile : internalFile;

  useEffect(() => {
    if (!isOpen) {
      setInternalFile(null);
      setLocalError(null);
    }
  }, [isOpen]);

  if (!isOpen) return null;

  const handleFileChange = (nextFile: File | null) => {
    setLocalError(null);
    if (!isControlled) {
      setInternalFile(nextFile);
    }
    onFileChange?.(nextFile);
  };

  const handleClose = () => {
    if (isSubmitting) return;
    setInternalFile(null);
    setLocalError(null);
    onClose();
  };

  const handleFormSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!activeFile) {
      setLocalError('Berkas wajib dilampirkan.');
      return;
    }
    setLocalError(null);
    await onSubmit(activeFile, e);
  };

  const mergedError = errorMessage || localError;
  const hasFile = Boolean(activeFile || selectedFileName);

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs animate-in fade-in duration-200"
      role="dialog"
      aria-modal="true"
      aria-labelledby="file-upload-modal-title"
    >
      <form
        onSubmit={handleFormSubmit}
        className="bg-white rounded-[24px] max-w-lg w-full p-6 md:p-8 space-y-6 shadow-2xl border border-[#E4EBE8]"
      >
        <div className="flex items-start justify-between gap-4">
          <div className="flex items-center gap-3.5">
            <div
              className="w-11 h-11 rounded-xl bg-[#E4F6EC] text-[#0E7C5A] flex items-center justify-center shrink-0 shadow-2xs"
              aria-hidden="true"
            >
              {icon ?? <FileText className="w-5 h-5 stroke-[2.2]" />}
            </div>
            <div>
              <h3
                id="file-upload-modal-title"
                className="text-lg font-bold text-[#14201C] leading-snug"
              >
                {title}
              </h3>
              {subtitle && <p className="text-xs text-[#5F6F6A] mt-0.5">{subtitle}</p>}
            </div>
          </div>

          <button
            type="button"
            onClick={handleClose}
            disabled={isSubmitting}
            className="w-8 h-8 rounded-lg text-[#5F6F6A] hover:bg-[#F3F6F5] hover:text-[#14201C] flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
            aria-label="Tutup modal"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <DropzoneUpload
          file={activeFile}
          selectedFileName={selectedFileName}
          onChange={handleFileChange}
          error={mergedError}
          accept={accept}
          allowedExtensions={allowedExtensions}
          allowedMimes={allowedMimes}
          maxSizeMb={maxSizeMb}
          formatLabel={formatLabel}
          dropzoneLabel={dropzoneLabel}
          buttonLabel={buttonLabel}
          disabled={isSubmitting}
        />

        {children}

        <div className="flex items-center justify-end gap-3 pt-2">
          <button
            type="button"
            onClick={handleClose}
            disabled={isSubmitting}
            className="px-5 py-2.5 min-h-[44px] rounded-xl border border-[#D0D5DD] bg-white text-xs md:text-sm font-semibold text-[#344054] hover:bg-[#F2F4F7] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E7C5A] cursor-pointer disabled:opacity-50"
          >
            {cancelLabel}
          </button>

          <button
            type="submit"
            disabled={isSubmitting || !hasFile || disableSubmit}
            className="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl bg-[#0E7C5A] text-xs md:text-sm font-semibold text-white hover:bg-[#0A5C43] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E7C5A] cursor-pointer disabled:opacity-50 shadow-sm"
          >
            {isSubmitting ? (
              <>
                <Loader2 className="w-4 h-4 animate-spin" />
                <span>{submittingLabel}</span>
              </>
            ) : (
              <span>{submitLabel}</span>
            )}
          </button>
        </div>
      </form>
    </div>
  );
};

export default FileUploadModal;
