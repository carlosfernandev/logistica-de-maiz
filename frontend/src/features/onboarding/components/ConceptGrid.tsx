import { Coins, Scale, TrendingDown, Wheat } from 'lucide-react';
import type { BusinessConcept } from '../types/onboarding.types';

import styles from './ConceptGrid.module.css';

interface ConceptGridProps {
  concepts: BusinessConcept[];
}

const CONCEPT_ICONS = {
  acopio: Wheat,
  quintal: Scale,
  merma: TrendingDown,
  cuentas: Coins,
} as const;

export function ConceptGrid({ concepts }: ConceptGridProps) {
  return (
    <section
      className={styles.section}
      aria-labelledby="onboarding-concepts-heading"
    >
      <div className={styles.heading}>
        <span className={styles.kicker}>EL NEGOCIO EN 60 SEGUNDOS</span>
        <h2 id="onboarding-concepts-heading">
          Cuatro conceptos clave del acopio de maíz
        </h2>
      </div>
      <div className={styles.grid}>
        {concepts.map((concept) => {
          const Icon =
            CONCEPT_ICONS[concept.id as keyof typeof CONCEPT_ICONS] ?? Wheat;
          return (
            <article
              key={concept.id}
              className={styles.card}
            >
              <div className={styles.cardHeader}>
                <span className={styles.iconBox}>
                  <Icon
                    size={16}
                    strokeWidth={1.75}
                  />
                </span>
                <h3>{concept.term}</h3>
              </div>
              <p>{concept.summary}</p>
            </article>
          );
        })}
      </div>
    </section>
  );
}
