import { Navigate } from 'react-router-dom';
import { AppShell } from '../layouts/AppShell';
import { AdminDashboardPage } from '../pages/admin/AdminDashboardPage';
import { OrdersPage } from '../pages/admin/OrdersPage';
import { PricingPage } from '../pages/admin/PricingPage';
import { CustomerDashboardPage } from '../pages/customer/CustomerDashboardPage';
import { DriverDashboardPage } from '../pages/driver/DriverDashboardPage';
import { PublicHomePage } from '../pages/public/PublicHomePage';

export const routeConfig = [
  {
    path: '/',
    element: <AppShell />,
    children: [
      { index: true, element: <Navigate to="/admin" replace /> },
      { path: 'admin', element: <AdminDashboardPage /> },
      { path: 'admin/orders', element: <OrdersPage /> },
      { path: 'admin/pricing', element: <PricingPage /> },
      { path: 'customer', element: <CustomerDashboardPage /> },
      { path: 'driver', element: <DriverDashboardPage /> },
      { path: 'public', element: <PublicHomePage /> },
    ],
  },
];
