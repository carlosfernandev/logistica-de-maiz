import { useState, type FormEvent } from 'react';
import { localDateInput } from '../../../shared/utils/formatters';
import type { FincaOption } from '../types/recoleccion.types';

import styles from '../pages/AcopioPage.module.css';

export function OrderCreateForm({
  farms,
  onCreate,
}: {
  farms: FincaOption[];
  onCreate: (payload: Record<string, unknown>) => Promise<void>;
}) {
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    setSaving(true);
    setError('');
    try {
      await onCreate({
        nodo_id: Number(form.get('nodo_id')),
        qq_estimados: form.get('qq_estimados'),
        fecha_prevista: form.get('fecha_prevista'),
        precio_pactado: form.get('precio_pactado') || null,
      });
      formElement.reset();
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo crear la orden.',
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <form
      className={styles['compact-order-form']}
      onSubmit={submit}
    >
      {error && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          {error}
        </div>
      )}
      <label>
        Finca
        <select
          name="nodo_id"
          required
          defaultValue=""
        >
          <option
            value=""
            disabled
          >
            Selecciona finca
          </option>
          {farms.map((farm) => (
            <option
              key={farm.id}
              value={farm.id}
            >
              {farm.nombre} · {farm.territorio?.canton}
            </option>
          ))}
        </select>
      </label>
      <div className={styles['form-grid-two']}>
        <label>
          Cantidad estimada <span className={styles['field-unit']}>qq</span>
          <input
            name="qq_estimados"
            type="number"
            inputMode="decimal"
            min="0.01"
            max="99999999.99"
            step="0.01"
            placeholder="60.00"
            required
          />
        </label>
        <label>
          Fecha prevista
          <input
            name="fecha_prevista"
            type="date"
            min={localDateInput()}
            required
          />
        </label>
      </div>
      <label>
        Precio pactado <span className={styles['field-unit']}>$/qq</span>
        <span className={styles['field-optional']}>Opcional</span>
        <input
          name="precio_pactado"
          type="number"
          inputMode="decimal"
          min="0"
          max="9999999999.99"
          step="0.01"
          placeholder="Se acuerda luego"
        />
      </label>
      <button
        className={styles['primary-button']}
        disabled={saving || !farms.length}
      >
        {saving ? 'Creando…' : 'Crear orden'}
      </button>
    </form>
  );
}
