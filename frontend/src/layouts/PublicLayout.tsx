import { Outlet } from 'react-router-dom'
import { InstitutionalHeader } from '../components/layout/InstitutionalHeader'
import { ResponsiveFooter } from '../components/layout/ResponsiveFooter'
export function PublicLayout(){return <div className="min-h-screen bg-mist text-ink"><InstitutionalHeader/><main className="min-h-[60vh]"><Outlet/></main><ResponsiveFooter/></div>}
