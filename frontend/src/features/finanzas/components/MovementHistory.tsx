import { useState, type FormEvent } from 'react';
import { ArrowDownLeft, ArrowUpRight, RotateCcw } from 'lucide-react';
import { formatCurrency, formatDate } from '../../../shared/utils/formatters';
import type { FinancialMovement } from '../types/finanzas.types';

export function MovementHistory({ movements, onReverse }: { movements: FinancialMovement[]; onReverse: (movement: FinancialMovement, reason: string) => Promise<void> }) {
  const [selected, setSelected] = useState<number | null>(null);
  const [reason, setReason] = useState('');
  const [error, setError] = useState('');
  const reversedIds = new Set(movements.map((movement) => movement.movimiento_origen_id).filter((id): id is number => id !== null));
  async function submit(event: FormEvent<HTMLFormElement>, movement: FinancialMovement) {
    event.preventDefault(); setError('');
    try { await onReverse(movement, reason.trim()); setSelected(null); setReason(''); }
    catch (e) { setError(e instanceof Error ? e.message : 'No se pudo reversar el movimiento.'); }
  }
  return <section className="movement-history panel"><div className="movement-history-heading"><div><span className="section-kicker">TRAZABILIDAD</span><h2>Movimientos recientes</h2><p>Eventos realizados en esta sesión de trabajo.</p></div><span className="immutable-badge">Inmutables</span></div>
    {!movements.length ? <div className="movement-empty">Los movimientos registrados durante esta sesión aparecerán aquí.</div> : <div className="movement-history-list">{movements.map((movement) => <article className="movement-history-row" key={movement.id}><div className={`movement-icon ${movement.tipo}`}>
      {movement.tipo === 'reversa' ? <RotateCcw size={16} /> : movement.tipo === 'pago' ? <ArrowUpRight size={16} /> : <ArrowDownLeft size={16} />}</div><div className="movement-info"><strong>{movement.tipo === 'pago' ? 'Pago' : movement.tipo === 'cobro' ? 'Cobro' : 'Reversa'} · {movement.entidad}</strong><span>Cuenta #{movement.cuenta_id} · {formatDate(movement.fecha, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })} · {movement.metodo}</span>{movement.motivo && <small>Motivo: {movement.motivo}</small>}</div><strong className="movement-amount tabular-nums">{movement.tipo === 'reversa' ? '+' : '−'}{formatCurrency(movement.monto)}</strong>
      {movement.tipo !== 'reversa' && movement.movimiento_origen_id === null && !reversedIds.has(movement.id) && <button className="text-action reverse-action" onClick={() => setSelected(selected === movement.id ? null : movement.id)}>Reversar</button>}
      {selected === movement.id && <form className="reverse-form" onSubmit={(event) => void submit(event, movement)}>{error && <span className="form-alert" role="alert">{error}</span>}<label>Motivo obligatorio<input minLength={3} maxLength={255} value={reason} onChange={(e) => setReason(e.target.value)} placeholder="Describe por qué se revierte" required /></label><button className="cancel-order-button">Confirmar reversa</button></form>}
    </article>)}</div>}
  </section>;
}
