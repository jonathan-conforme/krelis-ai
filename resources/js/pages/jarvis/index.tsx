import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import {
    Bot,
    Brain,
    Check,
    Cpu,
    Loader2,
    MessageSquare,
    Plus,
    Send,
    ShieldAlert,
    Sparkles,
    Trash2,
    User,
    X,
} from 'lucide-react';
import { FormEvent, KeyboardEvent, useEffect, useRef, useState } from 'react';

interface ConversacionJarvis {
    id: number;
    titulo: string;
    proveedor_preferido: string;
    ultimo_mensaje_en: string | null;
}

interface AccionPcMetadatos {
    estado: 'pendiente' | 'ejecutada' | 'rechazada' | 'error';
    accion: string;
    parametros: Record<string, unknown>;
    descripcion: string;
    resultado?: string;
}

interface MensajeJarvis {
    id: number;
    conversacion_id: number;
    rol: 'system' | 'user' | 'assistant';
    contenido: string;
    proveedor: string | null;
    modelo: string | null;
    tokens_entrada: number | null;
    tokens_salida: number | null;
    metadatos?: {
        accion_pc?: AccionPcMetadatos;
    } | null;
    created_at: string;
}

interface MemoriaJarvis {
    id: number;
    categoria: string;
    clave: string | null;
    contenido: string;
    importancia: number;
}

interface InfoProveedor {
    key?: string;
    label?: string;
    name?: string;
    model?: string;
    available?: boolean;
}

interface PropsPaginaJarvis {
    conversaciones: ConversacionJarvis[];
    conversacion_activa: ConversacionJarvis | null;
    mensajes: MensajeJarvis[];
    memorias: MemoriaJarvis[];
    proveedores: Record<string, InfoProveedor> | InfoProveedor[];
    proveedor_predeterminado: string;
}

function obtener_cabeceras_csrf(): Record<string, string> {
    const meta_csrf = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (meta_csrf) {
        return { 'X-CSRF-TOKEN': meta_csrf };
    }

    const cookie_xsrf = document.cookie
        .split('; ')
        .find((fila) => fila.startsWith('XSRF-TOKEN='));

    if (cookie_xsrf) {
        return {
            'X-XSRF-TOKEN': decodeURIComponent(cookie_xsrf.split('=')[1]),
        };
    }

    return {};
}

