import { createContext, useContext, useEffect, useMemo, useState } from 'react'
import { authApi } from '../api/auth.api'
import type { User } from '../types'

type AuthValue = { user: User | null; loading: boolean; login: (email:string,password:string)=>Promise<User>; register:(name:string,email:string,password:string,confirmation:string)=>Promise<User>; logout:()=>Promise<void>; refresh:()=>Promise<void> }
const AuthContext = createContext<AuthValue | null>(null)

export function AuthProvider({children}:{children:React.ReactNode}) {
  const [user,setUser] = useState<User|null>(null)
  const [loading,setLoading] = useState(true)
  const refresh = async () => { try { setUser(await authApi.me()) } catch { setUser(null) } finally { setLoading(false) } }
  useEffect(()=>{ void refresh() },[])
  const value = useMemo<AuthValue>(()=>({user,loading,refresh,login:async(email,password)=>{const next=await authApi.login(email,password);setUser(next);return next},register:async(name,email,password,confirmation)=>{const next=await authApi.register(name,email,password,confirmation);setUser(next);return next},logout:async()=>{await authApi.logout();setUser(null)}}),[user,loading])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
export function useAuth(){ const value=useContext(AuthContext); if(!value) throw new Error('useAuth debe usarse dentro de AuthProvider'); return value }
