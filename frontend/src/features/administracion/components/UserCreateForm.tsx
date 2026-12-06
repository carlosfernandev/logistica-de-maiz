import type { FormEvent } from 'react';
import { UserPlus } from 'lucide-react';
import type {
  CreateOperationalUserPayload,
  OperationalRole,
} from '../services/usuariosApi';

import controls from '../../../shared/styles/controls.module.css';
import styles from './UserCreateForm.module.css';

interface UserCreateFormProps {
  saving: boolean;
  onCreate: (payload: CreateOperationalUserPayload) => Promise<void>;
}

export function UserCreateForm({ saving, onCreate }: UserCreateFormProps) {
  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    const rol = String(data.get('rol') || 'Conductor') as OperationalRole;

    await onCreate({
      name: String(data.get('name') || '').trim(),
      email: String(data.get('email') || '')
        .trim()
        .toLowerCase(),
      password: String(data.get('password') || ''),
      rol,
    });
    form.reset();
  }

  return (
    <section className={styles.panel}>
      <div className={styles.heading}>
        <UserPlus
          size={19}
          strokeWidth={1.75}
        />
        <div>
          <h2>Registrar usuario operativo</h2>
          <p>Solo roles operativos (Recolector o Conductor).</p>
        </div>
      </div>
      <form
        className={styles.form}
        onSubmit={handleSubmit}
      >
        <label>
          Nombre completo
          <input
            name="name"
            autoComplete="name"
            minLength={2}
            maxLength={255}
            pattern="\p{L}+(?:[ '\-]\p{L}+)*"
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
          Rol operativo
          <select
            name="rol"
            defaultValue="Conductor"
            required
          >
            <option value="Conductor">Conductor</option>
            <option value="Recolector">Recolector</option>
          </select>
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
          {saving ? 'Registrando…' : 'Registrar usuario'}
        </button>
      </form>
    </section>
  );
}
