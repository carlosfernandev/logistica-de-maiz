import { Eye } from 'lucide-react';
import type { UserRole } from '../types/api.types';

import styles from './RolePreviewSwitch.module.css';

interface RolePreviewSwitchProps {
  realRole: UserRole;
  effectiveRole: UserRole;
  onChange: (role: UserRole) => void;
}

export function RolePreviewSwitch({
  realRole,
  effectiveRole,
  onChange,
}: RolePreviewSwitchProps) {
  if (realRole !== 'Jefe' && realRole !== 'Admin') {
    return null;
  }

  const options: Array<{ value: UserRole; label: string }> = [
    ...(realRole === 'Admin'
      ? [{ value: 'Admin' as const, label: 'Vista Admin' }]
      : []),
    { value: 'Jefe', label: 'Vista Jefe' },
    { value: 'Recolector', label: 'Vista Recolector' },
    { value: 'Conductor', label: 'Vista Conductor' },
  ];

  return (
    <label className={styles.wrap}>
      <Eye
        size={14}
        strokeWidth={1.75}
      />
      <span className={styles.srOnly}>Vista previa de rol</span>
      <select
        className={styles.select}
        aria-label="Vista previa de rol"
        value={effectiveRole}
        onChange={(event) => onChange(event.target.value as UserRole)}
      >
        {options.map((opt) => (
          <option
            key={opt.value}
            value={opt.value}
          >
            {opt.label}
          </option>
        ))}
      </select>
    </label>
  );
}
