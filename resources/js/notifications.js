const DEFAULT_DURATION = 4000;
const EXIT_DURATION = 180;

export function bootNotifications() {
    document.querySelectorAll('[data-notification]').forEach((notification) => {
        enhanceNotification(notification);
    });
}

export function createNotification(message, { type = 'success', stack, duration = DEFAULT_DURATION } = {}) {
    if (!stack) {
        return null;
    }

    const notification = document.createElement('div');
    notification.className = `toast toast--${type}`;
    notification.dataset.notification = '';

    const content = document.createElement('div');
    content.className = 'notification__content';
    content.textContent = message;

    const closeButton = createCloseButton();

    notification.append(content, closeButton);
    stack.append(notification);
    enhanceNotification(notification, { duration });

    return notification;
}

function enhanceNotification(notification, { duration = DEFAULT_DURATION } = {}) {
    if (notification.dataset.notificationReady === 'true') {
        return;
    }

    notification.dataset.notificationReady = 'true';

    if (!notification.querySelector('[data-notification-close]')) {
        notification.append(createCloseButton());
    }

    const close = () => removeNotification(notification);
    const timer = window.setTimeout(close, duration);

    notification.dataset.notificationTimer = String(timer);
    notification.querySelector('[data-notification-close]')?.addEventListener('click', close);
}

function removeNotification(notification) {
    if (!notification.isConnected || notification.classList.contains('is-leaving')) {
        return;
    }

    const timer = Number(notification.dataset.notificationTimer);
    if (timer) {
        window.clearTimeout(timer);
    }

    notification.classList.add('is-leaving');
    window.setTimeout(() => notification.remove(), EXIT_DURATION);
}

function createCloseButton() {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'notification__close';
    button.dataset.notificationClose = '';
    button.setAttribute('aria-label', 'Notificatie sluiten');
    button.textContent = 'x';

    return button;
}
