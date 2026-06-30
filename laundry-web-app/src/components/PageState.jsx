import { Button } from './Button';
import { Card } from './Card';

export function LoadingState({ label = 'Loading...' }) {
  return (
    <Card className="p-8">
      <div className="space-y-3">
        <div className="h-2 w-20 animate-pulse rounded-full bg-slate-200" />
        <div className="h-8 w-48 animate-pulse rounded-full bg-slate-200" />
        <p className="text-sm text-muted">{label}</p>
      </div>
    </Card>
  );
}

export function EmptyState({ title, description, action }) {
  return (
    <Card className="p-8">
      <div className="space-y-3">
        <h3 className="text-lg font-bold text-text">{title}</h3>
        <p className="max-w-xl text-sm text-muted">{description}</p>
        {action ? <div>{action}</div> : null}
      </div>
    </Card>
  );
}

export function ErrorState({ title = 'Something went wrong.', onRetry }) {
  return (
    <Card className="p-8">
      <div className="space-y-3">
        <h3 className="text-lg font-bold text-danger">{title}</h3>
        <p className="text-sm text-muted">
          We could not load this section from the WordPress plugin API.
        </p>
        {onRetry ? <Button onClick={onRetry}>Try Again</Button> : null}
      </div>
    </Card>
  );
}
