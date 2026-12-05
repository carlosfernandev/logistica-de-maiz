import { Wheat } from 'lucide-react';
import { LoginForm } from '../components/LoginForm';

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
          MAÍZ<span className={styles['brand-period']}>.</span>
        </a>
        <span className={styles['login-top-note']}>
          PLATAFORMA DE GESTIÓN · ECUADOR
        </span>
      </div>
      <section className={styles['login-card']}>
        <div className={styles['login-visual']}>
          <div className={styles['visual-overline']}>
            <span /> COSECHA CONECTADA
          </div>
          <div className={styles['visual-copy']}>
            <h1>
              Del campo
              <br />a un mejor
              <br />
              <em>destino.</em>
            </h1>
            <p>Todo el movimiento de tu asociación, en un solo lugar.</p>
          </div>
          <div
            className={styles['field-illustration']}
            aria-hidden="true"
          >
            <div className={styles['sun-disc']} />
            <div
              className={[styles['hill'], styles['hill-back']]
                .filter(Boolean)
                .join(' ')}
            />
            <div
              className={[styles['hill'], styles['hill-front']]
                .filter(Boolean)
                .join(' ')}
            />
            <div
              className={[styles['field-row'], styles['row-one']]
                .filter(Boolean)
                .join(' ')}
            />
            <div
              className={[styles['field-row'], styles['row-two']]
                .filter(Boolean)
                .join(' ')}
            />
            <div
              className={[styles['field-row'], styles['row-three']]
                .filter(Boolean)
                .join(' ')}
            />
            <div
              className={[styles['grain-stalk'], styles['stalk-one']]
                .filter(Boolean)
                .join(' ')}
            >
              <i />
              <i />
              <i />
              <i />
            </div>
            <div
              className={[styles['grain-stalk'], styles['stalk-two']]
                .filter(Boolean)
                .join(' ')}
            >
              <i />
              <i />
              <i />
              <i />
            </div>
            <div
              className={[styles['grain-stalk'], styles['stalk-three']]
                .filter(Boolean)
                .join(' ')}
            >
              <i />
              <i />
              <i />
              <i />
            </div>
            <div className={styles['illustration-label']}>
              <span className={styles['illustration-dot']} /> ACOPIO · LOGÍSTICA
              · VENTA
            </div>
          </div>
          <div className={styles['visual-footer']}>
            <span>01 — 03</span>
            <span>Una cadena, mejor coordinada</span>
          </div>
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
            <span>
              Conexión segura <i />
            </span>
          </div>
        </div>
      </section>
      <div className={styles['login-bottomline']}>
        <span>HECHO PARA QUIENES MUEVEN EL CAMPO</span>
        <span>STO. DOMINGO · ECUADOR</span>
      </div>
    </main>
  );
}
