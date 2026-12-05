import { PackageCheck, Wheat } from 'lucide-react';

export function PlaceholderPage({ page }: { page: string }) {
  return <div className="coming-soon"><div className="coming-icon"><Wheat size={25} /></div><span className="section-kicker">MÓDULO OPERATIVO</span><h1>{page}</h1><p>Este espacio está conectado a tu asociación. Las herramientas de este módulo se habilitarán en la siguiente entrega.</p><div className="coming-note"><PackageCheck size={17} /> Tu sesión y el aislamiento de tenant siguen activos.</div></div>;
}
