import { laundryApi } from '../../api/laundry';
import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../../components/PageState';
import { SectionHeader } from '../../components/SectionHeader';
import { useAsyncResource } from '../../utils/useAsyncResource';

export function PublicHomePage() {
  const { data, error, loading } = useAsyncResource(
    () => laundryApi.getPublicContent(),
    []
  );

  if (loading) return <LoadingState label="Loading public website..." />;
  if (error) return <ErrorState onRetry={() => window.location.reload()} />;

  return (
    <div className="space-y-6">
      <SectionHeader
        eyebrow="Public"
        title={'Laundry booking website'}
        description={
          data?.namespace
            ? `API base is live at ${data.namespace}. The public site shell is ready to connect to your booking content.`
            :
          'This page is ready to be connected to the existing static website design and live plugin endpoints.'
        }
        action={<Button>Book pickup</Button>}
      />

      <Card className="p-8">
        {data ? (
          <div className="grid gap-4 md:grid-cols-3">
            {[
              { title: 'API Namespace', description: data.namespace || 'Not available' },
              { title: 'Customer Orders', description: data.routes?.customer_orders || 'Disabled' },
              { title: 'Driver Jobs', description: data.routes?.driver_jobs || 'Disabled' },
            ].map((feature) => (
              <div key={feature.title} className="rounded-panel border border-line p-4">
                <h3 className="font-bold">{feature.title}</h3>
                <p className="mt-2 break-all text-sm text-muted">{feature.description}</p>
              </div>
            ))}
          </div>
        ) : (
          <EmptyState
            title="No public content yet"
            description="The website shell is ready; API content can be connected once the plugin exposes it."
          />
        )}
      </Card>
    </div>
  );
}
