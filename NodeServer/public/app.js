const form = document.querySelector('#room-form');
const userIdInput = document.querySelector('#user-id');
const roomTypeInput = document.querySelector('#room-type');
const roomIdLabel = document.querySelector('#room-id-label');
const apiUrlInput = document.querySelector('#api-url');
const apiTokenInput = document.querySelector('#api-token');
const connectButton = document.querySelector('#connect-button');
const connectionStatus = document.querySelector('#connection-status');
const connectionLabel = document.querySelector('#connection-label');
const roomLabel = document.querySelector('#room-label');
const offersList = document.querySelector('#offers-list');
const offerCount = document.querySelector('#offer-count');
const emptyState = document.querySelector('#empty-state');
const formError = document.querySelector('#form-error');
const loadOffersSection = document.querySelector('#load-offers');
const orderIdInput = document.querySelector('#order-id');
const loadOffersButton = document.querySelector('#load-offers-button');
const acceptedOfferModal = document.querySelector('#offer-accepted-modal');
const paymentModalOrder = document.querySelector('#payment-modal-order');
const paymentModalPrice = document.querySelector('#payment-modal-price');
const paymentModalFees = document.querySelector('#payment-modal-fees');
const paymentModalTotal = document.querySelector('#payment-modal-total');

const STORAGE_KEY = 'wensh-negotiation-simulator';

let socket = null;
let accountType = 'user';
let accountId = null;

/**
 * One negotiation per thread key:
 * - user account: order + Wensh (the user negotiates with each Wensh separately).
 * - Wensh account: order (the Wensh negotiates with the order's user only).
 *
 * @type {Map<string, {orderId: number, wenshId: number|null, wenshName: string|null, offers: Map<number, object>, closed: boolean, error: string|null, element: HTMLElement}>}
 */
const threads = new Map();

function setConnectionState(state, label) {
    connectionStatus.dataset.state = state;
    connectionLabel.textContent = label;
}

function showFormError(message) {
    formError.textContent = message ?? '';
    formError.hidden = !message;
}

function formatPrice(value) {
    const amount = Number(value);

    if (!Number.isFinite(amount)) {
        return '—';
    }

    return new Intl.NumberFormat('ar-EG', {
        style: 'currency',
        currency: 'EGP',
        maximumFractionDigits: 2,
    }).format(amount);
}

