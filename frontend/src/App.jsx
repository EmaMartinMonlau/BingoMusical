import { useCallback, useEffect, useRef, useState } from 'react';
import {
    avanzarSorteo,
    cerrarSesion,
    leerPartida,
    listarPartidas,
    marcarCasilla,
    obtenerCatalogo,
    obtenerSesion,
} from './lib/api.js';
import { obtenerEmocion } from './lib/emociones.js';
import AuthPanel from './components/AuthPanel.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';
import PanelSorteo from './components/PanelSorteo.jsx';
import Carton from './components/Carton.jsx';
import HistorialPartidas from './components/HistorialPartidas.jsx';
import './App.css';

export default function App() {
    const [usuario, setUsuario] = useState(null);
    const [cargandoInicio, setCargandoInicio] = useState(true);
    const [catalogo, setCatalogo] = useState([]);
    const [errorCatalogo, setErrorCatalogo] = useState('');

    const [historial, setHistorial] = useState([]);
    const [cargandoHistorial, setCargandoHistorial] = useState(false);

    const [partida, setPartida] = useState(null);
    const [ocupadoPartida, setOcupadoPartida] = useState(false);
    const [avisoPartida, setAvisoPartida] = useState('');
    const [errorPartida, setErrorPartida] = useState('');

    const [emocionesPrevias, setEmocionesPrevias] = useState(['euforia']);

    const audioActivoRef = useRef(null);

    const pausarAudioActivo = useCallback(() => {
        if (audioActivoRef.current) {
            audioActivoRef.current.pause();
            audioActivoRef.current = null;
        }
    }, []);

    const manejarAudioPlay = useCallback((elementoAudio) => {
        if (audioActivoRef.current && audioActivoRef.current !== elementoAudio) {
            audioActivoRef.current.pause();
        }
        audioActivoRef.current = elementoAudio;
    }, []);

    const recargarHistorial = useCallback(async () => {
        setCargandoHistorial(true);
        try {
            const lista = await listarPartidas();
            setHistorial(lista);
            return lista;
        } catch (err) {
            if (err.status === 401) {
                setUsuario(null);
                setPartida(null);
                setHistorial([]);
            } else {
                setErrorPartida(err.message);
            }
            return [];
        } finally {
            setCargandoHistorial(false);
        }
    }, []);

    // Carga inicial de sesión y catálogo desde PHP.
    useEffect(() => {
        let vigente = true;

        async function iniciar() {
            const [resSesion, resCatalogo] = await Promise.allSettled([
                obtenerSesion(),
                obtenerCatalogo(),
            ]);

            if (!vigente) return;

            if (resCatalogo.status === 'fulfilled') {
                setCatalogo(resCatalogo.value);
            } else {
                setErrorCatalogo(resCatalogo.reason?.message ?? 'Error al cargar catálogo');
            }

            if (resSesion.status === 'fulfilled' && resSesion.value.autenticado) {
                setUsuario(resSesion.value.usuario);
                try {
                    const lista = await listarPartidas();
                    if (vigente) setHistorial(lista);
                } catch {
                    // Si falla la carga inicial del historial, el usuario puede reintentar.
                }
            } else {
                setUsuario(null);
            }

            if (vigente) {
                setCargandoInicio(false);
            }
        }

        iniciar();
        return () => {
            vigente = false;
        };
    }, []);

    async function manejarAbrirPartida(id) {
        pausarAudioActivo();
        setOcupadoPartida(true);
        setAvisoPartida('');
        setErrorPartida('');

        try {
            const datos = await leerPartida(id);
            setPartida(datos);
        } catch (err) {
            if (err.status === 401) {
                setUsuario(null);
                setPartida(null);
                setHistorial([]);
            }
            setErrorPartida(err.message);
        } finally {
            setOcupadoPartida(false);
        }
    }

    async function manejarPartidaCreada(nuevaPartida) {
        pausarAudioActivo();
        setPartida(nuevaPartida);
        setAvisoPartida(`Partida #${nuevaPartida.id} lista para jugar.`);
        setErrorPartida('');
        await recargarHistorial();
    }

    async function recargarTrasConflicto(partidaId, mensajeOriginal) {
        try {
            const actualizada = await leerPartida(partidaId);
            setPartida(actualizada);
            setErrorPartida(`${mensajeOriginal} (Estado sincronizado con el servidor.)`);
            await recargarHistorial();
        } catch (err) {
            setErrorPartida(err.message);
        }
    }

    async function manejarAvanzar() {
        if (!partida) return;
        pausarAudioActivo();
        setOcupadoPartida(true);
        setAvisoPartida('');
        setErrorPartida('');

        try {
            const actualizada = await avanzarSorteo({
                partida_id: partida.id,
                version: partida.version,
            });
            setPartida(actualizada);
            setAvisoPartida(
                `Ha salido la canción #${actualizada.ronda}: ${actualizada.cancion_actual?.title ?? ''}`
            );
            await recargarHistorial();
        } catch (err) {
            if (err.status === 409) {
                await recargarTrasConflicto(partida.id, err.message);
            } else if (err.status === 401) {
                setUsuario(null);
                setPartida(null);
                setHistorial([]);
                setErrorPartida('Tu sesión ha expirado. Vuelve a iniciar sesión.');
            } else {
                setErrorPartida(err.message);
            }
        } finally {
            setOcupadoPartida(false);
        }
    }

    async function manejarMarcar(posicionCarton) {
        if (!partida) return;
        setOcupadoPartida(true);
        setAvisoPartida('');
        setErrorPartida('');

        try {
            const actualizada = await marcarCasilla({
                partida_id: partida.id,
                posicion_carton: posicionCarton,
                version: partida.version,
            });
            setPartida(actualizada);
            if (actualizada.bingo) {
                setAvisoPartida('¡BINGO confirmado! Has completado las 9 casillas.');
            } else if (actualizada.linea) {
                setAvisoPartida('Casilla marcada. ¡LÍNEA confirmada!');
            } else {
                setAvisoPartida('Casilla marcada correctamente.');
            }
            await recargarHistorial();
        } catch (err) {
            if (err.status === 409) {
                await recargarTrasConflicto(partida.id, err.message);
            } else if (err.status === 401) {
                setUsuario(null);
                setPartida(null);
                setHistorial([]);
                setErrorPartida('Tu sesión ha expirado. Vuelve a iniciar sesión.');
            } else {
                setErrorPartida(err.message);
            }
        } finally {
            setOcupadoPartida(false);
        }
    }

    async function manejarLogout() {
        pausarAudioActivo();
        setErrorPartida('');
        setAvisoPartida('');
        try {
            await cerrarSesion();
        } catch {
            // Si la sesión ya había caducado limpiamos estado local igualmente.
        }
        setUsuario(null);
        setPartida(null);
        setHistorial([]);
    }

    // Colores emocionales dinámicos (prioriza la partida abierta; si no, la selección actual).
    const emocionesTema =
        partida && partida.emociones.length > 0 ? partida.emociones : emocionesPrevias;
    const colorEmo1 = obtenerEmocion(emocionesTema[0] ?? 'euforia').color;
    const colorEmo2 = obtenerEmocion(
        emocionesTema[1] ?? emocionesTema[0] ?? 'euforia'
    ).color;

    const estiloTema = {
        '--emo-1': colorEmo1,
        '--emo-2': colorEmo2,
    };

    return (
        <div className="app-shell" style={estiloTema}>
            <header className="barra-superior">
                <div className="barra-contenido">
                    <div>
                        <h1>Bingo musical por temas y emociones</h1>
                        <p className="subtitulo-barra">
                            Reglas, sorteo y premios confirmados por el servidor PHP
                        </p>
                    </div>

                    <div className="barra-usuario">
                        {usuario ? (
                            <>
                                <span>
                                    Cuenta: <strong>{usuario.alias}</strong> ({usuario.email})
                                </span>
                                <button
                                    type="button"
                                    className="btn-barra"
                                    onClick={manejarLogout}
                                >
                                    Cerrar sesión
                                </button>
                            </>
                        ) : (
                            <span>Sin sesión activa</span>
                        )}
                    </div>
                </div>
            </header>

            <main className="contenedor">
                {cargandoInicio && <p role="status">Cargando aplicación...</p>}

                {errorCatalogo && (
                    <p className="alerta alerta-error" role="alert">
                        Catálogo: {errorCatalogo}
                    </p>
                )}

                {!cargandoInicio && !usuario && (
                    <AuthPanel
                        onAutenticado={(u) => {
                            setUsuario(u);
                            setAvisoPartida('');
                            setErrorPartida('');
                            recargarHistorial();
                        }}
                    />
                )}

                {!cargandoInicio && usuario && (
                    <>
                        {avisoPartida && (
                            <p className="alerta alerta-ok" role="status">
                                {avisoPartida}
                            </p>
                        )}
                        {errorPartida && (
                            <p className="alerta alerta-error" role="alert">
                                {errorPartida}
                            </p>
                        )}

                        {partida && (
                            <>
                                <PanelSorteo
                                    partida={partida}
                                    ocupado={ocupadoPartida}
                                    onAvanzar={manejarAvanzar}
                                    onAudioPlay={manejarAudioPlay}
                                />

                                <Carton
                                    partida={partida}
                                    ocupado={ocupadoPartida}
                                    onMarcar={manejarMarcar}
                                    onAudioPlay={manejarAudioPlay}
                                />
                            </>
                        )}

                        <SelectorEmocion
                            catalogo={catalogo}
                            usuario={usuario}
                            onPartidaCreada={manejarPartidaCreada}
                            onCambioVistaPrevia={setEmocionesPrevias}
                        />

                        <HistorialPartidas
                            partidas={historial}
                            partidaActivaId={partida?.id ?? null}
                            cargando={cargandoHistorial}
                            onAbrir={manejarAbrirPartida}
                        />
                    </>
                )}
            </main>
        </div>
    );
}
