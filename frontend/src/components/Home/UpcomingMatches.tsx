import {Link} from 'react-router-dom'
import type {Event} from '../../types'
import {MatchCard} from './MatchCard'
import {Button} from '../common/Button'
import {EmptyState} from '../common/States'
export function UpcomingMatches({events}:{events:Event[]}){return <section className="bg-[#edf3fa] px-4 py-14 sm:px-8 lg:py-20"><div className="mx-auto max-w-7xl"><div className="mb-7 flex flex-wrap items-end justify-between gap-4"><div><p className="eyebrow">Lo que viene</p><h2 className="section-title">PRÓXIMOS EVENTOS</h2><p className="mt-1 text-sm text-slate-500">Deporte, cultura y experiencias académicas.</p></div><Link to="/events"><Button variant="outline" size="sm">Ver calendario completo</Button></Link></div>{events.length?<div className="grid gap-3">{events.slice(0,5).map(event=><MatchCard key={event.id} event={event}/>)}</div>:<EmptyState title="No hay eventos publicados todavía" description="Cuando la administración publique eventos aparecerán aquí."/>}</div></section>}
