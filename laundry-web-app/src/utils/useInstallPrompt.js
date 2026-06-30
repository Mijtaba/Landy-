import { useEffect, useMemo, useState } from 'react';

export function useInstallPrompt() {
  const [installEvent, setInstallEvent] = useState(null);

  useEffect(() => {
    function handleBeforeInstallPrompt(event) {
      event.preventDefault();
      setInstallEvent(event);
    }

    window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);

    return () => {
      window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
    };
  }, []);

  const isIos = useMemo(() => {
    if (typeof window === 'undefined') {
      return false;
    }

    return /iphone|ipad|ipod/i.test(window.navigator.userAgent);
  }, []);

  const isStandalone = useMemo(() => {
    if (typeof window === 'undefined') {
      return false;
    }

    return (
      window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true
    );
  }, []);

  async function promptInstall() {
    if (!installEvent) {
      return false;
    }

    await installEvent.prompt();
    const choice = await installEvent.userChoice;

    if (choice?.outcome !== 'accepted') {
      return false;
    }

    setInstallEvent(null);

    return true;
  }

  return {
    canInstall: Boolean(installEvent),
    isIos,
    isStandalone,
    promptInstall,
  };
}
