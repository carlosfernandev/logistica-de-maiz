import { useState, type FormEvent } from 'react';
import { ArrowDownLeft, ArrowUpRight, X } from 'lucide-react';
import { formatCurrency } from '../../../shared/utils/formatters';
import type { FinancialAccount } from '../types/finanzas.types';

import styles from '../pages/FinanzasPage.module.css';

export function AccountMovementForm({
  account,
  entity,
  kind,
  onCancel,
  onSave,
}: {
  account: FinancialAccount;
  entity: string;
  kind: 'pago' | 'cobro';
  onCancel: () => void;
  onSave: (
    amount: string,
    method: 'efectivo' | 'transferencia',
  ) => Promise<void>;
}) {
  const [amount, setAmount] = useState(account.saldo_pendiente);
  const [method, setMethod] = useState<'efectivo' | 'transferencia'>(
    'efectivo',
  );
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError('');
    try {
      await onSave(amount, method);
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudo registrar el movimiento.',
      );
    } finally {
      setSaving(false);
    }
  }
  return (
    <form
      className={styles['movement-entry-form']}
      onSubmit={submit}
    >
      <div className={styles['movement-entry-title']}>
        {kind === 'pago' ? (
          <ArrowUpRight size={17} />
        ) : (
          <ArrowDownLeft size={17} />
        )}
        <div>
          <strong>
            {kind === 'pago' ? 'Registrar pago' : 'Registrar cobro'}
          </strong>
          <span>
            {entity} · cuenta #{account.id} · saldo{' '}
            {formatCurrency(account.saldo_pendiente)}
          </span>
        </div>
        <button
          type="button"
          className={styles['icon-button']}
          onClick={onCancel}
          aria-label="Cerrar formulario"
        >
          <X size={17} />
        </button>
      </div>
      {error && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          {error}
        </div>
      )}
      <div className={styles['movement-entry-fields']}>
        <label>
          Monto
          <input
            type="number"
            inputMode="decimal"
            min="0.01"
            max={account.saldo_pendiente}
            step="0.01"
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
            required
          />
        </label>
        <label>
          Método
          <select
            value={method}
            onChange={(e) => setMethod(e.target.value as typeof method)}
          >
            <option value="efectivo">Efectivo</option>
            <option value="transferencia">Transferencia</option>
          </select>
        </label>
        <button
          className={styles['primary-button']}
          disabled={saving}
        >
          {saving ? 'Registrando…' : 'Registrar movimiento'}
        </button>
      </div>
    </form>
  );
}
