import '../css/app.css';
import './echo';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import SIMRSLoadingScreen from './Components/SIMRSLoadingScreen';

const appName = import.meta.env.VITE_APP_NAME || 'RME-Nusantara';

/**
 * Layar pembuka hanya tampil sekali per sesi peramban.
 * Komponen tetap berada di root Inertia sehingga tidak berkedip saat navigasi.
 */
function Bootstrap({ App, props }) {
    const [isBooting, setIsBooting] = useState(
        () => !window.sessionStorage.getItem('rme.booted'),
    );

    useEffect(() => {
        document.documentElement.classList.add('rme-ready');
    }, []);

    const handleComplete = () => {
        window.sessionStorage.setItem('rme.booted', '1');
        setIsBooting(false);
    };

    return (
        <>
            {isBooting ? <SIMRSLoadingScreen onComplete={handleComplete} /> : null}
            <App {...props} />
        </>
    );
}

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        createRoot(el).render(<Bootstrap App={App} props={props} />);
    },
    progress: {
        color: '#005A9C',
        showSpinner: false,
    },
});
