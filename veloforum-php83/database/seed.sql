-- ============================================================================
-- VeloForum PHP 8.3+ — Dane startowe (Demo / Seed 1:1 z podglądem Preview)
-- ============================================================================
-- Uruchom opcjonalnie po zaimportowaniu database/schema.sql:
--   mysql -u veloforum_user -p veloforum < database/seed.sql
--
-- Konta demonstracyjne (hasło dla wszystkich kont demo: "password"):
--   1) MarekKowalski   (marek@veloforum.pl)    — Administratorzy
--   2) KarolinaNowak   (karolina@veloforum.pl) — Moderatorzy
--   3) TomaszZielinski (tomasz@veloforum.pl)   — Użytkownicy
--   4) MichalOpiekun   (michal@veloforum.pl)   — Opiekunowie Strefy Tech
-- UWAGA: Przed wdrożeniem produkcyjnym zmień hasła kont lub usuń dane demo!
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Członkowie demo
INSERT IGNORE INTO `vf_members` (
  `id`, `username`, `slug`, `email`, `password_hash`, `legacy_algo`,
  `primary_group_id`, `secondary_group_ids`, `avatar_url`, `cover_url`, `music_url`,
  `member_title`, `bio`, `signature`, `custom_fields`,
  `posts_count`, `reputation_points`, `warning_points`,
  `joined_at`, `last_activity_at`, `registration_ip`, `last_ip`, `login_count`,
  `is_banned`, `email_verified`, `email_verified_at`,
  `steam_id64`, `steam_id2`, `steam_id3`, `steam_persona`, `steam_profile_url`,
  `steam_level`, `steam_country`, `steam_vac_banned`, `steam_cs16_hours`, `steam_cs2_hours`, `steam_linked_at`
) VALUES
  (
    1, 'MarekKowalski', 'marek-kowalski', 'marek@veloforum.pl',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bcrypt',
    4, '[6]', NULL,
    'data:image/svg+xml;utf8,%3Csvg xmlns=''http://www.w3.org/2000/svg'' viewBox=''0 0 1200 400''%3E%3Cdefs%3E%3ClinearGradient id=''g1'' x1=''0'' y1=''0'' x2=''1'' y2=''1''%3E%3Cstop offset=''0%25'' stop-color=''%230f172a''/%3E%3Cstop offset=''55%25'' stop-color=''%231e3a8a''/%3E%3Cstop offset=''100%25'' stop-color=''%230f766e''/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width=''1200'' height=''400'' fill=''url(%23g1)''/%3E%3C/svg%3E',
    'https://www.youtube.com/watch?v=jfKfPfyJRdk',
    'Architekt PHP / Administrator',
    'Projektuję architekturę PHP 8.3 oraz narzędzia migracyjne dla dużych społeczności internetowych.',
    'VeloForum PHP 8.3 · Migrator IC5 · Bezpieczne PDO & Argon2id',
    '{"location":"Warszawa, Polska","website":"https://github.com/veloforum","stack":"PHP 8.3 · MySQL 8.0 · Nginx"}',
    412, 184, 0,
    UNIX_TIMESTAMP() - 86400 * 540, UNIX_TIMESTAMP() - 45, '185.204.216.14', '185.204.216.14', 148,
    0, 1, UNIX_TIMESTAMP() - 86400 * 540,
    '76561197983166166', 'STEAM_0:0:11450219', '[U:1:22900438]', 'Marek [DD2]',
    'https://steamcommunity.com/profiles/76561197983166166',
    68, 'PL', 0, 3420, 1290, UNIX_TIMESTAMP() - 86400 * 120
  ),
  (
    2, 'KarolinaNowak', 'karolina-nowak', 'karolina@veloforum.pl',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bcrypt',
    6, '[3]', NULL,
    'data:image/svg+xml;utf8,%3Csvg xmlns=''http://www.w3.org/2000/svg'' viewBox=''0 0 1200 400''%3E%3Cdefs%3E%3ClinearGradient id=''g2'' x1=''0'' y1=''0'' x2=''1'' y2=''1''%3E%3Cstop offset=''0%25'' stop-color=''%23064e3b''/%3E%3Cstop offset=''50%25'' stop-color=''%230f172a''/%3E%3Cstop offset=''100%25'' stop-color=''%231e293b''/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width=''1200'' height=''400'' fill=''url(%23g2)''/%3E%3C/svg%3E',
    NULL,
    'Moderatorka Społeczności',
    'Dbam o porządek w działach technicznych, strukturę podkategorii i jakość dyskusji.',
    'Zanim założysz wątek, sprawdź dział oraz wyszukiwarkę.',
    '{"location":"Kraków","website":"https://veloforum.pl","stack":"IC5 · Moderacja · SEO"}',
    289, 132, 0,
    UNIX_TIMESTAMP() - 86400 * 410, UNIX_TIMESTAMP() - 140, '89.64.112.45', '89.64.112.45', 96,
    0, 1, UNIX_TIMESTAMP() - 86400 * 410,
    '76561198004363553', 'STEAM_0:1:22048912', '[U:1:44097825]', 'Karo * AWP',
    'https://steamcommunity.com/profiles/76561198004363553',
    42, 'PL', 0, 1850, 840, UNIX_TIMESTAMP() - 86400 * 80
  ),
  (
    3, 'TomaszZielinski', 'tomasz-zielinski', 'tomasz@veloforum.pl',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bcrypt',
    3, '[]', NULL, NULL, NULL,
    'Programista Backend',
    'Administruję forum motoryzacyjnym po migracji z Invision Community 5.',
    'PHP 8.3 + MySQL 8.0 InnoDB',
    '{"location":"Gdańsk","stack":"Laravel · PHP 8.3 · MariaDB"}',
    94, 47, 1,
    UNIX_TIMESTAMP() - 86400 * 120, UNIX_TIMESTAMP() - 3600 * 4, '77.253.88.19', '77.253.88.204', 41,
    0, 1, UNIX_TIMESTAMP() - 86400 * 120,
    NULL, NULL, NULL, NULL, NULL,
    0, NULL, 0, 0, 0, NULL
  ),
  (
    4, 'MichalOpiekun', 'michal-opiekun', 'michal@veloforum.pl',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bcrypt',
    7, '[3]', NULL, NULL, NULL,
    'Opiekun Strefy Technicznej',
    'Przykładowe konto z grupą mającą uprawnienia moderacyjne wyłącznie dla kategorii Strefa Techniczna i jej podkategorii.',
    'Moderuję Strefę Techniczną oraz podkategorie PHP / MySQL.',
    '{"location":"Wrocław","stack":"MySQL 8.0 · Docker · Linux"}',
    68, 59, 0,
    UNIX_TIMESTAMP() - 86400 * 210, UNIX_TIMESTAMP() - 3600 * 30, '185.204.216.14', '185.204.216.14', 52,
    0, 1, UNIX_TIMESTAMP() - 86400 * 210,
    NULL, NULL, NULL, NULL, NULL,
    0, NULL, 0, 0, 0, NULL
  );