function formatTime(value) {
    const date = value ? new Date(String(value).replace(' ', 'T')) : new Date();

    return new Intl.DateTimeFormat('ar-EG', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(Number.isNaN(date.getTime()) ? new Date() : date);
}

const statusLabels = {
    pending: 'في انتظار الرد',
    pending_for_payed: 'مقبول - في انتظار الدفع',
    accepted: 'مقبول',
    rejected: 'اتلغى بسعر أحدث',
};

/* ---------------------------------------------------------------- API */

function apiBase() {
    return apiUrlInput.value.trim().replace(/\/+$/, '');
}

async function apiRequest(method, path, body) {
    const response = await fetch(`${apiBase()}${path}`, {
        method,
        headers: {
            Accept: 'application/json',
            'Accept-Language': 'ar',
            Authorization: `Bearer ${apiTokenInput.value.trim()}`,
            ...(body ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
    });
    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstError = json?.errors ? Object.values(json.errors).flat()[0] : null;
        throw new Error(firstError ?? json?.message ?? `HTTP ${response.status}`);
    }

    return json;
}

function sendPrice(thread, price) {
    if (accountType === 'user') {
        const wenshOffer = latestOffer(thread);

        return apiRequest('POST', '/user/order/offers', { offer_id: wenshOffer.id, price });
    }

    return apiRequest('POST', '/driver/offers', { order_id: thread.orderId, price });
}

function acceptOffer(offer) {
    return accountType === 'user'
        ? apiRequest('PATCH', `/user/order/offers/${offer.id}/accept`)
        : apiRequest('PATCH', `/driver/offers/${offer.id}/accept`);
}

/* ------------------------------------------------------------ threads */

function threadKey(offer) {
    return accountType === 'wensh'
        ? String(offer.order_id)
        : `${offer.order_id}:${offer.wensh_id ?? 'all'}`;
}

function isMine(offer) {
    return offer.made_from === accountType;
}

function latestOffer(thread) {
    return [...thread.offers.values()].sort((a, b) => b.id - a.id)[0];
}

function getThread(offer) {
    const key = threadKey(offer);

    if (!threads.has(key)) {
        const element = document.createElement('article');
        element.className = 'thread-card';
        threads.set(key, {
            orderId: Number(offer.order_id),
            wenshId: offer.wensh_id ?? null,
            wenshName: null,
            offers: new Map(),
            closed: false,
            error: null,
            element,
        });
    }

    return threads.get(key);
}

/**
 * Add an offer to its negotiation. A new price closes the negotiation's previous open prices,
 * the same as the backend; the order's opening offer to every Wensh (no wensh_id) stays open.
 */
function addOfferToThread(offer, { wenshName = null } = {}) {
    const thread = getThread(offer);

    if (offer.status === 'pending') {
        thread.offers.forEach((existing) => {
            if (existing.id !== offer.id && existing.status === 'pending' && existing.wensh_id != null) {
                existing.status = 'rejected';
            }
        });
    }

    thread.offers.set(offer.id, { ...thread.offers.get(offer.id), ...offer });
    thread.wenshName = wenshName ?? thread.wenshName;
    thread.wenshId = thread.wenshId ?? offer.wensh_id ?? null;
    thread.error = null;

    renderThread(thread, { moveToTop: true });
}

/**
 * Mark an offer as accepted (or awaiting payment) and close every negotiation on its order.
 */
function markAccepted(offerId, orderId, status) {
    threads.forEach((thread) => {
        if (thread.orderId !== Number(orderId)) {
            return;
        }

        thread.offers.forEach((offer) => {
            if (offer.id === Number(offerId)) {
                offer.status = status;
            } else if (offer.status === 'pending') {
                offer.status = 'rejected';
            }
        });
        thread.closed = true;
        renderThread(thread);
    });
}

function renderThread(thread, { moveToTop = false } = {}) {
    const { element } = thread;
    const latest = latestOffer(thread);
    const otherSidePending = latest && !isMine(latest) && latest.status === 'pending';
    const canSend = !thread.closed && (accountType === 'wensh' || otherSidePending);
    const canAccept = !thread.closed && otherSidePending;

    element.dataset.closed = String(thread.closed);
    element.replaceChildren();

    /* Header */
    const header = document.createElement('div');
    header.className = 'thread-header';

    const titles = document.createElement('div');
    const title = document.createElement('h3');
    title.className = 'thread-title';
    title.textContent = accountType === 'user'
        ? `${thread.wenshName ?? `ونش #${thread.wenshId ?? '—'}`}`
        : `طلب #${thread.orderId}`;

    const subtitle = document.createElement('p');
    subtitle.className = 'thread-subtitle';
    subtitle.textContent = accountType === 'user'
        ? `طلب #${thread.orderId}`
        : `مستخدم #${latest?.user_id ?? '—'}`;
    titles.append(title, subtitle);

    const badge = document.createElement('span');
    badge.className = 'thread-badge';

    if (thread.closed) {
        badge.dataset.state = 'done';
        badge.textContent = 'تم الاتفاق';
    } else if (otherSidePending) {
        badge.textContent = 'مستني ردك';
    } else {
        badge.dataset.state = 'mine';
        badge.textContent = 'مستني رد الطرف التاني';
    }

    header.append(titles, badge);

    /* Messages */
    const messages = document.createElement('div');
    messages.className = 'thread-messages';

    [...thread.offers.values()]
        .sort((a, b) => a.id - b.id)
        .forEach((offer) => {
            const bubble = document.createElement('div');
            bubble.className = 'bubble';
            bubble.dataset.side = isMine(offer) ? 'mine' : 'theirs';
            bubble.dataset.status = offer.status;

            const who = document.createElement('span');
            who.className = 'bubble-who';
            who.textContent = isMine(offer)
                ? 'أنت'
                : offer.made_from === 'wensh' ? 'السواق' : (offer.wensh_id == null ? 'العميل - عرض لكل السواقين' : 'العميل');

            const price = document.createElement('span');
            price.className = 'bubble-price';
            price.textContent = formatPrice(offer.price);

            const meta = document.createElement('span');
            meta.className = 'bubble-meta';
            meta.textContent = `#${offer.id} · ${statusLabels[offer.status] ?? offer.status} · ${formatTime(offer.created_at)}`;

            bubble.append(who, price, meta);
            messages.append(bubble);
        });

    element.append(header, messages);

    /* Actions */
    if (canSend || canAccept) {
        const actions = document.createElement('div');
        actions.className = 'thread-actions';
        const buttons = [];

        if (canAccept) {
            const acceptButton = document.createElement('button');
            acceptButton.type = 'button';
            acceptButton.className = 'accept-button';
            acceptButton.textContent = `قبول ${formatPrice(latest.price)}`;
            acceptButton.addEventListener('click', () => runAction(thread, buttons, async () => {
                const json = await acceptOffer(latest);
                const summary = json.data;
                markAccepted(summary.offer_id, summary.order_id, summary.offer_status);
                showAcceptedOffer(summary);
            }));
            buttons.push(acceptButton);
            actions.append(acceptButton);
        }

        if (canSend) {
            const priceInput = document.createElement('input');
            priceInput.type = 'number';
            priceInput.min = '0.01';
            priceInput.step = '0.01';
            priceInput.placeholder = 'سعر جديد';

            const sendButton = document.createElement('button');
            sendButton.type = 'button';
            sendButton.textContent = 'عرض سعر تاني';
            sendButton.addEventListener('click', () => runAction(thread, buttons, async () => {
                const price = Number(priceInput.value);

                if (!(price > 0)) {
                    throw new Error('اكتب سعر أكبر من صفر.');
                }

                const json = await sendPrice(thread, price);
                addOfferToThread(json.data);
            }));
            priceInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    sendButton.click();
                }
            });
            buttons.push(sendButton);
            actions.append(priceInput, sendButton);
        }

        element.append(actions);
    }

    if (thread.error) {
        const error = document.createElement('p');
        error.className = 'thread-error';
        error.textContent = thread.error;
        element.append(error);
    }

    if (moveToTop || !element.isConnected) {
        offersList.prepend(element);
    }

    emptyState.hidden = true;
    offerCount.textContent = String(threads.size);
}

