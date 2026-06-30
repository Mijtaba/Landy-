import { createRoutesFromElements, Route, useRoutes } from 'react-router-dom';
import { routeConfig } from './routeConfig';

function renderRoutes(routes) {
  return routes.map((route) => (
    <Route key={route.path || 'index'} path={route.path} element={route.element}>
      {route.index ? <Route index element={route.element} /> : null}
      {route.children ? renderRoutes(route.children) : null}
    </Route>
  ));
}

function AppRoutes() {
  return useRoutes(routeConfig);
}

export function RouterProvider() {
  return <AppRoutes />;
}