-- 2. Historia IP użytkowników
INSERT IGNORE INTO `vf_member_ip_history` (`id`, `member_id`, `ip_address`, `event_type`, `user_agent`, `seen_count`, `first_seen_at`, `last_seen_at`) VALUES
  (101, 1, '185.204.216.14', 'login', 'Chrome 131 · Windows 11', 112, UNIX_TIMESTAMP() - 86400 * 180, UNIX_TIMESTAMP() - 45),
  (102, 1, '178.235.144.82', 'session', 'Safari Mobile · iOS 18', 31, UNIX_TIMESTAMP() - 86400 * 95, UNIX_TIMESTAMP() - 86400 * 2),
  (201, 2, '89.64.112.45', 'login', 'Firefox 132 · macOS 15', 84, UNIX_TIMESTAMP() - 86400 * 240, UNIX_TIMESTAMP() - 140),
  (301, 3, '77.253.88.204', 'login', 'Edge 131 · Windows 11', 27, UNIX_TIMESTAMP() - 86400 * 45, UNIX_TIMESTAMP() - 3600 * 4),
  (401, 4, '185.204.216.14', 'login', 'Chrome 131 · Linux', 47, UNIX_TIMESTAMP() - 86400 * 210, UNIX_TIMESTAMP() - 3600 * 30);

-- 3. Kategorie, działy i zagnieżdżone podkategorie (1:1 z Preview)
INSERT IGNORE INTO `vf_forums` (
  `id`, `parent_id`, `materialized_path`, `depth`, `is_category`, `name`, `slug`, `description`,
  `position`, `topics_count`, `posts_count`, `last_topic_id`, `last_post_at`, `last_poster_id`, `last_poster_name`,
  `can_view_others`, `is_locked`, `allow_polls`, `allow_best_answer`, `require_approval`
) VALUES
  (1, NULL, '1', 0, 1, 'Społeczność i Ogłoszenia', 'spolecznosc-i-ogloszenia', 'Oficjalne informacje administracji oraz sprawy organizacyjne forum.', 1, 0, 0, NULL, NULL, NULL, NULL, 1, 0, 1, 0, 0),
  (2, 1, '1/2', 1, 0, 'Aktualności i Zmiany', 'aktualnosci-i-zmiany', 'Komunikaty o aktualizacjach silnika PHP 8.3 i migracji bazy danych.', 1, 2, 5, 101, UNIX_TIMESTAMP() - 3600 * 3, 3, 'TomaszZielinski', 1, 0, 1, 0, 0),
  (3, 1, '1/3', 1, 0, 'Przywitaj się', 'przywitaj-sie', 'Nowi członkowie społeczności — napisz kilka słów o sobie.', 2, 1, 2, 103, UNIX_TIMESTAMP() - 3600 * 9, 2, 'KarolinaNowak', 1, 0, 1, 0, 0),
  (4, NULL, '4', 0, 1, 'Strefa Techniczna i Development', 'strefa-techniczna', 'Dyskusje o architekturze PHP, MySQL InnoDB oraz migracji z Invision Community 5.', 2, 0, 0, NULL, NULL, NULL, NULL, 1, 0, 1, 1, 0),
  (5, 4, '4/5', 1, 0, 'PHP 8.3 i Bazy Danych', 'php-83-i-bazy-danych', 'Wydajność PDO, relacje kluczy obcych, bezpieczeństwo sesji i Argon2id.', 1, 1, 2, 104, UNIX_TIMESTAMP() - 3600 * 5, 2, 'KarolinaNowak', 1, 0, 1, 1, 0),
  (6, 5, '4/5/6', 2, 0, 'Migracje z Invision Community 5', 'migracje-z-ic5', 'Podkategoria poświęcona mapowaniu tabel core_members, forums_forums i zachowaniu haseł.', 1, 1, 3, 105, UNIX_TIMESTAMP() - 1800, 1, 'MarekKowalski', 1, 0, 1, 1, 0),
  (7, 5, '4/5/7', 2, 0, 'Optymalizacja MySQL 8.0 / MariaDB', 'optymalizacja-mysql', 'Indeksy złożone, partycjonowanie tabeli postów i buforowanie zapytań.', 2, 1, 2, 106, UNIX_TIMESTAMP() - 86400 * 2, 1, 'MarekKowalski', 1, 0, 1, 1, 0);

