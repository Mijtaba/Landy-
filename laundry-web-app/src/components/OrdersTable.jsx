import { StatusBadge } from './StatusBadge';

function toneForStatus(status) {
  if (!status) return 'neutral';
  if (/paid|delivered|ready/i.test(status)) return 'success';
  if (/pending|pricing|processing/i.test(status)) return 'warning';
  if (/cancelled|failed/i.test(status)) return 'danger';
  return 'info';
}

export function OrdersTable({ orders = [] }) {
  return (
    <div className="overflow-x-auto">
      <table className="min-w-full divide-y divide-line text-sm">
        <thead className="bg-slate-50">
          <tr>
            {['Order', 'Customer', 'Pickup', 'Amount', 'Status', 'Action'].map(
              (heading) => (
                <th
                  key={heading}
                  className="px-4 py-3 text-left font-bold text-muted"
                >
                  {heading}
                </th>
              )
            )}
          </tr>
        </thead>
        <tbody className="divide-y divide-line bg-panel">
          {orders.map((order) => (
            <tr key={order.id}>
              <td className="px-4 py-3 font-semibold text-text">
                #{order.number}
              </td>
              <td className="px-4 py-3">{order.customer_name}</td>
              <td className="px-4 py-3">
                <div className="space-y-1">
                  <p>{order.pickup_date || 'TBD'}</p>
                  <p className="text-xs text-muted">{order.pickup_time_slot}</p>
                </div>
              </td>
              <td className="px-4 py-3">{order.final_amount || '-'}</td>
              <td className="px-4 py-3">
                <StatusBadge
                  label={order.status_label || order.status || 'Unknown'}
                  tone={toneForStatus(order.status_label || order.status)}
                />
              </td>
              <td className="px-4 py-3">
                {order.view_url ? (
                  <a
                    href={order.view_url}
                    className="font-semibold text-brand hover:text-slate-900"
                  >
                    View order
                  </a>
                ) : (
                  <span className="text-muted">Unavailable</span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
