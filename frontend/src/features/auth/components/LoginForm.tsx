import { useState, type FormEvent } from 'react';
import { ArrowRight, ShieldCheck } from 'lucide-react';
import { HttpError } from '../../../shared/api/httpClient';
import { DemoCredentials } from './DemoCredentials';

import styles from '../pages/LoginPage.module.css';

interface LoginFormProps {
  onLogin: (email: string, password: string) => Promise<unknown>;
  onSuccess: () => void;
}

export function LoginForm({ onLogin, onSuccess }: LoginFormProps) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    setSubmitting(true);
    try {
      await onLogin(email.trim(), password);
      onSuccess();
    } catch (exception) {
      setError(
        exception instanceof HttpError
          ? exception.message
          : 'No se pudo iniciar sesión. Inténtalo nuevamente.',
      );
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <form
      onSubmit={handleSubmit}
      className={styles['login-form']}
    >
      {error && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          <ShieldCheck size={17} />
          <span>{error}</span>
        </div>
      )}
      <label htmlFor="email">Correo electrónico</label>
      <div className={styles['input-wrap']}>
        <span className={styles['input-leading']}>@</span>
        <input
          id="email"
          type="email"
          autoComplete="username"
          placeholder="nombre@asociacion.ec"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          required
        />
      </div>
      <div className={styles['label-row']}>
        <label htmlFor="password">Contraseña</label>
      </div>
      <div className={styles['input-wrap']}>
        <span className={styles['password-dot']} />
        <input
          id="password"
          type="password"
          autoComplete="current-password"
          placeholder="Ingresa tu contraseña"
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          required
        />
      </div>
      <button
        className={[styles['primary-button'], styles['login-submit']]
          .filter(Boolean)
          .join(' ')}
        disabled={submitting}
      >
        {submitting ? (
          <>
            <span className={styles['button-spinner']} />
            Verificando acceso…
          </>
        ) : (
          <>
            Entrar a mi espacio <ArrowRight size={17} />
          </>
        )}
      </button>
      <div className={styles['tenant-note']}>
        <ShieldCheck size={15} />
        <span>
          Tu asociación y permisos se identifican automáticamente al iniciar
          sesión.
        </span>
      </div>
      <DemoCredentials
        onSelect={(demoEmail, demoPassword) => {
          setEmail(demoEmail);
          setPassword(demoPassword);
          setError('');
        }}
      />
    </form>
  );
}
