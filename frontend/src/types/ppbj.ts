import { AdminMakItem } from "./admin";
import { DokumenItem } from "./dokumen";

export type PpbjTabKey = 'permohonan' | 'pengadaan' | 'termin';

export interface PpbjStatItem {
  label: string;
  value: number | string;
  unit: string;
  variant?: 'info' | 'warning' | 'success' | 'primary' | string;
}

export interface PpbjPermohonanItem {
  id: number;
  nomor_surat: string;
  judul: string;
  ringkasan_tujuan?: string;
  unit_nama: string;
  estimasi_anggaran: number;
  nilai_pengadaan?: number;
  nominal?: number;
  revisi_ke: number;
  status: string;
  status_label?: string;
  tanggal_pengajuan?: string | null;
  created_at?: string | null;
  mak_list?: string[];
  jumlah_paket?: number;
}

interface PermohonanMakRelation {
  id: number;
  mak_id: number;
  ditentukan_oleh: number;
  mak?: AdminMakItem;
}

export interface PpbjPengadaanItem {
  id: number;
  nomor_pengadaan?: string;
  nomor_permohonan?: string;
  nomor_surat?: string;
  judul?: string;
  unit_nama?: string;
  estimasi_anggaran?: number | null;
  tanggal_pengingat?: string | null;
  mak_nama?: string | null;
  jenis_nama?: string;
  metode_nama?: string;
  level_nama?: string;
  ppk_nama?: string;
  jenis?: { id: number; nama: string } | string;
  metode?: { id: number; nama: string } | string;
  level?: { id: number; nama: string } | string;
  permohonan?: PpbjPermohonanItem;
  nominal?: number | null;
  revisi_ke?: number;
  permohonan_mak?: PermohonanMakRelation;
  kontrak?: {
    id: number;
    nominal_kontrak?: number | null;
    vendor_nama?: string;
    nomor?: string;
  } | null;
  review_pp?: boolean;
  status: string;
  status_label?: string;
  tanggal_dibuat?: string | null;
  created_at?: string | null;
  dokumen_list?: DokumenItem[];
}

export interface PpbjTerminItem {
  id: number;
  kontrak_nomor: string;
  kontrak_tipe: string;
  judul: string;
  unit_nama: string;
  nominal_rencana: number;
  tanggal_jatuh_tempo: string | null;
  status: string;
  pembayaran_status: string;
  pembayaran_nominal?: number | null;
  reminder_tanggal?: string | null;
  termin_ke?: number;
}

export interface PpbjDashboardData {
  stats: PpbjStatItem[];
  permohonan_masuk: PpbjPermohonanItem[];
  pengadaan_berjalan: PpbjPengadaanItem[];
  termin_kontrak: PpbjTerminItem[];
  statistik_bulanan?: { bulan: number; disetujui: number; ditolak: number }[];
  statistik_tahunan?: { tahun: number; disetujui: number; ditolak: number }[];
}

export type PpbjDashboardItem =
  | PpbjPermohonanItem
  | PpbjPengadaanItem
  | PpbjTerminItem;

export interface PpbjAvailableMak {
  id: number;
  permohonan_mak_id: number;
  nama: string;
  kode: string;
  ppk_id: number;
  ppk_nama: string;
}

export interface PpbjReferenceOption {
  id: number | string;
  nama: string;
  min_nominal?: number;
  max_nominal?: number | null;
  perlu_review_pp?: boolean;
}

export interface PpbjReferenceData {
  jenis: PpbjReferenceOption[];
  metode: PpbjReferenceOption[];
  level: PpbjReferenceOption[];
}

export interface PpbjPaketDraftItem {
  id: number;
  mak_nama?: string;
  mak_kode: string;
  ppk_nama?: string;
  jenis_nama?: string;
  metode_nama?: string;
  level_nama?: string;
  nominal?: number | null;
  status: string;
  revisi_ke?: number;
  dokumen_list?: Array<{
    id: number | string;
    nama_asli?: string;
    tipe_dokumen?: string;
    ukuran_bytes?: number;
    download_url?: string;
  }>;
}

export interface PpbjPermohonanDetail {
  id: number;
  nomor_surat: string;
  judul: string;
  ringkasan_tujuan: string;
  unit_nama: string;
  estimasi_anggaran: number;
  revisi_ke: number;
  status: string;
  tanggal_pengajuan: string | null;
  created_at?: string | null;
  pembuat_nama: string;
  mak_list: Array<{ kode: string; nama: string; ppk_nama?: string | null }>;
  paket_list: PpbjPaketDraftItem[];
  bisa_dipecah: boolean;
  sudah_dikunci: boolean;
  sisa_anggaran: number;
  total_nominal_paket: number;
  available_mak: PpbjAvailableMak[];
  reference_data: PpbjReferenceData;
  catatan_perencanaan?: string;
  memo_list?: Array<{
    id: number;
    tahap: string;
    kategori: string;
    nama_asli: string;
    ukuran_bytes: number;
    mime_type: string;
    versi: number;
    download_url: string;
  }>;
  dokumen_list?: Array<{
    id: number | string;
    nama_asli?: string;
    nama_hash?: string;
    ukuran_bytes?: number;
    mime_type?: string;
    tipe_dokumen?: string;
    download_url?: string;
  }>;
}

