import { laundryApi } from '../../api/laundry';
import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { SectionHeader } from '../../components/SectionHeader';
import { StatusBadge } from '../../components/StatusBadge';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function DriverDashboardPage() {
  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getDriverDashboard(),
    []
  );

  if (loading) return <LoadingState label="Loading driver dashboard..." />;
  if (error) return <ErrorState onRetry={() => window.location.reload()} />;

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Driver"
        title="Driver dashboard"
        description="Mobile-first pickup and delivery worklist connected to WooCommerce laundry orders."
      />

      <div className="grid gap-4 xl:grid-cols-2">
        {['pickups', 'deliveries'].map((key) => (
          <Card key={key} className="p-4 sm:p-5">
            <div className="space-y-4">
              <div className="flex items-center justify-between gap-3">
                <h2 className="text-base font-bold capitalize sm:text-lg">Today's {key}</h2>
                <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                  {data?.[key]?.length || 0}
                </span>
              </div>
              {data?.[key]?.length ? (
                data[key].map((item) => (
                  <div
                    key={item.id}
                    className="space-y-3 rounded-panel border border-line p-4"
                  >
                    <div className="space-y-2">
                      <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <h3 className="text-base font-bold">Order #{item.number}</h3>
                        <StatusBadge label={item.status_label} tone="info" />
                      </div>
                      <div className="grid gap-2 text-sm text-muted">
                        <p className="font-medium text-text">{item.customer_name}</p>
                        <p>{item.address}</p>
                        <div className="flex flex-wrap gap-2">
                          {item.pickup_date ? (
                            <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                              {item.pickup_date}
                            </span>
                          ) : null}
                          <span className="rounded-full bg-[rgba(15,118,110,0.12)] px-3 py-1 text-xs font-semibold text-brand">
                            {item.pickup_time_slot || 'Schedule pending'}
                          </span>
                        </div>
                      </div>
                    </div>
                    <div className="grid gap-2 sm:grid-cols-2">
                      {key === 'pickups' ? (
                        <Button className="w-full">Mark as Collected</Button>
                      ) : (
                        <>
                          <Button className="w-full">Out for Delivery</Button>
                          <Button variant="secondary" className="w-full">
                            Mark Delivered
                          </Button>
                        </>
                      )}
                    </div>
                  </div>
                ))
              ) : (
                <EmptyState
                  title={`No ${key} scheduled`}
                  description={`Once the API is wired, today's ${key} will appear here.`}
                />
              )}
            </div>
          </Card>
        ))}
      </div>

      <Card className="p-4 sm:p-5">
        <div className="space-y-3">
          <h2 className="text-base font-bold sm:text-lg">Offline workflow</h2>
          <p className="text-sm text-muted">
            Installed drivers can reopen the dashboard from the home screen and keep
            the app shell available even when the connection drops. Live status updates
            still need a connection to sync with WordPress.
          </p>
        </div>
      </Card>
    </div>
  );
}
