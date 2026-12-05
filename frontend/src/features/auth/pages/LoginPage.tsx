import { Wheat } from 'lucide-react';
import { LoginForm } from '../components/LoginForm';
import { FieldIllustration } from '../components/FieldIllustration';

import styles from './LoginPage.module.css';

interface LoginPageProps {
  onLogin: (email: string, password: string) => Promise<unknown>;
  onSuccess: () => void;
}

export function LoginPage({ onLogin, onSuccess }: LoginPageProps) {
  return (
    <main className={styles['login-page']}>
      <div className={styles['login-topline']}>
        <a
          className={styles['login-brand']}
          href="/login"
        >
          <span className={styles['login-brand-mark']}>
            <Wheat size={21} />
          </span>
          Sistema de Logística de transporte de Maíz
          <span className={styles['brand-period']}>.</span>
        </a>
      </div>
      <section className={styles['login-card']}>
        <div className={styles['login-visual']}>
          <div className={styles['visual-copy']}>
            <h1>
              Del campo
              <br />a un mejor
              <br />
              <em>destino.</em>
            </h1>
            <p>Todo el movimiento de tu asociación, en un solo lugar.</p>
          </div>
          <FieldIllustration />
        </div>
        <div className={styles['login-form-panel']}>
          <div className={styles['login-form-heading']}>
            <span className={styles['eyebrow']}>BIENVENIDO DE VUELTA</span>
            <h2>Inicia sesión</h2>
            <p>Ingresa con tu cuenta de la asociación.</p>
          </div>
          <LoginForm
            onLogin={onLogin}
            onSuccess={onSuccess}
          />
          <div className={styles['login-footnote']}>
            <span>© 2026 Logística de Maíz</span>
          </div>
        </div>
      </section>
    </main>
  );
}
