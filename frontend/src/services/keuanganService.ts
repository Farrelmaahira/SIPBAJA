import api from './api';
import type { ApiEnvelope, PaginatedApiResponse } from '../types/api';
import type {
  KeuanganDashboardData,
  KeuanganPengadaanDetail,
  KeuanganPengadaanItem,
} from '../types/keuangan';

export interface StoreBuktiBayarResult {
  pengadaan_id: number;
  pengadaan_status: string;
  uploaded_files: Array<{
    id: number;
    nama: string;
    ukuran_bytes: number;
    tanggal_pembayaran: string;
  }>;
}

export const keuanganService = {
  /**
   * Mengambil data dashboard untuk role Keuangan.
   */
  async getDashboard(signal?: AbortSignal): Promise<KeuanganDashboardData> {
    const response = await api.get<ApiEnvelope<KeuanganDashboardData>>(
      '/v1/keuangan/dashboard',
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengambil daftar pengadaan untuk role Keuangan dengan filter dan paginasi.
   */
  async getPengadaanList(
    params?: {
      page?: number;
      per_page?: number;
      search?: string;
      status?: string | string[];
    },
    signal?: AbortSignal
  ): Promise<PaginatedApiResponse<KeuanganPengadaanItem>> {
    const response = await api.get<PaginatedApiResponse<KeuanganPengadaanItem>>(
      '/v1/keuangan/pengadaan',
      { params, signal }
    );
    return response.data;
  },

  /**
   * Mengambil detail pengadaan untuk role Keuangan.
   */
  async getPengadaanDetail(
    id: number | string,
    signal?: AbortSignal
  ): Promise<KeuanganPengadaanDetail> {
    const response = await api.get<ApiEnvelope<KeuanganPengadaanDetail>>(
      `/v1/keuangan/pengadaan/${id}`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengunggah tanggal pembayaran dan bukti pembayaran pengadaan.
   */
  async storeBuktiBayar(
    id: number | string,
    formData: FormData,
    signal?: AbortSignal
  ): Promise<ApiEnvelope<StoreBuktiBayarResult>> {
    const response = await api.post<ApiEnvelope<StoreBuktiBayarResult>>(
      `/v1/keuangan/pengadaan/${id}/bukti-bayar`,
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
        signal,
      }
    );
    return response.data;
  },
};

export default keuanganService;
