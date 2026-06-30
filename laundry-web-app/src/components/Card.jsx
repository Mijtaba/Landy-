export function Card({ children, className = '' }) {
  return (
    <section
      className={[
        'rounded-panel border border-line bg-panel shadow-panel',
        className,
      ].join(' ')}
    >
      {children}
    </section>
  );
}
