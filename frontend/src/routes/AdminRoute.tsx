import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from '../contexts/AuthContext'
export function AdminRoute(){const {user}=useAuth();return user?.role==='admin'?<Outlet/>:<Navigate to="/" replace/>}
