(function () {
    const POLL_INTERVAL = 2500;
    const emptyChat = document.getElementById('emptyChat');
    const activeChat = document.getElementById('activeChat');
    const messageList = document.getElementById('messageList');
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendBtn');
    const attachBtn = document.getElementById('attachBtn');
    const fileInput = document.getElementById('fileInput');
    const chatTitle = document.getElementById('chatTitle');
    const chatSubtitle = document.getElementById('chatSubtitle');
    const chatAvatar = document.getElementById('chatAvatar');
    const chatOnlineDot = document.getElementById('chatOnlineDot');
    const viewMembersBtn = document.getElementById('viewMembersBtn');
    const chatHeaderMenu = document.getElementById('chatHeaderMenu');
    const backToList = document.getElementById('backToList');
    const searchChat = document.getElementById('searchChat');

    let currentType = null; // 'user' | 'group'
    let currentId = null;
    let lastMessageId = 0;
    let pollTimer = null;
    const defaultAvatar = 'assets/images/default-avatar.svg';
    const defaultGroup = 'assets/images/default-group.svg';

    document.querySelectorAll('.chat-list-item').forEach(function (el) {
        el.addEventListener('click', function () {
            const type = this.getAttribute('data-type');
            const id = this.getAttribute('data-id');
            selectChat(type, id);
            document.querySelectorAll('.chat-list-item').forEach(function (c) { c.classList.remove('active'); });
            this.classList.add('active');
        });
    });

    backToList && backToList.addEventListener('click', function () {
        document.getElementById('sidebar').classList.remove('d-none');
        document.getElementById('chatPanel').classList.remove('fullscreen-mobile');
    });

    function selectChat(type, id) {
        currentType = type;
        currentId = parseInt(id, 10);
        lastMessageId = 0;
        emptyChat.classList.add('d-none');
        activeChat.classList.remove('d-none');
        messageList.innerHTML = '';
        messageInput.value = '';
        messageInput.disabled = false;
        if (window.innerWidth < 768) {
            document.getElementById('sidebar').classList.add('d-none');
            document.getElementById('chatPanel').classList.add('fullscreen-mobile');
        }

        if (type === 'group') {
            viewMembersBtn.style.display = '';
            viewMembersBtn.onclick = function (e) { e.preventDefault(); openMembersModal(currentId); };
            fetch('api/group_info.php?id=' + currentId)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.error) return;
                    chatTitle.textContent = data.name;
                    chatSubtitle.textContent = 'Group';
                    chatAvatar.src = data.avatar_path || defaultGroup;
                    chatOnlineDot.classList.add('d-none');
                });
        } else {
            viewMembersBtn.style.display = 'none';
            fetch('api/user_info.php?id=' + currentId)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.error) return;
                    chatTitle.textContent = data.name;
                    chatSubtitle.textContent = data.online ? 'Online' : 'Offline';
                    chatAvatar.src = data.avatar_path || defaultAvatar;
                    chatOnlineDot.classList.toggle('d-none', !data.online);
                });
        }

        chatAvatar.onerror = function () { this.src = type === 'group' ? defaultGroup : defaultAvatar; };
        startPolling();
        fetchMessages();
    }

    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(fetchMessages, POLL_INTERVAL);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function fetchMessages() {
        if (!currentType || !currentId) return;
        let url = 'fetch_messages.php?after_id=' + lastMessageId;
        if (currentType === 'group') url += '&group_id=' + currentId;
        else url += '&receiver_id=' + currentId;

        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.messages && data.messages.length) {
                    data.messages.forEach(function (msg) {
                        appendMessage(msg);
                        if (msg.id > lastMessageId) lastMessageId = msg.id;
                    });
                    scrollToBottom();
                }
            });
    }

    function appendMessage(msg) {
        const wrap = document.createElement('div');
        wrap.className = 'mb-2 d-flex ' + (msg.is_mine ? 'justify-content-end' : '');
        const bubble = document.createElement('div');
        bubble.className = msg.is_mine ? 'msg-bubble-sent' : 'msg-bubble-received';
        bubble.dataset.id = msg.id;

        let content = '';
        if (msg.media_path) {
            if (msg.media_type === 'image') {
                content += '<a href="' + escapeHtml(msg.media_path) + '" target="_blank" rel="noopener"><img src="' + escapeHtml(msg.media_path) + '" class="msg-img d-block mb-1" alt=""></a>';
            } else {
                content += '<a href="' + escapeHtml(msg.media_path) + '" download class="msg-file">📎 Download file</a>';
            }
        }
        if (msg.body) content += '<div>' + escapeHtml(msg.body) + '</div>';
        content += '<div class="msg-time">' + formatTime(msg.created_at);
        if (msg.is_mine) {
            let tick = '✓';
            if (msg.status === 'read') tick = '✓✓';
            else if (msg.status === 'delivered') tick = '✓✓';
            content += ' <span class="msg-status">' + tick + '</span>';
        }
        content += '</div>';
        bubble.innerHTML = content;
        if (!msg.is_mine && msg.sender_name) {
            const nameEl = document.createElement('small');
            nameEl.className = 'd-block text-muted mb-1';
            nameEl.textContent = msg.sender_name;
            bubble.insertBefore(nameEl, bubble.firstChild);
        }
        wrap.appendChild(bubble);
        messageList.appendChild(wrap);
    }

    function formatTime(ts) {
        const d = new Date(ts * 1000);
        const now = new Date();
        const today = now.getFullYear() + '-' + (now.getMonth() + 1) + '-' + now.getDate();
        const msgDate = d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
        let s = d.getHours() % 12 || 12;
        s += ':' + String(d.getMinutes()).padStart(2, '0');
        s += (d.getHours() >= 12 ? ' PM' : ' AM');
        if (msgDate !== today) {
            s = (d.getMonth() + 1) + '/' + d.getDate() + ', ' + s;
        }
        return s;
    }

    function escapeHtml(s) {
        if (!s) return '';
        const div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function scrollToBottom() {
        messageList.scrollTop = messageList.scrollHeight;
    }

    sendBtn.addEventListener('click', sendMessage);
    messageInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    function sendMessage() {
        if (!currentType || !currentId) return;
        const body = messageInput.value.trim();
        const formData = new FormData();
        formData.append('body', body);
        if (currentType === 'group') formData.append('group_id', currentId);
        else formData.append('receiver_id', currentId);
        const file = fileInput.files[0];
        if (file) {
            formData.append('media', file);
            fileInput.value = '';
        }
        if (!body && !file) return;

        messageInput.value = '';
        fetch('send_message.php', { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    const msg = {
                        id: data.message_id,
                        sender_id: null,
                        body: body || (file ? null : ''),
                        media_path: data.media_path || null,
                        media_type: data.media_type || null,
                        status: 'sent',
                        created_at: data.created_at,
                        is_mine: true,
                        sender_name: null
                    };
                    appendMessage(msg);
                    scrollToBottom();
                    if (data.message_id > lastMessageId) lastMessageId = data.message_id;
                }
            });
    }

    attachBtn.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () {
        if (fileInput.files.length) sendMessage();
    });

    function openMembersModal(groupId) {
        fetch('api/members.php?group_id=' + groupId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                const list = document.getElementById('membersList');
                list.innerHTML = '';
                if (data.members) {
                    data.members.forEach(function (m) {
                        const row = document.createElement('div');
                        row.className = 'd-flex align-items-center py-2 border-bottom';
                        row.innerHTML = '<img src="' + (m.avatar_path ? escapeHtml(m.avatar_path) : defaultAvatar) + '" class="avatar-sm me-3" onerror="this.src=\'' + defaultAvatar + '\'">' +
                            '<div><strong>' + escapeHtml(m.name) + '</strong>' + (m.role === 'admin' ? ' <span class="badge bg-primary">Admin</span>' : '') + '</div>';
                        list.appendChild(row);
                    });
                }
                new bootstrap.Modal(document.getElementById('membersModal')).show();
            });
    }

    window.addEventListener('beforeunload', stopPolling);

    // Add contact
    const addContactBtn = document.getElementById('addContactBtn');
    const addContactPhone = document.getElementById('addContactPhone');
    const addContactMessage = document.getElementById('addContactMessage');
    const addContactModal = document.getElementById('addContactModal');
    if (addContactBtn && addContactPhone) {
        addContactBtn.addEventListener('click', function () {
            const phone = addContactPhone.value.trim();
            if (!phone) {
                addContactMessage.textContent = 'Enter a phone number.';
                addContactMessage.className = 'small text-danger';
                return;
            }
            addContactMessage.textContent = '';
            addContactBtn.disabled = true;
            fetch('api/add_contact.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ phone: phone })
            }).then(function (r) { return r.json(); }).then(function (data) {
                addContactBtn.disabled = false;
                if (data.success) {
                    addContactMessage.className = 'small text-success';
                    addContactMessage.textContent = data.on_app ? 'Contact added. They appear in your chat list.' : 'Number saved. They will appear when they join the app.';
                    addContactPhone.value = '';
                    setTimeout(function () {
                        bootstrap.Modal.getInstance(addContactModal).hide();
                        location.reload();
                    }, 1200);
                } else {
                    addContactMessage.className = 'small text-danger';
                    addContactMessage.textContent = data.error || 'Could not add contact.';
                }
            }).catch(function () {
                addContactBtn.disabled = false;
                addContactMessage.className = 'small text-danger';
                addContactMessage.textContent = 'Network error.';
            });
        });
    }

    // Open chat from URL (e.g. from group.php)
    (function () {
        const params = new URLSearchParams(window.location.search);
        const open = params.get('open');
        const id = params.get('id');
        if (open && id) {
            const type = open === 'group' ? 'group' : 'user';
            const el = document.querySelector('.chat-list-item[data-type="' + type + '"][data-id="' + id + '"]');
            if (el) {
                el.click();
                history.replaceState({}, '', 'chat.php');
            }
        }
    })();

    // Search chats
    searchChat && searchChat.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#chatList .chat-list-item').forEach(function (item) {
            const text = (item.querySelector('.fw-semibold') && item.querySelector('.fw-semibold').textContent || '') + (item.querySelector('.text-muted') && item.querySelector('.text-muted').textContent || '');
            item.style.display = !q || text.toLowerCase().indexOf(q) >= 0 ? '' : 'none';
        });
    });
})();