-- 4. Uprawnienia działów (z dziedziczeniem moderacji Strefy Technicznej dla grupy 7)
INSERT IGNORE INTO `vf_forum_permissions` (`forum_id`, `group_id`, `can_view`, `can_read`, `can_create_topic`, `can_reply`, `can_moderate`) VALUES
  (1, 3, 1, 1, 0, 0, 0),
  (1, 7, 1, 1, 0, 0, 0),
  (2, 3, 1, 1, 0, 1, 0),
  (2, 7, 1, 1, 0, 1, 0),
  (3, 3, 1, 1, 1, 1, 0),
  (3, 7, 1, 1, 1, 1, 0),
  (4, 3, 1, 1, 1, 1, 0),
  (4, 7, 1, 1, 1, 1, 1),
  (5, 3, 1, 1, 1, 1, 0),
  (5, 7, 1, 1, 1, 1, 1),
  (6, 3, 1, 1, 1, 1, 0),
  (6, 7, 1, 1, 1, 1, 1),
  (7, 3, 1, 1, 1, 1, 0),
  (7, 7, 1, 1, 1, 1, 1);

-- 5. Tematy demo
INSERT IGNORE INTO `vf_topics` (
  `id`, `forum_id`, `prefix_id`, `author_id`, `author_name`, `title`, `slug`,
  `posts_count`, `views_count`, `is_pinned`, `is_featured`, `is_locked`, `is_approved`,
  `first_post_id`, `last_post_id`, `best_answer_post_id`,
  `created_at`, `last_post_at`, `last_poster_id`, `last_poster_name`
) VALUES
  (101, 2, 3, 1, 'MarekKowalski', 'Zakończono migrację z Invision Community 5 na VeloForum PHP 8.3', 'zakonczono-migracje-z-ic5', 3, 1420, 1, 1, 0, 1, 1001, 1003, NULL, UNIX_TIMESTAMP() - 86400 * 4, UNIX_TIMESTAMP() - 3600 * 3, 3, 'TomaszZielinski'),
  (102, 2, 2, 2, 'KarolinaNowak', 'Regulamin społeczności oraz zasady zakładania wątków technicznych', 'regulamin-spolecznosci', 2, 890, 1, 0, 1, 1, 1004, 1005, NULL, UNIX_TIMESTAMP() - 86400 * 14, UNIX_TIMESTAMP() - 86400 * 10, 1, 'MarekKowalski'),
  (103, 3, 2, 3, 'TomaszZielinski', 'Cześć wszystkim! Przenosimy nasz portal motoryzacyjny z IC5', 'czesc-wszystkim', 2, 215, 0, 0, 0, 1, 1006, 1007, NULL, UNIX_TIMESTAMP() - 86400 * 2, UNIX_TIMESTAMP() - 3600 * 9, 2, 'KarolinaNowak'),
  (104, 5, 1, 1, 'MarekKowalski', 'Jak działa zachowanie haseł $2y$ bcrypt oraz cichy rehash do Argon2id?', 'zachowanie-hasel-bcrypt-argon2id', 2, 640, 0, 0, 0, 1, 1008, 1009, NULL, UNIX_TIMESTAMP() - 86400 * 3, UNIX_TIMESTAMP() - 3600 * 5, 2, 'KarolinaNowak'),
  (105, 6, 1, 3, 'TomaszZielinski', 'Rozwiązywanie nazw działów z tabeli core_sys_lang_words w IC5', 'nazwy-dzialow-core-sys-lang-words', 3, 512, 1, 1, 0, 1, 1010, 1012, 1011, UNIX_TIMESTAMP() - 86400 * 1, UNIX_TIMESTAMP() - 1800, 1, 'MarekKowalski'),
  (106, 7, 4, 2, 'KarolinaNowak', 'Indeksy złożone (forum_id, is_pinned, last_post_at) dla działów > 50k tematów', 'indeksy-zlozone-mysql', 2, 318, 0, 0, 0, 1, 1013, 1014, NULL, UNIX_TIMESTAMP() - 86400 * 6, UNIX_TIMESTAMP() - 86400 * 2, 1, 'MarekKowalski');

