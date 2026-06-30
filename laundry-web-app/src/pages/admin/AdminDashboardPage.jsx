import { laundryApi } from '../../api/laundry';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { SectionHeader } from '../../components/SectionHeader';
import { StatCard } from '../../components/StatCard';
import { OrdersTable } from '../../components/OrdersTable';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function AdminDashboardPage() {
  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getAdminDashboard(),
    []
  );

  if (loading) return <LoadingState label="Loading admin dashboard..." />;
  if (error) return <ErrorState onRetry={() => window.location.reload()} />;
  if (!data) {
    return (
      <EmptyState
        title="No dashboard data yet"
        description="The plugin API did not return any dashboard metrics."
      />
    );
  }

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Admin"
        title="Laundry operations dashboard"
        description="Connected metrics and recent orders from WooCommerce plus custom laundry order meta."
      />

      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Today's pickups" value={data.today_pickups ?? 0} />
        <StatCard label="Today's deliveries" value={data.today_deliveries ?? 0} />
        <StatCard label="Pending pricing" value={data.pending_pricing ?? 0} />
        <StatCard
          label="Pending final payments"
          value={data.pending_final_payments ?? 0}
        />
      </div>

      <Card className="p-5">
        <div className="space-y-4">
          <h2 className="text-lg font-bold">Recent laundry orders</h2>
          {data.recent_orders?.length ? (
            <OrdersTable orders={data.recent_orders} />
          ) : (
            <EmptyState
              title="No recent orders"
              description="Recent laundry orders will appear here once the API is wired."
            />
          )}
        </div>
      </Card>
    </div>
  );
}
