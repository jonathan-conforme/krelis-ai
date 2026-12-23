import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

import {
    Bookmark,
    ExternalLink,
    FolderSearch,
    Plus,
    RefreshCw,
    Search,
    Star,
    Trash2,
    Archive,
} from 'lucide-react';

interface ReglaBusqueda {
    id: number;
    nombre: string;
    consulta: string;
    pais: string;
    idioma: string;
    rango_fechas: string | null;
    categoria: string;
    activa: boolean;
    ultima_ejecucion_at: string | null;
    enlaces_count?: number;
}

interface EnlaceFutbol {
    id: number;
    regla_busqueda_id: number | null;
    titulo: string;
    url: string;
    dominio: string;
    resumen_texto: string | null;
    categoria: string;
    es_favorito: boolean;
    archivado: boolean;
    notas: string | null;
    encontrado_at: string | null;
    regla_busqueda?: {
        id: number;
        nombre: string;
        consulta: string;
    } | null;
}

interface Paginacion<T> {
    data: T[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    total: number;
}

interface Props {
    enlaces: Paginacion<EnlaceFutbol>;
    reglas: ReglaBusqueda[];
    filtros: {
        buscar: string;
        categoria: string;
        favoritos: boolean;
        archivados: boolean;
        regla_id: number | null;
    };
}

const CATEGORIAS = [
    { valor: 'todas', etiqueta: 'Todas' },
    { valor: 'resumen', etiqueta: 'Resúmenes' },
    { valor: 'estadisticas', etiqueta: 'Estadísticas' },
    { valor: 'noticias', etiqueta: 'Noticias' },
    { valor: 'analisis', etiqueta: 'Análisis' },
    { valor: 'general', etiqueta: 'General' },
];

export default function Index({ enlaces, reglas, filtros }: Props) {
    const [buscar, setBuscar] = useState(filtros.buscar || '');
    const [categoria, setCategoria] = useState(filtros.categoria || 'todas');
    const [favoritos, setFavoritos] = useState(Boolean(filtros.favoritos));
    const [archivados, setArchivados] = useState(Boolean(filtros.archivados));
    const [recolectando, setRecolectando] = useState(false);

    // Formulario rápida para nueva regla
    const [nombreRegla, setNombreRegla] = useState('');
    const [consultaRegla, setConsultaRegla] = useState('');
    const [categoriaRegla, setCategoriaRegla] = useState('noticias');
    const [rangoFechas, setRangoFechas] = useState('qdr:w');

    const aplicarFiltros = (overrides?: Partial<Props['filtros']>) => {
        router.get(
            '/radar-futbol',
            {
                buscar: overrides?.buscar ?? buscar,
                categoria: overrides?.categoria ?? categoria,
                favoritos: overrides?.favoritos ?? favoritos,
                archivados: overrides?.archivados ?? archivados,
                regla_id: overrides?.regla_id ?? filtros.regla_id ?? undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    };

    const handleBuscarSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        aplicarFiltros();
    };

    const handleRecolectarAhora = (reglaId?: number) => {
        setRecolectando(true);
        router.post(
            '/radar-futbol/recolectar',
            reglaId ? { regla_id: reglaId } : {},
            {
                preserveScroll: true,
                onFinish: () => setRecolectando(false),
            }
        );
    };

    const handleCrearRegla = (e: React.FormEvent) => {
        e.preventDefault();
        if (!nombreRegla.trim() || !consultaRegla.trim()) return;

        router.post(
            '/radar-futbol/reglas',
            {
                nombre: nombreRegla.trim(),
                consulta: consultaRegla.trim(),
                categoria: categoriaRegla,
                rango_fechas: rangoFechas || null,
                pais: 'ec',
                idioma: 'es',
                activa: true,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNombreRegla('');
                    setConsultaRegla('');
                },
            }
        );
    };

    const toggleFavorito = (enlace: EnlaceFutbol) => {
        router.patch(
            `/radar-futbol/enlaces/${enlace.id}`,
            { es_favorito: !enlace.es_favorito },
            { preserveScroll: true }
        );
    };

    const toggleArchivado = (enlace: EnlaceFutbol) => {
        router.patch(
            `/radar-futbol/enlaces/${enlace.id}`,
            { archivado: !enlace.archivado },
            { preserveScroll: true }
        );
    };

    const eliminarEnlace = (id: number) => {
        router.delete(`/radar-futbol/enlaces/${id}`, { preserveScroll: true });
    };

    return (
        <AppLayout>
        <div className="min-h-screen bg-neutral-950 text-neutral-100 p-6">
            <Head title="Radar de Fútbol" />

            <div className="max-w-7xl mx-auto space-y-6">
                {/* Encabezado */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-neutral-800 pb-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight flex items-center gap-2">
                            <FolderSearch className="w-6 h-6 text-emerald-400" />
                            Radar de Fútbol
                        </h1>
                        <p className="text-sm text-neutral-400">
                            Enlaces recolectados ({enlaces.total}) y reglas activas de búsqueda.
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={() => handleRecolectarAhora()}
                        disabled={recolectando}
                        className="inline-flex items-center gap-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 disabled:opacity-50 text-neutral-950 font-semibold px-4 py-2 text-sm transition cursor-pointer"
                    >
                        <RefreshCw className={`w-4 h-4 ${recolectando ? 'animate-spin' : ''}`} />
                        {recolectando ? 'Encolando...' : 'Buscar ahora'}
                    </button>
                </div>

                {/* Grid principal: Reglas a la izquierda, Enlaces a la derecha */}
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {/* Columna de reglas */}
                    <aside className="lg:col-span-4 space-y-4">
                        <form
                            onSubmit={handleCrearRegla}
                            className="bg-neutral-900 border border-neutral-800 rounded-xl p-4 space-y-3"
                        >
                            <h2 className="font-semibold text-base flex items-center gap-2">
                                <Plus className="w-4 h-4 text-emerald-400" />
                                Nueva regla de búsqueda
                            </h2>

                            <div>
                                <label className="block text-xs text-neutral-400 mb-1">Nombre</label>
                                <input
                                    type="text"
                                    value={nombreRegla}
                                    onChange={(e) => setNombreRegla(e.target.value)}
                                    placeholder="Ej. Resúmenes Champions"
                                    className="w-full rounded-lg bg-neutral-950 border border-neutral-800 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500"
                                    required
                                />
                            </div>

                            <div>
                                <label className="block text-xs text-neutral-400 mb-1">Consulta (q)</label>
                                <input
                                    type="text"
                                    value={consultaRegla}
                                    onChange={(e) => setConsultaRegla(e.target.value)}
                                    placeholder="Ej. Champions League resumen goles"
                                    className="w-full rounded-lg bg-neutral-950 border border-neutral-800 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500"
                                    required
                                />
                            </div>

                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <label className="block text-xs text-neutral-400 mb-1">Categoría</label>
                                    <select
                                        value={categoriaRegla}
                                        onChange={(e) => setCategoriaRegla(e.target.value)}
                                        className="w-full rounded-lg bg-neutral-950 border border-neutral-800 px-2.5 py-2 text-sm"
                                    >
                                        {CATEGORIAS.filter((c) => c.valor !== 'todas').map((c) => (
                                            <option key={c.valor} value={c.valor}>
                                                {c.etiqueta}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-xs text-neutral-400 mb-1">Recencia</label>
                                    <select
                                        value={rangoFechas}
                                        onChange={(e) => setRangoFechas(e.target.value)}
                                        className="w-full rounded-lg bg-neutral-950 border border-neutral-800 px-2.5 py-2 text-sm"
                                    >
                                        <option value="qdr:d">Últimas 24h</option>
                                        <option value="qdr:w">Última semana</option>
                                        <option value="qdr:m">Último mes</option>
                                        <option value="">Cualquier fecha</option>
                                    </select>
                                </div>
                            </div>

                            <button
                                type="submit"
                                className="w-full rounded-lg bg-neutral-800 hover:bg-neutral-700 text-neutral-100 font-medium py-2 text-sm transition cursor-pointer"
                            >
                                Guardar regla
                            </button>
                        </form>

                        {/* Lista de reglas */}
                        <div className="bg-neutral-900 border border-neutral-800 rounded-xl p-4 space-y-2">
                            <div className="flex items-center justify-between mb-1">
                                <h3 className="text-sm font-semibold text-neutral-300">Reglas ({reglas.length})</h3>
                                {filtros.regla_id && (
                                    <button
                                        type="button"
                                        onClick={() => aplicarFiltros({ regla_id: null })}
                                        className="text-xs text-emerald-400 hover:underline cursor-pointer"
                                    >
                                        Ver todas
                                    </button>
                                )}
                            </div>

                            {reglas.length === 0 ? (
                                <p className="text-xs text-neutral-500 py-4 text-center">
                                    Aún no has creado reglas de búsqueda.
                                </p>
                            ) : (
                                <ul className="space-y-2">
                                    {reglas.map((regla) => {
                                        const activaFiltro = filtros.regla_id === regla.id;
                                        return (
                                            <li
                                                key={regla.id}
                                                className={`rounded-lg border p-3 text-sm transition ${
                                                    activaFiltro
                                                        ? 'border-emerald-500/70 bg-emerald-950/20'
                                                        : 'border-neutral-800 bg-neutral-950/60'
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            aplicarFiltros({
                                                                regla_id: activaFiltro ? null : regla.id,
                                                            })
                                                        }
                                                        className="text-left font-medium hover:text-emerald-400 cursor-pointer"
                                                    >
                                                        {regla.nombre}
                                                    </button>
                                                    <span className="text-xs px-2 py-0.5 rounded bg-neutral-800 text-neutral-300">
                                                        {regla.enlaces_count ?? 0}
                                                    </span>
                                                </div>
                                                <p className="text-xs text-neutral-400 mt-1 truncate">
                                                    {regla.consulta}
                                                </p>
                                                <div className="flex items-center justify-between mt-2 pt-2 border-t border-neutral-800/80 text-xs text-neutral-500">
                                                    <span className="capitalize">{regla.categoria}</span>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleRecolectarAhora(regla.id)}
                                                        className="text-emerald-400 hover:underline cursor-pointer"
                                                    >
                                                        Ejecutar
                                                    </button>
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </div>
                    </aside>

                    {/* Columna de enlaces */}
                    <section className="lg:col-span-8 space-y-4">
                        {/* Barra de búsqueda y filtros */}
                        <div className="bg-neutral-900 border border-neutral-800 rounded-xl p-4 space-y-3">
                            <form onSubmit={handleBuscarSubmit} className="flex gap-2">
                                <div className="relative flex-1">
                                    <Search className="w-4 h-4 text-neutral-500 absolute left-3 top-1/2 -translate-y-1/2" />
                                    <input
                                        type="text"
                                        value={buscar}
                                        onChange={(e) => setBuscar(e.target.value)}
                                        placeholder="Buscar por título, dominio, resumen o notas..."
                                        className="w-full rounded-lg bg-neutral-950 border border-neutral-800 pl-9 pr-3 py-2 text-sm focus:outline-none focus:border-emerald-500"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="rounded-lg bg-neutral-800 hover:bg-neutral-700 px-4 py-2 text-sm font-medium cursor-pointer"
                                >
                                    Filtrar
                                </button>
                            </form>

                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex flex-wrap gap-1.5">
                                    {CATEGORIAS.map((cat) => (
                                        <button
                                            key={cat.valor}
                                            type="button"
                                            onClick={() => {
                                                setCategoria(cat.valor);
                                                aplicarFiltros({ categoria: cat.valor });
                                            }}
                                            className={`px-2.5 py-1 rounded-md text-xs font-medium transition cursor-pointer ${
                                                categoria === cat.valor
                                                    ? 'bg-emerald-500 text-neutral-950'
                                                    : 'bg-neutral-800 text-neutral-300 hover:bg-neutral-700'
                                            }`}
                                        >
                                            {cat.etiqueta}
                                        </button>
                                    ))}
                                </div>

                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            const next = !favoritos;
                                            setFavoritos(next);
                                            aplicarFiltros({ favoritos: next });
                                        }}
                                        className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium cursor-pointer ${
                                            favoritos
                                                ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40'
                                                : 'bg-neutral-800 text-neutral-300'
                                        }`}
                                    >
                                        <Star className="w-3.5 h-3.5" />
                                        Favoritos
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => {
                                            const next = !archivados;
                                            setArchivados(next);
                                            aplicarFiltros({ archivados: next });
                                        }}
                                        className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium cursor-pointer ${
                                            archivados
                                                ? 'bg-sky-500/20 text-sky-300 border border-sky-500/40'
                                                : 'bg-neutral-800 text-neutral-300'
                                        }`}
                                    >
                                        <Archive className="w-3.5 h-3.5" />
                                        Archivados
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Listado de enlaces */}
                        <div className="space-y-3">
                            {enlaces.data.length === 0 ? (
                                <div className="bg-neutral-900 border border-neutral-800 rounded-xl p-10 text-center text-neutral-400 text-sm">
                                    No hay enlaces que coincidan con los filtros actuales. Crea una regla o pulsa{' '}
                                    <span className="text-emerald-400 font-medium">Buscar ahora</span>.
                                </div>
                            ) : (
                                enlaces.data.map((enlace) => (
                                    <article
                                        key={enlace.id}
                                        className="bg-neutral-900 border border-neutral-800 hover:border-neutral-700 rounded-xl p-4 transition space-y-2"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="space-y-1 min-w-0">
                                                <div className="flex items-center gap-2 text-xs text-neutral-400">
                                                    <span className="font-medium text-emerald-400">
                                                        {enlace.dominio}
                                                    </span>
                                                    <span>•</span>
                                                    <span className="capitalize bg-neutral-800 px-2 py-0.5 rounded text-neutral-300">
                                                        {enlace.categoria}
                                                    </span>
                                                    {enlace.regla_busqueda && (
                                                        <>
                                                            <span>•</span>
                                                            <span className="truncate">
                                                                {enlace.regla_busqueda.nombre}
                                                            </span>
                                                        </>
                                                    )}
                                                </div>

                                                <a
                                                    href={enlace.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="text-base font-semibold text-neutral-100 hover:text-emerald-400 inline-flex items-center gap-1.5 break-words"
                                                >
                                                    <span>{enlace.titulo}</span>
                                                    <ExternalLink className="w-4 h-4 shrink-0 text-neutral-400" />
                                                </a>
                                            </div>

                                            <div className="flex items-center gap-1 shrink-0">
                                                <button
                                                    type="button"
                                                    onClick={() => toggleFavorito(enlace)}
                                                    title="Marcar favorito"
                                                    className={`p-2 rounded-lg transition cursor-pointer ${
                                                        enlace.es_favorito
                                                            ? 'text-amber-400 bg-amber-500/10'
                                                            : 'text-neutral-400 hover:bg-neutral-800'
                                                    }`}
                                                >
                                                    <Bookmark className="w-4 h-4" />
                                                </button>

                                                <button
                                                    type="button"
                                                    onClick={() => toggleArchivado(enlace)}
                                                    title={enlace.archivado ? 'Desarchivar' : 'Archivar'}
                                                    className={`p-2 rounded-lg transition cursor-pointer ${
                                                        enlace.archivado
                                                            ? 'text-sky-400 bg-sky-500/10'
                                                            : 'text-neutral-400 hover:bg-neutral-800'
                                                    }`}
                                                >
                                                    <Archive className="w-4 h-4" />
                                                </button>

                                                <button
                                                    type="button"
                                                    onClick={() => eliminarEnlace(enlace.id)}
                                                    title="Eliminar enlace"
                                                    className="p-2 rounded-lg text-neutral-400 hover:text-rose-400 hover:bg-neutral-800 transition cursor-pointer"
                                                >
                                                    <Trash2 className="w-4 h-4" />
                                                </button>
                                            </div>
                                        </div>

                                        {enlace.resumen_texto && (
                                            <p className="text-sm text-neutral-300 leading-relaxed">
                                                {enlace.resumen_texto}
                                            </p>
                                        )}
                                    </article>
                                ))
                            )}
                        </div>

                        {/* Paginación de Inertia */}
                        {enlaces.links.length > 3 && (
                            <div className="flex flex-wrap gap-1.5 pt-2">
                                {enlaces.links.map((link, idx) =>
                                    link.url ? (
                                        <Link
                                            key={idx}
                                            href={link.url}
                                            preserveScroll
                                            className={`px-3 py-1.5 rounded-lg text-xs font-medium ${
                                                link.active
                                                    ? 'bg-emerald-500 text-neutral-950'
                                                    : 'bg-neutral-900 border border-neutral-800 text-neutral-300 hover:bg-neutral-800'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : (
                                        <span
                                            key={idx}
                                            className="px-3 py-1.5 rounded-lg text-xs text-neutral-600 bg-neutral-900/50 border border-neutral-800/60"
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    )
                                )}
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </div>
        </AppLayout>
    );
}
