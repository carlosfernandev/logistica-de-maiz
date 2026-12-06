import { useEffect, useState, type FormEvent } from 'react';
import { UserPlus, Users } from 'lucide-react';
import {
  createConductor,
  listConductores,
  type Conductor,
} from '../services/conductoresApi';

import controls from '../../../shared/styles/controls.module.css';
import styles from './ConductoresPage.module.css';

export function ConductoresPage() {
  const [conductores, setConductores] = useState<Conductor[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  async function reload() {
    setError('');
    try {
      setConductores(await listConductores());
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudieron cargar los conductores.',
      );
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    void reload();
  }, []);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    setSaving(true);
    setError('');
    setSuccess('');
    const data = new FormData(event.currentTarget);
    try {
      await createConductor({
        name: String(data.get('name') || '').trim(),
        email: String(data.get('email') || '')
          .trim()
          .toLowerCase(),
        password: String(data.get('password') || ''),
        rol: 'Conductor',
      });
      formElement.reset();
      setSuccess(
        'Conductor registrado. Ya está disponible para asignarlo a un viaje.',
      );
      await reload();
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo registrar el conductor.',
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className={styles['conductores-page']}>
      <div className={styles['page-heading']}>
        <span>GESTIÓN DE USUARIOS</span>
        <h1>Conductores</h1>
        <p>
          Registra conductores de esta asociación. Esta sección solo está
          disponible para administradores.
        </p>
      </div>
      {error && (
        <div
          className={styles['alert']}
          role="alert"
        >
          {error}
        </div>
      )}
      {success && (
        <div
          className={styles['success']}
          role="status"
        >
          {success}
        </div>
      )}
      <div className={styles['content-grid']}>
        <section className={styles['panel']}>
          <div className={styles['panel-heading']}>
            <UserPlus size={19} />
            <div>
              <h2>Registrar conductor</h2>
              <p>El usuario podrá iniciar sesión con estas credenciales.</p>
            </div>
          </div>
          <form
            className={styles['form']}
            onSubmit={submit}
          >
            <label>
              Nombre completo
              <input
                name="name"
                autoComplete="name"
                minLength={2}
                maxLength={255}
                pattern="\\p{L}+(?:[ '-]\\p{L}+)*"
                title="Usa letras, espacios, apóstrofes o guiones"
                required
              />
            </label>
            <label>
              Correo electrónico
              <input
                name="email"
                type="email"
                autoComplete="email"
                maxLength={255}
                required
              />
            </label>
            <label>
              Contraseña inicial
              <input
                name="password"
                type="password"
                autoComplete="new-password"
                minLength={8}
                maxLength={255}
                required
              />
              <small>Mínimo 8 caracteres.</small>
            </label>
            <button
              className={controls.primaryButton}
              disabled={saving}
            >
              {saving ? 'Registrando…' : 'Registrar conductor'}
            </button>
          </form>
        </section>
        <section className={styles['panel']}>
          <div className={styles['panel-heading']}>
            <Users size={19} />
            <div>
              <h2>Conductores registrados</h2>
              <p>{conductores.length} en esta asociación</p>
            </div>
          </div>
          {loading ? (
            <p className={styles['empty']}>Cargando…</p>
          ) : conductores.length ? (
            <ul className={styles['list']}>
              {conductores.map((conductor) => (
                <li key={conductor.id}>
                  <span className={styles['avatar']}>
                    {conductor.name.slice(0, 1).toUpperCase()}
                  </span>
                  <span>
                    <strong>{conductor.name}</strong>
                    <small>Conductor registrado</small>
                  </span>
                </li>
              ))}
            </ul>
          ) : (
            <p className={styles['empty']}>
              Aún no hay conductores registrados.
            </p>
          )}
        </section>
      </div>
    </div>
  );
}