-- 6. Posty demo (zawierają cytaty, bloki kodu, wzmianki @nick, notatkę moderacyjną i callout)
INSERT IGNORE INTO `vf_posts` (
  `id`, `topic_id`, `author_id`, `author_name`, `content_html`, `is_first_post`, `is_approved`,
  `ip_address`, `created_at`, `mod_note`, `mod_note_type`, `mod_note_author_id`, `mod_note_author`, `mod_note_at`
) VALUES
  (1001, 101, 1, 'MarekKowalski', '<p>Przenieśliśmy całość danych z naszego dotychczasowego <strong>Invision Community 5</strong> na nowy, własny skrypt napisany w <strong>PHP 8.3 + MySQL 8.0</strong>.</p><p>Wszystkie działy, zagnieżdżone podkategorie, tematy, posty oraz dotychczasowe hasła użytkowników zostały zachowane w relacji 1:1 bez konieczności resetowania kont.</p><div class="vf-callout"><strong>Wskazówka po migracji:</strong> stare linki <code>/topic/{id}-{slug}</code> oraz <code>/forum/{id}-{slug}</code> działają natychmiastowo bez utraty pozycji w Google.</div>', 1, 1, '185.204.216.14', UNIX_TIMESTAMP() - 86400 * 4, NULL, 'warning', NULL, NULL, NULL),
  (1002, 101, 2, 'KarolinaNowak', '<p>Potwierdzam — moje stare konto z hasłem bcrypt z IC5 zalogowało się od razu bez błędu, a struktura podkategorii w strefie technicznej działa błyskawicznie.</p>', 0, 1, '89.64.112.45', UNIX_TIMESTAMP() - 86400 * 3, NULL, 'warning', NULL, NULL, NULL),
  (1003, 101, 3, 'TomaszZielinski', '<p>Świetna robota <span class="vf-mention" data-mention-id="1">@MarekKowalski</span>! Czy linki ze starego formatu <code>/topic/101-slug</code> zachowują oryginalne ID tematów?</p>', 0, 1, '77.253.88.204', UNIX_TIMESTAMP() - 3600 * 3, NULL, 'warning', NULL, NULL, NULL),
  (1004, 102, 2, 'KarolinaNowak', '<p>Prosimy o umieszczanie zapytań w odpowiednich podkategoriach. Wątek zostaje zamknięty dla zachowania przejrzystości.</p>', 1, 1, '89.64.112.45', UNIX_TIMESTAMP() - 86400 * 14, NULL, 'warning', NULL, NULL, NULL),
  (1005, 102, 1, 'MarekKowalski', '<p>Dziękujemy za stosowanie się do zasad porządkowych.</p>', 0, 1, '185.204.216.14', UNIX_TIMESTAMP() - 86400 * 10, NULL, 'warning', NULL, NULL, NULL),
  (1006, 103, 3, 'TomaszZielinski', '<p>Hej! Prowadzimy społeczność z 42 tysiącami postów na IC5 i szukaliśmy lekkiej alternatywy w PHP 8.3 bez Node.js.</p>', 1, 1, '77.253.88.19', UNIX_TIMESTAMP() - 86400 * 2, NULL, 'warning', NULL, NULL, NULL),
  (1007, 103, 2, 'KarolinaNowak', '<p>Witaj na pokładzie! W zakładce Migrator IC5 możesz od razu przetestować zrzut swojej bazy.</p>', 0, 1, '89.64.112.45', UNIX_TIMESTAMP() - 3600 * 9, NULL, 'warning', NULL, NULL, NULL),
  (1008, 104, 1, 'MarekKowalski', '<p>Invision Community 4 i 5 wykorzystuje standardowe <code>password_hash(..., PASSWORD_BCRYPT)</code>, czyli ciągi zaczynające się od <code>$2y$10$</code> lub <code>$2y$13$</code>. Funkcja <code>password_verify()</code> w PHP 8.3 obsługuje je natywnie, a <code>AuthService</code> automatycznie aktualizuje hash do Argon2id po zalogowaniu:</p><pre><code class="language-php">// Bezpieczna weryfikacja i cichy upgrade do Argon2id\nif (password_verify($plainPassword, $member[''password_hash''])) {\n    if (password_needs_rehash($member[''password_hash''], PASSWORD_ARGON2ID)) {\n        $newHash = password_hash($plainPassword, PASSWORD_ARGON2ID);\n        $this-&gt;updatePasswordHash((int) $member[''id''], $newHash);\n    }\n}</code></pre>', 1, 1, '185.204.216.14', UNIX_TIMESTAMP() - 86400 * 3, NULL, 'warning', NULL, NULL, NULL),
  (1009, 104, 2, 'KarolinaNowak', '<p>Dodatkowo zachowaliśmy kolumnę <code>legacy_salt</code> na wypadek kont pamiętających jeszcze IPS 3.x (MD5+salt).</p>', 0, 1, '89.64.112.45', UNIX_TIMESTAMP() - 3600 * 5, NULL, 'warning', NULL, NULL, NULL),
  (1010, 105, 3, 'TomaszZielinski', '<p>Zauważyłem, że w bazie IC5 tabela <code>forums_forums</code> nie zawiera samej kolumny z nazwą działu! Skąd migrator ją pobiera?</p>', 1, 1, '77.253.88.204', UNIX_TIMESTAMP() - 86400 * 1, NULL, 'warning', NULL, NULL, NULL),
  (1011, 105, 1, 'MarekKowalski', '<blockquote><p>Zauważyłem, że w bazie IC5 tabela forums_forums nie zawiera samej kolumny z nazwą działu!</p></blockquote><p>Dokładnie! W IC5 nazwy i opisy działów siedzą w <code>core_sys_lang_words</code> pod kluczami <code>forums_forum_{id}</code> oraz <code>forums_forum_{id}_desc</code>. Nasz <code>Ic5Migrator.php</code> automatycznie łączy oba źródła.</p>', 0, 1, '185.204.216.14', UNIX_TIMESTAMP() - 3600 * 2, 'Potwierdzono kompatybilność z IC 5.0.2+ — mapowanie kluczy językowych działa automatycznie w kreatorze migracji.', 'info', 2, 'KarolinaNowak', UNIX_TIMESTAMP() - 3600),
  (1012, 105, 1, 'MarekKowalski', '<p>Dotyczy to także nazw grup użytkowników pod kluczami <code>core_group_{g_id}</code>.</p>', 0, 1, '185.204.216.14', UNIX_TIMESTAMP() - 1800, NULL, 'warning', NULL, NULL, NULL),
  (1013, 106, 2, 'KarolinaNowak', '<p>W pliku <code>database/schema.sql</code> dodaliśmy klucz złożony <code>idx_vf_topics_forum_sort</code>, dzięki czemu sortowanie przypiętych i najnowszych tematów działa w ułamku milisekundy:</p><pre><code class="language-sql">-- Klucz złożony eliminujący filesort na liście działu\nSELECT id, title, is_pinned, last_post_at\nFROM vf_topics\nWHERE forum_id = 5 AND is_approved = 1\nORDER BY is_pinned DESC, last_post_at DESC\nLIMIT 25;</code></pre>', 1, 1, '89.64.112.45', UNIX_TIMESTAMP() - 86400 * 6, NULL, 'warning', NULL, NULL, NULL),
  (1014, 106, 1, 'MarekKowalski', '<p>Dodatkowo kolumna <code>materialized_path</code> pozwala jednym zapytaniem pobrać całą gałąź podkategorii.</p>', 0, 1, '185.204.216.14', UNIX_TIMESTAMP() - 86400 * 2, NULL, 'warning', NULL, NULL, NULL);

