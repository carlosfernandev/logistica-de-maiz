import styles from './FieldIllustration.module.css';
import harvestIllustration from '../../../shared/components/Illustrations/CornHarvestIllustration.svg';

export function FieldIllustration() {
  return (
    <div
      className={styles.illustration}
      aria-hidden="true"
    >
      <svg
        className={styles.artwork}
        viewBox="0 0 640 290"
        preserveAspectRatio="xMidYMax slice"
        focusable="false"
      >
        <circle
          cx="505"
          cy="73"
          r="43"
          fill="var(--brand-accent)"
        />
        <g
          stroke="var(--brand-accent)"
          strokeWidth="5"
          strokeLinecap="round"
          opacity=".88"
        >
          <path d="M505 12v13M505 121v13M444 73h13M553 73h13" />
          <path d="m462 30 9 9m68 68 9 9m0-86-9 9m-68 68-9 9" />
        </g>

        <path
          d="M0 167c94-36 167-33 251-3 93 34 179 27 389-38v164H0z"
          fill="var(--status-info)"
          opacity=".56"
        />
        <path
          d="M0 202c118-50 201-16 292 8 106 27 204-10 348-46v126H0z"
          fill="var(--status-success)"
          opacity=".68"
        />

        <path
          d="M0 235c89-36 147-4 224 20 91 28 182 1 263-45 56-32 105-59 153-54v134H0z"
          fill="var(--status-success)"
          opacity=".58"
        />
      </svg>
      <img
        className={styles.harvest}
        src={harvestIllustration}
        alt=""
      />
      <span className={styles.caption}>
        Hecho para quienes mueven el campo.
      </span>
    </div>
  );
}
