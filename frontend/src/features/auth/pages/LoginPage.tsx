import { Wheat } from 'lucide-react';
import { LoginForm } from '../components/LoginForm';

interface LoginPageProps {
  onLogin: (email: string, password: string) => Promise<unknown>;
  onSuccess: () => void;
}

export function LoginPage({ onLogin, onSuccess }: LoginPageProps) {
  return (
    <main className="login-page">
      <div className="login-topline"><a className="login-brand" href="/login"><span className="login-brand-mark"><Wheat size={21} /></span>MAÍZ<span className="brand-period">.</span></a><span className="login-top-note">PLATAFORMA DE GESTIÓN · ECUADOR</span></div>
      <section className="login-card">
        <div className="login-visual">
          <div className="visual-overline"><span /> COSECHA CONECTADA</div>
          <div className="visual-copy"><h1>Del campo<br />a un mejor<br /><em>destino.</em></h1><p>Todo el movimiento de tu asociación, en un solo lugar.</p></div>
          <div className="field-illustration" aria-hidden="true"><div className="sun-disc" /><div className="hill hill-back" /><div className="hill hill-front" /><div className="field-row row-one" /><div className="field-row row-two" /><div className="field-row row-three" /><div className="grain-stalk stalk-one"><i /><i /><i /><i /></div><div className="grain-stalk stalk-two"><i /><i /><i /><i /></div><div className="grain-stalk stalk-three"><i /><i /><i /><i /></div><div className="illustration-label"><span className="illustration-dot" /> ACOPIO · LOGÍSTICA · VENTA</div></div>
          <div className="visual-footer"><span>01 — 03</span><span>Una cadena, mejor coordinada</span></div>
        </div>
        <div className="login-form-panel">
          <div className="login-form-heading"><span className="eyebrow">BIENVENIDO DE VUELTA</span><h2>Inicia sesión</h2><p>Ingresa con tu cuenta de la asociación.</p></div>
          <LoginForm onLogin={onLogin} onSuccess={onSuccess} />
          <div className="login-footnote"><span>© 2026 Logística de Maíz</span><span>Conexión segura <i /></span></div>
        </div>
      </section>
      <div className="login-bottomline"><span>HECHO PARA QUIENES MUEVEN EL CAMPO</span><span>STO. DOMINGO · ECUADOR</span></div>
    </main>
  );
}
