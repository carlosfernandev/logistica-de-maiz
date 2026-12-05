import type { LucideIcon } from 'lucide-react';

interface KpiCardProps {
  label: string;
  helper: string;
  value: string;
  unit?: string;
  icon: LucideIcon;
  iconTone: 'kraft' | 'amber' | 'blue';
  trend: string;
  trendIcon: LucideIcon;
  loading?: boolean;
  onClick?: () => void;
}

export function KpiCard({ label, helper, value, unit, icon: Icon, iconTone, trend, trendIcon: TrendIcon, loading = false, onClick }: KpiCardProps) {
  const content = <>
    <div className="metric-top"><span>{label}</span><div className={`metric-icon ${iconTone}`}><Icon size={18} strokeWidth={1.75} /></div></div>
    <div className="metric-value-row">{loading ? <span className="metric-skeleton" /> : <><strong className="tabular-nums">{value}</strong>{unit && <span className="metric-unit">{unit}</span>}</>}</div>
    <div className="metric-bottom"><span>{helper}</span><span className="metric-trend"><TrendIcon size={13} />{trend}</span></div>
  </>;

  return onClick
    ? <button className="metric-card metric-card-button" onClick={onClick}>{content}</button>
    : <article className="metric-card">{content}</article>;
}
