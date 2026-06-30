import { useState } from 'react';
import { laundryApi } from '../../api/laundry';
import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { OrdersTable } from '../../components/OrdersTable';
import { SectionHeader } from '../../components/SectionHeader';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function OrdersPage() {
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');

  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getAdminOrders({ search, status }),
    [search, status]
  );

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Admin"
        title="Laundry orders"
        description="Search and filter WooCommerce orders that contain laundry workflow metadata."
      />

      <Card className="p-5">
        <div className="grid gap-3 md:grid-cols-[1fr_220px_auto]">
          <input
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search by customer or order number"
            className="rounded-panel border border-line px-4 py-2 outline-none focus:border-brand"
          />
          <select
            value={status}
            onChange={(event) => setStatus(event.target.value)}
            className="rounded-panel border border-line px-4 py-2 outline-none focus:border-brand"
          >
            <option value="">All statuses</option>
            <option value="pickup-scheduled">Pickup Scheduled</option>
            <option value="collected">Collected</option>
            <option value="wait-final-pay">Waiting Final Payment</option>
            <option value="delivered">Delivered</option>
          </select>
          <Button variant="secondary" onClick={() => { setSearch(''); setStatus(''); }}>
            Reset
          </Button>
        </div>
      </Card>

      <Card className="p-5">
        {loading ? <LoadingState label="Loading laundry orders..." /> : null}
        {error ? <ErrorState onRetry={() => window.location.reload()} /> : null}
        {!loading && !error && data?.orders?.length ? (
          <OrdersTable orders={data.orders} />
        ) : null}
        {!loading && !error && !data?.orders?.length ? (
          <EmptyState
            title="No matching orders"
            description="Try a different search term or status filter."
          />
        ) : null}
      </Card>
    </div>
  );
}
