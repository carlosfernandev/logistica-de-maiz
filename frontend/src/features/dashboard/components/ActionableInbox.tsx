import {
  ArrowRight,
  Boxes,
  CheckCircle2,
  Coins,
  Scale,
  Truck,
} from 'lucide-react';
import type { UserRole } from '../../../shared/types/api.types';
import {
  formatCurrency,
  formatQuantity,
} from '../../../shared/utils/formatters';
import type { ActionableSummary } from '../types/dashboard.types';

import styles from './ActionableInbox.module.css';

interface ActionableInboxProps {
  role: UserRole;
  actionable: ActionableSummary | null;
  loading: boolean;
  onNavigate: (page: string) => void;
}

export function ActionableInbox({
  role,
  actionable,
  loading,
  onNavigate,
}: ActionableInboxProps) {
  if (role === 'Conductor' || !actionable) {
    return null;
  }

  const canPrice = role === 'Jefe';
  const canDispatch = role === 'Jefe' || role === 'Admin';
  const canCollect = role === 'Jefe';

  return (
    <section
      className={styles.section}
      aria-label="Tareas pendientes hoy"
    >
      <div className={styles.header}>
        <span className={styles.kicker}>CENTRO DE COMANDO</span>
        <h2>Tareas pendientes hoy</h2>
      </div>
      <div className={styles.grid}>
        {(role === 'Jefe' || role === 'Recolector') && (
          <article className={styles.card}>
            <div className={styles.cardTop}>
              <Scale
                size={18}
                strokeWidth={1.75}
                className={styles.iconAmber}
              />
              <strong>Precios por confirmar</strong>
            </div>
            <p className={`${styles.metric} tabular-nums`}>
              {loading ? '—' : actionable.pendingPriceCount}{' '}
              <span>recepciones</span>
            </p>
            <button
              type="button"
              className={styles.action}
              onClick={() => onNavigate('acopio')}
            >
              {canPrice ? 'Aprobar precios' : 'Ver abastecimiento'}
              <ArrowRight
                size={14}
                strokeWidth={1.75}
              />
            </button>
          </article>
        )}

        <article className={styles.card}>
          <div className={styles.cardTop}>
            <Boxes
              size={18}
              strokeWidth={1.75}
              className={styles.iconKraft}
            />
            <strong>Stock disponible vs. comprometido</strong>
          </div>
          <p className={`${styles.metric} tabular-nums`}>
            {loading ? '—' : formatQuantity(actionable.stockAvailableQq)}{' '}
            <span>qq disp.</span>
            {canDispatch && (
              <>
                {' · '}
                {loading
                  ? '—'
                  : formatQuantity(actionable.stockCommittedQq)}{' '}
                <span>qq en pedidos</span>
              </>
            )}
          </p>
          <button
            type="button"
            className={styles.action}
            onClick={() => onNavigate(canDispatch ? 'pedidos' : 'acopio')}
          >
            {canDispatch ? 'Revisar pedidos' : 'Ir a abastecimiento'}
            <ArrowRight
              size={14}
              strokeWidth={1.75}
            />
          </button>
        </article>

        {canDispatch && (
          <article className={styles.card}>
            <div className={styles.cardTop}>
              <Truck
                size={18}
                strokeWidth={1.75}
                className={styles.iconBlue}
              />
              <strong>Pedidos listos para despachar</strong>
            </div>
            <p className={`${styles.metric} tabular-nums`}>
              {loading ? '—' : actionable.dispatchableOrdersCount}{' '}
              <span>con stock suficiente</span>
            </p>
            <button
              type="button"
              className={styles.action}
              onClick={() => onNavigate('pedidos')}
            >
              Despachar pedidos
              <ArrowRight
                size={14}
                strokeWidth={1.75}
              />
            </button>
          </article>
        )}

        {canCollect && (
          <article className={styles.card}>
            <div className={styles.cardTop}>
              {actionable.pendingReceivablesCount > 0 ? (
                <Coins
                  size={18}
                  strokeWidth={1.75}
                  className={styles.iconGreen}
                />
              ) : (
                <CheckCircle2
                  size={18}
                  strokeWidth={1.75}
                  className={styles.iconGreen}
                />
              )}
              <strong>Entregas pendientes de cobro</strong>
            </div>
            <p className={`${styles.metric} tabular-nums`}>
              {loading
                ? '—'
                : `${actionable.pendingReceivablesCount} compradores (${formatCurrency(actionable.pendingReceivablesTotal)})`}
            </p>
            <button
              type="button"
              className={styles.action}
              onClick={() => onNavigate('finanzas')}
            >
              Registrar cobro
              <ArrowRight
                size={14}
                strokeWidth={1.75}
              />
            </button>
          </article>
        )}
      </div>
    </section>
  );
}
