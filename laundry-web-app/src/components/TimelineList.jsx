export function TimelineList({ items = [] }) {
  return (
    <ol className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
      {items.map((item) => (
        <li
          key={item.label}
          className="rounded-panel border border-line bg-slate-50 p-4"
        >
          <div
            className={[
              'mb-3 h-2 rounded-full',
              item.active
                ? 'bg-brand'
                : item.complete
                  ? 'bg-success'
                  : 'bg-slate-200',
            ].join(' ')}
          />
          <p className="text-sm font-bold text-text">{item.label}</p>
        </li>
      ))}
    </ol>
  );
}
