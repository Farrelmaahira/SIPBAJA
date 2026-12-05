import type { FC } from 'react';
import SharedNotifikasiPage, { type SharedNotifikasiPageProps } from '../../Shared/SharedNotifikasiPage';
import { PPBJ_NAV_ITEMS } from '@/constants/ppbjNav';

export type PpbjNotifikasiProps = SharedNotifikasiPageProps;

export const PpbjNotifikasiIndex: FC<PpbjNotifikasiProps> = (props) => {
  return (
    <SharedNotifikasiPage
      basePath="/ppbj"
      roleInitials="PB"
      roleTitle="PPBJ"
      roleSubtitle="Pejabat Pengadaan Barang & Jasa"
      navItems={PPBJ_NAV_ITEMS}
      {...props}
    />
  );
};

export default PpbjNotifikasiIndex;
