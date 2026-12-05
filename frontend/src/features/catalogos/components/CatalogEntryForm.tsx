import { useState, type FormEvent } from 'react';
import type {
  Camion,
  CatalogKey,
  CatalogRecord,
  Comprador,
  Finquero,
  Nodo,
  Territorio,
} from '../types/catalogos.types';

import styles from '../pages/CatalogosPage.module.css';

interface CatalogEntryFormProps {
  kind: CatalogKey;
  entry: CatalogRecord | null;
  territories: Territorio[];
  finqueros: Finquero[];
  nodos: Nodo[];
  onSave: (payload: Record<string, unknown>) => Promise<void>;
  onCancel: () => void;
}

export function CatalogEntryForm({
  kind,
  entry,
  territories,
  finqueros,
  nodos,
  onSave,
  onCancel,
}: CatalogEntryFormProps) {
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [nodeType, setNodeType] = useState(
    (entry as Nodo | null)?.tipo || 'finca',
  );
  const [selectedFincas, setSelectedFincas] = useState<number[]>(
    (entry as Finquero | null)?.nodos?.map((node) => node.id) || [],
  );

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    setSaving(true);
    const data = new FormData(event.currentTarget);
    const value = (name: string) => String(data.get(name) || '').trim();
    let payload: Record<string, unknown>;

    if (kind === 'nodos') {
      payload = {
        nombre: value('nombre'),
        tipo: value('tipo'),
        territorio_id: Number(value('territorio_id')),
        finquero_id: value('finquero_id') ? Number(value('finquero_id')) : null,
        coordenadas: value('coordenadas') || null,
      };
    } else if (kind === 'finqueros') {
      payload = {
        nombre: value('nombre'),
        telefono: value('telefono') || null,
        fincas: selectedFincas,
      };
    } else if (kind === 'compradores') {
      payload = {
        nombre: value('nombre'),
        telefono: value('telefono') || null,
        punto_entrega: value('punto_entrega') || null,
      };
    } else {
      payload = {
        placa: value('placa').toUpperCase(),
        capacidad_qq: value('capacidad_qq'),
      };
    }

    try {
      await onSave(payload);
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo guardar el registro.',
      );
    } finally {
      setSaving(false);
    }
  }

  const title = entry ? 'Editar registro' : 'Nuevo registro';
  return (
    <form
      className={styles['catalog-form']}
      onSubmit={handleSubmit}
    >
      <div className={styles['catalog-form-heading']}>
        <div>
          <span className={styles['section-kicker']}>
            {entry ? 'ACTUALIZAR' : 'AÑADIR A TU CATÁLOGO'}
          </span>
          <h3>{title}</h3>
        </div>
        <button
          type="button"
          className={styles['form-close']}
          onClick={onCancel}
          aria-label="Cerrar formulario"
        >
          ×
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
      {kind === 'nodos' && (
        <>
          <label>
            Nombre
            <input
              name="nombre"
              defaultValue={(entry as Nodo | null)?.nombre || ''}
              placeholder="Ej. Finca El Mirador"
              required
              minLength={2}
              maxLength={255}
              pattern="[\\p{L}0-9\\s.,\\-#()]+"
              title="Usa letras, números, espacios y los signos . , - # ( )"
            />
          </label>
          <div className={styles['form-grid-two']}>
            <label>
              Tipo de nodo
              <select
                name="tipo"
                value={nodeType}
                onChange={(event) =>
                  setNodeType(event.target.value as Nodo['tipo'])
                }
              >
                <option value="finca">Finca</option>
                <option value="acopio">Centro de acopio</option>
                <option value="bodega">Bodega</option>
                <option value="punto_venta">Punto de venta</option>
              </select>
            </label>
            <label>
              Territorio
              <select
                name="territorio_id"
                defaultValue={(entry as Nodo | null)?.territorio_id || ''}
                required
              >
                <option
                  value=""
                  disabled
                >
                  Selecciona parroquia
                </option>
                {territories.map((item) => (
                  <option
                    value={item.id}
                    key={item.id}
                  >
                    {item.parroquia} · {item.canton}
                  </option>
                ))}
              </select>
            </label>
          </div>
          {nodeType === 'finca' && (
            <label>
              Finquero asociado
              <select
                name="finquero_id"
                defaultValue={(entry as Nodo | null)?.finquero_id || ''}
              >
                <option value="">Sin asignar</option>
                {finqueros.map((item) => (
                  <option
                    key={item.id}
                    value={item.id}
                  >
                    {item.nombre}
                  </option>
                ))}
              </select>
            </label>
          )}
          <label>
            Coordenadas{' '}
            <span className={styles['field-optional']}>Opcional</span>
            <input
              name="coordenadas"
              inputMode="decimal"
              pattern="[+-]?(90(\\.0+)?|([1-8]?[0-9])(\\.[0-9]+)?),\\s*[+-]?(180(\\.0+)?|(1[0-7][0-9]|[1-9]?[0-9])(\\.[0-9]+)?)"
              title="Ingresa latitud entre -90 y 90 y longitud entre -180 y 180, separadas por coma"
              defaultValue={(entry as Nodo | null)?.coordenadas || ''}
              placeholder="-0.2500,-79.1700"
            />
          </label>
        </>
      )}
      {kind === 'finqueros' && (
        <>
          <label>
            Nombre completo
            <input
              name="nombre"
              defaultValue={(entry as Finquero | null)?.nombre || ''}
              placeholder="Nombre del finquero"
              required
              minLength={2}
              maxLength={255}
              pattern="\\p{L}+(?:[ '-]\\p{L}+)*"
              title="Usa solo letras, espacios, apóstrofes o guiones; sin espacios al inicio o final"
            />
          </label>
          <label>
            Teléfono <span className={styles['field-optional']}>Opcional</span>
            <input
              name="telefono"
              type="tel"
              inputMode="tel"
              pattern="\\+?[0-9][0-9\\s-]{5,18}[0-9]"
              title="Ingresa de 7 a 20 caracteres numéricos, con + inicial y separadores opcionales"
              defaultValue={(entry as Finquero | null)?.telefono || ''}
              placeholder="09 9999 9999"
            />
          </label>
          <label>
            Fincas asociadas{' '}
            <span className={styles['field-optional']}>
              Puedes elegir varias
            </span>
            <select
              className={styles['multi-select']}
              multiple
              value={selectedFincas.map(String)}
              onChange={(event) =>
                setSelectedFincas(
                  Array.from(event.target.selectedOptions, (option) =>
                    Number(option.value),
                  ),
                )
              }
            >
              {nodos
                .filter((node) => node.tipo === 'finca')
                .map((node) => (
                  <option
                    key={node.id}
                    value={node.id}
                  >
                    {node.nombre}
                  </option>
                ))}
            </select>
          </label>
        </>
      )}
      {kind === 'compradores' && (
        <>
          <label>
            Nombre o razón social
            <input
              name="nombre"
              defaultValue={(entry as Comprador | null)?.nombre || ''}
              placeholder="Ej. Avícola El Oro"
              required
              minLength={1}
              maxLength={255}
              pattern="[\\p{L}0-9\\s.,\\-#()]+"
              title="Usa letras, números, espacios y los signos . , - # ( )"
            />
          </label>
          <label>
            Teléfono <span className={styles['field-optional']}>Opcional</span>
            <input
              name="telefono"
              type="tel"
              inputMode="tel"
              pattern="\\+?[0-9][0-9\\s-]{5,18}[0-9]"
              title="Ingresa de 7 a 20 caracteres numéricos, con + inicial y separadores opcionales"
              defaultValue={(entry as Comprador | null)?.telefono || ''}
              placeholder="09 8888 8888"
            />
          </label>
          <label>
            Punto de entrega{' '}
            <span className={styles['field-optional']}>Opcional</span>
            <input
              name="punto_entrega"
              pattern="[\\p{L}0-9\\s.,\\-#()]+"
              title="Usa letras, números, espacios y los signos . , - # ( )"
              maxLength={255}
              defaultValue={(entry as Comprador | null)?.punto_entrega || ''}
              placeholder="Ciudad, dirección o referencia"
            />
          </label>
        </>
      )}
      {kind === 'camiones' && (
        <>
          <label>
            Placa
            <input
              name="placa"
              defaultValue={(entry as Camion | null)?.placa || ''}
              placeholder="PBA-4521"
              required
              maxLength={20}
            />
          </label>
          <label>
            Capacidad máxima <span className={styles['field-unit']}>qq</span>
            <input
              name="capacidad_qq"
              type="number"
              inputMode="decimal"
              min="0.01"
              max="99999999.99"
              step="0.01"
              defaultValue={(entry as Camion | null)?.capacidad_qq || ''}
              placeholder="150.00"
              required
            />
          </label>
        </>
      )}
      <div className={styles['form-actions']}>
        <button
          type="button"
          className={styles['secondary-button']}
          onClick={onCancel}
        >
          Cancelar
        </button>
        <button
          className={styles['primary-button']}
          disabled={saving}
        >
          {saving ? 'Guardando…' : entry ? 'Guardar cambios' : 'Crear registro'}
        </button>
      </div>
    </form>
  );
}
