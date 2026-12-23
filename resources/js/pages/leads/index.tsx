import { LeadsTable } from '@/features/leads/components/leads-table';
import { type Lead, type LeadEstado } from '@/features/leads/types';
import { CreateLeadDialog } from '@/features/leads/components/create-lead-dialog';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { SearchLeadsDialog } from '@/features/leads/components/search-leads-dialog';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Leads', href: '/leads' }];

interface Props {
    leads: Lead[];
    estados: LeadEstado[];
}

export default function LeadsIndex({ leads, estados }: Props) {
    return (
       <AppLayout breadcrumbs={breadcrumbs}>
    <Head title="Leads" />
    <div className="space-y-4 p-4">
        <div className="flex items-center justify-between">
            <h1 className="text-xl font-semibold">Empresas de agua</h1>
             <SearchLeadsDialog />
            <CreateLeadDialog />
        </div>
        <LeadsTable leads={leads} estados={estados} />
    </div>
</AppLayout>
    );
}
