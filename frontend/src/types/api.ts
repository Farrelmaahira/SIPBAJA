/**
 * Standard API Contract Types for SIPBAJA RESTful API
 */

export interface ApiEnvelope<T = unknown> {
  message: string;
  data: T;
  status: number;
}

export interface PaginationMeta {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
  from: number | null;
  to: number | null;
}

export interface PaginationLinks {
  first: string | null;
  prev: string | null;
  next: string | null;
  last: string | null;
}

export interface PaginatedApiResponse<T> {
  message: string;
  data: T[];
  meta: PaginationMeta;
  links: PaginationLinks;
  status: number;
}

export interface ValidationErrorData {
  errors?: Record<string, string[]>;
}

export type ApiErrorResponse = ApiEnvelope<ValidationErrorData | null>;

export interface ApiMessageResponse {
  message: string;
  data?: unknown;
  status?: number;
}

/**
 * @deprecated Legacy Laravel pagination link shape; kept temporarily for un-migrated modules.
 */
export interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

/**
 * @deprecated Legacy Laravel paginator shape; use `PaginatedApiResponse<T>` for new/migrated modules.
 * Kept temporarily for un-migrated imports in `ppbjService.ts` and `types/permohonan.ts`.
 */
export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  first_page_url: string;
  from: number | null;
  last_page: number;
  last_page_url: string;
  links: PaginationLink[];
  next_page_url: string | null;
  path: string;
  per_page: number;
  prev_page_url: string | null;
  to: number | null;
  total: number;
}

/**
 * Type guard to check if an error response is a standardized 422 Validation Error envelope.
 */
export function isValidationError(errorData: unknown): errorData is ApiEnvelope<ValidationErrorData> {
  if (typeof errorData !== 'object' || errorData === null) {
    return false;
  }
  const envelope = errorData as { data?: unknown };
  if (typeof envelope.data !== 'object' || envelope.data === null) {
    return false;
  }
  const inner = envelope.data as { errors?: unknown };
  return (
    'errors' in inner &&
    typeof inner.errors === 'object' &&
    inner.errors !== null &&
    !Array.isArray(inner.errors)
  );
}