-- 7. Tagi tematów
INSERT IGNORE INTO `vf_topic_tags` (`topic_id`, `tag_slug`, `tag_label`) VALUES
  (101, 'invision-community-5', 'Invision Community 5'),
  (101, 'migracja', 'Migracja'),
  (101, 'php-83', 'PHP 8.3'),
  (102, 'regulamin', 'Regulamin'),
  (102, 'spolecznosc', 'Społeczność'),
  (103, 'powitania', 'Powitania'),
  (104, 'bezpieczenstwo', 'Bezpieczeństwo'),
  (104, 'argon2id', 'Argon2id'),
  (104, 'bcrypt', 'Bcrypt'),
  (105, 'ic5', 'IC5'),
  (105, 'sql', 'SQL'),
  (105, 'migracja', 'Migracja'),
  (106, 'mysql-80', 'MySQL 8.0'),
  (106, 'wydajnosc', 'Wydajność');

-- 8. Ankieta w temacie 101
INSERT IGNORE INTO `vf_polls` (`id`, `topic_id`, `question`, `allows_multiple`, `closes_at`, `created_at`) VALUES
  (1, 101, 'Która nowość po migracji na VeloForum PHP 8.3 jest dla Ciebie najważniejsza?', 0, NULL, UNIX_TIMESTAMP() - 86400 * 4);

INSERT IGNORE INTO `vf_poll_options` (`id`, `poll_id`, `label`, `votes_count`, `position`) VALUES
  (1, 1, 'Zachowanie haseł IC5 i cichy rehash do Argon2id', 14, 1),
  (2, 1, 'Pełna struktura podkategorii i szybkie ładowanie', 19, 2),
  (3, 1, 'Reakcje Emoji oraz powiadomienia na żywo', 11, 3),
  (4, 1, 'Wbudowany Panel ACP i SEO Schema.org', 9, 4);