export interface PpbjStoreDraftItemPayload {
  permohonan_mak_id: number | string;
  jenis_id: number | string;
  metode_id: number | string;
  level_id: number | string;
  dokumen?: File | null;
}

export interface PpbjStoreDraftPayload {
  items: PpbjStoreDraftItemPayload[];
}

export interface PpbjPengadaanDetail {
  id: number;
  permohonan_mak_id?: number;
  nominal: number;
  status: string;
  revisi_ke: number;
  bisa_edit_draft: boolean;
  bisa_edit_kontrak: boolean;
  available_mak?: Array<{
    id: number;
    mak_id?: number;
    nama: string;
    kode?: string;
  }>;
  reference_data?: {
    jenis?: PpbjReferenceOption[];
    metode?: PpbjReferenceOption[];
    level?: PpbjReferenceOption[];
  };
  permohonan: {
    id: number;
    nomor_surat: string;
    judul: string;
    estimasi_anggaran: number;
    unit_nama: string;
    tanggal_pengajuan?: string;
    created_at?: string;
  };
  created_at?: string;
  mak: {
    id?: number;
    nama: string;
    kode: string;
    ppk_nama: string;
  };
  jenis: {
    id: number;
    nama: string;
  };
  metode: {
    id: number;
    nama: string;
  };
  level: {
    id: number;
    nama: string;
    perlu_review_pp: boolean;
  };
  tracking?: {
    stepper: Array<{
      key: string;
      label: string;
      status: 'selesai' | 'sedang_berlangsung' | 'belum_dimulai';
    }>;
    timeline: Array<{
      id: number | string;
      tanggal: string;
      keterangan: string;
      actor_nama?: string;
      aktif?: boolean;
    }>;
  };
  kontrak?: {
    id: number;
    tipe: string;
    nomor: string;
    tanggal: string | null;
    vendor_nama: string;
    nominal_kontrak: number;
    tanggal_jatuh_tempo: string | null;
    tanggal_reminder: string | null;
    dokumen?: {
      id: number;
      nama_asli: string;
      download_url: string;
      tipe_dokumen?: string;
    } | null;
    dokumen_items?: Array<{
      id: number;
      nama_asli: string;
      tipe_dokumen: string;
      ukuran_bytes: number;
      mime_type: string;
      download_url: string;
    }>;
  } | null;
  dokumen_list: Array<{
    id: number;
    nama_asli: string;
    tipe_dokumen: string;
    ukuran_bytes: number;
    mime_type: string;
    download_url: string;
  }>;
  approvals: Array<{
    id: number;
    tahap: string;
    keputusan: string;
    catatan?: string | null;
    alasan?: string | null;
    actor_nama?: string;
    actor?: {
      id?: number;
      nama?: string;
    };
    created_at?: string | null;
  }>;
}

export interface PpbjSimpanKontrakPayload {
  tipe?: 'Kontrak' | 'SPK' | 'Surat Pesanan' | 'Kwitansi' | 'Invoice' | string;
  nomor?: string;
  tanggal?: string;
  vendor_nama: string;
  nominal_kontrak: number | string;
  tanggal_jatuh_tempo?: string;
  tanggal_reminder?: string;
  dokumen?: File | null;
  dokumen_surat_kontrak?: File | null;
  dokumen_spk?: File | null;
  dokumen_surat_pemesanan?: File | null;
  dokumen_kwitansi?: File | null;
  dokumen_invoice?: File | null;
}

export interface PpbjUpdateKlasifikasiPayload {
  permohonan_mak_id: number | string;
  jenis_id: number | string;
  metode_id: number | string;
  level_id: number | string;
  dokumen?: File | null;
}

export interface PpbjDokumenItem {
  id: number;
  nama_asli: string;
  tipe_dokumen: string;
  mime_type: string;
  ukuran_bytes: number;
  url: string;
}

export interface PpbjPembayaranContext {
  penerimaan: {
    id: number;
    tanggal_terima: string;
    catatan?: string | null;
    status_kondisi: string;
    bast_dokumen: PpbjDokumenItem | null;
    foto_barang: PpbjDokumenItem[];
  } | null;
  pembayaran: {
    id: number;
    status: string;
    nominal: number;
    tanggal_bayar?: string | null;
    revisi_ke: number;
  } | null;
  dokumen_tagihan: PpbjDokumenItem | null;
  approvals: {
    ppk: {
      id: number;
      tahap: string;
      keputusan: string;
      alasan?: string | null;
      memo: PpbjDokumenItem | null;
    } | null;
    bidang2: {
      id: number;
      tahap: string;
      keputusan: string;
      alasan?: string | null;
      memo: PpbjDokumenItem | null;
    } | null;
  };
  can_upload_tagihan: boolean;
  can_upload_legalitas: boolean;
  can_forward_to_keuangan?: boolean;
  is_forwarded_to_keuangan?: boolean;
  dokumen_legalitas: PpbjDokumenItem | null;
  is_locked: boolean;
  dokumen_riwayat?: {
    permohonan?: {
      id: number;
      nomor_surat?: string;
      judul: string;
      dokumen: PpbjDokumenItem[];
    } | null;
    kontrak?: {
      id: number;
      tipe: string;
      nomor: string;
      vendor_nama: string;
      nominal_kontrak: number;
      dokumen: PpbjDokumenItem[];
    } | null;
  };
}
