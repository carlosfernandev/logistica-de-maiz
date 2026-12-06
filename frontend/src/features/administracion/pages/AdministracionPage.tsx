import { useEffect, useState } from 'react';
import type { User } from '../../../shared/types/api.types';
import { UserCreateForm } from '../components/UserCreateForm';
import { UserListPanel } from '../components/UserListPanel';
import {
  createUser,
  listUsers,
  revokeUserSessions,
  updateUser,
  type CreateOperationalUserPayload,
  type OperationalRole,
} from '../services/usuariosApi';

import styles from './AdministracionPage.module.css';

export function AdministracionPage() {
  const [users, setUsers] = useState<User[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [busyUserId, setBusyUserId] = useState<number | null>(null);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  async function reload() {
    setError('');
    try {
      setUsers(await listUsers());
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudieron cargar los usuarios.',
      );
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    void reload();
  }, []);

  async function handleCreate(payload: CreateOperationalUserPayload) {
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      await createUser(payload);
      setSuccess('Usuario operativo registrado correctamente.');
      await reload();
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo registrar el usuario.',
      );
    } finally {
      setSaving(false);
    }
  }

  async function handleChangeRole(user: User, rol: OperationalRole) {
    setBusyUserId(user.id);
    setError('');
    setSuccess('');
    try {
      await updateUser(user.id, { rol });
      setSuccess(`Rol de ${user.name} actualizado a ${rol}.`);
      await reload();
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo actualizar el rol.',
      );
    } finally {
      setBusyUserId(null);
    }
  }

  async function handleToggleActive(user: User) {
    const nextActive = user.activo === false;
    setBusyUserId(user.id);
    setError('');
    setSuccess('');
    try {
      await updateUser(user.id, { activo: nextActive });
      setSuccess(
        nextActive
          ? `${user.name} reactivado.`
          : `${user.name} desactivado y sesiones revocadas.`,
      );
      await reload();
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo actualizar el estado del usuario.',
      );
    } finally {
      setBusyUserId(null);
    }
  }

  async function handleRevokeSessions(user: User) {
    setBusyUserId(user.id);
    setError('');
    setSuccess('');
    try {
      const result = await revokeUserSessions(user.id);
      setSuccess(
        `Sesiones de ${user.name} revocadas (${result.revoked_tokens}).`,
      );
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudieron revocar las sesiones.',
      );
    } finally {
      setBusyUserId(null);
    }
  }

  return (
    <div className={styles.page}>
      <div className={styles.heading}>
        <span>ADMINISTRACIÓN DEL TENANT</span>
        <h1>Usuarios y roles operativos</h1>
        <p>
          Gestiona cuentas operativas (Recolector y Conductor), su estado de
          acceso y sus sesiones activas.
        </p>
      </div>
      {error && (
        <div
          className={styles.alert}
          role="alert"
        >
          {error}
        </div>
      )}
      {success && (
        <div
          className={styles.success}
          role="status"
        >
          {success}
        </div>
      )}
      <div className={styles.grid}>
        <UserCreateForm
          saving={saving}
          onCreate={handleCreate}
        />
        <UserListPanel
          users={users}
          loading={loading}
          busyUserId={busyUserId}
          onChangeRole={handleChangeRole}
          onToggleActive={handleToggleActive}
          onRevokeSessions={handleRevokeSessions}
        />
      </div>
    </div>
  );
}
