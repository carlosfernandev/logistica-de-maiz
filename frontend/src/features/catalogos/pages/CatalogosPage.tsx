import { useCallback, useEffect, useMemo, useState } from 'react';
import { Plus, Search, SlidersHorizontal } from 'lucide-react';
import { CatalogCard } from '../components/CatalogCard';
import { CatalogEntryForm } from '../components/CatalogEntryForm';
import { deleteCatalog, listCatalog, listTerritories, saveCatalog } from '../services/catalogosApi';
import { CATALOG_TABS, type Camion, type CatalogKey, type CatalogRecord, type Comprador, type Finquero, type Nodo, type Territorio } from '../types/catalogos.types';

type CatalogState = Record<CatalogKey, CatalogRecord[]>;
const EMPTY_CATALOG: CatalogState = { nodos: [], finqueros: [], compradores: [], camiones: [] };

export function CatalogosPage() {
  const [activeCatalog, setActiveCatalog] = useState<CatalogKey>('nodos');
  const [catalogs, setCatalogs] = useState<CatalogState>(EMPTY_CATALOG);
  const [territories, setTerritories] = useState<Territorio[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [formOpen, setFormOpen] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);

  const reload = useCallback(async () => {
    setError('');
    try {
      const [nodos, finqueros, compradores, camiones, territoryList] = await Promise.all([
        listCatalog<Nodo>('nodos'), listCatalog<Finquero>('finqueros'), listCatalog<Comprador>('compradores'),
        listCatalog<Camion>('camiones'), listTerritories(),
      ]);
      setCatalogs({ nodos, finqueros, compradores, camiones });
      setTerritories(territoryList);
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudieron cargar los catálogos.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { reload(); }, [reload]);

  const activeTab = CATALOG_TABS.find((tab) => tab.key === activeCatalog)!;
  const editingEntry = catalogs[activeCatalog].find((record) => record.id === editingId) || null;
  const filtered = useMemo(() => catalogs[activeCatalog].filter((record) => {
    const query = search.trim().toLocaleLowerCase('es');
    if (!query) return true;
    return JSON.stringify(record).toLocaleLowerCase('es').includes(query);
  }), [activeCatalog, catalogs, search]);

  async function save(payload: Record<string, unknown>) {
    try {
      await saveCatalog(activeCatalog, editingId, payload);
      setFormOpen(false);
      setEditingId(null);
      await reload();
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudo guardar el registro.');
      throw exception;
    }
  }

  async function remove(record: CatalogRecord) {
    const label = 'nombre' in record ? record.nombre : record.placa;
    if (!window.confirm(`¿Eliminar “${label}” de este catálogo?`)) return;
    try {
      await deleteCatalog(activeCatalog, record.id);
      await reload();
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudo eliminar el registro.');
    }
  }

  return (
    <div className="catalog-page page-content">
      <div className="page-heading-row catalog-page-heading"><div><div className="eyebrow page-eyebrow">GESTIÓN DE LA ASOCIACIÓN</div><h1>Catálogos</h1><p>Organiza los nodos, aliados y unidades que mueven tu operación.</p></div><button className="primary-button add-record-button" onClick={() => { setEditingId(null); setFormOpen(true); }}><Plus size={17} />Nuevo {activeCatalog === 'nodos' ? 'nodo' : activeCatalog === 'camiones' ? 'camión' : activeCatalog === 'finqueros' ? 'finquero' : 'comprador'}</button></div>

      <div className="catalog-tabs" role="tablist" aria-label="Catálogos">
        {CATALOG_TABS.map((tab) => <button key={tab.key} role="tab" aria-selected={activeCatalog === tab.key} className={activeCatalog === tab.key ? 'catalog-tab active' : 'catalog-tab'} onClick={() => { setActiveCatalog(tab.key); setSearch(''); setError(''); setFormOpen(false); setEditingId(null); }}>{tab.label}<span>{catalogs[tab.key].length}</span></button>)}
      </div>

      <section className="catalog-workspace">
        <div className="catalog-toolbar"><div><span className="section-kicker">{activeTab.label.toLocaleUpperCase('es')}</span><h2>{catalogs[activeCatalog].length} registros</h2></div><div className="catalog-filters"><label className="catalog-search"><Search size={16} /><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Buscar en este catálogo" aria-label="Buscar en este catálogo" /></label><button className="catalog-filter-button" aria-label="Opciones de filtro"><SlidersHorizontal size={16} /></button></div></div>
        {error && <div className="dashboard-alert" role="alert"><span>{error}</span><button className="text-button" onClick={reload}>Reintentar</button></div>}
        {loading ? <div className="catalog-loading"><span className="loader" />Cargando catálogos…</div> : filtered.length ? <div className="catalog-list">{filtered.map((record) => <CatalogCard key={`${activeCatalog}-${record.id}`} kind={activeCatalog} record={record} onEdit={() => { setEditingId(record.id); setFormOpen(true); }} onDelete={() => remove(record)} />)}</div> : <div className="catalog-empty"><div className="empty-symbol">+</div><strong>{search ? 'No hay coincidencias' : `Aún no hay ${activeTab.label.toLocaleLowerCase('es')}`}</strong><p>{search ? 'Prueba con otro nombre o referencia.' : 'Agrega el primer registro para tenerlo disponible en la operación.'}</p>{!search && <button className="secondary-button" onClick={() => setFormOpen(true)}>Crear primer registro</button>}</div>}
      </section>

      {formOpen && <div className="modal-scrim" onMouseDown={(event) => event.target === event.currentTarget && setFormOpen(false)}><div className="catalog-modal"><CatalogEntryForm kind={activeCatalog} entry={editingEntry} territories={territories} finqueros={catalogs.finqueros as Finquero[]} nodos={catalogs.nodos as Nodo[]} onSave={save} onCancel={() => { setFormOpen(false); setEditingId(null); }} /></div></div>}
    </div>
  );
}
