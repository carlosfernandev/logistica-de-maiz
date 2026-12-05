import { ArrowRight, ClipboardList, ReceiptText, Truck, Wheat, type LucideIcon } from 'lucide-react';
import type { UserRole } from '../../../shared/types/api.types';

interface QuickActionsProps {
  role: UserRole;
  onNavigate: (page: string) => void;
}

function Shortcut({ icon: Icon, title, subtitle, tone, onClick }: { icon: LucideIcon; title: string; subtitle: string; tone: string; onClick: () => void }) {
  return <button className="shortcut-row" onClick={onClick}><span className={`shortcut-icon ${tone}`}><Icon size={17} strokeWidth={1.75} /></span><span className="shortcut-copy"><strong>{title}</strong><small>{subtitle}</small></span><ArrowRight size={16} className="shortcut-arrow" /></button>;
}

export function QuickActions({ role, onNavigate }: QuickActionsProps) {
  const isJefe = role === 'Jefe';
  return (
    <section className="panel shortcuts-panel">
      <div className="panel-heading"><div><span className="section-kicker">ACCESO DIRECTO</span><h2>Acciones rápidas</h2></div></div>
      <div className="shortcut-list">
        {isJefe && <Shortcut icon={Wheat} title="Nueva orden de recolección" subtitle="Planifica un acopio en finca" tone="yellow" onClick={() => onNavigate('acopio')} />}
        <Shortcut icon={Truck} title="Gestionar viajes" subtitle="Revisa la carga y la ruta" tone="blue" onClick={() => onNavigate('viajes')} />
        {isJefe && <Shortcut icon={ReceiptText} title="Revisar finanzas" subtitle="Consulta saldos pendientes" tone="green" onClick={() => onNavigate('finanzas')} />}
        {!isJefe && <Shortcut icon={ClipboardList} title="Ver mis recepciones" subtitle="Continúa con la captura en finca" tone="yellow" onClick={() => onNavigate('acopio')} />}
      </div>
      <div className="shortcut-footer"><span>Accesos según tu rol de {role.toLowerCase()}</span><ArrowRight size={15} /></div>
    </section>
  );
}
