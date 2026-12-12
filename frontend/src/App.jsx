
import Carton from './components/Carton.jsx';
import './App.css';

const cancionesPrueba = [
    { id: 1, title: 'The Legend of Zelda', artist: 'Koji Kondo' },
    { id: 2, title: 'Hedwig Theme', artist: 'John Williams' },
    { id: 3, title: 'Blue Bird', artist: 'Ikimono-gakari' },
    { id: 4, title: 'Megalovania', artist: 'Toby Fox' },
    { id: 5, title: 'My Heart Will Go On', artist: 'Celine Dion' },
    { id: 6, title: 'Unravel', artist: 'TK' },
    { id: 7, title: 'Gerudo Valley', artist: 'Koji Kondo' },
    { id: 8, title: 'Interstellar', artist: 'Hans Zimmer' },
    { id: 9, title: 'Gurenge', artist: 'LiSA' }
];

export default function App() {

    return (
        <main className="contenedor">

            <h1>🎵 Bingo musical</h1>

            <p>Cartón generado con componentes React</p>

            <Carton canciones={cancionesPrueba} />

        </main>
    );
}
