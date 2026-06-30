import { laundryApi } from '../../api/laundry';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { SectionHeader } from '../../components/SectionHeader';
import { Button } from '../../components/Button';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function PricingPage() {
  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getPricingQueue(),
    []
  );
  const orders = data?.orders || [];

  if (loading) return <LoadingState label="Loading pricing queue..." />;
  if (error) return <ErrorState onRetry={() => window.location.reload()} />;

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Admin"
        title="Pricing queue"
        description="Orders waiting for staff to enter final laundry items and calculate the remaining balance."
      />

      <Card className="p-5">
        {orders.length ? (
          <div className="space-y-4">
            {orders.map((order) => (
              <div
                key={order.id}
                className="flex flex-col gap-4 rounded-panel border border-line p-4 lg:flex-row lg:items-center lg:justify-between"
              >
                <div className="space-y-1">
                  <h3 className="font-bold text-text">Order #{order.number}</h3>
                  <p className="text-sm text-muted">{order.customer_name}</p>
                  <p className="text-sm text-muted">
                    Pickup {order.pickup_date} {order.pickup_time_slot}
                  </p>
                </div>
                <div>
                  <a href={order.pricing_url || '#'} className="inline-flex">
                    <Button>Open pricing screen</Button>
                  </a>
                </div>
              </div>
            ))}
          </div>
        ) : (
          <EmptyState
            title="No orders waiting for pricing"
            description="Orders that need final pricing will show up here."
          />
        )}
      </Card>
    </div>
  );
}
