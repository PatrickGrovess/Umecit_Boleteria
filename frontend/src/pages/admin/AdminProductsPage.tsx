import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { adminApi } from '../../api/admin.api'
import { Button } from '../../components/common/Button'
import { Loading, ErrorBox, EmptyState } from '../../components/common/States'
import { errorMessage, money } from '../../utils/format'
import type { Product } from '../../types'
import { Edit3, PackagePlus, Trash2 } from 'lucide-react'

type Form = { name: string; sku: string; category: string; price: string; description: string; sizes: string; stock: string }
const blank: Form = { name: '', sku: '', category: 'clothing', price: '0.00', description: '', sizes: 'S, M, L, XL', stock: '10' }
function parseVariants(form: Form) { return form.sizes.split(',').map(value => value.trim()).filter(Boolean).map(entry => { const parts = entry.split(':'); const value = parts[0].trim(); const stock = parts.length > 1 ? Number(parts.slice(1).join(':').trim()) : Number(form.stock); return { value, stock } }) }
function formData(form: Form, image: File | null) {
  const data = new FormData()
  data.append('name', form.name); data.append('sku', form.sku); data.append('category', form.category); data.append('price', form.price); data.append('description', form.description); data.append('is_active', '1')
  if (image) data.append('image', image)
  parseVariants(form).forEach((variant, index) => {
    data.append('variants[' + index + '][sku]', form.sku + '-' + variant.value.replace(/[^a-z0-9]/gi, '').toUpperCase())
    data.append('variants[' + index + '][option_name]', form.category === 'clothing' ? 'Talla' : 'Presentación')
    data.append('variants[' + index + '][option_value]', variant.value)
    data.append('variants[' + index + '][stock_quantity]', String(variant.stock))
    data.append('variants[' + index + '][is_active]', '1')
  })
  return data
}

export function AdminProductsPage() {
  const client = useQueryClient()
  const query = useQuery({ queryKey: ['admin-products'], queryFn: adminApi.products })
  const [form, setForm] = useState<Form>(blank)
  const [editing, setEditing] = useState<Product | null>(null)
  const [image, setImage] = useState<File | null>(null)
  const [error, setError] = useState('')
  const reset = () => { setForm(blank); setEditing(null); setImage(null); setError('') }
  const save = useMutation({ mutationFn: () => editing ? adminApi.updateProduct(editing.id, formData(form, image)) : adminApi.createProduct(formData(form, image)), onSuccess: async () => { reset(); await client.invalidateQueries({ queryKey: ['admin-products'] }) }, onError: e => setError(errorMessage(e)) })
  const remove = useMutation({ mutationFn: (id: number) => adminApi.deleteProduct(id), onSuccess: () => client.invalidateQueries({ queryKey: ['admin-products'] }), onError: e => setError(errorMessage(e)) })
  const edit = (product: Product) => {
    const variants = product.variants.filter(variant => variant.is_active !== false)
    setEditing(product)
    setForm({ name: product.name, sku: product.sku, category: product.category, price: product.price, description: product.description || '', sizes: variants.map(variant => variant.option_value + ':' + variant.stock_quantity).join(', '), stock: '0' })
  }
  const field = (key: keyof Form, label: string, type = 'text') => <label className="block text-xs font-bold text-navy">{label}<input required type={type} value={form[key]} onChange={event => setForm({ ...form, [key]: event.target.value })} className="form-input mt-1" /></label>
  if (query.isLoading) return <Loading />
  if (query.isError) return <ErrorBox message="No se pudieron cargar los productos." />
  const products = query.data?.items || []
  return <div><p className="eyebrow">Catálogo</p><h1 className="section-title">PRODUCTOS Y VARIANTES</h1><p className="mt-2 text-sm text-slate-500">Cada talla o presentación mantiene SKU e inventario independientes.</p>
    <section className="mt-6 border border-slate-200 bg-white p-5"><h2 className="font-display text-2xl uppercase text-navy">{editing ? 'Editar producto' : 'Nuevo producto'}</h2>{error && <div className="mt-3"><ErrorBox message={error} /></div>}
      <form onSubmit={event => { event.preventDefault(); save.mutate() }} className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{field('name', 'Nombre')}{field('sku', 'SKU base')}{field('price', 'Precio B/.', 'number')}<label className="block text-xs font-bold text-navy">Categoría<select className="form-input mt-1" value={form.category} onChange={event => setForm({ ...form, category: event.target.value })}><option value="clothing">Ropa</option><option value="accessory">Accesorios</option><option value="other">Otro</option></select></label>
        <label className="block text-xs font-bold text-navy sm:col-span-2">Variantes y stock por talla/presentación<textarea required value={form.sizes} onChange={event => setForm({ ...form, sizes: event.target.value })} className="form-input mt-1" rows={2} placeholder="S:8, M:10, L:4" /><small className="mt-1 block font-normal text-slate-500">Formato: S:8, M:10. Para nuevos artículos puedes omitir :stock y usar el valor predeterminado.</small></label>{field('stock', 'Stock predeterminado para nuevas variantes', 'number')}
        <label className="block text-xs font-bold text-navy sm:col-span-2">Descripción<textarea value={form.description} onChange={event => setForm({ ...form, description: event.target.value })} className="form-input mt-1" rows={2} /></label><label className="block text-xs font-bold text-navy">Imagen<input type="file" accept="image/png,image/jpeg,image/webp" onChange={event => setImage(event.target.files?.[0] || null)} className="form-input mt-1" /></label>
        <div className="flex items-end gap-2"><Button disabled={save.isPending}><PackagePlus size={15} />{save.isPending ? 'Guardando…' : editing ? 'Guardar cambios' : 'Crear producto'}</Button>{editing && <Button type="button" variant="outline" onClick={reset}>Cancelar</Button>}</div>
      </form>
    </section>
    <section className="mt-7"><h2 className="font-display text-2xl uppercase text-navy">Inventario</h2>{products.length ? <div className="mt-3 overflow-x-auto border border-slate-200 bg-white"><table className="w-full min-w-[700px] text-left text-sm"><thead className="bg-[#e8eef6] text-[10px] uppercase tracking-wider text-slate-500"><tr><th className="p-3">Producto</th><th className="p-3">Variantes</th><th className="p-3">Precio base</th><th className="p-3">Stock</th><th className="p-3">Consultas</th><th className="p-3">Acciones</th></tr></thead><tbody>{products.map(product => <tr key={product.id} className="border-t border-slate-100"><td className="p-3 font-bold text-navy">{product.name}<small className="block font-normal text-slate-400">{product.sku}</small></td><td className="p-3">{product.variants.filter(variant => variant.is_active !== false).map(variant => variant.option_value + ' (' + variant.stock_quantity + ')').join(', ')}</td><td className="p-3">{money(product.price)}</td><td className="p-3">{product.stock_quantity}</td><td className="p-3">{product.views_count}</td><td className="p-3"><div className="flex gap-2"><button onClick={() => edit(product)} aria-label={'Editar ' + product.name} className="text-navy"><Edit3 size={16} /></button><button onClick={() => window.confirm('¿Desactivar ' + product.name + '?') && remove.mutate(product.id)} aria-label={'Desactivar ' + product.name} className="text-rose-600"><Trash2 size={16} /></button></div></td></tr>)}</tbody></table></div> : <EmptyState title="Catálogo vacío" description="Agrega el primer artículo para mostrarlo en la tienda." />}</section>
  </div>
}
