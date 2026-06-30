import { useEffect, useState } from 'react';

export function AppBootScreen() {
  const [visible, setVisible] = useState(true);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setVisible(false);
    }, 900);

    return () => window.clearTimeout(timer);
  }, []);

  if (!visible) {
    return null;
  }

  return (
    <div className="app-boot-screen" aria-hidden="true">
      <div className="app-boot-screen__card">
        <span className="app-boot-screen__badge">Offline Friendly</span>
        <h2>Laundry Service App</h2>
        <p>Loading saved assets and reconnecting to your latest workspace.</p>
      </div>
    </div>
  );
}
