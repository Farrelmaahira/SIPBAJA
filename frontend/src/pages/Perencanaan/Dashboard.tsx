import { useState, useEffect, useMemo, type FC } from 'react';
import perencanaanService from '../../services/perencanaanService';
import PerencanaanDashboardTemplate from '../../components/templates/Perencanaan/PerencanaanDashboardTemplate';
import type {
  PerencanaanDashboardStats,
  PermohonanTerbaruItem,
  StatistikBulananItem,
  StatistikTahunanItem,
} from '../../types/perencanaan';
import type { NotificationItem } from '../../types/notification';
import type { ChartDatum } from '../../components/organisms/StatistikChart';
import { namaBulan } from '../../utils/formatPermohonan';

export type { PerencanaanDashboardStats, PermohonanTerbaruItem };

export const PerencanaanDashboard: FC = () => {
  const [stats, setStats] = useState<PerencanaanDashboardStats | undefined>(undefined);
  const [permohonanTerbaru, setPermohonanTerbaru] = useState<PermohonanTerbaruItem[]>([]);
  const [recentNotifications, setRecentNotifications] = useState<NotificationItem[] | undefined>(undefined);
  const [unreadNotificationsCount, setUnreadNotificationsCount] = useState<number | undefined>(undefined);
  const [statistikBulanan, setStatistikBulanan] = useState<StatistikBulananItem[]>([]);
  const [statistikTahunan, setStatistikTahunan] = useState<StatistikTahunanItem[]>([]);
  const [viewMode, setViewMode] = useState<'bulan' | 'tahun'>('tahun');
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [errorMessage, setErrorMessage] = useState<string>('');

  useEffect(() => {
    let isMounted = true;
    const controller = new AbortController();

    setIsLoading(true);

    perencanaanService
      .getDashboardData(controller.signal)
      .then((res) => {
        if (!isMounted) return;
        const data = res.data;
        if (data?.stats) setStats(data.stats);
        if (data?.permohonan_terbaru) setPermohonanTerbaru(data.permohonan_terbaru);
        if (data?.statistik_bulanan) setStatistikBulanan(data.statistik_bulanan);
        if (data?.statistik_tahunan) setStatistikTahunan(data.statistik_tahunan);
      })
      .catch((err) => {
        if (!controller.signal.aborted) {
          console.error('Failed to fetch Perencanaan dashboard:', err);
          setErrorMessage('Gagal memuat data dashboard Perencanaan.');
        }
      })
      .finally(() => {
        if (isMounted) setIsLoading(false);
      });

    return () => {
      isMounted = false;
      controller.abort();
    };
  }, []);

  const chartData = useMemo<ChartDatum[] | undefined>(() => {
    if (viewMode === 'tahun') {
      if (!statistikTahunan || statistikTahunan.length === 0) return undefined;
      return statistikTahunan.map((item) => ({
        bulan: item.tahun,
        label: String(item.tahun),
        disetujui: item.disetujui,
        ditolak: item.ditolak,
      }));
    }
    if (!statistikBulanan || statistikBulanan.length === 0) return undefined;
    return statistikBulanan.map((item) => ({
      bulan: item.bulan,
      label: namaBulan(item.bulan),
      disetujui: item.disetujui,
      ditolak: item.ditolak,
    }));
  }, [viewMode, statistikBulanan, statistikTahunan]);

  return (
    <PerencanaanDashboardTemplate
      stats={stats}
      permohonanTerbaru={permohonanTerbaru}
      chartData={chartData}
      isLoading={isLoading}
      errorMessage={errorMessage}
      viewMode={viewMode}
      onViewModeChange={setViewMode}
      recentNotifications={recentNotifications}
      unreadNotificationsCount={unreadNotificationsCount}
    />
  );
};

export default PerencanaanDashboard;
