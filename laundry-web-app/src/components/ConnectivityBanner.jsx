import { useOnlineStatus } from '../utils/useOnlineStatus';

export function ConnectivityBanner() {
  const isOnline = useOnlineStatus();

  if (isOnline) {
    return null;
  }

  return (
    <div className="connectivity-banner" role="status">
      You are offline. Saved screens stay available, and live WooCommerce data will
      refresh when the connection returns.
    </div>
  );
}
