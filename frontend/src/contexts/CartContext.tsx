import { createContext, useContext, useEffect, useMemo, useState } from 'react'
import type { Event, Product, TicketType, Variant } from '../types'

export type TicketLine={key:string;kind:'ticket';event_id:number;event_slug:string;event_title:string;event_starts_at:string;event_location:string;ticket_type_id:number;label:string;price:number;quantity:number;available:number}
export type ProductLine={key:string;kind:'product';product_id:number;product_slug:string;variant_id:number;name:string;image_url?:string|null;option:string;price:number;quantity:number;stock:number}
export type CartLine=TicketLine|ProductLine
type CartValue={lines:CartLine[];count:number;subtotal:number;addTicket:(event:Event,type:TicketType,quantity:number)=>void;addProduct:(product:Product,variant:Variant,quantity:number)=>void;setQuantity:(key:string,quantity:number)=>void;remove:(key:string)=>void;clear:()=>void}
const CartContext=createContext<CartValue|null>(null)

export function CartProvider({children}:{children:React.ReactNode}){
  const [lines,setLines]=useState<CartLine[]>(()=>{try{return JSON.parse(localStorage.getItem('umecit-cart')||'[]') as CartLine[]}catch{return []}})
  useEffect(()=>{localStorage.setItem('umecit-cart',JSON.stringify(lines))},[lines])
  const value=useMemo<CartValue>(()=>({lines,count:lines.reduce((n,l)=>n+l.quantity,0),subtotal:lines.reduce((n,l)=>n+l.price*l.quantity,0),
    addTicket:(event,type,quantity)=>setLines(current=>{const key=`ticket:${event.id}:${type.id}`;const found=current.find(l=>l.key===key) as TicketLine|undefined;const line:TicketLine={key,kind:'ticket',event_id:event.id,event_slug:event.slug,event_title:event.title,event_starts_at:event.starts_at,event_location:event.location,ticket_type_id:type.id,label:type.name,price:Number(type.price),quantity:(found?.quantity||0)+quantity,available:type.available};return found?current.map(l=>l.key===key?line:l):[...current,line]}),
    addProduct:(product,variant,quantity)=>setLines(current=>{const key=`product:${variant.id}`;const found=current.find(l=>l.key===key) as ProductLine|undefined;const line:ProductLine={key,kind:'product',product_id:product.id,product_slug:product.slug,variant_id:variant.id,name:product.name,image_url:product.image_url,option:`${variant.option_name} ${variant.option_value}`,price:Number(variant.price||product.price),quantity:(found?.quantity||0)+quantity,stock:variant.stock_quantity};return found?current.map(l=>l.key===key?line:l):[...current,line]}),
    setQuantity:(key,quantity)=>setLines(current=>current.map(l=>l.key===key?{...l,quantity}:l)),remove:(key)=>setLines(current=>current.filter(l=>l.key!==key)),clear:()=>setLines([])}),[lines])
  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}
export function useCart(){const value=useContext(CartContext);if(!value)throw new Error('useCart debe usarse dentro de CartProvider');return value}
