import { useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowDownLeft, ArrowUpRight, RefreshCw, Wallet } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { formatCurrency } from '../../../shared/utils/formatters';
import { AccountGroups } from '../components/AccountGroups';
import { MovementHistory } from '../components/MovementHistory';
import {
  getBalances,
  registerMovement,
  reverseMovement,
} from '../services/finanzasApi';
import type {
  BalanceGroup,
  FinanceSummary,
  FinancialAccount,
  FinancialMovement,
} from '../types/finanzas.types';

import styles from './FinanzasPage.module.css';
import { cx } from '../../../shared/utils/cx';

type Tab = 'por_pagar' | 'por_cobrar';
function readSessionMovements(tenantId: number): FinancialMovement[] {
  try {
    return JSON.parse(
      sessionStorage.getItem(`maiz.financial.events.${tenantId}`) || '[]',
    ) as FinancialMovement[];
  } catch {
    return [];
  }
}

export function FinanzasPage({ user }: { user: User }) {
  const [tab, setTab] = useState<Tab>('por_pagar');
  const [summary, setSummary] = useState<FinanceSummary | null>(null);
  const [movements, setMovements] = useState<FinancialMovement[]>(() =>
    readSessionMovements(user.tenant_id),
  );
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [updated, setUpdated] = useState('');
  const reload = useCallback(async () => {
    setError('');
    try {
      setSummary(await getBalances());
      setUpdated(
        new Date().toLocaleTimeString('es-EC', {
          hour: '2-digit',
          minute: '2-digit',
        }),
      );
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudieron consultar los saldos.',
      );
    } finally {
      setLoading(false);
    }
  }, []);
  useEffect(() => {
    void reload();
  }, [reload]);
  useEffect(() => {
    sessionStorage.setItem(
      `maiz.financial.events.${user.tenant_id}`,
      JSON.stringify(movements),
    );
  }, [movements, user.tenant_id]);

  const groups: BalanceGroup[] = useMemo(
    () =>
      tab === 'por_pagar'
        ? summary?.por_pagar.finqueros || []
        : summary?.por_cobrar.compradores || [],
    [summary, tab],
  );
  const total =
    tab === 'por_pagar'
      ? summary?.por_pagar.saldo_total
      : summary?.por_cobrar.saldo_total;
  function addMovement(movement: FinancialMovement) {
    setMovements((events) => [movement, ...events].slice(0, 100));
  }
  async function save(
    account: FinancialAccount,
    entity: string,
    amount: string,
    method: 'efectivo' | 'transferencia',
  ) {
    const movement = await registerMovement({
      cuenta_id: account.id,
      monto: amount,
      metodo: method,
    });
    addMovement({
      ...movement,
      cuenta_origen: account.origen_type,
      entidad: entity,
    });
    await reload();
  }
  async function reverse(movement: FinancialMovement, reason: string) {
    const result = await reverseMovement(movement.id, reason);
    addMovement({
      ...result,
      cuenta_origen: movement.cuenta_origen,
      entidad: movement.entidad,
    });
    await reload();
  }

  return (
    <div
      className={[styles['finance-page'], styles['page-content']]
        .filter(Boolean)
        .join(' ')}
    >
      <div className={styles['page-heading-row']}>
        <div>
          <div
            className={[styles['eyebrow'], styles['page-eyebrow']]
              .filter(Boolean)
              .join(' ')}
          >
            CONTROL FINANCIERO · JEFE
          </div>
          <h1>Saldos y movimientos</h1>
          <p>
            Consulta cuentas pendientes y registra pagos, cobros y reversas
            auditadas.
          </p>
        </div>
        <button
          className={[styles['secondary-button'], styles['refresh-button']]
            .filter(Boolean)
            .join(' ')}
          onClick={() => void reload()}
        >
          <RefreshCw size={15} />
          Actualizar
        </button>
      </div>
      {error && (
        <div
          className={styles['dashboard-alert']}
          role="alert"
        >
          {error}
          <button
            className={styles['text-button']}
            onClick={() => void reload()}
          >
            Reintentar
          </button>
        </div>
      )}
      <div className={styles['finance-total-banner']}>
        <div className={styles['finance-total-icon']}>
          <Wallet size={20} />
        </div>
        <div>
          <span>
            {tab === 'por_pagar'
              ? 'Total pendiente a finqueros'
              : 'Total pendiente de compradores'}
          </span>
          <strong className={'tabular-nums'}>
            {loading ? '…' : formatCurrency(total)}
          </strong>
        </div>
        <small>
          {updated ? `Actualizado ${updated}` : 'Saldos del tenant activo'}
        </small>
      </div>
      <div
        className={styles['finance-tabs']}
        role="tablist"
        aria-label="Tipo de cuenta"
      >
        <button
          role="tab"
          aria-selected={tab === 'por_pagar'}
          className={cx(styles, tab === 'por_pagar' ? 'active' : '')}
          onClick={() => setTab('por_pagar')}
        >
          <ArrowUpRight size={17} />
          Cuentas por pagar<span>Finqueros</span>
        </button>
        <button
          role="tab"
          aria-selected={tab === 'por_cobrar'}
          className={cx(styles, tab === 'por_cobrar' ? 'active' : '')}
          onClick={() => setTab('por_cobrar')}
        >
          <ArrowDownLeft size={17} />
          Cuentas por cobrar<span>Compradores</span>
        </button>
      </div>
      <section className={styles['finance-balance-section']}>
        <div className={styles['finance-section-heading']}>
          <div>
            <span className={styles['section-kicker']}>SALDOS AGRUPADOS</span>
            <h2>
              {tab === 'por_pagar'
                ? 'Deuda por finquero'
                : 'Deuda por comprador'}
            </h2>
          </div>
          <span className={styles['count-chip']}>
            {groups.length} {groups.length === 1 ? 'entidad' : 'entidades'}
          </span>
        </div>
        {loading ? (
          <div className={styles['catalog-loading']}>
            <span className={styles['loader']} />
            Consultando cuentas…
          </div>
        ) : (
          <AccountGroups
            groups={groups}
            kind={tab === 'por_pagar' ? 'pago' : 'cobro'}
            onSave={save}
          />
        )}
      </section>
      <MovementHistory
        movements={movements}
        onReverse={reverse}
      />
    </div>
  );
}
