import { isValidationError } from '../types/api';

export const MAX_UPLOAD_BYTES = 10 * 1024 * 1024; // 10 MB

export const EMPTY_PDF_ERROR_MESSAGE =
  'Berkas dokumen yang diungggan rusak atau tidak memiliki konten (0 bytes)';

const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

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
