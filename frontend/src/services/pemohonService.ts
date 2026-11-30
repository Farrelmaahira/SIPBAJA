import api from './api';
import type { ApiEnvelope } from '../types/api';
import type {
  PermohonanListApiResponse,
  PermohonanDetailApiResponse,
  PermohonanDetailInfo,
  PermohonanItem,
} from '../types/permohonan';
import type {
  RingkasanPemohon,
  PermohonanAktifItem,
  StatistikBulananItem,
  StatistikTahunanItem,
} from '../hooks/usePemohonDashboard';

export interface PemohonDashboardData {
  ringkasan?: RingkasanPemohon;
  permohonan_aktif?: PermohonanAktifItem[];
  statistik_bulanan?: StatistikBulananItem[];
  statistik_tahunan?: StatistikTahunanItem[];
  tahun_aktif?: number;
}

export type PemohonMutationResponse = ApiEnvelope<PermohonanItem>;

export const pemohonService = {
  /**
   * Mengambil data agregasi dashboard Pemohon (ringkasan, permohonan aktif, statistik bulanan).
   */
  async getDashboard(
    params?: { tahun?: number },
    signal?: AbortSignal
  ): Promise<PemohonDashboardData> {
    const response = await api.get<ApiEnvelope<PemohonDashboardData>>('/v1/pemohon/dashboard', {
      params,
      signal,
    });
    return response.data.data;
  },

  /**
   * Mengambil daftar seluruh permohonan pengadaan untuk unit Pemohon dengan filter dan paginasi.
   */
  async getPermohonanList(
    params?: {
      search?: string;
      status?: string;
      tahun?: string | number;
      bulan?: string | number;
      page?: number;
    },
    signal?: AbortSignal
  ): Promise<PermohonanListApiResponse> {
    const response = await api.get<PermohonanListApiResponse>(
      '/v1/pemohon/permohonan',
      {
        params,
        signal,
      }
    );
    return response.data;
  },

  /**
   * Mengambil detail lengkap permohonan pengadaan untuk Pemohon (termasuk timeline dan catatan penolakan).
   */
  async getPermohonanDetail(
    id: number | string,
    signal?: AbortSignal
  ): Promise<PermohonanDetailInfo> {
    const response = await api.get<PermohonanDetailApiResponse>(
      `/v1/pemohon/permohonan/${id}`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengirim permohonan pengadaan baru (multipart/form-data).
   */
  async storePermohonan(formData: FormData): Promise<PemohonMutationResponse> {
    const response = await api.post<PemohonMutationResponse>(
      '/v1/pemohon/permohonan',
      formData
    );
    return response.data;
  },

  /**
   * Mengirim pengajuan revisi untuk permohonan yang ditolak (multipart/form-data).
   */
  async revisiPermohonan(
    id: number | string,
    formData: FormData
  ): Promise<PemohonMutationResponse> {
    const response = await api.post<PemohonMutationResponse>(
      `/v1/pemohon/permohonan/${id}/revisi`,
      formData
    );
    return response.data;
  },

  /**
   * Menghapus permohonan pengadaan untuk peran Pemohon.
   */
  async deletePermohonan(id: number | string): Promise<ApiEnvelope<null>> {
    const response = await api.delete<ApiEnvelope<null>>(
      `/v1/pemohon/permohonan/${id}`
    );
    return response.data;
  },

  /**
   * Mendapatkan endpoint URL untuk download file dokumen permohonan.
   */
  getDokumenDownloadUrl(id: number | string): string {
    return `/api/v1/pemohon/permohonan/${id}/dokumen`;
  },

  /**
   * Mengambil blob dokumen permohonan untuk pratinjau inline atau unduhan.
   */
  async fetchDokumenBlob(
    downloadUrl: string,
    disposition: 'inline' | 'attachment' = 'attachment',
    signal?: AbortSignal
  ): Promise<{ blob: Blob; contentType?: string }> {
    const normalizedUrl = downloadUrl.replace(/^\/api(?=\/)/, '');
    const separator = normalizedUrl.includes('?') ? '&' : '?';
    const finalUrl = `${normalizedUrl}${separator}disposition=${disposition}`;

    const response = await api.get<Blob>(finalUrl, {
      responseType: 'blob',
      signal,
    });
    const rawContentType = response.headers['content-type'];
    const contentType =
      typeof rawContentType === 'string' ? rawContentType : 'application/pdf';
    return {
      blob: new Blob([response.data], { type: contentType }),
      contentType,
    };
  },
};

export default pemohonService;

