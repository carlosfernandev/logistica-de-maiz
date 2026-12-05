import { ArrowRight, Menu, Wheat } from 'lucide-react';

import styles from '../pages/DashboardPage.module.css';

export function ActivityPanel({ onNavigate }: { onNavigate: () => void }) {
  return (
    <section
      className={[styles['panel'], styles['activity-panel']]
        .filter(Boolean)
        .join(' ')}
    >
      <div className={styles['panel-heading']}>
        <div>
          <span className={styles['section-kicker']}>SEGUIMIENTO</span>
          <h2>Actividad del día</h2>
        </div>
        <button
          className={[styles['icon-button'], styles['panel-more']]
            .filter(Boolean)
            .join(' ')}
          aria-label="Más opciones"
        >
          <Menu size={18} />
        </button>
      </div>
      <div className={styles['activity-empty']}>
        <div className={styles['activity-art']}>
          <div className={styles['activity-sun']} />
          <div className={styles['activity-ground']} />
          <Wheat
            size={29}
            strokeWidth={1.4}
          />
        </div>
        <strong>Tu jornada empieza aquí</strong>
        <p>Los movimientos de acopio y logística aparecerán en este espacio.</p>
        <button
          className={styles['inline-link']}
          onClick={onNavigate}
        >
          Ir a acopio <ArrowRight size={15} />
        </button>
      </div>
    </section>
  );
}
