const variants = {
  primary:
    'bg-brand text-white hover:bg-slate-900 border-brand hover:border-slate-900',
  secondary:
    'bg-white text-text hover:bg-slate-50 border-line',
  danger:
    'bg-danger text-white hover:opacity-90 border-danger',
};

export function Button({
  children,
  className = '',
  variant = 'primary',
  ...props
}) {
  return (
    <button
      className={[
        'inline-flex items-center justify-center rounded-panel border px-4 py-2 text-sm font-semibold transition',
        variants[variant],
        className,
      ].join(' ')}
      {...props}
    >
      {children}
    </button>
  );
}
