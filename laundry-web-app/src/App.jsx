import { RouterProvider } from './routes/RouterProvider';
import { AppBootScreen } from './components/AppBootScreen';
import { ConnectivityBanner } from './components/ConnectivityBanner';
import { InstallPromptCard } from './components/InstallPromptCard';

export default function App() {
  return (
    <>
      <AppBootScreen />
      <ConnectivityBanner />
      <InstallPromptCard />
      <RouterProvider />
    </>
  );
}
