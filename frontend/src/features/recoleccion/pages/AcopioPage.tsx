import { useCallback, useEffect, useState } from 'react';
import { ClipboardCheck, Plus, Wheat } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { OrderCreateForm } from '../components/OrderCreateForm';
import { PriceApprovalCard } from '../components/PriceApprovalCard';
import { ReceptionCaptureForm } from '../components/ReceptionCaptureForm';
import {
  confirmReceptionPrice,
  createOrder,
  listFarms,
  listOrders,
  registerReception,
} from '../services/recoleccionApi';
import type {
  FincaOption,
  OrdenRecoleccion,
  ReceptionPayload,
} from '../types/recoleccion.types';

import styles from './AcopioPage.module.css';
import { cx } from '../../../shared/utils/cx';

export function AcopioPage({ user }: { user: User }) {
  const isJefe = user.rol === 'Jefe';
  const [orders, setOrders] = useState<OrdenRecoleccion[]>([]);
  const [farms, setFarms] = useState<FincaOption[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [view, setView] = useState(isJefe ? 'ordenes' : 'captura');
  const [showOrderForm, setShowOrderForm] = useState(false);

  const reload = useCallback(async () => {
    setError('');
    try {
      const [orderList, farmList] = await Promise.all([
        listOrders(),
        isJefe ? listFarms() : Promise.resolve([]),
      ]);
      setOrders(orderList);
      setFarms(farmList);
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo cargar el módulo de acopio.',
      );
    } finally {
      setLoading(false);
    }
  }, [isJefe]);

  useEffect(() => {
    reload();
  }, [reload]);

  async function submitReception(payload: ReceptionPayload) {
    await registerReception(payload);
    await reload();
  }

  async function submitOrder(payload: Record<string, unknown>) {
    await createOrder(payload);
    setShowOrderForm(false);
    await reload();
  }

  async function confirmPrice(
    receptionId: number,
    price: string,
    confirmarFueraBanda: boolean,
  ) {
    return confirmReceptionPrice(receptionId, price, confirmarFueraBanda);
  }

  const receptionOrders = orders.filter(
    (order) => order.estado === 'pendiente' && !order.recepcion,
  );
  const pendingPrices = orders.filter(
    (order) => order.recepcion && !order.recepcion.precio_final,
  );

  return (
    <div
      className={[styles['acopio-page'], styles['page-content']]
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
            RECOLECCIÓN Y LIQUIDACIÓN
          </div>
          <h1>Acopio en finca</h1>
          <p>
            Registra la recepción física y coordina la aprobación del precio.
          </p>
        </div>
        {isJefe && (
          <button
            className={[styles['primary-button'], styles['add-record-button']]
              .filter(Boolean)
              .join(' ')}
            onClick={() => setShowOrderForm(true)}
          >
            <Plus size={17} />
            Nueva orden
          </button>
        )}
      </div>

      {isJefe && (
        <div
          className={styles['acopio-tabs']}
          role="tablist"
          aria-label="Vistas de acopio"
        >
          <button
            role="tab"
            aria-selected={view === 'ordenes'}
            className={cx(styles, view === 'ordenes' ? 'active' : '')}
            onClick={() => setView('ordenes')}
          >
            <ClipboardCheck size={16} />
            Órdenes y captura
          </button>
          <button
            role="tab"
            aria-selected={view === 'precios'}
            className={cx(styles, view === 'precios' ? 'active' : '')}
            onClick={() => setView('precios')}
          >
            <Wheat size={16} />
            Precios por confirmar<span>{pendingPrices.length}</span>
          </button>
        </div>
      )}
      {error && (
        <div
          className={styles['dashboard-alert']}
          role="alert"
        >
          <span>{error}</span>
          <button
            className={styles['text-button']}
            onClick={reload}
          >
            Reintentar
          </button>
        </div>
      )}

      {view === 'captura' && (
        <section className={styles['reception-workspace']}>
          <div className={styles['capture-intro']}>
            <div className={styles['capture-icon']}>
              <Wheat size={20} />
            </div>
            <div>
              <span className={styles['section-kicker']}>CAPTURA EN CAMPO</span>
              <h2>Registrar recepción</h2>
              <p>Completa los datos físicos del grano recibido.</p>
            </div>
          </div>
          {loading ? (
            <div className={styles['catalog-loading']}>
              <span className={styles['loader']} />
              Cargando órdenes…
            </div>
          ) : receptionOrders.length ? (
            <ReceptionCaptureForm
              orders={receptionOrders}
              onSubmit={submitReception}
            />
          ) : (
            <div
              className={[styles['empty-state'], styles['compact']]
                .filter(Boolean)
                .join(' ')}
            >
              <strong>No tienes órdenes pendientes</strong>
              <p>
                Cuando el Jefe programe una recolección, aparecerá aquí para
                registrar su recepción.
              </p>
            </div>
          )}
        </section>
      )}

      {view === 'ordenes' && isJefe && (
        <div className={styles['acopio-manager-grid']}>
          <section
            className={[styles['panel'], styles['order-planning-panel']]
              .filter(Boolean)
              .join(' ')}
          >
            <div className={styles['panel-heading']}>
              <div>
                <span className={styles['section-kicker']}>PLANIFICACIÓN</span>
                <h2>Órdenes abiertas</h2>
              </div>
              <span className={styles['count-chip']}>
                {orders.filter((order) => order.estado === 'pendiente').length}
              </span>
            </div>
            {loading ? (
              <div className={styles['catalog-loading']}>
                <span className={styles['loader']} />
                Cargando órdenes…
              </div>
            ) : (
              <div className={styles['order-list']}>
                {orders
                  .filter((order) => order.estado === 'pendiente')
                  .map((order) => (
                    <div
                      className={styles['order-list-card']}
                      key={order.id}
                    >
                      <span className={styles['order-index']}>
                        #{String(order.id).padStart(3, '0')}
                      </span>
                      <div>
                        <strong>{order.nodo?.nombre || 'Finca'}</strong>
                        <span>
                          {order.nodo?.territorio?.canton || 'Territorio'} ·{' '}
                          {order.nodo?.finquero?.nombre || 'Finquero'}
                        </span>
                      </div>
                      <div className={styles['order-quantity']}>
                        <strong className={'tabular-nums'}>
                          {order.qq_estimados}
                        </strong>
                        <span>qq estimados</span>
                      </div>
                    </div>
                  ))}
                {!orders.some((order) => order.estado === 'pendiente') && (
                  <div
                    className={[styles['empty-state'], styles['compact']]
                      .filter(Boolean)
                      .join(' ')}
                  >
                    <strong>No hay órdenes abiertas</strong>
                    <p>
                      Programa una recolección para iniciar el flujo de acopio.
                    </p>
                  </div>
                )}
              </div>
            )}
          </section>
          <section
            className={[
              styles['reception-workspace'],
              styles['manager-capture'],
            ]
              .filter(Boolean)
              .join(' ')}
          >
            <div className={styles['capture-intro']}>
              <div className={styles['capture-icon']}>
                <Wheat size={20} />
              </div>
              <div>
                <span className={styles['section-kicker']}>
                  CAPTURA EN CAMPO
                </span>
                <h2>Registrar recepción</h2>
                <p>El precio se confirma por separado.</p>
              </div>
            </div>
            {loading ? (
              <div className={styles['catalog-loading']}>
                <span className={styles['loader']} />
                Cargando…
              </div>
            ) : (
              <ReceptionCaptureForm
                orders={receptionOrders}
                onSubmit={submitReception}
              />
            )}
          </section>
        </div>
      )}

      {view === 'precios' && isJefe && (
        <section className={styles['price-queue']}>
          <div className={styles['price-queue-heading']}>
            <div>
              <span className={styles['section-kicker']}>
                APROBACIÓN FINANCIERA
              </span>
              <h2>Recepciones pendientes de precio</h2>
              <p>
                Revisa los datos físicos antes de generar la cuenta por pagar.
              </p>
            </div>
            <span className={styles['queue-count']}>
              {pendingPrices.length} pendientes
            </span>
          </div>
          {loading ? (
            <div className={styles['catalog-loading']}>
              <span className={styles['loader']} />
              Cargando recepciones…
            </div>
          ) : pendingPrices.length ? (
            <div className={styles['price-card-grid']}>
              {pendingPrices.map((order) => (
                <PriceApprovalCard
                  key={order.recepcion!.id}
                  order={order}
                  floor={user.tenant?.precio_piso}
                  ceiling={user.tenant?.precio_techo}
                  onConfirm={confirmPrice}
                  onConfirmed={reload}
                />
              ))}
            </div>
          ) : (
            <div className={styles['empty-state']}>
              <div className={styles['empty-symbol']}>
                <ClipboardCheck size={22} />
              </div>
              <strong>Todo al día</strong>
              <p>No hay recepciones esperando confirmación de precio.</p>
            </div>
          )}
        </section>
      )}

      {showOrderForm && (
        <div
          className={styles['modal-scrim']}
          onMouseDown={(event) =>
            event.target === event.currentTarget && setShowOrderForm(false)
          }
        >
          <div className={styles['catalog-modal']}>
            <div className={styles['catalog-form-heading']}>
              <div>
                <span className={styles['section-kicker']}>
                  PLANIFICAR ACOPIO
                </span>
                <h3>Nueva orden de recolección</h3>
              </div>
              <button
                className={styles['form-close']}
                onClick={() => setShowOrderForm(false)}
                aria-label="Cerrar"
              >
                ×
              </button>
            </div>
            <OrderCreateForm
              farms={farms}
              onCreate={submitOrder}
            />
          </div>
        </div>
      )}
    </div>
  );
}
