// ==========================================================================
// Notification Center - keeps the bell menu and the live counters up to date
// ==========================================================================

const POLL_INTERVAL_MS = 30000;

export class NotificationCenter {
  constructor(notificationManager) {
    this.url = document.body.dataset.notificationsFeed;
    this.list = document.querySelector('[data-notification-list]');
    if (!this.url || !this.list) {
      return;
    }

    this.notificationManager = notificationManager;
    this.unread = null;
    this.refresh();
    setInterval(() => this.refresh(), POLL_INTERVAL_MS);

    // Opening a notification or approving a driver changes the counters straight away.
    document.addEventListener('ajax:load', (event) => {
      if (!event.detail.partial) {
        this.refresh();
      }
    });
    document.addEventListener('visibilitychange', () => this.refresh());
  }

  async refresh() {
    if (document.hidden) {
      return;
    }

    try {
      const response = await fetch(this.url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!response.ok) {
        return;
      }

      const { counters, html } = await response.json();
      this.list.innerHTML = html;
      this.updateCounters(counters);
    } catch {
      // Offline or the page is being left: the next tick tries again.
    }
  }

  updateCounters(counters) {
    Object.entries(counters).forEach(([name, count]) => {
      document.querySelectorAll(`[data-counter="${name}"]`).forEach((element) => {
        element.textContent = name === 'unread_notifications' ? Math.min(count, 99) : count;
        element.hidden = count === 0;
      });
    });

    if (this.unread !== null && counters.unread_notifications > this.unread) {
      this.notificationManager?.info(document.body.dataset.newNotification);
    }
    this.unread = counters.unread_notifications;
  }
}
