import { Check, X } from 'lucide-react';
import type { EstadoPedido } from '../types/ventas.types';

const STEPS: EstadoPedido[] = ['Pendiente', 'Pagado', 'Procesando', 'Enviado'];

export function StatusStepper({ status }: { status: EstadoPedido }) {
  const activeIndex = STEPS.indexOf(status);
  return <div className={`order-stepper ${status === 'Cancelado' ? 'stepper-cancelled' : ''}`} aria-label={`Estado del pedido: ${status}`}>
    {STEPS.map((step, index) => <div className={`stepper-step ${index < activeIndex ? 'complete' : ''} ${step === status ? 'current' : ''}`} key={step}>
      <span className="stepper-node">{index < activeIndex ? <Check size={13} /> : String(index + 1).padStart(2, '0')}</span><span>{step}</span>{index < STEPS.length - 1 && <span className="stepper-connector" />}
    </div>)}
    {status === 'Cancelado' && <div className="cancelled-status"><X size={14} /> Cancelado</div>}
  </div>;
}
