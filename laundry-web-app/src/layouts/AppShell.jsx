import { NavLink, Outlet } from 'react-router-dom';

const navigation = [
  { to: '/admin', label: 'Admin' },
  { to: '/customer', label: 'Customer' },
  { to: '/driver', label: 'Driver' },
  { to: '/public', label: 'Public' },
];

export function AppShell() {
  return (
    <div className="min-h-screen bg-canvas text-text">
      <div className="mx-auto grid min-h-screen max-w-[1600px] lg:grid-cols-[260px_minmax(0,1fr)]">
        <aside className="border-b border-line bg-slate-950 px-4 py-5 text-white sm:px-6 sm:py-8 lg:border-b-0 lg:border-r">
          <div className="space-y-8">
            <div className="space-y-2">
              <p className="text-xs font-bold uppercase tracking-[0.22em] text-slate-400">
                Laundry Service
              </p>
              <h1 className="text-2xl font-extrabold">Operations App</h1>
              <p className="text-sm text-slate-300">
                React frontend connected to the WordPress WooCommerce plugin.
              </p>
            </div>

            <nav className="space-y-2">
              {navigation.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  className={({ isActive }) =>
                    [
                      'block rounded-panel px-4 py-3 text-sm font-semibold transition',
                      isActive
                        ? 'bg-white text-slate-950'
                        : 'text-slate-300 hover:bg-slate-900 hover:text-white',
                    ].join(' ')
                  }
                >
                  {item.label}
                </NavLink>
              ))}
            </nav>
          </div>
        </aside>

        <main className="px-4 py-5 sm:px-6 lg:px-10 lg:py-10">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
