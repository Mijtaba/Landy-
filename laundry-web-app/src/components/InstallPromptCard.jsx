import { Button } from './Button';
import { useInstallPrompt } from '../utils/useInstallPrompt';

export function InstallPromptCard() {
  const { canInstall, isIos, isStandalone, promptInstall } = useInstallPrompt();

  if (isStandalone) {
    return null;
  }

  if (!canInstall && !isIos) {
    return null;
  }

  return (
    <div className="install-prompt-card">
      <div className="install-prompt-card__content">
        <p className="install-prompt-card__eyebrow">Install App</p>
        <h2>Keep Laundry Service on the home screen</h2>
        <p>
          Install the app for quicker launch, a full-screen layout, and better offline
          startup behavior on driver phones and customer devices.
        </p>
      </div>
      <div className="install-prompt-card__actions">
        {canInstall ? (
          <Button onClick={promptInstall}>Install</Button>
        ) : (
          <p className="text-sm text-muted">
            On iPhone or iPad, use Share then <strong>Add to Home Screen</strong>.
          </p>
        )}
      </div>
    </div>
  );
}