INSERT IGNORE INTO `vf_poll_votes` (`poll_id`, `option_id`, `member_id`, `voted_at`) VALUES
  (1, 2, 2, UNIX_TIMESTAMP() - 86400 * 3),
  (1, 1, 3, UNIX_TIMESTAMP() - 86400 * 2);

-- 9. Reakcje, zakładki, obserwacje i wzmianki
INSERT IGNORE INTO `vf_post_reactions` (`post_id`, `member_id`, `reaction_id`, `created_at`) VALUES
  (1001, 2, 1, UNIX_TIMESTAMP() - 86400 * 3),
  (1001, 3, 3, UNIX_TIMESTAMP() - 86400 * 2),
  (1008, 2, 4, UNIX_TIMESTAMP() - 3600 * 4),
  (1011, 3, 2, UNIX_TIMESTAMP() - 3600 * 1);

INSERT IGNORE INTO `vf_topic_bookmarks` (`topic_id`, `member_id`, `created_at`) VALUES
  (101, 1, UNIX_TIMESTAMP() - 86400 * 2),
  (105, 1, UNIX_TIMESTAMP() - 3600 * 5);

INSERT IGNORE INTO `vf_follows` (`target_type`, `target_id`, `member_id`, `created_at`) VALUES
  ('forum', 5, 4, UNIX_TIMESTAMP() - 86400 * 5),
  ('forum', 6, 1, UNIX_TIMESTAMP() - 86400 * 3),
  ('topic', 105, 4, UNIX_TIMESTAMP() - 3600 * 10);

INSERT IGNORE INTO `vf_post_mentions` (`post_id`, `member_id`, `created_at`) VALUES
  (1003, 1, UNIX_TIMESTAMP() - 3600 * 3);

-- 10. Powiadomienia
INSERT IGNORE INTO `vf_notifications` (
  `id`, `recipient_id`, `actor_id`, `actor_name`, `type`, `topic_id`, `post_id`,
  `message`, `reaction_code`, `reaction_emoji`, `reaction_label`, `is_read`, `created_at`
) VALUES
  (1, 1, 3, 'TomaszZielinski', 'reply', 101, 1003, 'TomaszZielinski odpowiedział(a) w Twoim temacie „Zakończono migrację z Invision Community 5 na VeloForum PHP 8.3”.', NULL, NULL, NULL, 0, UNIX_TIMESTAMP() - 3600 * 3),
  (2, 1, 2, 'KarolinaNowak', 'reaction', 104, 1008, 'KarolinaNowak zareagował(a) „Cenne” na Twój post.', 'insightful', '💡', 'Cenne', 0, UNIX_TIMESTAMP() - 3600 * 4),
  (3, 3, 1, 'MarekKowalski', 'reply', 105, 1011, 'MarekKowalski odpowiedział(a) w Twoim temacie „Rozwiązywanie nazw działów z tabeli core_sys_lang_words w IC5”.', NULL, NULL, NULL, 0, UNIX_TIMESTAMP() - 3600 * 2),
  (4, 1, 3, 'TomaszZielinski', 'mention', 101, 1003, 'TomaszZielinski wspomniał(a) o Tobie (@MarekKowalski) w temacie „Zakończono migrację z Invision Community 5 na VeloForum PHP 8.3”.', NULL, NULL, NULL, 0, UNIX_TIMESTAMP() - 3600 * 3),
  (5, 1, 3, 'TomaszZielinski', 'donation', 101, NULL, 'TomaszZielinski wsparł(a) społeczność dotacją 100 PLN przez PayPal.', NULL, NULL, NULL, 1, UNIX_TIMESTAMP() - 86400 * 4);

-- 11. Zgłoszenia moderacyjne
INSERT IGNORE INTO `vf_reports` (
  `id`, `post_id`, `topic_id`, `reporter_id`, `reporter_name`, `category`, `reason`,
  `status`, `handled_by_id`, `handled_by_name`, `resolution_note`, `created_at`, `resolved_at`
) VALUES
  (1, 1012, 105, 3, 'TomaszZielinski', 'offtopic', 'Warto doprecyzować w poście przykład mapowania dla grup drugorzędnych (mgroup_others).', 'open', NULL, NULL, NULL, UNIX_TIMESTAMP() - 1500, NULL),
  (2, 1004, 102, 3, 'TomaszZielinski', 'spam', 'Duplikat pytania o konfigurację Nginx w wątku powitalnym.', 'resolved', 2, 'KarolinaNowak', 'Post ukryty, użytkownik przekierowany do działu wsparcia.', UNIX_TIMESTAMP() - 86400 * 6 - 3600, UNIX_TIMESTAMP() - 86400 * 6);

-- 12. Prywatne wiadomości (konwersacje 1-na-1)
INSERT IGNORE INTO `vf_conversations` (`id`, `subject`, `starter_id`, `last_message_id`, `last_message_at`, `created_at`) VALUES
  (1, 'Uprawnienia podkategorii w Strefie Technicznej', 1, 2, UNIX_TIMESTAMP() - 420, UNIX_TIMESTAMP() - 1200),
  (2, 'Import zrzutu SQL z portalu motoryzacyjnego', 3, 5, UNIX_TIMESTAMP() - 7200, UNIX_TIMESTAMP() - 10800);

