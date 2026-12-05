import { ArrowRight, Menu, Wheat } from 'lucide-react';

export function ActivityPanel({ onNavigate }: { onNavigate: () => void }) {
  return (
    <section className="panel activity-panel">
      <div className="panel-heading"><div><span className="section-kicker">SEGUIMIENTO</span><h2>Actividad del día</h2></div><button className="icon-button panel-more" aria-label="Más opciones"><Menu size={18} /></button></div>
      <div className="activity-empty"><div className="activity-art"><div className="activity-sun" /><div className="activity-ground" /><Wheat size={29} strokeWidth={1.4} /></div><strong>Tu jornada empieza aquí</strong><p>Los movimientos de acopio y logística aparecerán en este espacio.</p><button className="inline-link" onClick={onNavigate}>Ir a acopio <ArrowRight size={15} /></button></div>
    </section>
  );
}
