import api from './api';
import type { ApiEnvelope } from '../types/api';
import type {
  Bidang2DetailApiResponse,
  Bidang2DetailPengajuan,
  Bidang2PengajuanListResponse,
  Bidang2PengadaanListResponse,
  Bidang2MutationResponse,
  Bidang2RkaklApiResponse,
} from '../types/bidang2';
import type {
  RingkasanBidang2,
  RiwayatTerbaruBidang2Item,
  RiwayatPengadaanBidang2Item,
  StatistikBulananBidang2Item,
} from '../hooks/useBidang2Dashboard';

export interface Bidang2DashboardData {
  ringkasan?: RingkasanBidang2;
  riwayat_terbaru?: RiwayatTerbaruBidang2Item[];
  riwayat_pengadaan_terbaru?: RiwayatPengadaanBidang2Item[];
  statistik_bulanan?: StatistikBulananBidang2Item[];
  total_disetujui?: number;
  total_ditolak?: number;
  tahun_aktif?: number;
}

export const bidang2Service = {
  /**
   * Mengambil data agregasi dashboard Wakil Direktur II (Bidang 2).
   */
  async getDashboard(
    params?: { tahun?: number },
    signal?: AbortSignal
  ): Promise<Bidang2DashboardData> {
    const response = await api.get<ApiEnvelope<Bidang2DashboardData>>('/v1/bidang-2/dashboard', {
      params,
      signal,
    });
    return response.data.data;
  },

  /**
   * Mengambil daftar seluruh pengajuan permohonan untuk Bidang 2 dengan filter status dan pencarian.
   */
  async getPengajuanList(
    params?: { search?: string; status?: string; page?: number; per_page?: number },
    signal?: AbortSignal
  ): Promise<Bidang2PengajuanListResponse> {
    const response = await api.get<Bidang2PengajuanListResponse>(
      '/v1/bidang-2/pengajuan',
      {
        params,
        signal,
      }
    );
    return response.data;
  },

  /**
   * Mengambil detail lengkap pengajuan permohonan beserta catatan Perencanaan dan info RKAKL.
   */
  async getPengajuanDetail(
    id: number | string,
    signal?: AbortSignal
  ): Promise<Bidang2DetailPengajuan> {
    const response = await api.get<Bidang2DetailApiResponse>(
      `/v1/bidang-2/pengajuan/${id}`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Memberikan persetujuan permohonan dengan mengunggah berkas memo persetujuan.
   */
  async approvePengajuan(
    id: number | string,
    formData: FormData
  ): Promise<Bidang2MutationResponse> {
    const response = await api.post<Bidang2MutationResponse>(
      `/v1/bidang-2/pengajuan/${id}/approve`,
      formData
    );
    return response.data;
  },

  /**
   * Menolak permohonan pengadaan dengan menyertakan alasan penolakan.
   */
  async rejectPengajuan(
    id: number | string,
    alasan: string
  ): Promise<Bidang2MutationResponse> {
    const response = await api.post<Bidang2MutationResponse>(
      `/v1/bidang-2/pengajuan/${id}/reject`,
      { alasan }
    );
    return response.data;
  },

  /**
   * Mengambil seluruh daftar paket pengadaan untuk Bidang 2 dengan filter dan paginasi server-side.
   */
  async getPengadaanList(
    params?: {
      search?: string;
      q?: string;
      status?: string;
      statuses?: string[];
      page?: number;
      per_page?: number;
    },
    signal?: AbortSignal
  ): Promise<Bidang2PengadaanListResponse> {
    const response = await api.get<Bidang2PengadaanListResponse>(
      '/v1/bidang-2/pengadaan',
      { params, signal }
    );
    return response.data;
  },

  /**
   * Mendapatkan detail pengadaan untuk Bidang 2.
   */
  async getPengadaanDetail(
    id: number | string,
    signal?: AbortSignal
  ): Promise<any> {
    const response = await api.get<ApiEnvelope<any>>(
      `/v1/bidang-2/pengadaan/${id}`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Mengambil konteks peninjauan pembayaran & riwayat pengadaan untuk Bidang 2 (FR-55).
   */
  async getPembayaranReview(
    id: number | string,
    signal?: AbortSignal
  ): Promise<any> {
    const response = await api.get<ApiEnvelope<any>>(
      `/v1/bidang-2/pengadaan/${id}/pembayaran-review`,
      { signal }
    );
    return response.data.data;
  },

  /**
   * Menyetujui dokumen pembayaran pengadaan dengan mengunggah memo persetujuan (FR-56).
   */
  async approvePembayaran(
    id: number | string,
    memo: File,
    catatan?: string
  ): Promise<any> {
    const formData = new FormData();
    formData.append('memo', memo);
    if (catatan) formData.append('catatan', catatan);

    const response = await api.post(
      `/v1/bidang-2/pengadaan/${id}/pembayaran/approve`,
      formData,
      {
        headers: { 'Content-Type': 'multipart/form-data' },
      }
    );
    return response.data;
  },

  /**
   * Menolak dokumen pembayaran pengadaan dengan alasan spesifik (FR-57).
   */
  async rejectPembayaran(
    id: number | string,
    alasan: string
  ): Promise<any> {
    const response = await api.post(
      `/v1/bidang-2/pengadaan/${id}/pembayaran/reject`,
      { alasan }
    );
    return response.data;
  },

  /**
   * Mendapatkan endpoint URL untuk download memo persetujuan Bidang 2.
   */
  downloadMemoUrl(id: number | string): string {
    return `/api/v1/bidang-2/pengajuan/${id}/memo`;
  },

  /**
   * Mendapatkan endpoint URL untuk download dokumen surat permohonan.
   */
  downloadDokumenUrl(id: number | string): string {
    return `/api/v1/bidang-2/permohonan/${id}/dokumen`;
  },

  /**
   * Mengambil blob berkas dokumen asli (PDF) yang diunggah oleh jurusan untuk kebutuhan live preview.
   */
  async getDokumenBlob(downloadUrl: string, signal?: AbortSignal): Promise<Blob> {
    const cleanedUrl = downloadUrl.startsWith('/api')
      ? downloadUrl.replace(/^\/api/, '')
      : downloadUrl;
    const endpoint = `${cleanedUrl}${cleanedUrl.includes('?') ? '&' : '?'}disposition=inline`;
    const response = await api.get<Blob>(endpoint, {
      responseType: 'blob',
      signal,
    });
    return response.data;
  },

  /**
   * Mengambil blob dokumen RKAKL atau dokumen lainnya dengan content-type eksplisit untuk live preview iframe.
   */
  async fetchDokumenBlob(
    downloadUrl: string,
    disposition: 'inline' | 'attachment' = 'inline',
    signal?: AbortSignal
  ): Promise<{ blob: Blob; contentType?: string }> {
    const cleanedUrl = downloadUrl.startsWith('/api')
      ? downloadUrl.replace(/^\/api/, '')
      : downloadUrl;
    const separator = cleanedUrl.includes('?') ? '&' : '?';
    const finalUrl = `${cleanedUrl}${separator}disposition=${disposition}`;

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

  /**
   * Mengambil data dan dokumen RKAKL untuk Bidang 2.
   */
  async getRkakl(signal?: AbortSignal): Promise<Bidang2RkaklApiResponse> {
    const response = await api.get<Bidang2RkaklApiResponse>('/v1/bidang-2/rkakl', { signal });
    return response.data;
  },

  /**
   * Mendapatkan endpoint URL untuk download atau pratinjau dokumen RKAKL
   */
  downloadRkaklUrl(disposition: 'inline' | 'attachment' = 'attachment', docId?: number | string): string {
    return `/api/v1/bidang-2/rkakl/dokumen${docId ? `/${docId}` : ''}?disposition=${disposition}`;
  },
};

export default bidang2Service;

