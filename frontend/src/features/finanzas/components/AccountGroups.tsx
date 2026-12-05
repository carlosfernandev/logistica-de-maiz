import { useState } from 'react';
import { ArrowDownLeft, ArrowUpRight, CircleDollarSign } from 'lucide-react';
import { formatCurrency } from '../../../shared/utils/formatters';
import { AccountMovementForm } from './AccountMovementForm';
import type { BalanceGroup, FinancialAccount } from '../types/finanzas.types';

import styles from '../pages/FinanzasPage.module.css';

interface Props {
  groups: BalanceGroup[];
  kind: 'pago' | 'cobro';
  onSave: (
    account: FinancialAccount,
    entity: string,
    amount: string,
    method: 'efectivo' | 'transferencia',
  ) => Promise<void>;
}
export function AccountGroups({ groups, kind, onSave }: Props) {
  const [selected, setSelected] = useState<{
    account: FinancialAccount;
    entity: string;
  } | null>(null);
  return (
    <div className={styles['finance-groups']}>
      {groups.map((group) => (
        <article
          className={styles['finance-entity-card']}
          key={group.entidad_id}
        >
          <header>
            <div className={styles['finance-entity-icon']}>
              <CircleDollarSign size={19} />
            </div>
            <div>
              <strong>{group.nombre}</strong>
              <span>
                {group.cuentas.length}{' '}
                {group.cuentas.length === 1
                  ? 'cuenta pendiente'
                  : 'cuentas pendientes'}
              </span>
            </div>
            <strong
              className={[styles['entity-total'], 'tabular-nums']
                .filter(Boolean)
                .join(' ')}
            >
              {formatCurrency(group.saldo_pendiente)}
            </strong>
          </header>
          <div className={styles['finance-account-list']}>
            {group.cuentas.map((account) => (
              <div
                className={styles['finance-account-row']}
                key={account.id}
              >
                <div>
                  <strong>
                    #{kind === 'pago' ? 'CXP' : 'CXC'}-{account.id}
                  </strong>
                  <span>
                    {account.origen_type === 'PedidoVenta'
                      ? 'Pedido'
                      : 'Recepción'}{' '}
                    #{account.origen_id}
                  </span>
                </div>
                <div>
                  <span>Total {formatCurrency(account.monto_total)}</span>
                  <strong className={'tabular-nums'}>
                    Saldo {formatCurrency(account.saldo_pendiente)}
                  </strong>
                </div>
                <button
                  className={styles['finance-action']}
                  onClick={() => setSelected({ account, entity: group.nombre })}
                >
                  {kind === 'pago' ? (
                    <ArrowUpRight size={15} />
                  ) : (
                    <ArrowDownLeft size={15} />
                  )}
                  {kind === 'pago' ? 'Pagar' : 'Cobrar'}
                </button>
              </div>
            ))}
          </div>
          {selected &&
            group.cuentas.some(
              (account) => account.id === selected.account.id,
            ) && (
              <AccountMovementForm
                key={selected.account.id}
                account={selected.account}
                entity={selected.entity}
                kind={kind}
                onCancel={() => setSelected(null)}
                onSave={async (amount, method) => {
                  await onSave(
                    selected.account,
                    selected.entity,
                    amount,
                    method,
                  );
                  setSelected(null);
                }}
              />
            )}
        </article>
      ))}
      {groups.length === 0 && (
        <div className={styles['empty-state']}>
          <div className={styles['empty-symbol']}>
            <CircleDollarSign size={22} />
          </div>
          <strong>Sin saldos pendientes</strong>
          <p>Las cuentas aparecerán aquí al confirmar precios o entregas.</p>
        </div>
      )}
    </div>
  );
}
