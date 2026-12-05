import { useCallback, useEffect, useState } from 'react';
import { ClipboardCheck, Plus, Wheat } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { OrderCreateForm } from '../components/OrderCreateForm';
import { PriceApprovalCard } from '../components/PriceApprovalCard';
import { ReceptionCaptureForm } from '../components/ReceptionCaptureForm';
import { confirmReceptionPrice, createOrder, listFarms, listOrders, registerReception } from '../services/recoleccionApi';
import type { FincaOption, OrdenRecoleccion, ReceptionPayload } from '../types/recoleccion.types';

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
      const [orderList, farmList] = await Promise.all([listOrders(), isJefe ? listFarms() : Promise.resolve([])]);
      setOrders(orderList);
      setFarms(farmList);
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudo cargar el módulo de acopio.');
    } finally {
      setLoading(false);
    }
  }, [isJefe]);

  useEffect(() => { reload(); }, [reload]);

  async function submitReception(payload: ReceptionPayload) {
    await registerReception(payload);
    await reload();
  }

  async function submitOrder(payload: Record<string, unknown>) {
    await createOrder(payload);
    setShowOrderForm(false);
    await reload();
  }

  async function confirmPrice(receptionId: number, price: string) {
    return confirmReceptionPrice(receptionId, price);
  }

  const receptionOrders = orders.filter((order) => order.estado === 'pendiente' && !order.recepcion);
  const pendingPrices = orders.filter((order) => order.recepcion && !order.recepcion.precio_final);

  return (
    <div className="acopio-page page-content">
      <div className="page-heading-row"><div><div className="eyebrow page-eyebrow">RECOLECCIÓN Y LIQUIDACIÓN</div><h1>Acopio en finca</h1><p>Registra la recepción física y coordina la aprobación del precio.</p></div>{isJefe && <button className="primary-button add-record-button" onClick={() => setShowOrderForm(true)}><Plus size={17} />Nueva orden</button>}</div>

      {isJefe && <div className="acopio-tabs" role="tablist" aria-label="Vistas de acopio"><button role="tab" aria-selected={view === 'ordenes'} className={view === 'ordenes' ? 'active' : ''} onClick={() => setView('ordenes')}><ClipboardCheck size={16} />Órdenes y captura</button><button role="tab" aria-selected={view === 'precios'} className={view === 'precios' ? 'active' : ''} onClick={() => setView('precios')}><Wheat size={16} />Precios por confirmar<span>{pendingPrices.length}</span></button></div>}
      {error && <div className="dashboard-alert" role="alert"><span>{error}</span><button className="text-button" onClick={reload}>Reintentar</button></div>}

      {view === 'captura' && <section className="reception-workspace"><div className="capture-intro"><div className="capture-icon"><Wheat size={20} /></div><div><span className="section-kicker">CAPTURA EN CAMPO</span><h2>Registrar recepción</h2><p>Completa los datos físicos del grano recibido.</p></div></div>{loading ? <div className="catalog-loading"><span className="loader" />Cargando órdenes…</div> : receptionOrders.length ? <ReceptionCaptureForm orders={receptionOrders} onSubmit={submitReception} /> : <div className="empty-state compact"><strong>No tienes órdenes pendientes</strong><p>Cuando el Jefe programe una recolección, aparecerá aquí para registrar su recepción.</p></div>}</section>}

      {view === 'ordenes' && isJefe && <div className="acopio-manager-grid"><section className="panel order-planning-panel"><div className="panel-heading"><div><span className="section-kicker">PLANIFICACIÓN</span><h2>Órdenes abiertas</h2></div><span className="count-chip">{orders.filter((order) => order.estado === 'pendiente').length}</span></div>{loading ? <div className="catalog-loading"><span className="loader" />Cargando órdenes…</div> : <div className="order-list">{orders.filter((order) => order.estado === 'pendiente').map((order) => <div className="order-list-card" key={order.id}><span className="order-index">#{String(order.id).padStart(3, '0')}</span><div><strong>{order.nodo?.nombre || 'Finca'}</strong><span>{order.nodo?.territorio?.canton || 'Territorio'} · {order.nodo?.finquero?.nombre || 'Finquero'}</span></div><div className="order-quantity"><strong className="tabular-nums">{order.qq_estimados}</strong><span>qq estimados</span></div></div>)}{!orders.some((order) => order.estado === 'pendiente') && <div className="empty-state compact"><strong>No hay órdenes abiertas</strong><p>Programa una recolección para iniciar el flujo de acopio.</p></div>}</div>}</section><section className="reception-workspace manager-capture"><div className="capture-intro"><div className="capture-icon"><Wheat size={20} /></div><div><span className="section-kicker">CAPTURA EN CAMPO</span><h2>Registrar recepción</h2><p>El precio se confirma por separado.</p></div></div>{loading ? <div className="catalog-loading"><span className="loader" />Cargando…</div> : <ReceptionCaptureForm orders={receptionOrders} onSubmit={submitReception} />}</section></div>}

      {view === 'precios' && isJefe && <section className="price-queue"><div className="price-queue-heading"><div><span className="section-kicker">APROBACIÓN FINANCIERA</span><h2>Recepciones pendientes de precio</h2><p>Revisa los datos físicos antes de generar la cuenta por pagar.</p></div><span className="queue-count">{pendingPrices.length} pendientes</span></div>{loading ? <div className="catalog-loading"><span className="loader" />Cargando recepciones…</div> : pendingPrices.length ? <div className="price-card-grid">{pendingPrices.map((order) => <PriceApprovalCard key={order.recepcion!.id} order={order} floor={user.tenant?.precio_piso} ceiling={user.tenant?.precio_techo} onConfirm={confirmPrice} onConfirmed={reload} />)}</div> : <div className="empty-state"><div className="empty-symbol"><ClipboardCheck size={22} /></div><strong>Todo al día</strong><p>No hay recepciones esperando confirmación de precio.</p></div>}</section>}

      {showOrderForm && <div className="modal-scrim" onMouseDown={(event) => event.target === event.currentTarget && setShowOrderForm(false)}><div className="catalog-modal"><div className="catalog-form-heading"><div><span className="section-kicker">PLANIFICAR ACOPIO</span><h3>Nueva orden de recolección</h3></div><button className="form-close" onClick={() => setShowOrderForm(false)} aria-label="Cerrar">×</button></div><OrderCreateForm farms={farms} onCreate={submitOrder} /></div></div>}
    </div>
  );
}
