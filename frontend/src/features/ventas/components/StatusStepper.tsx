import { Check, X } from 'lucide-react';
import type { EstadoPedido } from '../types/ventas.types';

import styles from '../pages/PedidosPage.module.css';
import { cx } from '../../../shared/utils/cx';

const STEPS: EstadoPedido[] = ['Pendiente', 'Pagado', 'Procesando', 'Enviado'];

export function StatusStepper({ status }: { status: EstadoPedido }) {
  const activeIndex = STEPS.indexOf(status);
  return (
    <div
      className={cx(
        styles,
        `order-stepper ${status === 'Cancelado' ? 'stepper-cancelled' : ''}`,
      )}
      aria-label={`Estado del pedido: ${status}`}
    >
      {STEPS.map((step, index) => (
        <div
          className={cx(
            styles,
            `stepper-step ${index < activeIndex ? 'complete' : ''} ${step === status ? 'current' : ''}`,
          )}
          key={step}
        >
          <span className={styles['stepper-node']}>
            {index < activeIndex ? (
              <Check size={13} />
            ) : (
              String(index + 1).padStart(2, '0')
            )}
          </span>
          <span>{step}</span>
          {index < STEPS.length - 1 && (
            <span className={styles['stepper-connector']} />
          )}
        </div>
      ))}
      {status === 'Cancelado' && (
        <div className={styles['cancelled-status']}>
          <X size={14} /> Cancelado
        </div>
      )}
    </div>
  );
}
