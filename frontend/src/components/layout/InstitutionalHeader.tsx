import { useState } from 'react'
import { Link, NavLink, useNavigate } from 'react-router-dom'
import { Menu, ShoppingCart, UserRound, X } from 'lucide-react'
import { useAuth } from '../../contexts/AuthContext'
import { useCart } from '../../contexts/CartContext'
import { Button } from '../common/Button'

export function InstitutionalHeader(){
 const [open,setOpen]=useState(false);const {user,logout}=useAuth();const {count}=useCart();const navigate=useNavigate()
 const links=[['Eventos','/events'],['UMECIT FC','/events?category=sports'],['Tienda','/shop']]
 return <>
  <div className="bg-[#071838] px-4 py-1.5 text-[11px] text-blue-100"><div className="mx-auto flex max-w-7xl justify-between"><span>Proyecto académico · datos de demostración</span><span className="hidden sm:block">Ayuda · Experiencia universitaria</span></div></div>
  <header className="sticky top-0 z-40 border-b border-white/10 bg-navy text-white shadow-lg shadow-navy/10">
   <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 lg:px-8">
    <Link to="/" className="flex items-center gap-3" aria-label="UMECIT Experience, inicio"><img src="/images/teams/umecit.png" alt="" className="h-11 w-11 rounded-full bg-cyan object-contain p-1"/><span className="leading-tight"><strong className="block font-display text-xl tracking-wide">UMECIT <span className="text-cyan">EXPERIENCE</span></strong><small className="text-[10px] uppercase tracking-[.22em] text-blue-200">Comunidad · eventos · tienda</small></span></Link>
    <nav className="hidden items-center gap-1 lg:flex">{links.map(([label,to])=><NavLink key={label} to={to} className={({isActive})=>`rounded-sm px-4 py-3 text-xs font-extrabold uppercase tracking-wider transition ${isActive?'bg-cyan text-navy':'text-white/85 hover:bg-white/10'}`}>{label}</NavLink>)}{user?.role==='admin'&&<NavLink to="/admin" className="rounded-sm px-4 py-3 text-xs font-bold text-white/85 hover:bg-white/10">Administración</NavLink>}</nav>
    <div className="hidden items-center gap-2 lg:flex"><Link to="/cart" className="relative rounded-sm border border-white/20 px-3 py-2.5 text-sm font-bold hover:border-cyan"><ShoppingCart size={17} className="inline"/><span className="ml-2">Carrito · {count}</span></Link>{user?<div className="ml-2 flex items-center gap-2"><Link to={user.role==='admin'?'/admin':'/account'} className="text-xs text-blue-100 hover:text-cyan">{user.name.split(' ')[0]}</Link><button className="text-xs text-blue-100 underline" onClick={async()=>{await logout();navigate('/')}}>Salir</button></div>:<Link to="/login"><Button size="sm" variant="outline" className="border-white text-white hover:bg-cyan hover:text-navy"><UserRound size={15}/> Ingresar</Button></Link>}</div>
    <button onClick={()=>setOpen(!open)} aria-label={open?'Cerrar menú':'Abrir menú'} className="rounded p-2 hover:bg-white/10 lg:hidden">{open?<X/>:<Menu/>}</button>
   </div>
   {open&&<nav className="border-t border-white/10 px-4 pb-4 lg:hidden"><div className="grid gap-1 pt-3">{links.map(([label,to])=><Link onClick={()=>setOpen(false)} key={label} to={to} className="rounded px-3 py-3 text-sm font-bold hover:bg-white/10">{label}</Link>)}<Link onClick={()=>setOpen(false)} to="/cart" className="flex items-center gap-2 px-3 py-3"><ShoppingCart size={16}/> Carrito ({count})</Link>{user?<Link to="/account" className="px-3 py-3">Mi cuenta · {user.name}</Link>:<Link to="/login" className="px-3 py-3">Ingresar</Link>}</div></nav>}
  </header>
 </>
}