async function runAction(thread, buttons, action) {
    buttons.forEach((button) => { button.disabled = true; });

    try {
        await action();
    } catch (error) {
        thread.error = error.message;
        renderThread(thread);
    } finally {
        buttons.forEach((button) => { button.disabled = false; });
    }
}

/* -------------------------------------------------------- socket events */

function handleReceivedOffer(payload) {
    const offer = payload?.offer_data ?? payload;

    if (offer?.id == null) {
        return;
    }

    addOfferToThread(offer);
}

function handleAcceptedOffer(payload) {
    const offer = payload?.offer_data ?? payload;

    if (offer?.id == null) {
        return;
    }

    addOfferToThread(offer);
    markAccepted(offer.id, offer.order_id, offer.status);
    showAcceptedOffer({
        order_id: offer.order_id,
        price: offer.price,
        fees: offer.fees,
        driver_price: offer.driver_price,
    });
}

function showAcceptedOffer(summary) {
    paymentModalOrder.textContent = summary?.order_id == null
        ? 'تم تأكيد قبول العرض.'
        : `تم قبول العرض على الطلب رقم ${summary.order_id}.`;
    paymentModalPrice.textContent = formatPrice(summary?.price);
    paymentModalFees.textContent = summary?.fees == null ? '—' : `${Number(summary.fees)}%`;
    paymentModalTotal.textContent = formatPrice(summary?.driver_price);

    if (!acceptedOfferModal.open) {
        acceptedOfferModal.showModal();
    }
}

function closeAcceptedOfferModal() {
    acceptedOfferModal.close();
}

