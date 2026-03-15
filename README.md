# WhatsApp-like Chat Web Application

A full-stack chat application built with **PHP**, **Bootstrap 5**, **Tailwind CSS**, and **SQLite**. No external chat libraries—everything is built from scratch.

## Features

- **User authentication**: Register (name, email, password), login, logout, profile picture upload
- **Real-time-style messaging**: One-on-one and group chats with AJAX polling every 2.5 seconds
- **Message status**: Sent, delivered, read (ticks), timestamps, auto-scroll to latest
- **Media**: Upload and send images/files; inline image preview; file download for attachments
- **Group chats**: Create groups, add/remove members (admin), group avatar and member list
- **UI/UX**: WhatsApp-style layout (sidebar + chat panel), responsive, search, online/offline status

## Requirements

- PHP 7.4+ with PDO SQLite, sessions, file uploads
- Web server (e.g. XAMPP, Apache, or PHP built-in server)

## Installation

1. Clone or copy the project into your web root (e.g. `htdocs/Chat Application`).
2. Ensure the `data/` and `uploads/` directories are writable (they are created automatically if missing).
3. Open `http://localhost/Chat%20Application/` (or your base URL) in the browser.

### Using PHP built-in server

```bash
cd "c:\xampp\htdocs\Chat Application"
php -S localhost:8080
```

Then open `http://localhost:8080`.

## File structure

```
/chat-app
  /assets          (css, js, images)
  /uploads         (avatars, chat media, group images)
  /includes        (db.php, auth.php, helpers.php)
  /api             (user_info, group_info, members)
  index.php        (login/register)
  chat.php         (main chat UI)
  send_message.php (AJAX send)
  fetch_messages.php (AJAX polling)
  group.php        (create/list groups)
  group_manage.php (group admin: add/remove members)
  profile.php      (edit profile & avatar)
  logout.php
```

## Database (SQLite)

- **Location**: `data/chat.db` (created on first run)
- **Tables**: `users`, `messages`, `groups`, `group_members`, `media`
- All queries use PDO with prepared statements.

## Security

- Passwords hashed with `password_hash()` (bcrypt).
- Session-based auth; `requireLogin()` on protected pages.
- File uploads restricted to images and common document types; filenames sanitized.

## License

MIT.
