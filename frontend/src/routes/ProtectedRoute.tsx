import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '../contexts/AuthContext'
import { Loading } from '../components/common/States'
export function ProtectedRoute(){const {user,loading}=useAuth();const location=useLocation();if(loading)return <Loading label="Verificando sesión"/>;return user?<Outlet/>:<Navigate to="/login" state={{from:location.pathname}} replace/>}
