import { FormEvent, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { parseAsString, useQueryStates } from 'nuqs';
import {
    Code2,
    ExternalLink,
    GraduationCap,
    Radar,
    RefreshCw,
    Search,
    X,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';

interface JobItem {
    id: number;
    title: string;
    company: string | null;
    location: string | null;
    remote: boolean;
    url: string;
    source: string;
    category: string;
    score: number;
    status: string;
    notes: string | null;
    posted_at: string | null;
}

interface Option {
    value: string;
    label: string;
}

interface PaginatedJobs {
    data: JobItem[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    jobs: PaginatedJobs;
    statuses: Option[];
    categories: Option[];
}

function scoreVariant(score: number): 'default' | 'secondary' | 'destructive' {
    if (score >= 75) return 'default';
    if (score >= 55) return 'secondary';
    return 'destructive';
}

function isTeaching(category: string): boolean {
    return category.toLowerCase().includes('teach');
}

function statusClasses(status: string): string {
    const s = status.toLowerCase();

    if (s.includes('new') || s.includes('nuevo')) {
        return 'border-sky-300 bg-sky-100 text-sky-800 dark:border-sky-700 dark:bg-sky-900/40 dark:text-sky-200';
    }
    if (s.includes('saved') || s.includes('guard')) {
        return 'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-700 dark:bg-amber-900/40 dark:text-amber-200';
    }
    if (s.includes('applied') || s.includes('postul')) {
        return 'border-indigo-300 bg-indigo-100 text-indigo-800 dark:border-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200';
    }
    if (s.includes('interview') || s.includes('entrevist')) {
        return 'border-violet-300 bg-violet-100 text-violet-800 dark:border-violet-700 dark:bg-violet-900/40 dark:text-violet-200';
    }
    if (s.includes('offer') || s.includes('ofert') || s.includes('hired') || s.includes('acept')) {
        return 'border-emerald-300 bg-emerald-100 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200';
    }
    if (s.includes('reject') || s.includes('rechaz') || s.includes('discard') || s.includes('descart') || s.includes('ignor')) {
        return 'border-rose-300 bg-rose-100 text-rose-800 dark:border-rose-700 dark:bg-rose-900/40 dark:text-rose-200';
    }

    return 'border-input bg-background text-foreground';
}

export default function JobsIndex({ jobs, statuses, categories }: Props) {
    const [loading, setLoading] = useState(false);
    const [fetching, setFetching] = useState(false);
    const [filters, setFilters] = useQueryStates(
        {
            q: parseAsString.withDefault(''),
            location: parseAsString.withDefault(''),
            category: parseAsString.withDefault(''),
            status: parseAsString.withDefault(''),
            source: parseAsString.withDefault(''),
            min_score: parseAsString.withDefault(''),
            sort: parseAsString.withDefault('score'),
        },
        { shallow: true },
    );

    const [draft, setDraft] = useState({
        q: filters.q,
        location: filters.location,
        category: filters.category,
        status: filters.status,
        source: filters.source,
        min_score: filters.min_score,
        sort: filters.sort,
    });

    const executeSearch = (next: typeof draft) => {
        setFilters(next);
        setLoading(true);
        const query = Object.fromEntries(
            Object.entries(next).filter(([, v]) => v !== ''),
        );
        router.get('/jobs', query, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setLoading(false),
        });
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        executeSearch(draft);
    };

    const handleClear = () => {
        const empty = {
            q: '',
            location: '',
            category: '',
            status: '',
            source: '',
            min_score: '',
            sort: 'score',
        };
        setDraft(empty);
        executeSearch(empty);
    };

    const handleCategoryTab = (value: string) => {
        const next = { ...draft, category: value };
        setDraft(next);
        executeSearch(next);
    };

    const handleFetchJobs = () => {
        setFetching(true);
        router.post(
            '/jobs/fetch',
            {},
            {
                preserveScroll: true,
                onFinish: () => setFetching(false),
            },
        );
    };

    const handleStatusChange = (id: number, status: string) => {
        router.patch(
            `/jobs/${id}`,
            { status },
            { preserveScroll: true, preserveState: true },
        );
    };

    const teachingOption = categories.find((c) => isTeaching(c.value));
    const fullstackOption = categories.find((c) => !isTeaching(c.value));

    return (
        <AppLayout>
            <Head title="Job Radar" />
            <div className="space-y-4 p-6">
                {/* Encabezado */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                        <Radar className="h-5 w-5" />
                        <h1 className="text-2xl font-semibold">Job Radar</h1>
                        <Badge variant="secondary">{jobs.total} ofertas</Badge>
                    </div>

                    <Button
                        type="button"
                        variant="default"
                        onClick={handleFetchJobs}
                        disabled={fetching}
                    >
                        <RefreshCw
                            className={`mr-2 h-4 w-4 ${fetching ? 'animate-spin' : ''}`}
                        />
                        {fetching
                            ? 'Recolectando...'
                            : 'Traer nuevas vacantes'}
                    </Button>
                </div>

                {/* Pestañas rápidas por categoría */}
                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant={draft.category === '' ? 'default' : 'outline'}
                        onClick={() => handleCategoryTab('')}
                    >
                        Todas
                    </Button>

                    {fullstackOption && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                handleCategoryTab(fullstackOption.value)
                            }
                            className={
                                draft.category === fullstackOption.value
                                    ? 'border-blue-600 bg-blue-600 text-white hover:bg-blue-700 hover:text-white'
                                    : 'border-blue-200 text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-blue-950/50'
                            }
                        >
                            <Code2 className="mr-1.5 h-4 w-4" />
                            {fullstackOption.label}
                        </Button>
                    )}

                    {teachingOption && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                handleCategoryTab(teachingOption.value)
                            }
                            className={
                                draft.category === teachingOption.value
                                    ? 'border-purple-600 bg-purple-600 text-white hover:bg-purple-700 hover:text-white'
                                    : 'border-purple-200 text-purple-700 hover:bg-purple-50 dark:border-purple-800 dark:text-purple-300 dark:hover:bg-purple-950/50'
                            }
                        >
                            <GraduationCap className="mr-1.5 h-4 w-4" />
                            {teachingOption.label}
                        </Button>
                    )}
                </div>

                {/* Filtros de búsqueda */}
                <form
                    onSubmit={handleSubmit}
                    className="grid grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-6"
                >
                    <Input
                        placeholder="Buscar título o empresa..."
                        value={draft.q}
                        onChange={(e) =>
                            setDraft({ ...draft, q: e.target.value })
                        }
                        className="md:col-span-2"
                    />
                    <Input
                        placeholder="País o ubicación (ej. Ecuador)"
                        value={draft.location}
                        onChange={(e) =>
                            setDraft({ ...draft, location: e.target.value })
                        }
                    />
                    <select
                        value={draft.category}
                        onChange={(e) =>
                            setDraft({ ...draft, category: e.target.value })
                        }
                        className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    >
                        <option value="">Todas las categorías</option>
                        {categories.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
                            </option>
                        ))}
                    </select>
                    <select
                        value={draft.status}
                        onChange={(e) =>
                            setDraft({ ...draft, status: e.target.value })
                        }
                        className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    >
                        <option value="">Todos los estados</option>
                        {statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="number"
                        placeholder="Score mín."
                        value={draft.min_score}
                        onChange={(e) =>
                            setDraft({ ...draft, min_score: e.target.value })
                        }
                    />

                    <div className="flex flex-wrap items-center gap-2 md:col-span-6">
                        <select
                            value={draft.sort}
                            onChange={(e) =>
                                setDraft({ ...draft, sort: e.target.value })
                            }
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        >
                            <option value="score">Ordenar por score</option>
                            <option value="posted_at">Ordenar por fecha</option>
                        </select>

                        <Button type="submit" disabled={loading}>
                            <Search className="mr-2 h-4 w-4" />
                            {loading ? 'Buscando...' : 'Buscar vacantes'}
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            onClick={handleClear}
                            disabled={loading}
                        >
                            <X className="mr-2 h-4 w-4" />
                            Limpiar
                        </Button>

                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            onClick={() => {
                                const next = { ...draft, location: 'Ecuador' };
                                setDraft(next);
                                executeSearch(next);
                            }}
                        >
                            Solo Ecuador
                        </Button>
                    </div>
                </form>

                {/* Tabla de resultados */}
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Score</th>
                                <th className="px-4 py-3 font-medium">
                                    Categoría
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Título
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Empresa
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Ubicación
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Fuente
                                </th>
                                <th className="px-4 py-3 font-medium">Fecha</th>
                                <th className="px-4 py-3 font-medium">
                                    Estado
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {loading ? (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Cargando ofertas...
                                    </td>
                                </tr>
                            ) : jobs.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No se encontraron ofertas con esos
                                        filtros.
                                    </td>
                                </tr>
                            ) : (
                                jobs.data.map((job) => {
                                    const teaching = isTeaching(job.category);
                                    return (
                                        <tr
                                            key={job.id}
                                            className={`border-b border-l-4 last:border-b-0 ${
                                                teaching
                                                    ? 'border-l-purple-500 bg-purple-50/40 hover:bg-purple-50/80 dark:bg-purple-950/15 dark:hover:bg-purple-950/30'
                                                    : 'border-l-blue-500 hover:bg-blue-50/40 dark:hover:bg-blue-950/20'
                                            }`}
                                        >
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={scoreVariant(
                                                        job.score,
                                                    )}
                                                >
                                                    {job.score}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        teaching
                                                            ? 'border-purple-300 bg-purple-100 text-purple-800 dark:border-purple-700 dark:bg-purple-900/40 dark:text-purple-200'
                                                            : 'border-blue-300 bg-blue-100 text-blue-800 dark:border-blue-700 dark:bg-blue-900/40 dark:text-blue-200'
                                                    }
                                                >
                                                    {teaching ? (
                                                        <GraduationCap className="mr-1 h-3 w-3" />
                                                    ) : (
                                                        <Code2 className="mr-1 h-3 w-3" />
                                                    )}
                                                    {teaching
                                                        ? 'Docencia'
                                                        : 'Desarrollo'}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <a
                                                    href={job.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center gap-1 font-medium hover:underline"
                                                >
                                                    {job.title}
                                                    <ExternalLink className="h-3.5 w-3.5 shrink-0 opacity-60" />
                                                </a>
                                            </td>
                                            <td className="px-4 py-3">
                                                {job.company ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span>
                                                    {job.location ?? '—'}
                                                    {job.remote && (
                                                        <Badge
                                                            variant="outline"
                                                            className="ml-2"
                                                        >
                                                            Remoto
                                                        </Badge>
                                                    )}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="text-xs uppercase text-muted-foreground">
                                                    {job.source}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                {job.posted_at
                                                    ? new Date(
                                                          job.posted_at,
                                                      ).toLocaleDateString(
                                                          'es-EC',
                                                      )
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <select
                                                    value={job.status}
                                                    onChange={(e) =>
                                                        handleStatusChange(
                                                            job.id,
                                                            e.target.value,
                                                        )
                                                    }
                                                    className={`rounded-md border px-2 py-1 text-sm font-medium ${statusClasses(job.status)}`}
                                                >
                                                    {statuses.map((s) => (
                                                        <option
                                                            key={s.value}
                                                            value={s.value}
                                                            className="bg-background text-foreground"
                                                        >
                                                            {s.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Paginación */}
                <div className="flex items-center justify-between text-sm">
                    <span className="text-muted-foreground">
                        Página {jobs.current_page} de {jobs.last_page}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!jobs.prev_page_url}
                            onClick={() =>
                                jobs.prev_page_url &&
                                router.get(jobs.prev_page_url)
                            }
                        >
                            Anterior
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!jobs.next_page_url}
                            onClick={() =>
                                jobs.next_page_url &&
                                router.get(jobs.next_page_url)
                            }
                        >
                            Siguiente
                        </Button>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
