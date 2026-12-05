'use strict';

(function ($) {
    const page = document.getElementById('msgPage');
    if (!page) {
        return;
    }

    const listUrl = page.dataset.listUrl;
    const shell = page.querySelector('#msgShell');
    const listEl = page.querySelector('#conversation-list');
    const loaderEl = page.querySelector('#msgListLoader');
    const threadEl = page.querySelector('.msg-pane--thread');
    const searchWrap = page.querySelector('#msgSearch');
    const searchInput = page.querySelector('#msgSearchInput');
    const soundBtn = page.querySelector('#msgSoundToggle');
    const strings = JSON.parse(page.dataset.strings || '{}');

    const EMOJIS = [
        '😀', '😃', '😄', '😁', '😅', '😂', '🙂', '😉',
        '😊', '😍', '😘', '😎', '🤩', '🤔', '🤗', '😌',
        '😔', '😕', '😢', '😭', '😡', '😱', '😴', '🤝',
        '👍', '👎', '👌', '🙏', '👏', '💪', '🖐️', '✌️',
        '❤️', '🔥', '⭐', '✅', '❌', '⚠️', '❓', '❗',
        '🎉', '🎁', '💰', '💳', '🧾', '📦', '🚚', '🛵',
        '🏠', '📍', '📞', '📧', '🕒', '📅', '📝', '🔔'
    ];

    const POLL_INTERVAL_MS = 4000;

    const initialUnreadEl = page.querySelector('[data-stat="unread"]');
    const state = {
        page: 1,
        key: '',
        unread: false,
        loading: false,
        polling: false,
        hasMore: listEl.dataset.hasMore === '1',
        activeUser: getParam('user'),
        activeConversation: getParam('conversation'),
        lastMessageId: 0,
        lastUnreadCount: initialUnreadEl ? parseInt(initialUnreadEl.textContent, 10) || 0 : 0,
        soundEnabled: window.localStorage.getItem('samebab_admin_chat_sound') !== '0'
    };

    function getParam(name) {
        return new URLSearchParams(window.location.search).get(name) || '';
    }

    function toast(type, message) {
        if (window.toastr && message) {
            toastr[type](message, { CloseButton: true, ProgressBar: true });
        }
    }

    function updateSoundButton() {
        if (!soundBtn) {
            return;
        }
        soundBtn.classList.toggle('is-on', state.soundEnabled);
        const icon = soundBtn.querySelector('i');
        if (icon) {
            icon.className = state.soundEnabled ? 'tio-notifications-on-outlined' : 'tio-notifications-off-outlined';
        }
        const label = state.soundEnabled ? (strings.sound_on || 'Sound alerts on') : (strings.sound_off || 'Sound alerts muted');
        soundBtn.setAttribute('title', label);
        soundBtn.setAttribute('aria-label', label);
    }

    function playNotificationChime() {
        if (!state.soundEnabled) {
            return;
        }
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                return;
            }
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(740, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(980, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.06, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.26);
        } catch (_err) {
            // Browser autoplay policy may block audio before first user gesture.
        }
    }

    updateSoundButton();
    if (soundBtn) {
        soundBtn.addEventListener('click', function () {
            state.soundEnabled = !state.soundEnabled;
            window.localStorage.setItem('samebab_admin_chat_sound', state.soundEnabled ? '1' : '0');
            updateSoundButton();
        });
    }

    function updateCounters(totalCount, unreadCount) {
        if (typeof totalCount === 'number') {
            page.querySelectorAll('[data-stat="total"]').forEach(function (el) {
                el.textContent = String(totalCount);
            });
        }
        if (typeof unreadCount === 'number') {
            if (unreadCount > state.lastUnreadCount) {
                playNotificationChime();
            }
            state.lastUnreadCount = unreadCount;
            page.querySelectorAll('[data-stat="unread"]').forEach(function (el) {
                el.textContent = String(unreadCount);
            });
        }
    }

    /* ----------------------------------------------------------------------
       Conversation list
       ---------------------------------------------------------------------- */
    function requestUrl(pageNumber) {
        const params = new URLSearchParams({ page: pageNumber });
        if (state.key) {
            params.set('key', state.key);
        }
        if (state.unread) {
            params.set('unread', '1');
        }
        return listUrl + '?' + params.toString();
    }

    function markActiveRow() {
        $(listEl).find('.customer-list').removeClass('conv-active');
        if (!state.activeUser) {
            return;
        }
        const row = document.getElementById('customer-' + state.activeUser);
        if (row) {
            row.classList.add('conv-active');
            row.classList.remove('is-unread');
            $(row).find('.msg-item__badge').remove();
        }
    }

    function setLoading(isLoading) {
        state.loading = isLoading;
        loaderEl.hidden = !isLoading;
    }

    function reloadList(silent) {
        state.page = 1;
        if (!silent) {
            setLoading(true);
        }
        return $.get(requestUrl(1))
            .done(function (data) {
                const prevScroll = listEl.scrollTop;
                listEl.innerHTML = data.html;
                state.hasMore = !!data.has_more;
                listEl.scrollTop = silent ? prevScroll : 0;
                updateCounters(data.total_conversations, data.unread_conversations);
                markActiveRow();
            })
            .fail(function () {
                if (!silent) {
                    toast('error', strings.load_failed);
                }
            })
            .always(function () {
                if (!silent) {
                    setLoading(false);
                }
            });
    }

    function loadNextPage() {
        if (state.loading || !state.hasMore) {
            return;
        }
        setLoading(true);
        $.get(requestUrl(state.page + 1))
            .done(function (data) {
                if (!$.trim(data.html)) {
                    state.hasMore = false;
                    return;
                }
                state.page += 1;
                state.hasMore = !!data.has_more;
                $(listEl).append(data.html);
                updateCounters(data.total_conversations, data.unread_conversations);
                markActiveRow();
            })
            .fail(function () {
                toast('error', strings.load_failed);
            })
            .always(function () {
                setLoading(false);
            });
    }

    $(function () {
        window.conversationList = function () {
            return reloadList(true);
        };
    });

    let searchTimer = null;
    $(searchInput).on('input', function () {
        const value = this.value.trim();
        searchWrap.classList.toggle('has-value', value.length > 0);
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            if (value === state.key) {
                return;
            }
            state.key = value;
            reloadList(false);
        }, 350);
    });

    $(page).on('click', '#msgSearchClear', function () {
        searchInput.value = '';
        searchWrap.classList.remove('has-value');
        if (state.key) {
            state.key = '';
            reloadList(false);
        }
        searchInput.focus();
    });

    $(page).on('click', '.msg-filter', function () {
        const unread = this.dataset.filter === 'unread';
        if (unread === state.unread) {
            return;
        }
        state.unread = unread;
        $(page).find('.msg-filter').removeClass('is-active');
        this.classList.add('is-active');
        reloadList(false);
    });

    $(listEl).on('scroll', function () {
        if (this.scrollTop + this.clientHeight >= this.scrollHeight - 120) {
            loadNextPage();
        }
    });

    /* ----------------------------------------------------------------------
       Opening a conversation & live polling
       ---------------------------------------------------------------------- */
    function syncLastMessageIdFromDom() {
        const threadRoot = threadEl.querySelector('.msg-thread');
        if (threadRoot && threadRoot.dataset.lastMessageId) {
            state.lastMessageId = parseInt(threadRoot.dataset.lastMessageId, 10) || 0;
        }
    }

    function openConversation(url, conversationId, userId) {
        state.activeUser = String(userId);
        state.activeConversation = String(conversationId);
        state.lastMessageId = 0;
        markActiveRow();

        if (shell) {
            shell.classList.add('is-thread-open');
        }

        $.get(url)
            .done(function (data) {
                const params = new URLSearchParams(window.location.search);
                params.set('conversation', conversationId);
                params.set('user', userId);
                window.history.replaceState({}, '', window.location.pathname + '?' + params.toString());
                threadEl.innerHTML = data.view;
                if (typeof data.last_message_id === 'number') {
                    state.lastMessageId = data.last_message_id;
                } else {
                    syncLastMessageIdFromDom();
                }
                reloadList(true);
            })
            .fail(function () {
                toast('error', strings.load_failed);
            });
    }

    function pollActiveThreadAndInbox() {
        if (document.hidden || state.polling || state.loading) {
            return;
        }
        state.polling = true;

        const requests = [];
        if (state.page === 1) {
            requests.push(reloadList(true));
        }

        if (state.activeConversation && state.activeUser) {
            const pollUrl = page.dataset.viewUrl + '/' + state.activeConversation + '/' + state.activeUser +
                '?poll=1&after_id=' + encodeURIComponent(state.lastMessageId);

            const req = $.get(pollUrl).done(function (data) {
                if (!data || data.unchanged || !data.view) {
                    return;
                }
                const prevBody = threadEl.querySelector('#msgThreadBody');
                const wasNearBottom = !prevBody ||
                    (prevBody.scrollHeight - prevBody.scrollTop - prevBody.clientHeight < 120);

                // Parse detached HTML so we only update messages & ongoing order bar,
                // never erasing text or attachments inside the agent composer.
                const tmp = document.createElement('div');
                tmp.innerHTML = data.view;
                const nextBody = tmp.querySelector('#msgThreadBody');
                const nextOngoing = tmp.querySelector('#msgOngoingBar');
                const prevOngoing = threadEl.querySelector('#msgOngoingBar');
                const threadRoot = threadEl.querySelector('.msg-thread');

                if (prevBody && nextBody) {
                    prevBody.innerHTML = nextBody.innerHTML;
                    if (prevOngoing && nextOngoing) {
                        prevOngoing.innerHTML = nextOngoing.innerHTML;
                    }
                    if (threadRoot && typeof data.last_message_id === 'number') {
                        threadRoot.dataset.lastMessageId = String(data.last_message_id);
                    }
                    if (wasNearBottom) {
                        scrollThreadToEnd();
                    }
                    if (state.lastMessageId > 0 && data.last_message_id > state.lastMessageId) {
                        playNotificationChime();
                    }
                    state.lastMessageId = data.last_message_id || state.lastMessageId;
                }
            });
            requests.push(req);
        }

        $.when.apply($, requests).always(function () {
            state.polling = false;
        });
    }

    window.setInterval(pollActiveThreadAndInbox, POLL_INTERVAL_MS);

    window.viewAdminConvs = function (url, idToActive, conversationId, senderId) {
        openConversation(url, conversationId, senderId);
    };

    $(page).on('click', '.view-conv', function () {
        openConversation(this.dataset.url, this.dataset.convId, this.dataset.senderId);
    });

    $(page).on('keydown', '.view-conv', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openConversation(this.dataset.url, this.dataset.convId, this.dataset.senderId);
        }
    });

    $(page).on('click', '.msg-thread__back', function () {
        if (shell) {
            shell.classList.remove('is-thread-open');
        }
    });

    /* ----------------------------------------------------------------------
       Thread: runs on every injected copy, whoever injected it
       ---------------------------------------------------------------------- */
    function scrollThreadToEnd() {
        const body = threadEl.querySelector('#msgThreadBody');
        if (body) {
            body.scrollTop = body.scrollHeight;
        }
    }

    function buildEmojiPanel() {
        const panel = threadEl.querySelector('#msgEmojiPanel');
        if (!panel || panel.childElementCount) {
            return;
        }
        panel.innerHTML = EMOJIS.map(function (emoji) {
            return '<button type="button" class="msg-emoji__btn" data-emoji="' + emoji + '">' + emoji + '</button>';
        }).join('');
    }

    function onThreadRendered() {
        if (!threadEl.querySelector('.msg-thread')) {
            return;
        }
        syncLastMessageIdFromDom();
        buildEmojiPanel();
        scrollThreadToEnd();
        resetAttachments();

        if (window.matchMedia('(min-width: 992px)').matches) {
            const input = threadEl.querySelector('#msgComposerInput');
            if (input) {
                input.focus();
            }
        }
    }

    new MutationObserver(onThreadRendered).observe(threadEl, { childList: true });
    onThreadRendered();

    /* ----------------------------------------------------------------------
       Composer & Quick Replies
       ---------------------------------------------------------------------- */
    const MAX_ATTACHMENTS = 5;
    let attachments = [];
    let previewUrls = [];

    function resetAttachments() {
        attachments = [];
        renderAttachments();
    }

    function renderAttachments() {
        const wrap = threadEl.querySelector('#msgComposerPreviews');
        const input = threadEl.querySelector('#msgComposerFiles');
        if (!wrap || !input) {
            return;
        }

        previewUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });
        previewUrls = attachments.map(function (file) {
            return URL.createObjectURL(file);
        });

        wrap.innerHTML = attachments.map(function (file, index) {
            return '<div class="msg-preview">' +
                '<img src="' + previewUrls[index] + '" alt="">' +
                '<button type="button" class="msg-preview__remove" data-remove-attachment="' + index + '" ' +
                'aria-label="' + (strings.remove || 'Remove') + '"><i class="tio-clear"></i></button>' +
                '</div>';
        }).join('');

        const transfer = new DataTransfer();
        attachments.forEach(function (file) {
            transfer.items.add(file);
        });
        input.files = transfer.files;
    }

    function autoGrow(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 140) + 'px';
    }

    $(page).on('input', '#msgComposerInput', function () {
        autoGrow(this);
    });

    $(page).on('click', '[data-quick-reply]', function () {
        const input = threadEl.querySelector('#msgComposerInput');
        if (!input) {
            return;
        }
        input.value = this.dataset.quickReply || '';
        autoGrow(input);
        input.focus();
    });

    $(page).on('keydown', '#msgComposerInput', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            $(this).closest('form').trigger('submit');
        }
    });

    $(page).on('change', '#msgComposerFiles', function () {
        const picked = Array.prototype.slice.call(this.files).filter(function (file) {
            return file.type.indexOf('image/') === 0;
        });
        if (picked.length !== this.files.length) {
            toast('error', strings.images_only);
        }
        const room = MAX_ATTACHMENTS - attachments.length;
        if (picked.length > room) {
            toast('warning', strings.attachment_limit);
        }
        attachments = attachments.concat(picked.slice(0, Math.max(room, 0)));
        renderAttachments();
    });

    $(page).on('click', '[data-remove-attachment]', function () {
        attachments.splice(Number(this.dataset.removeAttachment), 1);
        renderAttachments();
    });

    $(page).on('click', '#msgEmojiToggle', function (event) {
        event.stopPropagation();
        const panel = threadEl.querySelector('#msgEmojiPanel');
        if (panel) {
            panel.hidden = !panel.hidden;
            this.classList.toggle('is-active', !panel.hidden);
        }
    });

    $(page).on('click', '[data-emoji]', function () {
        const input = threadEl.querySelector('#msgComposerInput');
        if (!input) {
            return;
        }
        const start = input.selectionStart;
        const end = input.selectionEnd;
        const emoji = this.dataset.emoji;
        input.value = input.value.slice(0, start) + emoji + input.value.slice(end);
        input.selectionStart = input.selectionEnd = start + emoji.length;
        input.focus();
        autoGrow(input);
    });

    $(document).on('click', function (event) {
        const panel = threadEl.querySelector('#msgEmojiPanel');
        if (panel && !panel.hidden && !event.target.closest('.msg-emoji')) {
            panel.hidden = true;
            $(threadEl).find('#msgEmojiToggle').removeClass('is-active');
        }
    });

    $(page).on('submit', '#msgComposer', function (event) {
        event.preventDefault();
        const form = this;
        const input = form.querySelector('#msgComposerInput');
        const sendBtn = form.querySelector('.msg-send');

        if (!$.trim(input.value) && attachments.length === 0) {
            toast('error', strings.empty_message);
            input.focus();
            return;
        }

        sendBtn.disabled = true;

        $.ajax({
            url: form.dataset.storeUrl,
            type: 'POST',
            data: new FormData(form),
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            cache: false,
            contentType: false,
            processData: false
        })
            .done(function (data) {
                if (data.errors && data.errors.length > 0) {
                    sendBtn.disabled = false;
                    toast('error', data.errors[0].message || strings.empty_message);
                    return;
                }
                resetAttachments();
                threadEl.innerHTML = data.view;
                if (typeof data.last_message_id === 'number') {
                    state.lastMessageId = data.last_message_id;
                }
                reloadList(true);
                toast('success', strings.message_sent);
            })
            .fail(function () {
                sendBtn.disabled = false;
                toast('error', strings.send_failed);
            });
    });

    /* ----------------------------------------------------------------------
       Attachment lightbox
       ---------------------------------------------------------------------- */
    const lightbox = document.getElementById('msgLightbox');
    const lightboxImg = lightbox ? lightbox.querySelector('img') : null;

    $(page).on('click', '.msg-attachment', function (event) {
        event.preventDefault();
        if (lightbox && lightboxImg) {
            lightboxImg.src = this.dataset.fullImage || this.querySelector('img').src;
            lightbox.hidden = false;
        }
    });

    $(lightbox).on('click', function (event) {
        if (event.target === lightbox || event.target.closest('.msg-lightbox__close')) {
            lightbox.hidden = true;
            lightboxImg.src = '';
        }
    });

    $(document).on('keydown', function (event) {
        if (event.key === 'Escape' && lightbox && !lightbox.hidden) {
            lightbox.hidden = true;
            lightboxImg.src = '';
        }
    });

    /* ----------------------------------------------------------------------
       Deep link: /message/list?conversation=..&user=..
       ---------------------------------------------------------------------- */
    if (state.activeConversation && state.activeUser) {
        if (shell) {
            shell.classList.add('is-thread-open');
        }
        $.get(page.dataset.viewUrl + '/' + state.activeConversation + '/' + state.activeUser)
            .done(function (data) {
                threadEl.innerHTML = data.view;
                if (typeof data.last_message_id === 'number') {
                    state.lastMessageId = data.last_message_id;
                }
                markActiveRow();
            });
    }
})(jQuery);
