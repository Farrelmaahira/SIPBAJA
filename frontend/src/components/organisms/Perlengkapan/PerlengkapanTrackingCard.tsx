import { useState, type FC } from 'react';
import { Check, FileText, ShoppingCart, Package, Clock, ChevronDown, ChevronUp } from 'lucide-react';
import { formatIsoDate } from '../../../utils/formatDate';
import type { PerlengkapanTrackingStep, PerlengkapanTrackingTimeline } from '../../../types/perlengkapan';

export interface PerlengkapanTrackingCardProps {
  stepperItems: PerlengkapanTrackingStep[];
  timelineItems: PerlengkapanTrackingTimeline[];
  isSelesai: boolean;
}

export const PerlengkapanTrackingCard: FC<PerlengkapanTrackingCardProps> = ({
  stepperItems,
  timelineItems,
  isSelesai,
}) => {
  const [isExpanded, setIsExpanded] = useState<boolean>(true);
  return (
    <div className="bg-white rounded-[22px] p-6 sm:p-7 border border-[#E4EBE8] shadow-[0_4px_16px_rgba(13,51,38,0.04)]">
      <div>
        <h3 className="text-base font-bold text-[#14201C]">Tracking Proses</h3>
        <p className="text-xs text-[#5F6F6A] mt-0.5">
          Posisi pengadaan dalam alur proses saat ini
        </p>
      </div>

      {/* Stepper Horizontal */}
      <div className="mt-6 pt-2 pb-6 overflow-x-auto">
        <div className="flex items-center justify-between min-w-[620px] relative">
          {stepperItems.map((step, idx) => {
            const isStepSelesai =
              step.status === 'selesai' ||
              (isSelesai && (step.key === 'penerimaan_barang' || step.key === 'selesai'));
            const isStepActive = !isStepSelesai && step.status === 'sedang_diproses';

            let StepIcon = Check;
            if (step.key === 'permohonan') StepIcon = Check;
            else if (step.key === 'pengadaan') StepIcon = FileText;
            else if (step.key === 'pembelian_barang') StepIcon = ShoppingCart;
            else if (step.key === 'penerimaan_barang') StepIcon = isStepSelesai ? Check : Package;
            else if (step.key === 'selesai') StepIcon = isStepSelesai ? Check : Clock;

            return (
              <div key={step.key} className="flex-1 flex flex-col items-center relative group">
                {/* Line Connector */}
                {idx < stepperItems.length - 1 && (
                  <div
                    className={`absolute top-4 left-1/2 w-full h-[2.5px] -z-0 ${
                      isStepSelesai ? 'bg-[#0E7C5A]' : 'bg-[#E4EBE8]'
                    }`}
                  />
                )}

                {/* Step Circle */}
                <div
                  className={`w-9 h-9 rounded-full flex items-center justify-center relative z-10 transition-transform ${
                    isStepSelesai
                      ? 'bg-[#0E7C5A] text-white shadow-xs'
                      : isStepActive
                      ? 'bg-[#0E7C5A] text-white ring-4 ring-[#E8F5EF]'
                      : 'bg-white border-2 border-[#D5DFDC] text-[#8A9A95]'
                  }`}
                >
                  <StepIcon className="w-4 h-4" />
                </div>

                {/* Label & Status */}
                <p className="text-xs font-bold text-[#14201C] mt-2 text-center">
                  {step.label}
                </p>
                <p
                  className={`text-[11px] font-medium mt-0.5 ${
                    isStepSelesai
                      ? 'text-[#0E7C5A]'
                      : isStepActive
                      ? 'text-[#B45309]'
                      : 'text-[#8A9A95]'
                  }`}
                >
                  {isStepSelesai
                    ? 'Selesai'
                    : isStepActive
                    ? 'Sedang diproses'
                    : 'Belum dimulai'}
                </p>
              </div>
            );
          })}
        </div>
      </div>

      {/* Vertical Timeline */}
      {timelineItems.length > 0 && (
        <div className="mt-4 pt-5 border-t border-[#F0F4F2]">
          {isExpanded && (
            <div className="space-y-3">
              {timelineItems.map((t, idx) => (
                <div key={idx} className="flex items-start gap-4 text-xs">
                  <span className="font-mono text-[#5F6F6A] w-32 shrink-0">
                    {formatIsoDate(t.tanggal, true)}
                  </span>
                  <div className="flex flex-col items-center pt-1 shrink-0">
                    <span
                      className={`w-2.5 h-2.5 rounded-full ${
                        t.aktif ? 'bg-[#0E7C5A] ring-2 ring-[#BDE8D1]' : 'bg-[#D5DFDC]'
                      }`}
                    />
                    {idx < timelineItems.length - 1 && (
                      <span className="w-0.5 h-4 bg-[#E4EBE8] mt-1" />
                    )}
                  </div>
                  <span className="text-[#14201C] font-medium leading-relaxed">
                    {t.keterangan}
                  </span>
                </div>
              ))}
            </div>
          )}

          <div className={`flex justify-center ${isExpanded ? 'pt-4 border-t border-[#F0F4F2] mt-4' : ''}`}>
            <button
              type="button"
              onClick={() => setIsExpanded(!isExpanded)}
              className="text-xs font-semibold text-[#0E7C5A] hover:text-[#0A5C43] inline-flex items-center gap-1 transition-colors cursor-pointer py-1"
            >
              <span>{isExpanded ? 'Tampilkan Lebih Sedikit' : 'Tampilkan Lebih Banyak'}</span>
              {isExpanded ? (
                <ChevronUp className="w-3.5 h-3.5" />
              ) : (
                <ChevronDown className="w-3.5 h-3.5" />
              )}
            </button>
          </div>
        </div>
      )}
    </div>
  );
};

export default PerlengkapanTrackingCard;
