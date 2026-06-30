import { Card } from './Card';

export function StatCard({ label, value, hint, tone = 'text-text' }) {
  return (
    <Card className="p-5">
      <div className="space-y-2">
        <p className="text-sm font-medium text-muted">{label}</p>
        <p className={`text-3xl font-extrabold ${tone}`}>{value}</p>
        {hint ? <p className="text-sm text-muted">{hint}</p> : null}
      </div>
    </Card>
  );
}