INSERT IGNORE INTO `vf_conversation_participants` (`conversation_id`, `member_id`, `last_read_at`, `is_deleted`, `joined_at`) VALUES
  (1, 1, UNIX_TIMESTAMP() - 1200, 0, UNIX_TIMESTAMP() - 1200),
  (1, 2, UNIX_TIMESTAMP() - 420, 0, UNIX_TIMESTAMP() - 1200),
  (2, 1, UNIX_TIMESTAMP() - 7100, 0, UNIX_TIMESTAMP() - 10800),
  (2, 3, UNIX_TIMESTAMP() - 7200, 0, UNIX_TIMESTAMP() - 10800);

INSERT IGNORE INTO `vf_messages` (`id`, `conversation_id`, `sender_id`, `sender_name`, `content_html`, `created_at`) VALUES
  (1, 1, 1, 'MarekKowalski', '<p>Cześć Karolina! Zerknij proszę czy w Strefie Technicznej wszystkie poddziały poprawnie wyświetlają opiekunów.</p>', UNIX_TIMESTAMP() - 1200),
  (2, 1, 2, 'KarolinaNowak', '<p>Sprawdziłam podkategorie w Strefie Technicznej — dziedziczenie działa poprawnie, a kolory grup odświeżają się już wszędzie.</p>', UNIX_TIMESTAMP() - 420),
  (3, 2, 3, 'TomaszZielinski', '<p>Cześć! Wrzuciłem nasz testowy zrzut SQL z IC5 do Migratora — zadziałało od strzała.</p>', UNIX_TIMESTAMP() - 10800),
  (4, 2, 1, 'MarekKowalski', '<p>Super słyszeć! W razie pytań o indeksy w MySQL 8.0 śmiało pisz tutaj na PW.</p>', UNIX_TIMESTAMP() - 8600),
  (5, 2, 3, 'TomaszZielinski', '<p>Dzięki! Po przejściu na Argon2id czas logowania spadł zauważalnie.</p>', UNIX_TIMESTAMP() - 7200);

-- 13. Osiągnięcia przyznane ręcznie
INSERT IGNORE INTO `vf_member_achievements` (`id`, `achievement_id`, `member_id`, `awarded_by_id`, `awarded_by_name`, `note`, `awarded_at`) VALUES
  (1, 6, 1, NULL, 'System', 'Architekt i założyciel instancji VeloForum PHP 8.3', UNIX_TIMESTAMP() - 86400 * 60),
  (2, 6, 2, 1, 'MarekKowalski', 'Za bezbłędną koordynację migracji działów z IC5', UNIX_TIMESTAMP() - 86400 * 15);

-- 14. Czat społeczności na żywo + reakcje + logi moderacji
INSERT IGNORE INTO `vf_chat_messages` (`id`, `member_id`, `username`, `body_html`, `is_action`, `is_pinned`, `created_at`) VALUES
  (1, 1, 'MarekKowalski', 'Cześć wszystkim! Wdrożyliśmy nowy wygląd profili, kart autorów i ujednoliconą reputację w czacie!', 0, 1, UNIX_TIMESTAMP() - 1800),
  (2, 2, 'KarolinaNowak', 'Super sprawa @MarekKowalski — reakcje w czacie działają identycznie jak pod postami i od razu naliczają punkty reputacji!', 0, 0, UNIX_TIMESTAMP() - 900),
  (3, 3, 'TomaszZielinski', 'parzy świeżą kawę i odbiera dzienną nagrodę wyzwań', 1, 0, UNIX_TIMESTAMP() - 300);

INSERT IGNORE INTO `vf_chat_reactions` (`id`, `message_id`, `member_id`, `emoji`, `created_at`) VALUES
  (1, 1, 2, '🙌', UNIX_TIMESTAMP() - 1600),
  (2, 1, 3, '🙌', UNIX_TIMESTAMP() - 1500),
  (3, 1, 4, '👍', UNIX_TIMESTAMP() - 1400),
  (4, 2, 1, '❤️', UNIX_TIMESTAMP() - 800),
  (5, 2, 3, '❤️', UNIX_TIMESTAMP() - 750),
  (6, 3, 1, '💡', UNIX_TIMESTAMP() - 200),
  (7, 3, 2, '💡', UNIX_TIMESTAMP() - 180);

INSERT IGNORE INTO `vf_chat_ban_logs` (`id`, `moderator_id`, `moderator_name`, `target_member_id`, `target_username`, `action`, `duration_minutes`, `reason`, `created_at`) VALUES
  (1, 2, 'KarolinaNowak', 3, 'TomaszZielinski', 'ban', 15, 'Spam linkami testowymi na czacie społeczności', UNIX_TIMESTAMP() - 86400 * 2),
  (2, 1, 'MarekKowalski', 3, 'TomaszZielinski', 'unban', 0, 'Zdjęto blokadę po wyjaśnieniu sytuacji', UNIX_TIMESTAMP() - 86400 * 2 + 480);