export default function JarvisIndex({
    conversaciones,
    conversacion_activa,
    mensajes,
    memorias,
    proveedores,
    proveedor_predeterminado,
}: PropsPaginaJarvis) {
    const [lista_conversaciones, set_lista_conversaciones] =
        useState<ConversacionJarvis[]>(conversaciones);
    const [conversacion_actual, set_conversacion_actual] =
        useState<ConversacionJarvis | null>(conversacion_activa);
    const [lista_mensajes, set_lista_mensajes] =
        useState<MensajeJarvis[]>(mensajes);
    const [lista_memorias, set_lista_memorias] =
        useState<MemoriaJarvis[]>(memorias);

    const [proveedor_seleccionado, set_proveedor_seleccionado] = useState<string>(
        conversacion_activa?.proveedor_preferido ||
            proveedor_predeterminado ||
            'ollama',
    );
    const [texto_mensaje, set_texto_mensaje] = useState<string>('');
    const [enviando_mensaje, set_enviando_mensaje] = useState<boolean>(false);
    const [resolviendo_accion_id, set_resolviendo_accion_id] = useState<
        number | null
    >(null);
    const [error_chat, set_error_chat] = useState<string | null>(null);

    const [nuevo_recuerdo, set_nuevo_recuerdo] = useState<string>('');
    const [categoria_recuerdo, set_categoria_recuerdo] =
        useState<string>('general');
    const [guardando_memoria, set_guardando_memoria] = useState<boolean>(false);

    const referencia_fin_chat = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        set_lista_conversaciones(conversaciones);
        set_conversacion_actual(conversacion_activa);
        set_lista_mensajes(mensajes);
        set_lista_memorias(memorias);
    }, [conversaciones, conversacion_activa, mensajes, memorias]);

    useEffect(() => {
        referencia_fin_chat.current?.scrollIntoView({ behavior: 'smooth' });
    }, [lista_mensajes, enviando_mensaje]);

    const seleccionar_conversacion = (conversacion_id: number) => {
        router.get(
            '/jarvis',
            { conversacion_id },
            { preserveState: false, preserveScroll: true },
        );
    };

    const iniciar_nueva_conversacion = () => {
        set_conversacion_actual(null);
        set_lista_mensajes([]);
        set_error_chat(null);
    };

    const enviar_mensaje_usuario = async (evento?: FormEvent) => {
        evento?.preventDefault();

        const contenido_limpio = texto_mensaje.trim();
        if (!contenido_limpio || enviando_mensaje) {
            return;
        }

        set_enviando_mensaje(true);
        set_error_chat(null);

        const mensaje_temporal: MensajeJarvis = {
            id: Date.now(),
            conversacion_id: conversacion_actual?.id ?? 0,
            rol: 'user',
            contenido: contenido_limpio,
            proveedor: null,
            modelo: null,
            tokens_entrada: null,
            tokens_salida: null,
            created_at: new Date().toISOString(),
        };

        set_lista_mensajes((previos) => [...previos, mensaje_temporal]);
        set_texto_mensaje('');

        try {
            const respuesta = await fetch('/jarvis/mensaje', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...obtener_cabeceras_csrf(),
                },
                body: JSON.stringify({
                    mensaje: contenido_limpio,
                    conversacion_id: conversacion_actual?.id ?? null,
                    proveedor: proveedor_seleccionado,
                }),
            });

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.ok) {
                throw new Error(
                    datos.error ||
                        datos.message ||
                        'No se pudo obtener respuesta de JARVIS.',
                );
            }

            const conversacion_actualizada: ConversacionJarvis =
                datos.conversacion;

            set_conversacion_actual(conversacion_actualizada);
            set_lista_conversaciones((previas) => {
                const sin_duplicado = previas.filter(
                    (item) => item.id !== conversacion_actualizada.id,
                );
                return [conversacion_actualizada, ...sin_duplicado];
            });

            set_lista_mensajes((previos) => [
                ...previos.filter((item) => item.id !== mensaje_temporal.id),
                datos.mensaje_usuario,
                datos.mensaje_asistente,
            ]);
        } catch (error) {
            set_lista_mensajes((previos) =>
                previos.filter((item) => item.id !== mensaje_temporal.id),
            );
            set_texto_mensaje(contenido_limpio);
            set_error_chat(
                error instanceof Error
                    ? error.message
                    : 'Error inesperado al contactar con JARVIS.',
            );
        } finally {
            set_enviando_mensaje(false);
        }
    };

    const resolver_accion_pc = async (mensaje_id: number, aprobar: boolean) => {
        if (resolviendo_accion_id !== null) {
            return;
        }

        set_resolviendo_accion_id(mensaje_id);
        set_error_chat(null);

        try {
            const respuesta = await fetch(
                `/jarvis/mensajes/${mensaje_id}/accion`,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        ...obtener_cabeceras_csrf(),
                    },
                    body: JSON.stringify({ aprobar }),
                },
            );

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.ok) {
                throw new Error(
                    datos.error ||
                        datos.message ||
                        'No se pudo resolver la acción.',
                );
            }

            set_lista_mensajes((previos) => [
                ...previos.map((item) =>
                    item.id === mensaje_id ? datos.mensaje_actualizado : item,
                ),
                datos.mensaje_resultado,
            ]);
        } catch (error) {
            set_error_chat(
                error instanceof Error
                    ? error.message
                    : 'Error al ejecutar la acción del sistema.',
            );
        } finally {
            set_resolviendo_accion_id(null);
        }
    };

    const manejar_tecla_textarea = (
        evento: KeyboardEvent<HTMLTextAreaElement>,
    ) => {
        if (evento.key === 'Enter' && !evento.shiftKey) {
            evento.preventDefault();
            enviar_mensaje_usuario();
        }
    };

    const eliminar_conversacion_actual = async (conversacion_id: number) => {
        try {
            const respuesta = await fetch(
                `/jarvis/conversaciones/${conversacion_id}`,
                {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        ...obtener_cabeceras_csrf(),
                    },
                },
            );

            if (!respuesta.ok) {
                return;
            }

            set_lista_conversaciones((previas) =>
                previas.filter((item) => item.id !== conversacion_id),
            );

            if (conversacion_actual?.id === conversacion_id) {
                iniciar_nueva_conversacion();
            }
        } catch {
            set_error_chat('No se pudo eliminar la conversación.');
        }
    };

    const guardar_nueva_memoria = async (evento: FormEvent) => {
        evento.preventDefault();

        const texto_limpio = nuevo_recuerdo.trim();
        if (!texto_limpio || guardando_memoria) {
            return;
        }

        set_guardando_memoria(true);

        try {
            const respuesta = await fetch('/jarvis/memoria', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...obtener_cabeceras_csrf(),
                },
                body: JSON.stringify({
                    contenido: texto_limpio,
                    categoria: categoria_recuerdo,
                    importancia: 4,
                }),
            });

            const datos = await respuesta.json();

            if (respuesta.ok && datos.ok) {
                set_lista_memorias((previas) => [datos.memoria, ...previas]);
                set_nuevo_recuerdo('');
            }
        } finally {
            set_guardando_memoria(false);
        }
    };

    const opciones_proveedores = Array.isArray(proveedores)
        ? proveedores.map((item) => ({
              valor: String(item.key ?? item.name ?? 'ollama'),
              etiqueta: `${String(item.label ?? item.name ?? 'OLLAMA').toUpperCase()}${item.model ? ` (${item.model})` : ''}`,
          }))
        : Object.entries(proveedores || {}).map(([clave, info]) => ({
              valor: clave,
              etiqueta: `${clave.toUpperCase()}${info?.model ? ` (${info.model})` : ''}`,
          }));

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'YONATÉ IA', href: '/jarvis' },
            ]}
        >
            <Head title="Yonaté — Asistente IA" />

            <div className="flex h-[calc(100vh-4rem)] flex-col gap-4 p-4 lg:flex-row">
                {/* Panel izquierdo: Historial de conversaciones */}
                <aside className="flex w-full flex-col rounded-xl border border-sidebar-border/70 bg-card p-3 lg:w-72">
                    <button
                        type="button"
                        onClick={iniciar_nueva_conversacion}
                        className="mb-3 flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground transition hover:opacity-90"
                    >
                        <Plus className="h-4 w-4" />
                        Nueva conversación
                    </button>

                    <div className="mb-2 px-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        Conversaciones ({lista_conversaciones.length})
                    </div>

                    <div className="flex-1 space-y-1 overflow-y-auto pr-1">
                        {lista_conversaciones.length === 0 ? (
                            <p className="px-2 py-4 text-center text-xs text-muted-foreground">
                                Aún no tienes conversaciones guardadas.
                            </p>
                        ) : (
                            lista_conversaciones.map((item) => {
                                const esta_activa =
                                    conversacion_actual?.id === item.id;

                                return (
                                    <div
                                        key={item.id}
                                        className={`group flex items-center justify-between rounded-lg px-2.5 py-2 text-sm transition ${
                                            esta_activa
                                                ? 'bg-primary/15 font-medium text-primary'
                                                : 'hover:bg-muted/60'
                                        }`}
                                    >
                                        <button
                                            type="button"
                                            onClick={() =>
                                                seleccionar_conversacion(
                                                    item.id,
                                                )
                                            }
                                            className="flex flex-1 items-center gap-2 truncate text-left"
                                        >
                                            <MessageSquare className="h-3.5 w-3.5 shrink-0" />
                                            <span className="truncate">
                                                {item.titulo}
                                            </span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() =>
                                                eliminar_conversacion_actual(
                                                    item.id,
                                                )
                                            }
                                            title="Eliminar conversación"
                                            className="ml-1 rounded p-1 text-muted-foreground opacity-0 transition group-hover:opacity-100 hover:text-destructive"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </aside>

                {/* Panel central: Chat principal con JARVIS */}
                <section className="flex flex-1 flex-col overflow-hidden rounded-xl border border-sidebar-border/70 bg-card">
                    {/* Cabecera del chat y selector de motor IA */}
                    <header className="flex flex-wrap items-center justify-between gap-2 border-b border-sidebar-border/70 px-4 py-3">
                        <div className="flex items-center gap-2.5">
                            <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/15 text-primary">
                                <Bot className="h-5 w-5" />
                            </div>
                            <div>
                                <h1 className="text-sm font-semibold">
                                    {conversacion_actual?.titulo ||
                                        'Yonaté — Asistente Personal'}
                                </h1>
                                <p className="text-xs text-muted-foreground">
                                    Memoria persistente activa • Control seguro
                                    de PC
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <Cpu className="h-4 w-4 text-muted-foreground" />
                            <select
                                value={proveedor_seleccionado}
                                onChange={(evento) =>
                                    set_proveedor_seleccionado(
                                        evento.target.value,
                                    )
                                }
                                className="rounded-lg border border-input bg-background px-2.5 py-1.5 text-xs font-medium focus:outline-none"
                            >
                                {opciones_proveedores.length > 0 ? (
                                    opciones_proveedores.map((opcion) => (
                                        <option
                                            key={opcion.valor}
                                            value={opcion.valor}
                                        >
                                            {opcion.etiqueta}
                                        </option>
                                    ))
                                ) : (
                                    <>
                                        <option value="ollama">
                                            OLLAMA (Local)
                                        </option>
                                        <option value="groq">
                                            GROQ (Nube)
                                        </option>
                                    </>
                                )}
                            </select>
                        </div>
                    </header>

                    {/* Área de mensajes */}
                    <div className="flex-1 space-y-4 overflow-y-auto p-4">
                        {lista_mensajes.length === 0 ? (
                            <div className="flex h-full flex-col items-center justify-center text-center">
                                <Sparkles className="mb-3 h-10 w-10 text-primary/70" />
                                <h2 className="text-base font-semibold">
                                    ¿En qué puedo ayudarte hoy?
                                </h2>
                                <p className="mt-1 max-w-md text-xs text-muted-foreground">
                                    Pide revisar el estado de tu PC, abrir
                                    aplicaciones autorizadas o ejecutar comandos
                                    Artisan con confirmación previa.
                                </p>
                            </div>
                        ) : (
                            lista_mensajes
                                .filter((item) => item.rol !== 'system')
                                .map((item) => {
                                    const es_usuario = item.rol === 'user';
                                    const accion_pc =
                                        item.metadatos?.accion_pc ?? null;

                                    return (
                                        <div
                                            key={item.id}
                                            className={`flex gap-3 ${
                                                es_usuario
                                                    ? 'justify-end'
                                                    : 'justify-start'
                                            }`}
                                        >
                                            {!es_usuario && (
                                                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary">
                                                    <Bot className="h-4 w-4" />
                                                </div>
                                            )}

                                            <div
                                                className={`max-w-[80%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed ${
                                                    es_usuario
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-muted text-foreground'
                                                }`}
                                            >
                                                <div className="whitespace-pre-wrap">
                                                    {item.contenido}
                                                </div>

                                                {!es_usuario && accion_pc && (
                                                    <div className="mt-3 rounded-xl border border-border bg-background/90 p-3 text-xs">
                                                        <div className="flex items-center gap-2 font-semibold text-foreground">
                                                            <ShieldAlert className="h-4 w-4 text-amber-500" />
                                                            <span>
                                                                {
                                                                    accion_pc.descripcion
                                                                }
                                                            </span>
                                                        </div>

                                                        <div className="mt-1 font-mono text-[11px] text-muted-foreground">
                                                            Acción:{' '}
                                                            {accion_pc.accion}
                                                        </div>

                                                        {accion_pc.estado ===
                                                        'pendiente' ? (
                                                            <div className="mt-2.5 flex items-center gap-2">
                                                                <button
                                                                    type="button"
                                                                    disabled={
                                                                        resolviendo_accion_id ===
                                                                        item.id
                                                                    }
                                                                    onClick={() =>
                                                                        resolver_accion_pc(
                                                                            item.id,
                                                                            true,
                                                                        )
                                                                    }
                                                                    className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-medium text-white transition hover:bg-emerald-700 disabled:opacity-50"
                                                                >
                                                                    {resolviendo_accion_id ===
                                                                    item.id ? (
                                                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                    ) : (
                                                                        <Check className="h-3.5 w-3.5" />
                                                                    )}
                                                                    Confirmar
                                                                </button>

                                                                <button
                                                                    type="button"
                                                                    disabled={
                                                                        resolviendo_accion_id ===
                                                                        item.id
                                                                    }
                                                                    onClick={() =>
                                                                        resolver_accion_pc(
                                                                            item.id,
                                                                            false,
                                                                        )
                                                                    }
                                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-input bg-background px-3 py-1.5 font-medium text-foreground transition hover:bg-muted disabled:opacity-50"
                                                                >
                                                                    <X className="h-3.5 w-3.5" />
                                                                    Cancelar
                                                                </button>
                                                            </div>
                                                        ) : (
                                                            <div className="mt-2 inline-block rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium uppercase">
                                                                Estado:{' '}
                                                                {
                                                                    accion_pc.estado
                                                                }
                                                            </div>
                                                        )}
                                                    </div>
                                                )}

                                                {!es_usuario &&
                                                    item.proveedor && (
                                                        <div className="mt-1.5 text-[11px] opacity-65">
                                                            {item.proveedor}
                                                            {item.modelo
                                                                ? ` • ${item.modelo}`
                                                                : ''}
                                                        </div>
                                                    )}
                                            </div>

                                            {es_usuario && (
                                                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                                    <User className="h-4 w-4" />
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                        )}

                        {enviando_mensaje && (
                            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                <Loader2 className="h-4 w-4 animate-spin text-primary" />
                                Yonaté está procesando tu solicitud...
                            </div>
                        )}

                        {error_chat && (
                            <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs text-destructive">
                                {error_chat}
                            </div>
                        )}

                        <div ref={referencia_fin_chat} />
                    </div>

                    {/* Formulario de envío */}
                    <form
                        onSubmit={enviar_mensaje_usuario}
                        className="border-t border-sidebar-border/70 p-3"
                    >
                        <div className="flex items-end gap-2">
                            <textarea
                                rows={2}
                                value={texto_mensaje}
                                onChange={(evento) =>
                                    set_texto_mensaje(evento.target.value)
                                }
                                onKeyDown={manejar_tecla_textarea}
                                placeholder="Escribe tu mensaje para Yonaté... (Enter para enviar, Shift+Enter para salto de línea)"
                                className="flex-1 resize-none rounded-xl border border-input bg-background px-3 py-2 text-sm focus:outline-none"
                            />
                            <button
                                type="submit"
                                disabled={
                                    enviando_mensaje || !texto_mensaje.trim()
                                }
                                className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground transition hover:opacity-90 disabled:opacity-50"
                            >
                                {enviando_mensaje ? (
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                ) : (
                                    <Send className="h-4 w-4" />
                                )}
                            </button>
                        </div>
                    </form>
                </section>

                {/* Panel derecho: Memoria persistente */}
                <aside className="flex w-full flex-col rounded-xl border border-sidebar-border/70 bg-card p-3 lg:w-72">
                    <div className="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <Brain className="h-4 w-4 text-primary" />
                        Memoria Persistente
                    </div>

                    <form
                        onSubmit={guardar_nueva_memoria}
                        className="mb-3 space-y-2 border-b border-sidebar-border/70 pb-3"
                    >
                        <select
                            value={categoria_recuerdo}
                            onChange={(evento) =>
                                set_categoria_recuerdo(evento.target.value)
                            }
                            className="w-full rounded-lg border border-input bg-background px-2.5 py-1.5 text-xs"
                        >
                            <option value="general">General</option>
                            <option value="proyecto">Proyecto</option>
                            <option value="preferencia">Preferencia</option>
                            <option value="perfil">Perfil</option>
                        </select>

                        <textarea
                            rows={2}
                            value={nuevo_recuerdo}
                            onChange={(evento) =>
                                set_nuevo_recuerdo(evento.target.value)
                            }
                            placeholder="Ej: Mi stack principal es Laravel 12 con React y MySQL..."
                            className="w-full resize-none rounded-lg border border-input bg-background px-2.5 py-1.5 text-xs"
                        />

                        <button
                            type="submit"
                            disabled={
                                guardando_memoria || !nuevo_recuerdo.trim()
                            }
                            className="w-full rounded-lg bg-secondary px-3 py-1.5 text-xs font-medium text-secondary-foreground transition hover:opacity-90 disabled:opacity-50"
                        >
                            {guardando_memoria
                                ? 'Guardando...'
                                : 'Guardar recuerdo'}
                        </button>
                    </form>

                    <div className="flex-1 space-y-2 overflow-y-auto pr-1">
                        {lista_memorias.length === 0 ? (
                            <p className="py-4 text-center text-xs text-muted-foreground">
                                Sin recuerdos registrados aún.
                            </p>
                        ) : (
                            lista_memorias.map((memoria) => (
                                <div
                                    key={memoria.id}
                                    className="rounded-lg border border-sidebar-border/60 bg-muted/40 p-2.5 text-xs"
                                >
                                    <span className="mb-1 inline-block rounded bg-primary/15 px-1.5 py-0.5 text-[10px] font-semibold text-primary uppercase">
                                        {memoria.categoria}
                                    </span>
                                    <p className="leading-relaxed text-foreground">
                                        {memoria.contenido}
                                    </p>
                                </div>
                            ))
                        )}
                    </div>
                </aside>
            </div>
        </AppLayout>
    );
}
