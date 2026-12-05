export function cx(styles: Record<string, string>, value: string): string {
  return value
    .split(/\s+/)
    .filter(Boolean)
    .map((name) => (name === 'tabular-nums' ? name : styles[name]))
    .filter(Boolean)
    .join(' ');
}
