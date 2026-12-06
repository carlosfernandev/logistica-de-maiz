import { useCallback, useEffect, useState } from 'react';
import { ClipboardList, Plus, RefreshCw } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { formatCurrency } from '../../../shared/utils/formatters';
import { OrderCreateForm } from '../components/OrderCreateForm';
import { OrderCard } from '../components/OrderCard';
import {
  changeOrderStatus,
  createOrder,
  downloadReceipt,
  listBuyers,
  listNodes,
  listOrders,
  listStock,
  saveInvoice,
} from '../services/ventasApi';
import type {
  BuyerOption,
  NodeOption,
  OrderCreated,
  Pedido,
  StockOption,
} from '../types/ventas.types';

import styles from './PedidosPage.module.css';
import { cx } from '../../../shared/utils/cx';

export function PedidosPage({
  user,
  onNavigate,
}: {
  user: User;
  onNavigate: (page: string) => void;
}) {
  const canManage = user.rol === 'Jefe';
  const [orders, setOrders] = useState<Pedido[]>([]);
  const [buyers, setBuyers] = useState<BuyerOption[]>([]);
  const [nodes, setNodes] = useState<NodeOption[]>([]);
  const [stock, setStock] = useState<StockOption[]>([]);
  const [filter, setFilter] = useState('Todos');
  const [loading, setLoading] = useState(true);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const reload = useCallback(async () => {
    setError('');
    try {
      const [orderRows, buyerRows, nodeRows, stockData] = await Promise.all([
        listOrders(),
        canManage ? listBuyers() : Promise.resolve([]),
        canManage ? listNodes() : Promise.resolve([]),
        canManage ? listStock() : Promise.resolve({ nodos: [] }),
      ]);
      setOrders(orderRows);
      setBuyers(buyerRows);
      setNodes(
        nodeRows.filter(
          (node) =>
            ['acopio', 'bodega', 'punto_venta'].includes(node.tipo) ||
            stockData.nodos.some((row) => row.nodo_id === node.id),
        ),
      );
      setStock(stockData.nodos);
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudieron cargar los pedidos.',
      );
    } finally {
      setLoading(false);
    }
  }, [canManage]);
  useEffect(() => {
    void reload();
  }, [reload]);

  async function create(
    payload: Record<string, unknown>,
  ): Promise<OrderCreated> {
    const result = await createOrder(payload);
    setNotice(
      result.advertencia_stock
        ? `Pedido creado con aviso: ${result.stock_disponible} qq disponibles.`
        : 'Pedido creado correctamente.',
    );
    await reload();
    return result;
  }
  async function withBusy(id: number, action: () => Promise<unknown>) {
    setBusyId(id);
    setError('');
    try {
      await action();
      await reload();
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudo completar la acción.',
      );
    } finally {
      setBusyId(null);
    }
  }
  const shown = orders.filter(
    (order) => filter === 'Todos' || order.estado === filter,
  );
  const activeCount = orders.filter(
    (order) => !['Cancelado', 'Enviado'].includes(order.estado),
  ).length;
  return (
    <div
      className={[styles['sales-page'], styles['page-content']]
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
            VENTAS Y DESPACHOS
          </div>
          <h1>Pedidos de venta</h1>
          <p>Administra pedidos, entrega, facturación y comprobantes.</p>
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
      {notice && (
        <div
          className={styles['sales-notice']}
          role="status"
        >
          {notice}
          <button
            aria-label="Cerrar aviso"
            onClick={() => setNotice('')}
          >
            ×
          </button>
        </div>
      )}
      <div className={styles['sales-summary-row']}>
        <div className={styles['sales-summary-card']}>
          <span>Pedidos activos</span>
          <strong className={'tabular-nums'}>{activeCount}</strong>
        </div>
        <div className={styles['sales-summary-card']}>
          <span>Valor total listado</span>
          <strong className={'tabular-nums'}>
            {formatCurrency(
              orders.reduce((sum, order) => sum + Number(order.total), 0),
            )}
          </strong>
        </div>
        <div className={styles['sales-summary-card']}>
          <span>Esperando comprobante</span>
          <strong className={'tabular-nums'}>
            {
              orders.filter(
                (order) =>
                  order.estado === 'Enviado' && !order.comprobante_disponible,
              ).length
            }
          </strong>
        </div>
      </div>
      {canManage && (
        <OrderCreateForm
          buyers={buyers}
          nodes={nodes}
          stock={stock}
          onCreate={create}
        />
      )}
      <section className={styles['sales-list-section']}>
        <div className={styles['sales-list-heading']}>
          <div>
            <span className={styles['section-kicker']}>CABECERA Y DETALLE</span>
            <h2>Pedidos registrados</h2>
          </div>
          <div
            className={styles['sales-filter-tabs']}
            aria-label="Filtrar pedidos"
          >
            {[
              'Todos',
              'Pendiente',
              'Pagado',
              'Procesando',
              'Enviado',
              'Cancelado',
            ].map((status) => (
              <button
                key={status}
                className={cx(styles, filter === status ? 'active' : '')}
                onClick={() => setFilter(status)}
              >
                {status}
              </button>
            ))}
          </div>
        </div>
        {loading ? (
          <div className={styles['catalog-loading']}>
            <span className={styles['loader']} />
            Cargando pedidos…
          </div>
        ) : shown.length ? (
          <div className={styles['sales-order-list']}>
            {shown.map((order) => {
              const availableStock = Number(
                stock.find((row) => row.nodo_id === order.nodo_origen_id)
                  ?.stock_qq ?? 0,
              );
              return (
                <OrderCard
                  key={order.id}
                  order={order}
                  canManage={canManage}
                  availableStock={availableStock}
                  busy={busyId === order.id}
                  onNavigate={onNavigate}
                  onStatus={(id, state, received) =>
                    withBusy(id, () => changeOrderStatus(id, state, received))
                  }
                  onInvoice={(id, number) =>
                    withBusy(id, () => saveInvoice(id, number))
                  }
                  onDownload={(id) => withBusy(id, () => downloadReceipt(id))}
                />
              );
            })}
          </div>
        ) : (
          <div className={styles['empty-state']}>
            <div className={styles['empty-symbol']}>
              <ClipboardList size={22} />
            </div>
            <strong>No hay pedidos en este estado</strong>
            <p>
              {canManage
                ? 'Crea un pedido para iniciar una venta.'
                : 'Todavía no se han registrado pedidos.'}
            </p>
            {canManage && orders.length === 0 && (
              <span>
                <Plus size={14} /> Completa el formulario para comenzar
              </span>
            )}
          </div>
        )}
      </section>
    </div>
  );
}
