
export default function Cancion({ cancion, marcada, onToggle }) {

    return (
        <div className={`casilla ${marcada ? 'marcada' : ''}`}>

            <strong>{cancion.title}</strong>

            <small>{cancion.artist}</small>

            <audio
                controls
                preload="metadata"
                src={cancion.audio_path}
            >
                Tu navegador no admite audio.
            </audio>

            <button
                type="button"
                onClick={onToggle}
                aria-pressed={marcada}
            >
                {marcada ? '✓ Canción acertada' : 'Marcar como acertada'}
            </button>

        </div>
    );
}
