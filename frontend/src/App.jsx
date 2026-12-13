
import { useEffect, useMemo, useState } from 'react';
import { api } from './lib/api.js';
import Carton from './components/Carton.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';
import './App.css';

function mezclar(array) {
    const resultado = [...array];

    for (let i = resultado.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [resultado[i], resultado[j]] = [resultado[j], resultado[i]];
    }

    return resultado;
}

export default function App() {

    const [canciones, setCanciones] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState('');
    const [preferencias, setPreferencias] = useState(null);

    useEffect(() => {

        let vigente = true;

        api('/api/catalogo.php')
            .then(datos => {
                if (vigente) setCanciones(datos);
            })
            .catch(e => {
                if (vigente) setError(e.message);
            })
            .finally(() => {
                if (vigente) setCargando(false);
            });

        return () => {
            vigente = false;
        };

    }, []);

    const cancionesCarton = useMemo(() => {

        if (!preferencias) return [];

        const { emotion, themes } = preferencias;

        const porEmocion = canciones.filter(
            c => c.emotion_slug === emotion
        );

        const porTemas = canciones.filter(
            c => themes.includes(c.theme_slug)
                && c.emotion_slug !== emotion
        );

        const seleccion = [];
        const ids = new Set();

        function agregar(lista) {
            for (const cancion of mezclar(lista)) {
                if (seleccion.length === 9) break;

                if (!ids.has(cancion.id)) {
                    seleccion.push(cancion);
                    ids.add(cancion.id);
                }
            }
        }

        // Primero canciones de la emoción elegida.
        agregar(porEmocion);

        // Después canciones de los temas seleccionados.
        agregar(porTemas);

        // Si faltan canciones, completamos con el catálogo.
        agregar(canciones);

        return seleccion;

    }, [canciones, preferencias]);

    return (
        <main className="contenedor">

            <h1>🎵 Bingo musical</h1>

            <SelectorEmocion
                onSeleccionAceptada={setPreferencias}
            />

            {cargando && (
                <p role="status">Cargando canciones...</p>
            )}

            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}

            {!cargando && !error && !preferencias && (
                <p>Selecciona tu emoción y tus temas favoritos.</p>
            )}

            {!cargando && !error && preferencias && (
                <Carton canciones={cancionesCarton} />
            )}

        </main>
    );
}
