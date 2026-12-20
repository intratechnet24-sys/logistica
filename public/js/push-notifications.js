(function () {
    'use strict';

    function soportado() {
        return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    }

    function urlBase64ToUint8Array(base64) {
        const padding = '='.repeat((4 - (base64.length % 4)) % 4);
        const base64Safe = (base64 + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = window.atob(base64Safe);
        const arr = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
        return arr;
    }

    function vapidPublicKey() {
        const meta = document.querySelector('meta[name="vapid-key"]');
        return meta ? meta.content : null;
    }

    function csrfHashInicial() {
        const meta = document.querySelector('meta[name="csrf-hash"]');
        return meta ? meta.content : null;
    }
    let csrfHash = csrfHashInicial();

    function registrarEnServidor(sub) {
        return fetch(baseUrlPush + 'push/suscribir', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfHash },
            body: JSON.stringify(sub.toJSON()),
        }).then(res => res.json()).then(data => {
            if (data && data.csrf_hash) csrfHash = data.csrf_hash;
            return data;
        });
    }

    async function estadoActual() {
        if (!soportado()) return 'no-soportado';
        if (Notification.permission === 'denied') return 'denegado';
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (!sub) return 'inactivo';

        // El navegador puede tener guardada una suscripción de una sesión anterior
        // (otro usuario logueado en el mismo dispositivo/navegador). La reasociamos
        // siempre al usuario actual para que quede al día en el servidor.
        try {
            await registrarEnServidor(sub);
        } catch (e) { /* sin red; se reintenta la próxima vez que se cargue la página */ }

        return 'activo';
    }

    async function activar() {
        if (!soportado()) throw new Error('Este navegador no soporta notificaciones push.');

        const permiso = await Notification.requestPermission();
        if (permiso !== 'granted') throw new Error('No diste permiso para las notificaciones.');

        const key = vapidPublicKey();
        if (!key) throw new Error('Falta configurar la clave pública VAPID.');

        const reg = await navigator.serviceWorker.ready;
        let sub = await reg.pushManager.getSubscription();
        if (!sub) {
            sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(key),
            });
        }

        await registrarEnServidor(sub);

        return sub;
    }

    async function desactivar() {
        if (!soportado()) return;
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (!sub) return;

        const endpoint = sub.endpoint;
        await sub.unsubscribe();
        try {
            const res  = await fetch(baseUrlPush + 'push/desuscribir', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfHash },
                body: JSON.stringify({ endpoint }),
            });
            const data = await res.json();
            if (data && data.csrf_hash) csrfHash = data.csrf_hash;
        } catch (e) { /* sin red */ }
    }

    window.AccesPush = { soportado, estadoActual, activar, desactivar };
})();
