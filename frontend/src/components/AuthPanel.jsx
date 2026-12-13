import { useState } from 'react';
import { iniciarSesion, registrarCuenta } from '../lib/api.js';

export default function AuthPanel({ onAutenticado }) {
    const [vista, setVista] = useState('login');
    const [email, setEmail] = useState('');
    const [alias, setAlias] = useState('');
    const [password, setPassword] = useState('');
    const [cargando, setCargando] = useState(false);
    const [mensaje, setMensaje] = useState('');
    const [error, setError] = useState('');

    async function manejarEnvio(e) {
        e.preventDefault();
        setCargando(true);
        setMensaje('');
        setError('');

        try {
            if (vista === 'login') {
                const datos = await iniciarSesion({ email, password });
                onAutenticado(datos.usuario);
            } else {
                const datos = await registrarCuenta({ email, alias, password });
                setMensaje(
                    `Cuenta creada para ${datos.usuario.alias}. Ahora inicia sesión con tus credenciales.`
                );
                setVista('login');
                setPassword('');
            }
        } catch (err) {
            setError(err.message);
        } finally {
            setCargando(false);
        }
    }

    function cambiarVista(nueva) {
        setVista(nueva);
        setMensaje('');
        setError('');
    }

    return (
        <section className="panel panel-auth" aria-label="Acceso de usuarios">
            <div className="tabs-auth" role="tablist" aria-label="Tipo de acceso">
                <button
                    type="button"
                    role="tab"
                    aria-selected={vista === 'login'}
                    className={vista === 'login' ? 'tab activa' : 'tab'}
                    onClick={() => cambiarVista('login')}
                >
                    Iniciar sesión
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected={vista === 'register'}
                    className={vista === 'register' ? 'tab activa' : 'tab'}
                    onClick={() => cambiarVista('register')}
                >
                    Crear cuenta
                </button>
            </div>

            <h2>{vista === 'login' ? 'Iniciar sesión' : 'Registrar nueva cuenta'}</h2>

            <form onSubmit={manejarEnvio} className="formulario">
                {vista === 'register' && (
                    <div className="campo">
                        <label htmlFor="auth-alias">Alias</label>
                        <input
                            id="auth-alias"
                            type="text"
                            value={alias}
                            onChange={(e) => setAlias(e.target.value)}
                            required
                            minLength={2}
                            maxLength={30}
                            autoComplete="nickname"
                        />
                    </div>
                )}

                <div className="campo">
                    <label htmlFor="auth-email">Correo electrónico</label>
                    <input
                        id="auth-email"
                        type="email"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        required
                        autoComplete="email"
                    />
                </div>

                <div className="campo">
                    <label htmlFor="auth-password">
                        Contraseña {vista === 'register' ? '(mínimo 8 caracteres)' : ''}
                    </label>
                    <input
                        id="auth-password"
                        type="password"
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        required
                        minLength={vista === 'register' ? 8 : 1}
                        autoComplete={vista === 'login' ? 'current-password' : 'new-password'}
                    />
                </div>

                <button type="submit" className="btn-primario" disabled={cargando}>
                    {cargando
                        ? 'Procesando...'
                        : vista === 'login'
                            ? 'Entrar'
                            : 'Crear cuenta'}
                </button>
            </form>

            {mensaje && (
                <p className="alerta alerta-ok" role="status">
                    {mensaje}
                </p>
            )}
            {error && (
                <p className="alerta alerta-error" role="alert">
                    {error}
                </p>
            )}
        </section>
    );
}
