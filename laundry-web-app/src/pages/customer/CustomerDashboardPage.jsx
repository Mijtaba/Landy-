import { laundryApi } from '../../api/laundry';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { SectionHeader } from '../../components/SectionHeader';
import { TimelineList } from '../../components/TimelineList';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function CustomerDashboardPage() {
  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getCustomerDashboard(),
    []
  );
  const orders = Array.isArray(data) ? data : data?.orders || [];

  if (loading) return <LoadingState label="Loading customer dashboard..." />;
  if (error) return <ErrorState onRetry={() => window.location.reload()} />;
  if (!orders.length) {
    return (
      <EmptyState
        title="No laundry orders yet"
        description="Once the customer books a pickup, order progress and payment details can appear here."
      />
    );
  }

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Customer"
        title="Customer dashboard"
        description="Order progress, pickup information, and final payment status pulled from the plugin API."
      />

      <div className="space-y-5">
        {orders.map((order) => (
          <Card key={order.id} className="p-5">
            <div className="space-y-4">
              <div>
                <h2 className="text-lg font-bold">Order #{order.number}</h2>
                <p className="text-sm text-muted">
                  Pickup {order.pickup_date} {order.pickup_time_slot}
                </p>
              </div>
              <TimelineList items={order.timeline || []} />
            </div>
          </Card>
        ))}
      </div>
    </div>
  );
}
