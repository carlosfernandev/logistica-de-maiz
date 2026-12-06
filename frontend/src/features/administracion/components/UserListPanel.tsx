import { KeyRound, ShieldCheck, Users } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import type { OperationalRole } from '../services/usuariosApi';

import styles from './UserListPanel.module.css';

interface UserListPanelProps {
  users: User[];
  loading: boolean;
  busyUserId: number | null;
  onChangeRole: (user: User, rol: OperationalRole) => Promise<void>;
  onToggleActive: (user: User) => Promise<void>;
  onRevokeSessions: (user: User) => Promise<void>;
}

function isOperational(user: User): boolean {
  return user.rol === 'Recolector' || user.rol === 'Conductor';
}

export function UserListPanel({
  users,
  loading,
  busyUserId,
  onChangeRole,
  onToggleActive,
  onRevokeSessions,
}: UserListPanelProps) {
  return (
    <section className={styles.panel}>
      <div className={styles.heading}>
        <Users
          size={19}
          strokeWidth={1.75}
        />
        <div>
          <h2>Usuarios de la asociación</h2>
          <p>{users.length} cuentas registradas</p>
        </div>
      </div>
      {loading ? (
        <p className={styles.empty}>Cargando…</p>
      ) : users.length ? (
        <ul className={styles.list}>
          {users.map((user) => {
            const active = user.activo !== false;
            const operational = isOperational(user);
            const busy = busyUserId === user.id;

            return (
              <li
                key={user.id}
                className={styles.item}
              >
                <div className={styles.identity}>
                  <span className={styles.avatar}>
                    {user.name.slice(0, 1).toUpperCase()}
                  </span>
                  <div className={styles.meta}>
                    <strong>{user.name}</strong>
                    <small>{user.email}</small>
                  </div>
                </div>
                <div className={styles.actions}>
                  <span
                    className={
                      active ? styles.badgeActive : styles.badgeInactive
                    }
                  >
                    {active ? 'Activo' : 'Inactivo'}
                  </span>
                  {operational ? (
                    <>
                      <select
                        aria-label={`Rol de ${user.name}`}
                        value={user.rol}
                        disabled={busy}
                        onChange={(event) =>
                          void onChangeRole(
                            user,
                            event.target.value as OperationalRole,
                          )
                        }
                      >
                        <option value="Conductor">Conductor</option>
                        <option value="Recolector">Recolector</option>
                      </select>
                      <button
                        type="button"
                        className={styles.actionButton}
                        disabled={busy}
                        onClick={() => void onToggleActive(user)}
                      >
                        {active ? 'Desactivar' : 'Reactivar'}
                      </button>
                      <button
                        type="button"
                        className={styles.actionButton}
                        disabled={busy}
                        title="Revocar sesiones activas"
                        onClick={() => void onRevokeSessions(user)}
                      >
                        <KeyRound
                          size={14}
                          strokeWidth={1.75}
                        />
                        Sesiones
                      </button>
                    </>
                  ) : (
                    <span className={styles.protectedTag}>
                      <ShieldCheck
                        size={14}
                        strokeWidth={1.75}
                      />
                      {user.rol} (protegido)
                    </span>
                  )}
                </div>
              </li>
            );
          })}
        </ul>
      ) : (
        <p className={styles.empty}>No hay usuarios registrados.</p>
      )}
    </section>
  );
}
