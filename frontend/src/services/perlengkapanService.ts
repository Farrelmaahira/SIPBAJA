import api from './api';
import type { ApiEnvelope, PaginatedApiResponse } from '../types/api';
import type {
  PerlengkapanDashboardData,
  PerlengkapanDokumenItem,
  PerlengkapanPengadaanDetail,
  PerlengkapanPengadaanItem,
} from '../types/perlengkapan';

export interface SimpanPenerimaanResult {
  penerimaan_id: number;
  dokumen_barang: PerlengkapanDokumenItem[];
  dokumentasi_foto: PerlengkapanDokumenItem[];
}

export const perlengkapanService = {
  /**
   * Mengambil data dashboard Unit Perlengkapan.
   */
  async getDashboard(signal?: AbortSignal): Promise<PerlengkapanDashboardData> {
    const response = await api.get<ApiEnvelope<PerlengkapanDashboardData>>(
      '/v1/perlengkapan/dashboard',
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengambil daftar pengadaan Unit Perlengkapan dengan filter dan pagination.
   */
  async getPengadaanList(
    params?: {
      search?: string;
      status?: string | string[];
      page?: number;
      per_page?: number;
    },
    signal?: AbortSignal
  ): Promise<PaginatedApiResponse<PerlengkapanPengadaanItem>> {
    const response = await api.get<PaginatedApiResponse<PerlengkapanPengadaanItem>>(
      '/v1/perlengkapan/pengadaan',
      { params, signal }
    );
    return response.data;
  },

  /**
   * Mengambil detail pengadaan untuk Unit Perlengkapan.
   */
  async getPengadaanDetail(
    id: number | string,
    signal?: AbortSignal
  ): Promise<PerlengkapanPengadaanDetail> {
    const response = await api.get<ApiEnvelope<PerlengkapanPengadaanDetail>>(
      `/v1/perlengkapan/pengadaan/${id}`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengunggah dokumen barang/jasa dan foto dokumentasi fisik untuk serah terima barang.
   */
  async simpanPenerimaan(
    id: number | string,
    formData: FormData
  ): Promise<ApiEnvelope<SimpanPenerimaanResult>> {
    const response = await api.post<ApiEnvelope<SimpanPenerimaanResult>>(
      `/v1/perlengkapan/pengadaan/${id}/penerimaan`,
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      }
    );
    return response.data;
  },
};

export default perlengkapanService;
