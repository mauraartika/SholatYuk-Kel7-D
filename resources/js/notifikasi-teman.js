import axios from 'axios';

document.addEventListener('DOMContentLoaded', () => {
    const STORAGE_LATEST_ID_KEY = 'sy_friend_notif_latest_id';
    const STORAGE_SHOWN_IDS_KEY = 'sy_friend_notif_shown_ids';
    const STORAGE_LATEST_REQ_ID_KEY = 'sy_friend_req_latest_id';
    const STORAGE_SHOWN_REQ_IDS_KEY = 'sy_friend_req_shown_ids';
    const STORAGE_LATEST_SOCIAL_ID_KEY = 'sy_friend_social_latest_id';
    const STORAGE_SHOWN_SOCIAL_IDS_KEY = 'sy_friend_social_shown_ids';
    const POLLING_INTERVAL = 5000;

    let pollingTimer = null;
    let isCheckingNotifications = false;
    let isPopupOpen = false;
    const popupQueue = [];
    let lastPendingRequestCount = null;

    function getStoredId(key) {
        try {
            const raw = sessionStorage.getItem(key);
            if (raw === null) return null;
            const parsed = Number(raw);
            return Number.isFinite(parsed) && parsed >= 0 ? parsed : null;
        } catch {
            return null;
        }
    }

    function setStoredId(key, id) {
        try {
            sessionStorage.setItem(key, String(id));
        } catch {
            // Abaikan jika sessionStorage dibatasi browser.
        }
    }

    function getStoredIdSet(key) {
        try {
            const raw = sessionStorage.getItem(key);
            if (!raw) return new Set();
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed)
                ? new Set(parsed.map((id) => Number(id)))
                : new Set();
        } catch {
            return new Set();
        }
    }

    function rememberStoredId(key, id) {
        const storedIds = getStoredIdSet(key);
        storedIds.add(Number(id));
        const trimmed = Array.from(storedIds).slice(-100);
        try {
            sessionStorage.setItem(key, JSON.stringify(trimmed));
        } catch {
            // Abaikan jika sessionStorage dibatasi browser.
        }
    }

    async function markSocialInfoAsRead() {
        try {
            await axios.post('/api/notifikasi-teman/sosial/baca', {}, {
                headers: {
                    Accept: 'application/json',
                },
            });
            updateUnreadBadge();
        } catch {
            // Abaikan jika gagal; akan dibersihkan saat membuka /teman.
        }
    }

    async function updateUnreadBadge() {
        try {
            const response = await axios.get('/api/notifikasi-teman/unread', {
                headers: {
                    Accept: 'application/json',
                },
            });

            const unreadCount = Number(response.data.unread_count ?? 0);
            const pendingReqCount = Number(response.data.pending_request_count ?? 0);

            const badges = [
                document.getElementById('community-unread-badge-desktop'),
                document.getElementById('community-unread-badge-mobile'),
            ];

            badges.forEach((badge) => {
                if (!badge) return;
                badge.style.display = unreadCount > 0 ? 'block' : 'none';
            });

            document.querySelectorAll('[data-community-unread-dot]').forEach((dot) => {
                dot.style.display = unreadCount > 0 ? 'inline-block' : 'none';
            });

            document.querySelectorAll('[data-friend-request-badge]').forEach((badge) => {
                badge.textContent = pendingReqCount > 99 ? '99+' : String(pendingReqCount);
                badge.style.display = pendingReqCount > 0 ? 'inline-flex' : 'none';
            });
        } catch (error) {
            console.error(
                'Gagal memperbarui badge notifikasi:',
                error.response?.status ?? error.message
            );
        }
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => {
            const entities = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            };

            return entities[character];
        });
    }

    function enqueueFriendNotification(notification) {
        popupQueue.push(notification);
        if (!isPopupOpen) {
            processPopupQueue();
        }
    }

    function processPopupQueue() {
        if (isPopupOpen || popupQueue.length === 0) {
            return;
        }

        isPopupOpen = true;
        const notification = popupQueue.shift();

        showFriendNotification(notification, () => {
            isPopupOpen = false;
            processPopupQueue();
        });
    }

    function showFriendNotification(notification, onClosed) {
        const isFriendRequest = notification.type === 'friend_request';
        const isSocialInfo = notification.type === 'social_info';

        let headerTitle = '🔔 Pengingat Sholat Teman';
        let actionHtml = '';

        if (isFriendRequest) {
            headerTitle = '👋 Permintaan Pertemanan Baru';
            actionHtml = `<a href="/teman" class="friend-notification-action">Lihat Permintaan →</a>`;
        } else if (isSocialInfo) {
            headerTitle = 'ℹ️ Info Pertemanan';
            actionHtml = `<button type="button" class="friend-notification-action friend-notification-action-secondary" data-dismiss-popup>Mengerti</button>`;
        }

        const overlay = document.createElement('div');
        overlay.className = 'friend-notification-overlay';

        const popup = document.createElement('div');
        popup.className = 'friend-notification-popup';
        popup.setAttribute('role', 'dialog');
        popup.setAttribute('aria-modal', 'true');
        popup.setAttribute('aria-label', headerTitle);

        popup.innerHTML = `
            <div class="friend-notification-header">
                <span>${headerTitle}</span>
                <button
                    type="button"
                    class="friend-notification-close"
                    aria-label="Tutup notifikasi"
                >
                    &times;
                </button>
            </div>
            <div class="friend-notification-body">
                <strong>${escapeHTML(notification.sender_name)}</strong>
                <p>${escapeHTML(notification.message)}</p>
                ${actionHtml}
            </div>
        `;

        overlay.appendChild(popup);
        document.body.appendChild(overlay);

        const closeButton = popup.querySelector('.friend-notification-close');
        const dismissButton = popup.querySelector('[data-dismiss-popup]');
        let isClosed = false;
        let timeoutId;

        function closePopup() {
            if (isClosed) return;
            isClosed = true;
            clearTimeout(timeoutId);
            overlay.remove();
            document.removeEventListener('keydown', handleEscape);

            if (isSocialInfo) {
                markSocialInfoAsRead();
            }

            if (typeof onClosed === 'function') {
                onClosed();
            }
        }

        function handleEscape(event) {
            if (event.key === 'Escape') {
                closePopup();
            }
        }

        closeButton.addEventListener('click', closePopup);
        if (dismissButton) {
            dismissButton.addEventListener('click', closePopup);
        }

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                closePopup();
            }
        });

        document.addEventListener('keydown', handleEscape);
        timeoutId = setTimeout(closePopup, 10000);
    }

    function updateUnreadBadges(unreadCounts = {}, pendingRequestCount = 0) {
        document.querySelectorAll('[data-unread-badge-for]').forEach((badge) => {
            const friendId = badge.dataset.unreadBadgeFor;
            const total = Number(unreadCounts[friendId] ?? 0);

            badge.textContent = total > 99 ? '99+' : String(total);
            badge.style.display = total > 0 ? 'inline-flex' : 'none';
        });

        document.querySelectorAll('[data-friend-request-badge]').forEach((badge) => {
            badge.textContent = pendingRequestCount > 99 ? '99+' : String(pendingRequestCount);
            badge.style.display = pendingRequestCount > 0 ? 'inline-flex' : 'none';
        });
    }

    async function refreshTemanLists(unreadCounts = {}, pendingReqCount = 0) {
        const wrapper = document.getElementById('teman-lists-wrapper');
        if (!wrapper) {
            return;
        }

        try {
            const response = await axios.get('/teman', {
                headers: {
                    Accept: 'text/html',
                },
            });

            const parser = new DOMParser();
            const doc = parser.parseFromString(response.data, 'text/html');
            const freshWrapper = doc.getElementById('teman-lists-wrapper');

            if (freshWrapper) {
                wrapper.innerHTML = freshWrapper.innerHTML;
                updateUnreadBadges(unreadCounts, pendingReqCount);
            }
        } catch {
            // Abaikan jika gagal menyegarkan daftar di latar belakang.
        }
    }

    async function checkFriendNotifications() {
        if (isCheckingNotifications) {
            return;
        }

        isCheckingNotifications = true;

        try {
            const currentLatestId = getStoredId(STORAGE_LATEST_ID_KEY);
            const currentLatestReqId = getStoredId(STORAGE_LATEST_REQ_ID_KEY);
            const currentLatestSocialId = getStoredId(STORAGE_LATEST_SOCIAL_ID_KEY);
            const params = {};

            if (currentLatestId !== null) {
                params.after_id = currentLatestId;
            }

            if (currentLatestReqId !== null) {
                params.after_request_id = currentLatestReqId;
            }

            if (currentLatestSocialId !== null) {
                params.after_social_id = currentLatestSocialId;
            }

            const response = await axios.get('/api/notifikasi-teman', {
                params,
                headers: {
                    Accept: 'application/json',
                },
            });

            const data = response.data;
            const pendingReqCount = Number(data.pending_request_count ?? 0);

            updateUnreadBadges(data.unread_counts ?? {}, pendingReqCount);

            const hasNewRequestOrInfo =
                (data.friend_requests?.length ?? 0) > 0 ||
                (data.social_infos?.length ?? 0) > 0;
            const pendingCountChanged =
                lastPendingRequestCount !== null &&
                lastPendingRequestCount !== pendingReqCount;

            lastPendingRequestCount = pendingReqCount;

            if (hasNewRequestOrInfo || pendingCountChanged) {
                await refreshTemanLists(data.unread_counts ?? {}, pendingReqCount);
            }

            // 1. Proses notifikasi pengingat sholat teman
            if (currentLatestId === null) {
                setStoredId(STORAGE_LATEST_ID_KEY, Number(data.latest_id ?? 0));
            } else {
                const notifications = data.notifications ?? [];
                const newestId = notifications.reduce(
                    (maxId, notification) => Math.max(maxId, Number(notification.id)),
                    Math.max(currentLatestId, Number(data.latest_id ?? 0))
                );

                setStoredId(STORAGE_LATEST_ID_KEY, newestId);

                const shownIds = getStoredIdSet(STORAGE_SHOWN_IDS_KEY);

                for (const notification of notifications) {
                    const notificationId = Number(notification.id);
                    if (shownIds.has(notificationId)) {
                        continue;
                    }

                    rememberStoredId(STORAGE_SHOWN_IDS_KEY, notificationId);

                    if (Number(notification.sender_id) === Number(window.activeStreakFriendId)) {
                        continue;
                    }

                    enqueueFriendNotification({
                        ...notification,
                        type: 'reminder',
                    });
                }
            }

            // 2. Proses notifikasi permintaan pertemanan baru
            if (currentLatestReqId === null) {
                setStoredId(STORAGE_LATEST_REQ_ID_KEY, Number(data.latest_request_id ?? 0));
            } else {
                const friendRequests = data.friend_requests ?? [];
                const newestReqId = friendRequests.reduce(
                    (maxId, req) => Math.max(maxId, Number(req.id)),
                    Math.max(currentLatestReqId, Number(data.latest_request_id ?? 0))
                );

                setStoredId(STORAGE_LATEST_REQ_ID_KEY, newestReqId);

                const shownReqIds = getStoredIdSet(STORAGE_SHOWN_REQ_IDS_KEY);

                for (const req of friendRequests) {
                    const reqId = Number(req.id);
                    if (shownReqIds.has(reqId)) {
                        continue;
                    }

                    rememberStoredId(STORAGE_SHOWN_REQ_IDS_KEY, reqId);
                    enqueueFriendNotification({
                        ...req,
                        type: 'friend_request',
                    });
                }
            }

            // 3. Proses notifikasi info pertemanan (permintaan ditolak)
            if (currentLatestSocialId === null) {
                setStoredId(STORAGE_LATEST_SOCIAL_ID_KEY, Number(data.latest_social_id ?? 0));
            } else {
                const socialInfos = data.social_infos ?? [];
                const newestSocialId = socialInfos.reduce(
                    (maxId, info) => Math.max(maxId, Number(info.id)),
                    Math.max(currentLatestSocialId, Number(data.latest_social_id ?? 0))
                );

                setStoredId(STORAGE_LATEST_SOCIAL_ID_KEY, newestSocialId);

                const shownSocialIds = getStoredIdSet(STORAGE_SHOWN_SOCIAL_IDS_KEY);

                for (const info of socialInfos) {
                    const infoId = Number(info.id);
                    if (shownSocialIds.has(infoId)) {
                        continue;
                    }

                    rememberStoredId(STORAGE_SHOWN_SOCIAL_IDS_KEY, infoId);
                    enqueueFriendNotification({
                        ...info,
                        type: 'social_info',
                    });
                }
            }
        } catch (error) {
            console.error(
                'Gagal memeriksa notifikasi teman:',
                error.response?.status ?? error.message
            );
        } finally {
            isCheckingNotifications = false;
        }
    }

    function startPolling() {
        if (pollingTimer !== null) {
            return;
        }

        checkFriendNotifications();
        updateUnreadBadge();

        pollingTimer = setInterval(() => {
            if (!document.hidden) {
                checkFriendNotifications();
                updateUnreadBadge();
            }
        }, POLLING_INTERVAL);
    }

    function stopPolling() {
        if (pollingTimer !== null) {
            clearInterval(pollingTimer);
            pollingTimer = null;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopPolling();
        } else {
            startPolling();
        }
    });

    window.addEventListener('pageshow', () => {
        if (document.hidden) {
            return;
        }

        document.querySelectorAll('.friend-notification-overlay').forEach((overlay) => {
            overlay.remove();
        });
        popupQueue.length = 0;
        isPopupOpen = false;

        checkFriendNotifications();
        updateUnreadBadge();
    });

    startPolling();
});
