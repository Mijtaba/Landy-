import { useEffect, useState } from 'react';

export function useAsyncResource(loader, dependencies = []) {
  const [state, setState] = useState({
    data: null,
    error: null,
    loading: true,
  });

  useEffect(() => {
    let active = true;

    async function run() {
      setState({ data: null, error: null, loading: true });

      try {
        const data = await loader();

        if (active) {
          setState({ data, error: null, loading: false });
        }
      } catch (error) {
        if (active) {
          setState({ data: null, error, loading: false });
        }
      }
    }

    run();

    return () => {
      active = false;
    };
  }, dependencies);

  return state;
}
