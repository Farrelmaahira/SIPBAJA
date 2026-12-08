import { isValidationError } from '../types/api';

export const MAX_UPLOAD_BYTES = 10 * 1024 * 1024; // 10 MB

export const EMPTY_PDF_ERROR_MESSAGE =
  'Berkas dokumen yang diungggan rusak atau tidak memiliki konten (0 bytes)';

const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

const DEFAULT_MIME_MAP: Record<string, string[]> = {
  pdf: ['application/pdf'],
  jpg: ['image/jpeg'],
  jpeg: ['image/jpeg'],
  png: ['image/png'],
  doc: ['application/msword'],
  docx: ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
  xls: ['application/vnd.ms-excel'],
  xlsx: ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
  mp4: ['video/mp4'],
};

export interface FileValidationOptions {
  allowedExtensions?: string[];
  allowedMimes?: string[];
  maxSizeMb?: number;
  formatLabel?: string;
}

export function isPdfFile(file: File): boolean {
  const mime = (file.type || '').toLowerCase();
  return mime === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
}

export function validateEmptyPdfFile(file: File): string | null {
  if (isPdfFile(file) && file.size <= 0) {
    return EMPTY_PDF_ERROR_MESSAGE;
  }
  return null;
}

/**
 * Validasi berkas unggahan secara dinamis sesuai kebutuhan tiap role/modul.
 */
export function validateFileWithRules(
  file: File | null | undefined,
  options: FileValidationOptions = {}
): string | null {
  if (!file) {
    return 'Berkas wajib dipilih.';
  }

  const allowedExtensions = (options.allowedExtensions ?? ['pdf']).map((ext) =>
    ext.replace(/^\./, '').toLowerCase()
  );
  const derivedMimes = allowedExtensions.flatMap((ext) => DEFAULT_MIME_MAP[ext] ?? []);
  const allowedMimes = (options.allowedMimes ?? derivedMimes).map((m) => m.toLowerCase());
  const maxSizeMb = options.maxSizeMb ?? 10;
  const formatLabel =
    options.formatLabel ?? allowedExtensions.map((ext) => ext.toUpperCase()).join(', ');

  const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
  const mime = (file.type || '').toLowerCase();

  const isExtValid = allowedExtensions.includes(ext);
  const isMimeValid =
    mime === '' || allowedMimes.length === 0 ? isExtValid : allowedMimes.includes(mime);

  if (!isExtValid || !isMimeValid) {
    return `Format berkas harus ${formatLabel}.`;
  }

  const emptyPdfError = validateEmptyPdfFile(file);
  if (emptyPdfError) {
    return emptyPdfError;
  }

  if (file.size > maxSizeMb * 1024 * 1024) {
    return `Ukuran berkas maksimal ${maxSizeMb} MB.`;
  }

  return null;
}

/**
 * Validasi khusus berkas PDF (digunakan untuk memo persetujuan, kontrak, dll).
 */
export function validatePdfFile(file: File | null | undefined, maxSizeMb = 10): string | null {
  return validateFileWithRules(file, {
    allowedExtensions: ['pdf'],
    allowedMimes: ['application/pdf'],
    maxSizeMb,
    formatLabel: 'PDF (.pdf)',
  });
}

/**
 * Validasi berkas unggahan di sisi klien sesuai aturan:
 * - Format berkas harus PDF, JPG, atau PNG.
 * - Ukuran berkas maksimal 10 MB.
 */
export function validateUploadFile(file: File | null | undefined): string | null {
  if (!file) {
    return 'Berkas wajib dipilih.';
  }

  const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
  const mime = (file.type || '').toLowerCase();

  const isExtValid = ALLOWED_EXTENSIONS.includes(ext);
  const isMimeValid = mime === '' ? isExtValid : ALLOWED_MIMES.includes(mime);

  if (!isExtValid || !isMimeValid) {
    return 'Format berkas harus PDF, JPG, atau PNG.';
  }

  const emptyPdfError = validateEmptyPdfFile(file);
  if (emptyPdfError) {
    return emptyPdfError;
  }

  if (file.size > MAX_UPLOAD_BYTES) {
    return 'Ukuran berkas maksimal 10 MB.';
  }

  return null;
}

/**
 * Mengekstrak pesan error dari respons server ber-envelope (validasi form 422 di `data.errors`,
 * aturan bisnis 422 dengan `data: null`, maupun error HTTP lainnya) ke `message` & map per kolom.
 */
export function extractServerErrors(error: unknown): {
  message: string;
  fieldErrors: Record<string, string>;
} {
  const fieldErrors: Record<string, string> = {};
  let message = 'Terjadi kesalahan saat memproses permintaan.';

  if (typeof error === 'object' && error !== null && 'response' in error) {
    const response = (error as { response?: { status?: number; data?: unknown } }).response;
    const payload = response?.data;

    if (isValidationError(payload)) {
      if (typeof payload.message === 'string' && payload.message.trim() !== '') {
        message = payload.message;
      }
      const errors = payload.data.errors ?? {};
      for (const [key, messages] of Object.entries(errors)) {
        if (Array.isArray(messages) && messages.length > 0) {
          fieldErrors[key] = messages[0];
        }
      }
      return { message, fieldErrors };
    }

    if (typeof payload === 'object' && payload !== null && 'message' in payload) {
      const serverMsg = (payload as { message?: unknown }).message;
      if (typeof serverMsg === 'string' && serverMsg.trim() !== '') {
        message = serverMsg;
      }
    }
  }

  return { message, fieldErrors };
}
