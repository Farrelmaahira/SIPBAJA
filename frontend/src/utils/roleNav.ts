import type { AppNavItem } from '../components/organisms/AppSidebar';
import { ADMIN_NAV_ITEMS } from '../constants/adminNav';
import { BIDANG2_NAV_ITEMS } from '../constants/bidang2Nav';
import { KEUANGAN_NAV_ITEMS } from '../constants/keuanganNav';
import { PEMOHON_NAV_ITEMS } from '../constants/pemohonNav';
import { PERENCANAAN_NAV_ITEMS } from '../constants/perencanaanNav';
import { PERLENGKAPAN_NAV_ITEMS } from '../constants/perlengkapanNav';
import { PP_NAV_ITEMS } from '../constants/ppNav';
import { PPBJ_NAV_ITEMS } from '../constants/ppbjNav';
import { PPK_NAV_ITEMS } from '../constants/ppkNav';
import { getRoleDashboardPath, normalizeRole } from './role';

const NAV_ITEMS_BY_ROLE: Record<string, AppNavItem[]> = {
  admin: ADMIN_NAV_ITEMS,
  bidang2: BIDANG2_NAV_ITEMS,
  keuangan: KEUANGAN_NAV_ITEMS,
  pemohon: PEMOHON_NAV_ITEMS,
  perencanaan: PERENCANAAN_NAV_ITEMS,
  perlengkapan: PERLENGKAPAN_NAV_ITEMS,
  pp: PP_NAV_ITEMS,
  ppbj: PPBJ_NAV_ITEMS,
  ppk: PPK_NAV_ITEMS,
};

export const getRoleNavItems = (role?: string | null): AppNavItem[] =>
  NAV_ITEMS_BY_ROLE[normalizeRole(role)] ?? [];

/** Prefix URL milik role, mis. "/bidang-2". */
export const getRoleBasePath = (role?: string | null): string =>
  getRoleDashboardPath(role).replace(/\/dashboard$/, '');
