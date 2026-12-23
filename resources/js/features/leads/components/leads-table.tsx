import { Button } from '@/components/ui/button';
import { router } from '@inertiajs/react';
import { flexRender, useTable, type PaginationState, type SortingState } from '@tanstack/react-table';
import { useMemo, useState } from 'react';
import { PAGE_SIZE } from '../constants';
import { useLeadFilters } from '../hooks/use-lead-filters';
import { leadTableFeatures } from '../table-features';
import { type Lead, type LeadEstado } from '../types';
import { getColumns } from './columns';
import { LeadsFilters } from './leads-filters';

interface Props {
    leads: Lead[];
    estados: LeadEstado[];
}

export function LeadsTable({ leads, estados }: Props) {
    const [filters, setFilters] = useLeadFilters();
    const [sorting, setSorting] = useState<SortingState>([]);

    const ciudades = useMemo(
        () => [...new Set(leads.map((l) => l.ciudad).filter((c): c is string => !!c))].sort(),
        [leads],
    );

    const filtered = useMemo(() => {
        const q = filters.q.trim().toLowerCase();

        return leads.filter((lead) => {
            if (filters.ciudad && lead.ciudad !== filters.ciudad) return false;
            if (filters.estado && lead.estado !== filters.estado) return false;
            if (!q) return true;

            return [lead.nombre, lead.telefono, lead.telefono_adicional, lead.correo, lead.direccion].some((v) =>
                v?.toLowerCase().includes(q),
            );
        });
    }, [leads, filters.q, filters.ciudad, filters.estado]);

    const pageCount = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    const pageIndex = Math.max(1, Math.min(filters.page, pageCount)) - 1;
    const pagination: PaginationState = { pageIndex, pageSize: PAGE_SIZE };

    const columns = useMemo(
        () =>
            getColumns({
                estados,
                onEstadoChange: (lead, estado) =>
                    router.patch(`/leads/${lead.id}`, { estado }, { preserveScroll: true, preserveState: true, only: ['leads'] }),
            }),
        [estados],
    );

    const table = useTable({
        features: leadTableFeatures,
        columns,
        data: filtered,
        state: { sorting, pagination },
        onSortingChange: setSorting,
        onPaginationChange: (updater) => {
            const next = typeof updater === 'function' ? updater(pagination) : updater;
            setFilters({ page: next.pageIndex + 1 });
        },
        autoResetPageIndex: false,
    });

    return (
        <div className="space-y-4">
            <LeadsFilters ciudades={ciudades} estados={estados} />

            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-left text-sm">
                    <thead className="bg-muted/50 text-muted-foreground">
                        {table.getHeaderGroups().map((group) => (
                            <tr key={group.id}>
                                {group.headers.map((header) => (
                                    <th key={header.id} className="px-4 py-3 font-medium">
                                        {header.column.getCanSort() ? (
                                            <button
                                                type="button"
                                                onClick={header.column.getToggleSortingHandler()}
                                                className="inline-flex items-center gap-1"
                                            >
                                                {flexRender(header.column.columnDef.header, header.getContext())}
                                                {{ asc: '↑', desc: '↓' }[header.column.getIsSorted() as string] ?? null}
                                            </button>
                                        ) : (
                                            flexRender(header.column.columnDef.header, header.getContext())
                                        )}
                                    </th>
                                ))}
                            </tr>
                        ))}
                    </thead>
                    <tbody>
                        {table.getRowModel().rows.length ? (
                            table.getRowModel().rows.map((row) => (
                                <tr key={row.id} className="border-t">
                                    {row.getAllCells().map((cell) => (
                                        <td key={cell.id} className="px-4 py-3">
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan={columns.length} className="px-4 py-10 text-center text-muted-foreground">
                                    No hay empresas con esos filtros.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <div className="flex items-center justify-between text-sm text-muted-foreground">
                <span>
                    {filtered.length} de {leads.length} empresas · Página {pageIndex + 1} de {pageCount}
                </span>
                <div className="flex gap-2">
                    <Button variant="outline" size="sm" onClick={() => table.previousPage()} disabled={!table.getCanPreviousPage()}>
                        Anterior
                    </Button>
                    <Button variant="outline" size="sm" onClick={() => table.nextPage()} disabled={!table.getCanNextPage()}>
                        Siguiente
                    </Button>
                </div>
            </div>
        </div>
    );
}
