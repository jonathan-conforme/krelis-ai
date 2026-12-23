import { Input } from '@/components/ui/input';
import { ESTADO_LABELS } from '../constants';
import { useLeadFilters } from '../hooks/use-lead-filters';
import { type LeadEstado } from '../../../types';

interface Props {
    ciudades: string[];
    estados: LeadEstado[];
}

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring';

export function LeadsFilters({ ciudades, estados }: Props) {
    const [filters, setFilters] = useLeadFilters();
    const hasFilters = filters.q || filters.ciudad || filters.estado;

    return (
        <div className="flex flex-wrap items-center gap-3">
            <Input
                placeholder="Buscar empresa, teléfono o correo…"
                value={filters.q}
                onChange={(e) => setFilters({ q: e.target.value, page: 1 })}
                className="max-w-xs"
            />

            <select
                value={filters.ciudad}
                onChange={(e) => setFilters({ ciudad: e.target.value, page: 1 })}
                className={selectClass}
            >
                <option value="">Todas las ciudades</option>
                {ciudades.map((ciudad) => (
                    <option key={ciudad} value={ciudad}>
                        {ciudad}
                    </option>
                ))}
            </select>

            <select
                value={filters.estado}
                onChange={(e) => setFilters({ estado: e.target.value, page: 1 })}
                className={selectClass}
            >
                <option value="">Todos los estados</option>
                {estados.map((estado) => (
                    <option key={estado} value={estado}>
                        {ESTADO_LABELS[estado]}
                    </option>
                ))}
            </select>

            {hasFilters && (
                <button
                    type="button"
                    onClick={() => setFilters({ q: '', ciudad: '', estado: '', page: 1 })}
                    className="text-sm text-muted-foreground underline"
                >
                    Limpiar
                </button>
            )}
        </div>
    );
}
