import styles from './DemoCredentials.module.css';

const DEMO_USERS = [
  { rol: 'Jefe', email: 'jefe.tenant-a@maiz.test' },
  { rol: 'Admin', email: 'admin.tenant-a@maiz.test' },
  { rol: 'Recolector', email: 'recolector.tenant-a@maiz.test' },
  { rol: 'Conductor', email: 'conductor.tenant-a@maiz.test' },
] as const;

interface DemoCredentialsProps {
  onSelect: (email: string, password: string) => void;
}

export function DemoCredentials({ onSelect }: DemoCredentialsProps) {
  return (
    <details className={styles.box}>
      <summary className={styles.summary}>
        Credenciales de prueba (Tenant A · clave: <code>password</code>)
      </summary>
      <div className={styles.grid}>
        {DEMO_USERS.map((item) => (
          <button
            key={item.rol}
            type="button"
            className={styles.chip}
            onClick={() => onSelect(item.email, 'password')}
          >
            <strong>{item.rol}</strong>
            <span>{item.email}</span>
          </button>
        ))}
      </div>
    </details>
  );
}
