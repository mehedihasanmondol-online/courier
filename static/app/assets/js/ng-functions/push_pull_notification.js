var PushPullNotification = {
    applicationServerKey:"",
    http:null,
    init:function ($http) {
        this.http = $http;
        const applicationServerKey =
            'BMBlr6YznhYMX3NgcWIDRxZXs0sh7tCv7_YCsWcww0ZCv9WGg-tRCXfMEHTiBPCksSqeve1twlbmVAZFv7GSuj0';
        this.applicationServerKey = applicationServerKey;
        let isPushEnabled = false;

        if (!('serviceWorker' in navigator)) {
            console.warn('Service workers are not supported by this browser');
            this.changePushButtonState('incompatible');
            return;
        }

        if (!('PushManager' in window)) {
            console.warn('Push notifications are not supported by this browser');
            this.changePushButtonState('incompatible');
            return;
        }

        if (!('showNotification' in ServiceWorkerRegistration.prototype)) {
            console.warn('Notifications are not supported by this browser');
            this.changePushButtonState('incompatible');
            return;
        }

        // Check the current Notification permission.
        // If its denied, the button should appears as such, until the user changes the permission manually
        if (Notification.permission === 'denied') {
            console.warn('Notifications are denied by the user');
            this.changePushButtonState('incompatible');
            return;
        }

        console.log('Notification system start');
        PushPullNotification.push_updateSubscription();

    },
    changePushButtonState: function (state) {

    },
    urlBase64ToUint8Array: function (base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');

        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);

        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    },
    checkNotificationPermission: function () {
        return new Promise((resolve, reject) => {
            if (Notification.permission === 'denied') {
                return reject(new Error('Push messages are blocked.'));
            }

            if (Notification.permission === 'granted') {
                return resolve();
            }

            if (Notification.permission === 'default') {
                return Notification.requestPermission().then(result => {
                    if (result !== 'granted') {
                        reject(new Error('Bad permission result'));
                    } else {
                        resolve();
                    }
                });
            }

            return reject(new Error('Unknown permission'));
        });
    },
    push_subscribe: function () {
        this.changePushButtonState('computing');

        return PushPullNotification.checkNotificationPermission()
            .then(() => navigator.serviceWorker.ready)
            .then(serviceWorkerRegistration =>
                serviceWorkerRegistration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: PushPullNotification.urlBase64ToUint8Array(PushPullNotification.applicationServerKey),
                })
            )
            .then(subscription => {
                // Subscription was successful
                // create subscription on your server
                return PushPullNotification.push_sendSubscriptionToServer(subscription, 'POST');
            })
            .then(subscription => subscription && PushPullNotification.changePushButtonState('enabled')) // update your UI
            .catch(e => {
                if (Notification.permission === 'denied') {
                    // The user denied the notification permission which
                    // means we failed to subscribe and the user will need
                    // to manually change the notification permission to
                    // subscribe to push messages
                    console.warn('Notifications are denied by the user.');
                    PushPullNotification.changePushButtonState('incompatible');
                } else {
                    // A problem occurred with the subscription; common reasons
                    // include network errors or the user skipped the permission
                    console.error('Impossible to subscribe to push notifications', e);
                    PushPullNotification.changePushButtonState('disabled');
                }
            });
    },
    push_updateSubscription: function () {
        navigator.serviceWorker.ready
            .then(serviceWorkerRegistration => serviceWorkerRegistration.pushManager.getSubscription())
            .then(subscription => {
                PushPullNotification.changePushButtonState('disabled');
                if (!subscription) {
                    PushPullNotification.push_subscribe();
                    // We aren't subscribed to push, so set UI to allow the user to enable push
                    return;
                }

                // Keep your server in sync with the latest endpoint
                return PushPullNotification.push_sendSubscriptionToServer(subscription, 'PUT');
            })
            .then(subscription => subscription && PushPullNotification.changePushButtonState('enabled')) // Set your UI to show they have subscribed for push messages
            .catch(e => {
                console.error('Error when updating the subscription', e);
            });
    },
    push_unsubscribe: function () {
        this.changePushButtonState('computing');

        // To unsubscribe from push messaging, you need to get the subscription object
        navigator.serviceWorker.ready
            .then(serviceWorkerRegistration => serviceWorkerRegistration.pushManager.getSubscription())
            .then(subscription => {
                // Check that we have a subscription to unsubscribe
                if (!subscription) {
                    // No subscription object, so set the state
                    // to allow the user to subscribe to push
                    PushPullNotification.changePushButtonState('disabled');
                    return;
                }

                // We have a subscription, unsubscribe
                // Remove push subscription from server
                return PushPullNotification.push_sendSubscriptionToServer(subscription, 'DELETE');
            })
            .then(subscription => subscription.unsubscribe())
            .then(() => PushPullNotification.changePushButtonState('disabled'))
            .catch(e => {
                // We failed to unsubscribe, this can lead to
                // an unusual state, so  it may be best to remove
                // the users data from your data store and
                // inform the user that you have done so
                console.error('Error when unsubscribing the user', e);
                PushPullNotification.changePushButtonState('disabled');
            });
    },
    push_sendSubscriptionToServer: function (subscription, method) {
        const key = subscription.getKey('p256dh');
        const token = subscription.getKey('auth');
        const contentEncoding = (PushManager.supportedContentEncodings || ['aesgcm'])[0];

        return new Promise(function (resolve,reject) {
            Models.request_sender(PushPullNotification.http,"post","push_subscription",function (response) {
                if (response.status){
                    resolve();
                }
                else{
                    reject();
                }
            },[],{
                data:{
                    endpoint: subscription.endpoint,
                    publicKey: key ? btoa(String.fromCharCode.apply(null, new Uint8Array(key))) : null,
                    authToken: token ? btoa(String.fromCharCode.apply(null, new Uint8Array(token))) : null,
                    contentEncoding,
                },
            });
        });

    }
};