-- 15. Dotacje społeczności (cel miesięczny 250 / 500 PLN)
INSERT IGNORE INTO `vf_donations` (
  `id`, `paypal_order_id`, `paypal_capture_id`, `member_id`, `donor_name`, `payer_email`,
  `is_anonymous`, `amount`, `currency`, `message`, `status`, `topic_id`, `source`, `created_at`, `completed_at`
) VALUES
  (1, 'PAYPAL-9XF48210K893214L', 'CAP-81A220194B', 3, 'TomaszZielinski', 'tomasz@veloforum.pl', 0, 100.00, 'PLN', 'Na szybki serwer NVMe i rozwój silnika VeloForum! Świetna robota.', 'completed', 101, 'paypal', UNIX_TIMESTAMP() - 86400 * 4, UNIX_TIMESTAMP() - 86400 * 4 + 35),
  (2, 'PAYPAL-4TR90312M771092P', 'CAP-73C119820D', 2, 'KarolinaNowak', 'karolina@veloforum.pl', 0, 50.00, 'PLN', 'Dorzucam cegiełkę na kolejne usprawnienia społeczności!', 'completed', 102, 'paypal', UNIX_TIMESTAMP() - 86400 * 2, UNIX_TIMESTAMP() - 86400 * 2 + 22),
  (3, 'PAYPAL-7KM11548N338201Q', 'CAP-62F551290H', 4, 'MichalOpiekun', 'michal@veloforum.pl', 0, 25.00, 'PLN', 'Dzięki za pomoc w dziale technicznym!', 'completed', 105, 'paypal', UNIX_TIMESTAMP() - 3600 * 14, UNIX_TIMESTAMP() - 3600 * 14 + 19),
  (4, 'PAYPAL-5AB77192C604128R', 'CAP-91E442018K', 1, 'MarekKowalski', 'marek@veloforum.pl', 0, 75.00, 'PLN', 'Wsparcie utrzymania serwera produkcyjnego i kopii zapasowych.', 'completed', 101, 'paypal', UNIX_TIMESTAMP() - 86400 * 6, UNIX_TIMESTAMP() - 86400 * 6 + 15);

-- 16. Logi bezpieczeństwa i przykładowy ban IP
INSERT IGNORE INTO `vf_ip_bans` (`id`, `ip_address`, `reason`, `banned_by_id`, `banned_by_name`, `expires_at`, `created_at`) VALUES
  (1, '45.142.120.88', 'Automatyczne próby logowania brute-force (20 błędnych haseł)', 1, 'MarekKowalski', UNIX_TIMESTAMP() + 86400 * 28, UNIX_TIMESTAMP() - 86400 * 2);

INSERT IGNORE INTO `vf_security_logs` (`id`, `event_type`, `member_id`, `username`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
  (1, 'login_ok', 1, 'MarekKowalski', '185.204.216.14', 'Chrome 131 · Windows 11', 'Zalogowano pomyślnie do panelu i forum (sesja zregenerowana).', UNIX_TIMESTAMP() - 320),
  (2, 'ip_blocked', NULL, 'admin', '45.142.120.88', 'curl/8.5', 'Zablokowano próbę logowania z zablokowanego adresu IP.', UNIX_TIMESTAMP() - 2100),
  (3, 'xss_blocked', 3, 'TomaszZielinski', '77.253.88.204', 'Edge 131 · Windows 11', 'Oczyszczono niebezpieczne znaczniki HTML przy wklejaniu treści w edytorze.', UNIX_TIMESTAMP() - 5400),
  (4, 'login_fail', 2, 'KarolinaNowak', '89.64.112.45', 'Firefox 132 · macOS 15', 'Nieprawidłowe hasło (próba 1 z 5).', UNIX_TIMESTAMP() - 9200);

-- 17. Powiązania adminów AMXBans CS 1.6 z kontami forum
INSERT IGNORE INTO `vf_amxbans_admin_links` (`id`, `amx_admin_id`, `steamid`, `nickname`, `forum_member_id`, `service_label`, `service_comment`, `assigned_server_ids`, `updated_at`) VALUES
  (1, 1, 'STEAM_0:0:11450219', 'Marek [DD2]', 1, 'Właściciel / H@', 'Pełny dostęp techniczny — zarządzanie serwerami CS 1.6 i konfiguracją AMXX', '1,2', UNIX_TIMESTAMP()),
  (2, 2, 'STEAM_0:1:22048912', 'Karo * AWP', 2, 'Opiekun AMXBans', 'Stały dostęp na DD2 i 4FUN — opieka nad banami i odwołaniami', '1,2', UNIX_TIMESTAMP()),
  (3, 3, 'STEAM_0:0:78412095', 'Piotr_DD2', 4, 'Admin CS 1.6', 'Flagi moderatorskie DD2 + 4FUN (okres próbny 90 dni, podanie #14)', '1,2', UNIX_TIMESTAMP());

SET FOREIGN_KEY_CHECKS = 1;
