import { useRef, useState, type FC, type DragEvent, type ChangeEvent } from 'react';
import { UploadCloud, X } from 'lucide-react';
import { validateFileWithRules } from '../../utils/fileValidation';

export interface DropzoneUploadProps {
  id?: string;
  file?: File | null;
  selectedFileName?: string | null;
  onChange: (file: File | null) => void;
  error?: string | null;
  accept?: string;
  allowedExtensions?: string[];
  allowedMimes?: string[];
  maxSizeMb?: number;
  formatLabel?: string;
  dropzoneLabel?: string;
  buttonLabel?: string;
  disabled?: boolean;
}

export const DropzoneUpload: FC<DropzoneUploadProps> = ({
  id = 'file_dokumen',
  file,
  selectedFileName,
  onChange,
  error,
  accept = 'application/pdf,.pdf',
  allowedExtensions = ['pdf'],
  allowedMimes,
  maxSizeMb = 10,
  formatLabel,
  dropzoneLabel = 'Seret & lepas berkas di sini',
  buttonLabel = 'Pilih File',
  disabled = false,
}) => {
  const inputRef = useRef<HTMLInputElement>(null);
  const [isDragging, setIsDragging] = useState<boolean>(false);
  const [localError, setLocalError] = useState<string | null>(null);

  const resolvedFormatLabel =
    formatLabel ?? allowedExtensions.map((ext) => ext.replace(/^\./, '').toUpperCase()).join(', ');

  const formatBytes = (bytes: number): string => {
    if (!bytes || bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`;
  };

  const getFileBadgeText = (name: string): string => {
    const ext = name.split('.').pop()?.toUpperCase();
    return ext && ext.length <= 4 ? ext : 'FILE';
  };

  const validateAndSelectFile = (selectedFile: File | undefined | null) => {
    setLocalError(null);

    if (!selectedFile) return;

    const validationError = validateFileWithRules(selectedFile, {
      allowedExtensions,
      allowedMimes,
      maxSizeMb,
      formatLabel: resolvedFormatLabel,
    });

    if (validationError) {
      setLocalError(validationError);
      if (inputRef.current) {
        inputRef.current.value = '';
      }
      return;
    }

    onChange(selectedFile);
  };

  const handleDragOver = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    if (!disabled) {
      setIsDragging(true);
    }
  };

  const handleDragLeave = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setIsDragging(false);
  };

  const handleDrop = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setIsDragging(false);
    if (disabled) return;
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      validateAndSelectFile(e.dataTransfer.files[0]);
    }
  };

  const handleInputChange = (e: ChangeEvent<HTMLInputElement>) => {
    if (e.target.files && e.target.files.length > 0) {
      validateAndSelectFile(e.target.files[0]);
    }
  };

  const handleRemoveFile = (e: React.MouseEvent) => {
    e.stopPropagation();
    onChange(null);
    setLocalError(null);
    if (inputRef.current) {
      inputRef.current.value = '';
    }
  };

  const displayedError = error || localError;
  const displayName = file?.name || selectedFileName || '';

  return (
    <div className="w-full space-y-3">
      <input
        ref={inputRef}
        id={id}
        type="file"
        accept={accept}
        disabled={disabled}
        className="hidden"
        onChange={handleInputChange}
      />

      <div
        role="button"
        tabIndex={disabled ? -1 : 0}
        onClick={() => !disabled && inputRef.current?.click()}
        onKeyDown={(e) => {
          if (!disabled && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            inputRef.current?.click();
          }
        }}
        onDragOver={handleDragOver}
        onDragLeave={handleDragLeave}
        onDrop={handleDrop}
        className={`flex flex-col items-center justify-center p-6 md:p-8 rounded-2xl border-2 border-dashed transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#0E7C5A] focus:ring-offset-2 ${
          disabled ? 'opacity-60 cursor-not-allowed' : ''
        } ${
          isDragging
            ? 'border-[#0E7C5A] bg-[#EEF5F2]'
            : displayedError
            ? 'border-[#FDA29B] bg-[#FFF0ED]/40'
            : 'border-[#A3D9C9] bg-[#F2F9F6] hover:bg-[#EAF5F0]'
        }`}
      >
        <div className="w-11 h-11 rounded-full bg-[#E4F6EC] text-[#0E7C5A] flex items-center justify-center mb-3 shadow-2xs">
          <UploadCloud className="w-5 h-5 stroke-[2.2]" />
        </div>
        <p className="text-sm font-semibold text-[#14201C] text-center mb-1">{dropzoneLabel}</p>
        <p className="text-xs text-[#5F6F6A] text-center mb-3">
          Format {resolvedFormatLabel}, maksimal {maxSizeMb} MB
        </p>
        <button
          type="button"
          disabled={disabled}
          onClick={(e) => {
            e.stopPropagation();
            if (!disabled) {
              inputRef.current?.click();
            }
          }}
          className="px-4 py-1.5 rounded-lg border border-[#D0D5DD] bg-white text-xs font-semibold text-[#344054] hover:bg-[#F2F4F7] transition-colors shadow-2xs cursor-pointer disabled:opacity-50"
        >
          {buttonLabel}
        </button>
      </div>

      {displayName && (
        <div className="p-3.5 sm:p-4 rounded-xl border border-[#A3D9C9] bg-[#F2F9F6] flex items-center justify-between gap-3">
          <div className="flex items-center gap-3 overflow-hidden min-w-0">
            <div className="w-10 h-10 rounded-lg bg-[#FEE4E2] text-[#D92D20] flex items-center justify-center shrink-0 font-bold text-xs">
              {getFileBadgeText(displayName)}
            </div>
            <div className="min-w-0">
              <p className="text-xs md:text-sm font-semibold text-[#14201C] truncate" title={displayName}>
                {displayName}
              </p>
              <p className="text-[11px] text-[#5F6F6A] mt-0.5">
                {getFileBadgeText(displayName)}
                {file ? ` · ${formatBytes(file.size)}` : ''} · Siap diunggah
              </p>
            </div>
          </div>

          <button
            type="button"
            disabled={disabled}
            onClick={handleRemoveFile}
            className="w-8 h-8 rounded-lg text-[#5F6F6A] hover:text-[#B42318] hover:bg-[#FDECEC] flex items-center justify-center transition-colors shrink-0 cursor-pointer disabled:opacity-50"
            aria-label="Hapus berkas"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {displayedError && (
        <p className="text-xs font-medium text-[#D92D20]" role="alert">
          {displayedError}
        </p>
      )}
    </div>
  );
};

export default DropzoneUpload;
