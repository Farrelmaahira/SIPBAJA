import { useState, useEffect, type FC } from 'react';
import { X } from 'lucide-react';
import { getStatusTheme } from '../atoms/StatusPill';
import type { FilterStatusOption } from '../molecules/FilterStatusPopover';

export type { FilterStatusOption };
export type FilterOption = FilterStatusOption;

export const STATUS_OPTIONS: FilterStatusOption[] = [
  { key: 'menunggu_persetujuan', label: 'Menunggu Persetujuan' },
  { key: 'diteruskan', label: 'Diteruskan' },
  { key: 'disetujui', label: 'Disetujui' },
  { key: 'selesai', label: 'Selesai' },
  { key: 'ditolak', label: 'Ditolak' },
];

export interface FilterPengajuanModalProps {
  isOpen: boolean;
  onClose: () => void;
  selectedStatuses?: string[];
  onApply?: (statuses: string[]) => void;
  onApplyFilter?: (statuses: string[]) => void;
  options?: FilterStatusOption[];
}

export const FilterPengajuanModal: FC<FilterPengajuanModalProps> = ({
  isOpen,
  onClose,
  selectedStatuses = [],
  onApply,
  onApplyFilter,
  options = STATUS_OPTIONS,
}) => {
  const [tempStatuses, setTempStatuses] = useState<string[]>(selectedStatuses);
  const handleApplyAction = onApply || onApplyFilter || (() => {});

  useEffect(() => {
    setTempStatuses(selectedStatuses);
  }, [selectedStatuses, isOpen]);

  if (!isOpen) return null;

  const toggleStatus = (key: string) => {
    if (tempStatuses.includes(key)) {
      setTempStatuses(tempStatuses.filter((s) => s !== key));
    } else {
      setTempStatuses([...tempStatuses, key]);
    }
  };

  const handleReset = () => {
    setTempStatuses([]);
    handleApplyAction([]);
    onClose();
  };

  const handleApply = () => {
    handleApplyAction(tempStatuses);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs">
      <div className="bg-white rounded-3xl p-6 max-w-xs w-full shadow-2xl border border-[#E4EBE8] animate-scale-up">
        <div className="flex items-center justify-between pb-4 border-b border-[#F0F4F2]">
          <h3 className="text-base font-bold text-[#14201C]">Filter</h3>
          <button
            type="button"
            onClick={onClose}
            className="p-1 rounded-lg text-[#8A9A95] hover:bg-[#F4F7F5] hover:text-[#14201C]"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="py-4">
          <p className="text-[11px] font-bold text-[#8A9A95] uppercase tracking-wider mb-3">
            Status Permohonan
          </p>
          <div className="space-y-3">
            {options.map((opt) => {
              const optKey = opt.key || opt.value || '';
              const isChecked = tempStatuses.includes(optKey);
              const theme = getStatusTheme(optKey);
              return (
                <label
                  key={optKey}
                  className="flex items-center gap-3 cursor-pointer select-none group"
                >
                  <input
                    type="checkbox"
                    checked={isChecked}
                    onChange={() => toggleStatus(optKey)}
                    className="w-4 h-4 rounded border-[#CFDBD5] text-[#0E7C5A] focus:ring-[#0E7C5A] cursor-pointer"
                  />
                  <span
                    className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ${theme.bg} ${theme.text}`}
                  >
                    <span className={`w-1.5 h-1.5 rounded-full ${theme.dot}`} />
                    {opt.label}
                  </span>
                </label>
              );
            })}
          </div>
        </div>

        <div className="flex items-center gap-3 pt-4 border-t border-[#F0F4F2]">
          <button
            type="button"
            onClick={handleReset}
            className="flex-1 py-2.5 px-4 rounded-xl border border-[#E4EBE8] text-xs font-bold text-[#5F6F6A] hover:bg-[#F4F7F5] transition-colors cursor-pointer"
          >
            Reset
          </button>
          <button
            type="button"
            onClick={handleApply}
            className="flex-1 py-2.5 px-4 rounded-xl bg-[#0E7C5A] hover:bg-[#0B6549] text-xs font-bold text-white transition-colors cursor-pointer shadow-xs"
          >
            Terapkan
          </button>
        </div>
      </div>
    </div>
  );
};

export default FilterPengajuanModal;
