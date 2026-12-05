import { useState, type FormEvent } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import {
  formatCurrency,
  formatQuantity,
  localDateInput,
} from '../../../shared/utils/formatters';
import type {
  BuyerOption,
  ItemPedido,
  NodeOption,
  OrderCreated,
  StockOption,
} from '../types/ventas.types';

import styles from '../pages/PedidosPage.module.css';
import { cx } from '../../../shared/utils/cx';

const blankItem = (): ItemPedido => ({
  descripcion: '',
  qq_solicitados: '',
  precio_qq: '',
});

export function OrderCreateForm({
  buyers,
  nodes,
  stock,
  onCreate,
}: {
  buyers: BuyerOption[];
  nodes: NodeOption[];
  stock: StockOption[];
  onCreate: (payload: Record<string, unknown>) => Promise<OrderCreated>;
}) {
  const [buyerId, setBuyerId] = useState('');
  const [nodeId, setNodeId] = useState('');
  const [date, setDate] = useState(localDateInput());
  const [items, setItems] = useState<ItemPedido[]>([blankItem()]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const available = Number(
    stock.find((row) => row.nodo_id === Number(nodeId))?.stock_qq || 0,
  );
  const requested = items.reduce(
    (sum, item) => sum + Number(item.qq_solicitados || 0),
    0,
  );
  const exceedsStock = Boolean(nodeId) && requested > available;

  function update(index: number, field: keyof ItemPedido, value: string) {
    setItems((rows) =>
      rows.map((row, rowIndex) =>
        rowIndex === index ? { ...row, [field]: value } : row,
      ),
    );
  }
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError('');
    try {
      const result = await onCreate({
        comprador_id: Number(buyerId),
        nodo_origen_id: Number(nodeId),
        fecha_entrega: date,
        items,
      });
      if (result.advertencia_stock)
        setError(
          `Pedido creado con advertencia: solicita ${formatQuantity(requested)} qq y hay ${formatQuantity(result.stock_disponible)} qq disponibles.`,
        );
      else {
        setItems([blankItem()]);
        setDate(localDateInput());
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : 'No se pudo crear el pedido.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <form
      className={styles['order-create-form']}
      onSubmit={submit}
    >
      {error && (
        <p
          className={cx(styles, `form-alert ${exceedsStock ? 'warning' : ''}`)}
          role="alert"
        >
          {error}
        </p>
      )}
      <div className={styles['order-form-heading']}>
        <div>
          <span className={styles['section-kicker']}>NUEVA VENTA</span>
          <h2>Crear pedido</h2>
        </div>
        <span>Cabecera + detalle</span>
      </div>
      <div className={styles['order-header-fields']}>
        <label>
          Comprador
          <select
            value={buyerId}
            onChange={(e) => setBuyerId(e.target.value)}
            required
          >
            <option value="">Selecciona comprador</option>
            {buyers.map((buyer) => (
              <option
                value={buyer.id}
                key={buyer.id}
              >
                {buyer.nombre}
              </option>
            ))}
          </select>
        </label>
        <label>
          Nodo de origen
          <select
            value={nodeId}
            onChange={(e) => setNodeId(e.target.value)}
            required
          >
            <option value="">Selecciona bodega/nodo</option>
            {nodes.map((node) => (
              <option
                value={node.id}
                key={node.id}
              >
                {node.nombre} · {node.tipo}
              </option>
            ))}
          </select>
        </label>
        <label>
          Fecha de entrega
          <input
            type="date"
            value={date}
            onChange={(e) => setDate(e.target.value)}
            required
          />
        </label>
      </div>
      {nodeId && (
        <div
          className={cx(
            styles,
            `stock-inline ${exceedsStock ? 'exceeded' : ''}`,
          )}
        >
          Stock disponible{' '}
          <strong className={'tabular-nums'}>
            {formatQuantity(available)} qq
          </strong>
          <span>·</span> Pedido{' '}
          <strong className={'tabular-nums'}>
            {formatQuantity(requested)} qq
          </strong>
          {exceedsStock && <b>Supera el stock</b>}
        </div>
      )}
      <div className={styles['order-items-heading']}>
        <strong>Detalle de ítems</strong>
        <button
          type="button"
          className={styles['secondary-button']}
          onClick={() => setItems((rows) => [...rows, blankItem()])}
        >
          <Plus size={15} />
          Añadir ítem
        </button>
      </div>
      {items.map((item, index) => (
        <div
          className={styles['order-item-editor']}
          key={index}
        >
          <label>
            Descripción
            <input
              value={item.descripcion}
              onChange={(e) => update(index, 'descripcion', e.target.value)}
              maxLength={255}
              pattern="[\\p{L}0-9\\s.,\\-#()]+"
              title="Usa letras, números, espacios y los signos . , - # ( )"
              placeholder="Maíz amarillo seco grado 1"
              required
            />
          </label>
          <label>
            Cantidad (qq)
            <input
              type="number"
              inputMode="decimal"
              min="0.01"
              max="99999999.99"
              step="0.01"
              value={item.qq_solicitados}
              onChange={(e) => update(index, 'qq_solicitados', e.target.value)}
              required
            />
          </label>
          <label>
            Precio / qq
            <input
              type="number"
              inputMode="decimal"
              min="0"
              max="9999999999.99"
              step="0.01"
              value={item.precio_qq}
              onChange={(e) => update(index, 'precio_qq', e.target.value)}
              required
            />
          </label>
          <strong className={'tabular-nums'}>
            {formatCurrency(
              Number(item.qq_solicitados || 0) * Number(item.precio_qq || 0),
            )}
          </strong>
          <button
            type="button"
            className={[styles['icon-button'], styles['remove-item']]
              .filter(Boolean)
              .join(' ')}
            aria-label="Quitar ítem"
            disabled={items.length === 1}
            onClick={() =>
              setItems((rows) => rows.filter((_, i) => i !== index))
            }
          >
            <Trash2 size={16} />
          </button>
        </div>
      ))}
      <div className={styles['order-form-total']}>
        <span>Total estimado</span>
        <strong className={'tabular-nums'}>
          {formatCurrency(
            items.reduce(
              (sum, item) =>
                sum +
                Number(item.qq_solicitados || 0) * Number(item.precio_qq || 0),
              0,
            ),
          )}
        </strong>
      </div>
      <button
        className={styles['primary-button']}
        disabled={saving || !buyers.length || !nodes.length}
      >
        {saving ? 'Creando…' : 'Crear pedido'}
      </button>
    </form>
  );
}