function connectToRoom() {
    if (socket) {
        socket.disconnect();
    }

    threads.clear();
    offerCount.textContent = '0';
    offersList.replaceChildren(emptyState);
    emptyState.hidden = false;
    showFormError(null);
    loadOffersSection.hidden = accountType !== 'user';

    const room = `${accountType}_${accountId}`;
    roomLabel.textContent = `يستمع الآن إلى الغرفة ${room}`;
    setConnectionState('connecting', 'جارٍ الاتصال');
    connectButton.disabled = true;

    socket = io({ auth: { room } });

    socket.on('connect', () => {
        setConnectionState('online', 'متصل');
        connectButton.disabled = false;
    });

    socket.on('connect_error', () => {
        setConnectionState('offline', 'تعذر الاتصال');
        connectButton.disabled = false;
    });

    socket.on('disconnect', () => {
        setConnectionState('offline', 'غير متصل');
        connectButton.disabled = false;
    });

    socket.on('receive_offer', handleReceivedOffer);
    socket.on('offer_accepted', handleAcceptedOffer);
}

/* ----------------------------------------------------------- loading */

async function loadOrderOffers() {
    const orderId = orderIdInput.value.trim();

    if (!orderId) {
        return;
    }

    loadOffersButton.disabled = true;
    showFormError(null);

    try {
        const json = await apiRequest('GET', `/user/orders/${orderId}/offers?per_page=50`);
        const offers = json?.data?.data ?? [];

        if (offers.length === 0) {
            showFormError('مفيش عروض مفتوحة من السواقين على الطلب ده.');
        }

        offers.reverse().forEach((card) => {
            addOfferToThread({
                id: card.id,
                order_id: Number(orderId),
                made_from: 'wensh',
                price: card.price,
                status: 'pending',
                wensh_id: card.wensh?.id ?? null,
            }, { wenshName: card.wensh?.name ?? null });
        });
    } catch (error) {
        showFormError(error.message);
    } finally {
        loadOffersButton.disabled = false;
    }
}

/* ------------------------------------------------------------- setup */

function saveSettings() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({
        apiUrl: apiUrlInput.value.trim(),
        tokens: {
            ...(JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}').tokens ?? {}),
            [`${accountType}_${accountId}`]: apiTokenInput.value.trim(),
        },
    }));
}

function restoreToken() {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}');
    const token = saved.tokens?.[`${roomTypeInput.value}_${userIdInput.value.trim()}`];

    if (token) {
        apiTokenInput.value = token;
    }
}

function updateAccountLabels() {
    const isWensh = roomTypeInput.value === 'wensh';
    roomIdLabel.textContent = isWensh ? 'معرف الونش' : 'معرف المستخدم';
    userIdInput.placeholder = isWensh ? 'مثال: 1' : 'مثال: 12';
}

document.querySelector('#payment-modal-dismiss').addEventListener('click', closeAcceptedOfferModal);
document.querySelector('#payment-modal-confirm').addEventListener('click', closeAcceptedOfferModal);
loadOffersButton.addEventListener('click', loadOrderOffers);
orderIdInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        loadOrderOffers();
    }
});

form.addEventListener('submit', (event) => {
    event.preventDefault();

    accountId = userIdInput.value.trim();
    accountType = roomTypeInput.value;

    if (!accountId) {
        return;
    }

    saveSettings();

    const url = new URL(window.location.href);
    url.searchParams.set('account_type', accountType);
    url.searchParams.set('account_id', accountId);
    window.history.replaceState({}, '', url);
    connectToRoom();
});

roomTypeInput.addEventListener('change', () => {
    updateAccountLabels();
    restoreToken();
});
userIdInput.addEventListener('change', restoreToken);

const savedSettings = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}');

if (savedSettings.apiUrl) {
    apiUrlInput.value = savedSettings.apiUrl;
}

const pageParameters = new URLSearchParams(window.location.search);
const accountIdFromUrl = pageParameters.get('account_id') ?? pageParameters.get('user_id');
const accountTypeFromUrl = pageParameters.get('account_type') ?? 'user';

roomTypeInput.value = accountTypeFromUrl === 'wensh' ? 'wensh' : 'user';
updateAccountLabels();

if (accountIdFromUrl) {
    userIdInput.value = accountIdFromUrl;
    restoreToken();

    if (apiTokenInput.value) {
        form.requestSubmit();
    }
}
