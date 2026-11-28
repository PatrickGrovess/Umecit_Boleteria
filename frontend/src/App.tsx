import { lazy, Suspense } from 'react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { BrowserRouter, Route, Routes } from 'react-router-dom'
import { AuthProvider } from './contexts/AuthContext'
import { CartProvider } from './contexts/CartContext'
import { PublicLayout } from './layouts/PublicLayout'
import { ProtectedRoute } from './routes/ProtectedRoute'
import { AdminRoute } from './routes/AdminRoute'
import { AdminLayout } from './layouts/AdminLayout'

const HomePage = lazy(() => import('./pages/public/HomePage').then(module => ({ default: module.HomePage })))
const EventsPage = lazy(() => import('./pages/public/EventsPage').then(module => ({ default: module.EventsPage })))
const EventDetailPage = lazy(() => import('./pages/public/EventDetailPage').then(module => ({ default: module.EventDetailPage })))
const ShopPage = lazy(() => import('./pages/public/ShopPage').then(module => ({ default: module.ShopPage })))
const ProductDetailPage = lazy(() => import('./pages/public/ProductDetailPage').then(module => ({ default: module.ProductDetailPage })))
const CartPage = lazy(() => import('./pages/public/CartPage').then(module => ({ default: module.CartPage })))
const LoginPage = lazy(() => import('./pages/auth/LoginPage').then(module => ({ default: module.LoginPage })))
const RegisterPage = lazy(() => import('./pages/auth/RegisterPage').then(module => ({ default: module.RegisterPage })))
const AccountPage = lazy(() => import('./pages/account/AccountPage').then(module => ({ default: module.AccountPage })))
const MyTicketsPage = lazy(() => import('./pages/account/MyTicketsPage').then(module => ({ default: module.MyTicketsPage })))
const OrdersPage = lazy(() => import('./pages/account/OrdersPage').then(module => ({ default: module.OrdersPage })))
const ReservationPage = lazy(() => import('./pages/account/ReservationPage').then(module => ({ default: module.ReservationPage })))
const OrderConfirmationPage = lazy(() => import('./pages/account/OrderConfirmationPage').then(module => ({ default: module.OrderConfirmationPage })))
const AdminDashboardPage = lazy(() => import('./pages/admin/AdminDashboardPage').then(module => ({ default: module.AdminDashboardPage })))
const AdminEventsPage = lazy(() => import('./pages/admin/AdminEventsPage').then(module => ({ default: module.AdminEventsPage })))
const AdminProductsPage = lazy(() => import('./pages/admin/AdminProductsPage').then(module => ({ default: module.AdminProductsPage })))
const AdminOrdersPage = lazy(() => import('./pages/admin/AdminOrdersPage').then(module => ({ default: module.AdminOrdersPage })))
const AdminAccessPage = lazy(() => import('./pages/admin/AdminAccessPage').then(module => ({ default: module.AdminAccessPage })))
const AdminUsersPage = lazy(() => import('./pages/admin/AdminUsersPage').then(module => ({ default: module.AdminUsersPage })))

const queryClient = new QueryClient({ defaultOptions: { queries: { staleTime: 30_000, retry: 1, refetchOnWindowFocus: false }, mutations: { retry: 0 } } })
function AppRoutes() {
  return <Suspense fallback={<div className="grid min-h-[50vh] place-items-center text-sm font-bold text-navy">Cargando UMECIT Experience…</div>}><Routes>
    <Route element={<PublicLayout />}>
      <Route index element={<HomePage />} /><Route path="events" element={<EventsPage />} /><Route path="events/:slug" element={<EventDetailPage />} />
      <Route path="shop" element={<ShopPage />} /><Route path="shop/:slug" element={<ProductDetailPage />} /><Route path="cart" element={<CartPage />} />
      <Route path="login" element={<LoginPage />} /><Route path="register" element={<RegisterPage />} />
      <Route element={<ProtectedRoute />}>
        <Route path="account" element={<AccountPage />} /><Route path="account/tickets" element={<MyTicketsPage />} /><Route path="account/orders" element={<OrdersPage />} />
        <Route path="reservation/:group" element={<ReservationPage />} /><Route path="orders/:orderId/confirmation" element={<OrderConfirmationPage />} />
        <Route element={<AdminRoute />}><Route element={<AdminLayout />}>
          <Route path="admin" element={<AdminDashboardPage />} /><Route path="admin/events" element={<AdminEventsPage />} />
          <Route path="admin/products" element={<AdminProductsPage />} /><Route path="admin/orders" element={<AdminOrdersPage />} />
          <Route path="admin/access" element={<AdminAccessPage />} /><Route path="admin/users" element={<AdminUsersPage />} />
        </Route></Route>
      </Route>
    </Route>
  </Routes></Suspense>
}
export default function App() {
  return <QueryClientProvider client={queryClient}><AuthProvider><CartProvider><BrowserRouter><AppRoutes /></BrowserRouter></CartProvider></AuthProvider></QueryClientProvider>
}
