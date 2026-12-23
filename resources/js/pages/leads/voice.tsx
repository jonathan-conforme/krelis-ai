import { useState, useRef, useEffect } from 'react';
import { Head, useForm, usePage, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import {
  Mic,
  Play,
  Pause,
  Download,
  Trash2,
  Volume2,
  AlertCircle,
  CheckCircle2,
  X,
  Music
} from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Generador Texto a Voz', href: '/leads/voice' },
];

interface ElevenVoice {
  voice_id: string;
  name: string;
  category?: string;
  preview_url?: string;
}

interface SavedAudio {
  filename: string;
  url: string;
  size: string;
  created_at: string;
}

interface Props {
  voices?: ElevenVoice[];
  savedAudios?: SavedAudio[];
}

export default function TextToVoicePage({ voices = [], savedAudios = [] }: Props) {
  const { flash } = usePage<{ flash: { audioUrl?: string } }>().props;


  const { data, setData, post, processing, errors } = useForm({
      text: '',
      voice_id: voices.length > 0 ? voices[0].voice_id : '',
      voice_name: voices.length > 0 ? voices[0].name : '',
    });

    const selectedVoice = voices.find((v) => v.voice_id === data.voice_id);

  // Estado del modal de éxito
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [generatedAudioUrl, setGeneratedAudioUrl] = useState<string | null>(null);

  // Reproducción
  const [playingUrl, setPlayingUrl] = useState<string | null>(null);
  const audioRef = useRef<HTMLAudioElement | null>(null);

  // Abrir modal automáticamente cuando Laravel devuelva el audio generado
  useEffect(() => {
    if (flash?.audioUrl) {
      setGeneratedAudioUrl(flash.audioUrl);
      setIsModalOpen(true);
    }
  }, [flash]);

  useEffect(() => {
    if (voices.length > 0 && !data.voice_id) {
      setData((prev) => ({
        ...prev,
        voice_id: voices[0].voice_id,
        voice_name: voices[0].name,
      }));
    }
  }, [voices]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/leads/voice/generate', {
      preserveScroll: true,
    });
  };

  const handleTogglePlay = (url: string) => {
    if (playingUrl === url) {
      audioRef.current?.pause();
      setPlayingUrl(null);
    } else {
      if (audioRef.current) {
        audioRef.current.src = url;
        audioRef.current.play();
        setPlayingUrl(url);
      }
    }
  };

  const handleDelete = (filename: string) => {
    if (confirm('¿Estás seguro de que deseas eliminar este audio?')) {
      router.delete(`/leads/voice/${filename}`, {
        preserveScroll: true,
      });
    }
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Generador de Texto a Voz" />

      {/* Reproductor de audio oculto global */}
      <audio
        ref={audioRef}
        onEnded={() => setPlayingUrl(null)}
        className="hidden"
      />

      <div className="mx-auto max-w-5xl space-y-8 p-4">
        <div>
          <h1 className="text-xl font-semibold text-neutral-900">Generador de Texto a Voz (ElevenLabs)</h1>
          <p className="text-sm text-neutral-500">
            Convierte texto en audio y gestiona las voces almacenadas en el servidor.
          </p>
        </div>

        {/* Banner de error de la API */}
        {errors.message && (
          <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <AlertCircle className="h-5 w-5 shrink-0 text-rose-600" />
            <div>
              <p className="font-semibold">Error al generar audio</p>
              <p className="text-xs text-rose-700">{errors.message}</p>
            </div>
          </div>
        )}

        {/* Formulario de Generación */}
        <form onSubmit={handleSubmit} className="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs space-y-4">

         <div>
  <label className="block text-xs font-medium text-neutral-700 mb-1">
    Seleccionar Voz
  </label>
  <div className="flex items-center gap-2">
    <select
      value={data.voice_id}
      onChange={(e) => {
        const selectedId = e.target.value;
        const voiceObj = voices.find((v) => v.voice_id === selectedId);

        setData((prev) => ({
          ...prev,
          voice_id: selectedId,
          voice_name: voiceObj ? voiceObj.name : '',
        }));
      }}
      className="w-full rounded-lg border border-neutral-200 bg-white p-2.5 text-sm outline-none focus:border-neutral-400"
    >
      {voices.length > 0 ? (
        voices.map((voice) => (
          <option key={voice.voice_id} value={voice.voice_id}>
            {voice.name} {voice.category ? `(${voice.category})` : ''}
          </option>
        ))
      ) : (
        <option value="">No se encontraron voces (Verifica tu API Key)</option>
      )}
    </select>

    {/* Botón para reproducir la muestra de la voz seleccionada */}
    {selectedVoice?.preview_url && (
      <button
        type="button"
        onClick={() => handleTogglePlay(selectedVoice.preview_url!)}
        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors"
        title="Escuchar muestra de voz"
      >
        {playingUrl === selectedVoice.preview_url ? (
          <Pause className="h-4 w-4" />
        ) : (
          <Play className="h-4 w-4 ml-0.5" />
        )}
      </button>
    )}
  </div>
</div>


          <div>
            <label className="block text-xs font-medium text-neutral-700 mb-1">Texto a convertir</label>
            <textarea
              rows={4}
              value={data.text}
              onChange={(e) => setData('text', e.target.value)}
              placeholder="Escribe el texto que deseas convertir en voz..."
              className="w-full rounded-lg border border-neutral-200 p-3 text-sm outline-none focus:border-neutral-400"
            />
            {errors.text && <p className="text-xs text-rose-500 mt-1">{errors.text}</p>}
          </div>

          <div className="flex justify-end">
            <button
              type="submit"
              disabled={processing || !data.text.trim() || !data.voice_id}
              className="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-neutral-800 disabled:opacity-50 transition-colors"
            >
              <Mic className="h-4 w-4" />
              {processing ? 'Generando...' : 'Generar Voz'}
            </button>
          </div>
        </form>

        {/* Tabla / Lista de Audios Guardados */}
        <div className="rounded-xl border border-neutral-200/80 bg-white shadow-xs">
          <div className="border-b border-neutral-100 p-4 flex items-center justify-between">
            <h2 className="font-semibold text-neutral-900 text-sm flex items-center gap-2">
              <Music className="h-4 w-4 text-neutral-500" /> Audios Guardados ({savedAudios.length})
            </h2>
          </div>

          <div className="divide-y divide-neutral-100">
            {savedAudios.length > 0 ? (
              savedAudios.map((audio) => (
                <div key={audio.filename} className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-neutral-50/60 transition-colors">
                  <div className="flex items-center gap-3">
                    <button
                      type="button"
                      onClick={() => handleTogglePlay(audio.url)}
                      className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-white hover:bg-neutral-800 transition-colors"
                    >
                      {playingUrl === audio.url ? <Pause className="h-4 w-4" /> : <Play className="h-4 w-4 ml-0.5" />}
                    </button>
                    <div>
                      <p className="text-xs font-mono font-medium text-neutral-800">{audio.filename}</p>
                      <p className="text-[11px] text-neutral-400">
                        {audio.created_at} • {audio.size}
                      </p>
                    </div>
                  </div>

                  <div className="flex items-center gap-2 self-end sm:self-auto">
                    <a
                      href={audio.url}
                      download={audio.filename}
                      className="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100 transition-colors"
                    >
                      <Download className="h-3.5 w-3.5 text-neutral-500" /> Descargar
                    </a>

                    <button
                      type="button"
                      onClick={() => handleDelete(audio.filename)}
                      className="inline-flex items-center gap-1.5 rounded-lg border border-rose-100 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-100 transition-colors"
                    >
                      <Trash2 className="h-3.5 w-3.5" /> Eliminar
                    </button>
                  </div>
                </div>
              ))
            ) : (
              <div className="p-8 text-center text-xs text-neutral-400">
                No hay audios guardados en el almacenamiento aún.
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Modal de Audio Generado Exitosamente */}
      {isModalOpen && generatedAudioUrl && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4 backdrop-blur-xs">
          <div className="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl space-y-5 animate-in fade-in zoom-in-95">
            <div className="flex items-start justify-between">
              <div className="flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                  <CheckCircle2 className="h-6 w-6" />
                </div>
                <div>
                  <h3 className="font-semibold text-neutral-900">¡Audio Generado!</h3>
                  <p className="text-xs text-neutral-500">Se guardó correctamente en el almacenamiento</p>
                </div>
              </div>
              <button
                onClick={() => setIsModalOpen(false)}
                className="rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-600"
              >
                <X className="h-5 w-5" />
              </button>
            </div>

            {/* Reproductor dentro del Modal */}
            <div className="rounded-xl border border-neutral-200 bg-neutral-50 p-4 flex items-center gap-3">
              <button
                type="button"
                onClick={() => handleTogglePlay(generatedAudioUrl)}
                className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-white hover:bg-neutral-800"
              >
                {playingUrl === generatedAudioUrl ? <Pause className="h-4 w-4" /> : <Play className="h-4 w-4 ml-0.5" />}
              </button>
              <div className="flex-1 overflow-hidden">
                <p className="text-xs font-medium text-neutral-700 truncate flex items-center gap-1.5">
                  <Volume2 className="h-3.5 w-3.5 text-emerald-600" /> Escuchar Vista Previa
                </p>
                <p className="text-[11px] text-neutral-400">Formato MP3</p>
              </div>
            </div>

            {/* Acciones del Modal */}
            <div className="flex gap-2 justify-end">
              <a
                href={generatedAudioUrl}
                download
                className="inline-flex items-center gap-2 rounded-lg border border-neutral-200 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50"
              >
                <Download className="h-4 w-4" /> Descargar MP3
              </a>
              <button
                type="button"
                onClick={() => setIsModalOpen(false)}
                className="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800"
              >
                Aceptar
              </button>
            </div>
          </div>
        </div>
      )}
    </AppLayout>
  );
}
