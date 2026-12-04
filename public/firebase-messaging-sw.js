/* eslint-disable no-undef */
/**
 * Firebase Cloud Messaging Web Push Service Worker.
 *
 * Populate `firebaseConfig` with your Firebase Web App credentials from
 * Firebase Console -> Project Settings -> General -> Your apps -> Web app.
 */
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

const firebaseConfig = {
    apiKey: '',
    authDomain: '',
    projectId: '',
    storageBucket: '',
    messagingSenderId: '',
    appId: '',
};

if (firebaseConfig.apiKey && firebaseConfig.projectId && firebaseConfig.messagingSenderId && firebaseConfig.appId) {
    firebase.initializeApp(firebaseConfig);

    const messaging = firebase.messaging();

    messaging.onBackgroundMessage((payload) => {
        const title = payload?.notification?.title || 'Shaabyati';
        const options = {
            body: payload?.notification?.body || '',
            icon: '/images/loader/s_navy_only.png',
            data: payload?.data || {},
        };

        self.registration.showNotification(title, options);
    });
}
