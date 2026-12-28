<?php

declare(strict_types=1);

namespace VeloForum\Core;

use PDO;

final class Database
{
    private static ?PDO $targetConnection = null;

    public static function connect(array $cfg): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['database'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ];
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci';
        }

        return new PDO($dsn, (string) $cfg['username'], (string) $cfg['password'], $options);
    }

    public static function target(array $cfg): PDO
    {
        if (self::$targetConnection === null) {
            self::$targetConnection = self::connect($cfg);
        }
        return self::$targetConnection;
    }

    /**
     * Weryfikuje obecność bazowych tabel (automatycznie importuje database/schema.sql, jeśli brakuje tabel)
     * oraz uzupełnia nowe tabele/kolumny przy aktualizacji plików przez FTP.
     */
    public static function ensureCompatibleSchema(PDO $db, ?string $schemaSqlPath = null): void
    {
        $targetVersion = '6.39.0';

        if (
            session_status() === PHP_SESSION_ACTIVE
            && ($_SESSION['_vf_schema_ver'] ?? '') === $targetVersion
            && (time() - (int) ($_SESSION['_vf_schema_ts'] ?? 0)) < 300
        ) {
            return;
        }

        $stampDir = $schemaSqlPath !== null ? dirname(dirname($schemaSqlPath)) . '/storage/cache' : '';
        $stampBase = ($stampDir !== '' && (is_dir($stampDir) || @mkdir($stampDir, 0755, true)) && is_writable($stampDir))
            ? $stampDir
            : sys_get_temp_dir();
        $stampFile = rtrim($stampBase, '/\\') . '/vf_schema_' . md5(($schemaSqlPath ?? 'default') . '|' . $targetVersion) . '.ok';
        $stampMtime = @filemtime($stampFile);
        if ($stampMtime !== false && (time() - $stampMtime) < 1800) {
            return;
        }

        try {
            $verStmt = $db->prepare("SELECT setting_value FROM vf_settings WHERE setting_key = 'schema_version' LIMIT 1");
            $verStmt->execute();
            if ((string) $verStmt->fetchColumn() === $targetVersion) {
                @file_put_contents($stampFile, $targetVersion, LOCK_EX);
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['_vf_schema_ver'] = $targetVersion;
                    $_SESSION['_vf_schema_ts'] = time();
                }
                return;
            }
        } catch (\Throwable) {
            // Brak tabeli vf_settings lub świeża instalacja — przechodzimy do pełnej weryfikacji
        }

        $requiredCore = ['vf_groups', 'vf_members', 'vf_forums', 'vf_topics', 'vf_posts'];
        $findMissingCore = static function () use ($db, $requiredCore): array {
            $missing = [];
            foreach ($requiredCore as $table) {
                try {
                    $db->query("SELECT 1 FROM `{$table}` LIMIT 1");
                } catch (\Throwable) {
                    $missing[] = $table;
                }
            }
            return $missing;
        };

        $missing = $findMissingCore();
        $autoImportError = '';
        if ($missing !== [] && $schemaSqlPath !== null && is_file($schemaSqlPath) && is_readable($schemaSqlPath)) {
            try {
                $rawSql = (string) file_get_contents($schemaSqlPath);
                foreach (self::splitSqlStatements($rawSql) as $stmt) {
                    $db->exec($stmt);
                }
            } catch (\Throwable $e) {
                $autoImportError = $e->getMessage();
            }
            $missing = $findMissingCore();
        }

        if ($missing !== []) {
            $activeDb = '';
            $tablesPreview = '';
            try {
                $activeDb = (string) ($db->query('SELECT DATABASE()')->fetchColumn() ?: '');
                $allTables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                $tablesPreview = $allTables !== []
                    ? implode(', ', array_slice(array_map('strval', $allTables), 0, 20))
                    : '(brak tabel w bazie)';
            } catch (\Throwable) {
                // Pomijamy błędy inspekcji
            }

            $detail = 'Brakuje tabel: ' . implode(', ', $missing) . '.';
            if ($activeDb !== '') {
                $detail .= ' Połączona baza: ' . $activeDb . '.';
            }
            if ($tablesPreview !== '') {
                $detail .= ' Znalezione tabele: ' . $tablesPreview . '.';
            }
            if ($autoImportError !== '') {
                $detail .= ' Błąd auto-importu: ' . $autoImportError;
            }
            throw new \RuntimeException('SCHEMA_MISSING: ' . $detail);
        }

        $ddl = [
            "CREATE TABLE IF NOT EXISTS `vf_settings` (
              `setting_key` VARCHAR(64) NOT NULL,
              `setting_value` TEXT NOT NULL,
              `updated_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_announcements` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `title` VARCHAR(160) NOT NULL,
              `content` VARCHAR(600) NOT NULL,
              `tone` ENUM('info', 'success', 'warning') NOT NULL DEFAULT 'info',
              `placement` ENUM('home', 'all') NOT NULL DEFAULT 'home',
              `link_label` VARCHAR(80) NULL DEFAULT NULL,
              `link_url` VARCHAR(255) NULL DEFAULT NULL,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_topic_prefixes` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `label` VARCHAR(48) NOT NULL,
              `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
              `position` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_profile_fields` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `field_key` VARCHAR(48) NOT NULL,
              `label` VARCHAR(80) NOT NULL,
              `placeholder` VARCHAR(120) NULL DEFAULT NULL,
              `show_in_post` TINYINT(1) NOT NULL DEFAULT 0,
              `position` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_pf_key` (`field_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_forum_permissions` (
              `forum_id` INT UNSIGNED NOT NULL,
              `group_id` INT UNSIGNED NOT NULL,
              `can_view` TINYINT(1) NOT NULL DEFAULT 1,
              `can_read` TINYINT(1) NOT NULL DEFAULT 1,
              `can_create_topic` TINYINT(1) NOT NULL DEFAULT 1,
              `can_reply` TINYINT(1) NOT NULL DEFAULT 1,
              `can_moderate` TINYINT(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`forum_id`, `group_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_follows` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `target_type` ENUM('forum', 'topic') NOT NULL,
              `target_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_vf_follow` (`target_type`, `target_id`, `member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_topic_bookmarks` (
              `topic_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`topic_id`, `member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_post_mentions` (
              `post_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`post_id`, `member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_topic_tags` (
              `topic_id` BIGINT UNSIGNED NOT NULL,
              `tag_slug` VARCHAR(64) NOT NULL,
              `tag_label` VARCHAR(64) NOT NULL,
              PRIMARY KEY (`topic_id`, `tag_slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_reports` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `post_id` BIGINT UNSIGNED NOT NULL,
              `topic_id` BIGINT UNSIGNED NOT NULL,
              `reporter_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `reporter_name` VARCHAR(120) NOT NULL,
              `category` ENUM('spam', 'harassment', 'offtopic', 'other') NOT NULL DEFAULT 'other',
              `reason` VARCHAR(500) NOT NULL,
              `status` ENUM('open', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
              `handled_by_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `handled_by_name` VARCHAR(120) NULL DEFAULT NULL,
              `resolution_note` VARCHAR(255) NULL DEFAULT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              `resolved_at` INT UNSIGNED NULL DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_mod_logs` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `moderator_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `moderator_name` VARCHAR(120) NOT NULL,
              `action` VARCHAR(64) NOT NULL,
              `target_type` ENUM('topic', 'post', 'member', 'report') NOT NULL,
              `target_id` BIGINT UNSIGNED NOT NULL,
              `details` VARCHAR(255) NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_polls` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `topic_id` BIGINT UNSIGNED NOT NULL,
              `question` VARCHAR(255) NOT NULL,
              `allows_multiple` TINYINT(1) NOT NULL DEFAULT 0,
              `closes_at` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_polls_topic` (`topic_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_poll_options` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `poll_id` BIGINT UNSIGNED NOT NULL,
              `label` VARCHAR(180) NOT NULL,
              `votes_count` INT UNSIGNED NOT NULL DEFAULT 0,
              `position` INT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_poll_votes` (
              `poll_id` BIGINT UNSIGNED NOT NULL,
              `option_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `voted_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`poll_id`, `member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_migration_logs` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `source_engine` VARCHAR(64) NOT NULL DEFAULT 'invision_community_5',
              `status` ENUM('started', 'completed', 'failed') NOT NULL,
              `groups_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `members_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `forums_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `topics_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `posts_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `reactions_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `permissions_migrated` INT UNSIGNED NOT NULL DEFAULT 0,
              `orphans_repaired` INT UNSIGNED NOT NULL DEFAULT 0,
              `notes` TEXT NULL,
              `executed_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_presence` (
              `session_key` VARCHAR(80) NOT NULL,
              `member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `username` VARCHAR(120) NULL DEFAULT NULL,
              `slug` VARCHAR(160) NULL DEFAULT NULL,
              `avatar_url` VARCHAR(512) NULL DEFAULT NULL,
              `group_color` VARCHAR(16) NULL DEFAULT NULL,
              `group_name` VARCHAR(120) NULL DEFAULT NULL,
              `page_type` VARCHAR(24) NOT NULL DEFAULT 'home',
              `topic_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `forum_id` INT UNSIGNED NULL DEFAULT NULL,
              `target_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `updated_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`session_key`),
              KEY `idx_vf_presence_updated` (`updated_at`, `member_id`),
              KEY `idx_vf_presence_topic` (`topic_id`, `updated_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_attachments` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `post_id` BIGINT UNSIGNED NOT NULL,
              `topic_id` BIGINT UNSIGNED NOT NULL,
              `uploader_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `original_name` VARCHAR(190) NOT NULL,
              `stored_path` VARCHAR(255) NOT NULL,
              `mime_type` VARCHAR(120) NOT NULL,
              `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
              `is_image` TINYINT(1) NOT NULL DEFAULT 0,
              `downloads_count` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_vf_att_post` (`post_id`),
              KEY `idx_vf_att_topic` (`topic_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_conversations` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `subject` VARCHAR(190) NOT NULL,
              `is_group` TINYINT(1) NOT NULL DEFAULT 0,
              `starter_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `last_message_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `last_message_at` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_vf_conv_last_at` (`last_message_at` DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_conversation_participants` (
              `conversation_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `last_read_at` INT UNSIGNED NOT NULL DEFAULT 0,
              `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
              `joined_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`conversation_id`, `member_id`),
              KEY `idx_vf_cp_member` (`member_id`, `is_deleted`, `last_read_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_messages` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `conversation_id` BIGINT UNSIGNED NOT NULL,
              `sender_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `sender_name` VARCHAR(120) NOT NULL,
              `content_html` MEDIUMTEXT NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_vf_msg_conv_created` (`conversation_id`, `created_at` ASC, `id` ASC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_message_reactions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `message_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `emoji` VARCHAR(24) NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_msg_react` (`message_id`, `member_id`),
              KEY `idx_vf_msg_react_msg` (`message_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_achievements` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` VARCHAR(64) NOT NULL,
              `title` VARCHAR(120) NOT NULL,
              `description` VARCHAR(320) NOT NULL DEFAULT '',
              `icon` VARCHAR(32) NOT NULL DEFAULT 'trophy',
              `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
              `rule_type` ENUM('manual', 'posts_count', 'topics_count', 'reputation_points', 'solved_count') NOT NULL DEFAULT 'manual',
              `rule_threshold` INT UNSIGNED NOT NULL DEFAULT 1,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `position` INT NOT NULL DEFAULT 0,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_ach_code` (`code`),
              KEY `idx_vf_ach_active_pos` (`is_active`, `position`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_member_achievements` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `achievement_id` INT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `awarded_by_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `awarded_by_name` VARCHAR(120) NULL DEFAULT NULL,
              `note` VARCHAR(255) NULL DEFAULT NULL,
              `awarded_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_ma_member_ach` (`achievement_id`, `member_id`),
              KEY `idx_vf_ma_member` (`member_id`, `awarded_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_chat_messages` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `username` VARCHAR(120) NOT NULL,
              `body_html` TEXT NOT NULL,
              `attachment_url` VARCHAR(512) NULL DEFAULT NULL,
              `is_action` TINYINT(1) NOT NULL DEFAULT 0,
              `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
              `reply_to_username` VARCHAR(120) NULL DEFAULT NULL,
              `edited_at` INT UNSIGNED NULL DEFAULT NULL,
              `edited_by` VARCHAR(120) NULL DEFAULT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_vf_chat_created` (`created_at` DESC, `id` DESC),
              KEY `idx_vf_chat_pinned` (`is_pinned`, `id` DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_chat_reactions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `message_id` BIGINT UNSIGNED NOT NULL,
              `member_id` BIGINT UNSIGNED NOT NULL,
              `emoji` VARCHAR(16) NOT NULL,
              `created_at` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_chat_react` (`message_id`, `member_id`, `emoji`),
              KEY `idx_vf_chat_react_msg` (`message_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_donations` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `paypal_order_id` VARCHAR(80) NOT NULL,
              `paypal_capture_id` VARCHAR(80) NULL DEFAULT NULL,
              `member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `donor_name` VARCHAR(120) NOT NULL,
              `payer_email` VARCHAR(160) NULL DEFAULT NULL,
              `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
              `amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
              `currency` CHAR(3) NOT NULL DEFAULT 'PLN',
              `message` VARCHAR(280) NULL DEFAULT NULL,
              `status` ENUM('pending', 'completed', 'cancelled', 'failed') NOT NULL DEFAULT 'pending',
              `topic_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `source` ENUM('paypal', 'manual') NOT NULL DEFAULT 'paypal',
              `created_at` INT UNSIGNED NOT NULL,
              `completed_at` INT UNSIGNED NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_don_order` (`paypal_order_id`),
              KEY `idx_vf_don_status_date` (`status`, `completed_at` DESC),
              KEY `idx_vf_don_member` (`member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($ddl as $sql) {
            try {
                $db->exec($sql);
            } catch (\Throwable) {
                // Pomijamy jeśli tabela już istnieje lub brak uprawnień DDL
            }
        }

        /** @var array<string, array<int, string>> $tableColsCache */
        $tableColsCache = [];
        $ensureColumn = static function (string $table, string $column, string $definition) use ($db, &$tableColsCache): bool {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
                return false;
            }
            try {
                if (!array_key_exists($table, $tableColsCache)) {
                    $cols = $db->query("SHOW COLUMNS FROM `{$table}`")?->fetchAll(PDO::FETCH_COLUMN, 0);
                    $tableColsCache[$table] = is_array($cols) ? array_map('strval', $cols) : [];
                }
                if (!in_array($column, $tableColsCache[$table], true)) {
                    try {
                        $db->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
                    } catch (\Throwable) {
                        $withoutAfter = preg_replace('/\s+AFTER\s+`[^`]+`\s*$/i', '', $definition) ?? $definition;
                        $db->exec("ALTER TABLE `{$table}` ADD COLUMN {$withoutAfter}");
                    }
                    $tableColsCache[$table][] = $column;
                    return true;
                }
            } catch (\Throwable) {
                // Ignorujemy jeśli tabela jeszcze nie istnieje, kolumna już istnieje lub brak uprawnień DDL
            }
            return false;
        };

        $ensureColumn('vf_topics', 'prefix_id', '`prefix_id` INT UNSIGNED NULL DEFAULT NULL AFTER `forum_id`');
        $ensureColumn('vf_topics', 'best_answer_post_id', '`best_answer_post_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `last_post_id`');
        $addedFeatured = $ensureColumn('vf_topics', 'is_featured', '`is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_pinned`');
        if ($addedFeatured) {
            try {
                $db->exec('UPDATE `vf_topics` SET `is_featured` = 1 WHERE `is_pinned` = 1');
            } catch (\Throwable) {
            }
        }
        $ensureColumn('vf_members', 'legacy_salt', '`legacy_salt` VARCHAR(64) NULL DEFAULT NULL AFTER `password_hash`');
        $ensureColumn('vf_members', 'legacy_algo', '`legacy_algo` VARCHAR(32) NULL DEFAULT NULL AFTER `legacy_salt`');
        $ensureColumn('vf_members', 'secondary_group_ids', '`secondary_group_ids` VARCHAR(255) NULL DEFAULT NULL AFTER `primary_group_id`');
        $ensureColumn('vf_members', 'member_title', '`member_title` VARCHAR(120) NULL DEFAULT NULL AFTER `music_url`');
        $ensureColumn('vf_members', 'avatar_url', '`avatar_url` VARCHAR(512) NULL DEFAULT NULL AFTER `secondary_group_ids`');
        $ensureColumn('vf_members', 'cover_url', '`cover_url` VARCHAR(512) NULL DEFAULT NULL AFTER `avatar_url`');
        $ensureColumn('vf_members', 'music_url', '`music_url` VARCHAR(512) NULL DEFAULT NULL AFTER `cover_url`');
        $ensureColumn('vf_members', 'chat_muted_until', '`chat_muted_until` INT UNSIGNED NULL DEFAULT NULL AFTER `banned_until`');
        $ensureColumn('vf_members', 'chat_mute_reason', '`chat_mute_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `chat_muted_until`');
        $ensureColumn('vf_members', 'custom_fields', '`custom_fields` JSON NULL AFTER `signature`');
        $ensureColumn('vf_members', 'bio', '`bio` TEXT NULL AFTER `member_title`');
        $ensureColumn('vf_members', 'signature', '`signature` VARCHAR(400) NULL DEFAULT NULL AFTER `bio`');
        $ensureColumn('vf_members', 'warning_points', '`warning_points` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `reputation_points`');
        $ensureColumn('vf_members', 'ban_reason', '`ban_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `is_banned`');
        $ensureColumn('vf_members', 'banned_until', '`banned_until` INT UNSIGNED NULL DEFAULT NULL AFTER `ban_reason`');
        $ensureColumn('vf_members', 'registration_ip', '`registration_ip` VARCHAR(45) NULL DEFAULT NULL AFTER `last_activity_at`');
        $ensureColumn('vf_members', 'last_ip', '`last_ip` VARCHAR(45) NULL DEFAULT NULL AFTER `registration_ip`');
        $ensureColumn('vf_members', 'login_count', '`login_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `last_ip`');
        $ensureColumn('vf_groups', 'description', '`description` TEXT NULL AFTER `name`');
        $ensureColumn('vf_groups', 'prefix_html', "`prefix_html` VARCHAR(255) NOT NULL DEFAULT '' AFTER `description`");
        $ensureColumn('vf_groups', 'suffix_html', "`suffix_html` VARCHAR(255) NOT NULL DEFAULT '' AFTER `prefix_html`");
        $ensureColumn('vf_groups', 'show_in_legend', '`show_in_legend` TINYINT(1) NOT NULL DEFAULT 1 AFTER `color_hex`');
        if ($ensureColumn('vf_groups', 'legend_order', '`legend_order` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `show_in_legend`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `legend_order` = CASE WHEN `is_admin` = 1 THEN 1 WHEN `is_moderator` = 1 THEN 2 WHEN `show_in_legend` = 1 THEN 3 + `id` ELSE 100 + `id` END");
            } catch (\Throwable) {
            }
        }
        $ensureColumn('vf_groups', 'parent_group_id', '`parent_group_id` INT UNSIGNED NULL DEFAULT NULL AFTER `legend_order`');
        $ensureColumn('vf_groups', 'can_create_polls', '`can_create_polls` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_post`');
        $ensureColumn('vf_groups', 'can_edit_own', '`can_edit_own` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_create_polls`');
        $ensureColumn('vf_groups', 'can_report', '`can_report` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_edit_own`');

        if ($ensureColumn('vf_groups', 'can_set_profile_cover', '`can_set_profile_cover` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_report`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_set_profile_cover` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_set_profile_music', '`can_set_profile_music` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_set_profile_cover`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_set_profile_music` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_use_chat', '`can_use_chat` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_set_profile_music`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_use_chat` = 0 WHERE `id` IN (1, 2)");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_moderate_chat', '`can_moderate_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_use_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_moderate_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'acp_modules', '`acp_modules` TEXT NULL DEFAULT NULL AFTER `can_moderate_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `acp_modules` = '[\"*\"]' WHERE `is_admin` = 1");
                $db->exec("UPDATE `vf_groups` SET `acp_modules` = '[\"overview\",\"chat\",\"members\"]' WHERE `is_admin` = 0 AND `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_edit_own_chat', '`can_edit_own_chat` TINYINT(1) NOT NULL DEFAULT 1 AFTER `acp_modules`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_edit_own_chat` = 0 WHERE `id` IN (1, 2)");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_edit_any_chat', '`can_edit_any_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_edit_own_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_edit_any_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1 OR `can_moderate_chat` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_delete_own_chat', '`can_delete_own_chat` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_edit_any_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_delete_own_chat` = 0 WHERE `id` IN (1, 2)");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_delete_any_chat', '`can_delete_any_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_delete_own_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_delete_any_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1 OR `can_moderate_chat` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_ban_chat', '`can_ban_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_delete_any_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_ban_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1 OR `can_moderate_chat` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_unban_chat', '`can_unban_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_ban_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_unban_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1 OR `can_moderate_chat` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_pin_chat', '`can_pin_chat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_unban_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_pin_chat` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1 OR `can_moderate_chat` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_add_mod_note', '`can_add_mod_note` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_pin_chat`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_add_mod_note` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_edit_mod_note', '`can_edit_mod_note` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_add_mod_note`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_edit_mod_note` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_delete_mod_note', '`can_delete_mod_note` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_edit_mod_note`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_delete_mod_note` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }
        if ($ensureColumn('vf_groups', 'can_manage_amxbans', '`can_manage_amxbans` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_delete_mod_note`')) {
            try {
                $db->exec("UPDATE `vf_groups` SET `can_manage_amxbans` = 1 WHERE `is_admin` = 1 OR `is_moderator` = 1");
            } catch (\Throwable) {
            }
        }

        $ensureColumn('vf_chat_messages', 'attachment_url', '`attachment_url` VARCHAR(512) NULL DEFAULT NULL AFTER `body_html`');
        $ensureColumn('vf_chat_messages', 'is_action', '`is_action` TINYINT(1) NOT NULL DEFAULT 0 AFTER `attachment_url`');
        $ensureColumn('vf_chat_messages', 'is_pinned', '`is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_action`');
        $ensureColumn('vf_chat_messages', 'reply_to_username', '`reply_to_username` VARCHAR(120) NULL DEFAULT NULL AFTER `is_pinned`');
        $ensureColumn('vf_chat_messages', 'edited_at', '`edited_at` INT UNSIGNED NULL DEFAULT NULL AFTER `reply_to_username`');
        $ensureColumn('vf_chat_messages', 'edited_by', '`edited_by` VARCHAR(120) NULL DEFAULT NULL AFTER `edited_at`');

        $ensureColumn('vf_groups', 'bypass_flood', '`bypass_flood` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_moderate_chat`');
        $ensureColumn('vf_groups', 'flood_seconds', '`flood_seconds` INT UNSIGNED NOT NULL DEFAULT 30 AFTER `bypass_flood`');
        $ensureColumn('vf_groups', 'daily_reaction_limit', '`daily_reaction_limit` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `flood_seconds`');
        $ensureColumn('vf_forums', 'seo_title', '`seo_title` VARCHAR(160) NULL DEFAULT NULL AFTER `description`');
        $ensureColumn('vf_forums', 'seo_description', '`seo_description` VARCHAR(260) NULL DEFAULT NULL AFTER `seo_title`');
        $ensureColumn('vf_forums', 'redirect_url', '`redirect_url` VARCHAR(512) NULL DEFAULT NULL AFTER `last_poster_name`');
        $ensureColumn('vf_forums', 'can_view_others', '`can_view_others` TINYINT(1) NOT NULL DEFAULT 1 AFTER `redirect_url`');
        $ensureColumn('vf_forums', 'is_locked', '`is_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_view_others`');
        $ensureColumn('vf_forums', 'allow_polls', '`allow_polls` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_locked`');
        $ensureColumn('vf_forums', 'allow_best_answer', '`allow_best_answer` TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_polls`');
        $ensureColumn('vf_forums', 'require_approval', '`require_approval` TINYINT(1) NOT NULL DEFAULT 0 AFTER `allow_best_answer`');
        $ensureColumn('vf_posts', 'edited_at', '`edited_at` INT UNSIGNED NULL DEFAULT NULL AFTER `created_at`');
        $ensureColumn('vf_posts', 'edited_by_name', '`edited_by_name` VARCHAR(120) NULL DEFAULT NULL AFTER `edited_at`');
        $ensureColumn('vf_posts', 'mod_note', '`mod_note` TEXT NULL DEFAULT NULL AFTER `edited_by_name`');
        $ensureColumn('vf_posts', 'mod_note_type', "`mod_note_type` VARCHAR(24) NOT NULL DEFAULT 'warning' AFTER `mod_note`");
        $ensureColumn('vf_posts', 'mod_note_author_id', '`mod_note_author_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `mod_note_type`');
        $ensureColumn('vf_posts', 'mod_note_author', '`mod_note_author` VARCHAR(120) NULL DEFAULT NULL AFTER `mod_note_author_id`');
        $ensureColumn('vf_posts', 'mod_note_at', '`mod_note_at` INT UNSIGNED NULL DEFAULT NULL AFTER `mod_note_author`');
        $ensureColumn('vf_reactions', 'emoji', '`emoji` VARCHAR(16) NULL DEFAULT NULL AFTER `label`');
        $ensureColumn('vf_reactions', 'icon_url', '`icon_url` VARCHAR(512) NULL DEFAULT NULL AFTER `emoji`');
        $ensureColumn('vf_reactions', 'position', '`position` INT NOT NULL DEFAULT 0 AFTER `points`');
        $ensureColumn('vf_donations', 'is_anonymous', '`is_anonymous` TINYINT(1) NOT NULL DEFAULT 0 AFTER `payer_email`');
        $ensureColumn('vf_donations', 'message', '`message` VARCHAR(280) NULL DEFAULT NULL AFTER `currency`');
        $ensureColumn('vf_donations', 'topic_id', '`topic_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `status`');
        $ensureColumn('vf_donations', 'source', "`source` VARCHAR(24) NOT NULL DEFAULT 'paypal' AFTER `topic_id`");
        $ensureColumn('vf_reports', 'category', "`category` VARCHAR(32) NOT NULL DEFAULT 'other' AFTER `reporter_name`");
        $ensureColumn('vf_reports', 'handled_by_id', '`handled_by_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `status`');
        $ensureColumn('vf_reports', 'handled_by_name', '`handled_by_name` VARCHAR(120) NULL DEFAULT NULL AFTER `handled_by_id`');
        $ensureColumn('vf_reports', 'resolution_note', '`resolution_note` VARCHAR(300) NULL DEFAULT NULL AFTER `handled_by_name`');
        $ensureColumn('vf_reports', 'resolved_at', '`resolved_at` INT UNSIGNED NULL DEFAULT NULL AFTER `created_at`');
        $ensureColumn('vf_presence', 'avatar_url', '`avatar_url` VARCHAR(512) NULL DEFAULT NULL AFTER `slug`');
        $ensureColumn('vf_presence', 'target_member_id', '`target_member_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `forum_id`');
        $ensureColumn('vf_members', 'daily_streak', '`daily_streak` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `reputation_points`');
        $ensureColumn('vf_members', 'last_challenge_day', '`last_challenge_day` CHAR(10) NULL DEFAULT NULL AFTER `daily_streak`');
        $ensureColumn('vf_members', 'email_verified', '`email_verified` TINYINT(1) NOT NULL DEFAULT 1 AFTER `banned_until`');
        $ensureColumn('vf_members', 'email_verify_token_hash', '`email_verify_token_hash` CHAR(64) NULL DEFAULT NULL AFTER `email_verified`');
        $ensureColumn('vf_members', 'email_verify_expires_at', '`email_verify_expires_at` INT UNSIGNED NULL DEFAULT NULL AFTER `email_verify_token_hash`');
        $ensureColumn('vf_members', 'email_verified_at', '`email_verified_at` INT UNSIGNED NULL DEFAULT NULL AFTER `email_verify_expires_at`');
        $ensureColumn('vf_members', 'steam_id64', '`steam_id64` VARCHAR(24) NULL DEFAULT NULL AFTER `email_verified_at`');
        $ensureColumn('vf_members', 'steam_id2', '`steam_id2` VARCHAR(36) NULL DEFAULT NULL AFTER `steam_id64`');
        $ensureColumn('vf_members', 'steam_id3', '`steam_id3` VARCHAR(36) NULL DEFAULT NULL AFTER `steam_id2`');
        $ensureColumn('vf_members', 'steam_persona', '`steam_persona` VARCHAR(80) NULL DEFAULT NULL AFTER `steam_id3`');
        $ensureColumn('vf_members', 'steam_avatar_url', '`steam_avatar_url` VARCHAR(512) NULL DEFAULT NULL AFTER `steam_persona`');
        $ensureColumn('vf_members', 'steam_profile_url', '`steam_profile_url` VARCHAR(255) NULL DEFAULT NULL AFTER `steam_avatar_url`');
        $ensureColumn('vf_members', 'steam_level', '`steam_level` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `steam_profile_url`');
        $ensureColumn('vf_members', 'steam_country', '`steam_country` CHAR(2) NULL DEFAULT NULL AFTER `steam_level`');
        $ensureColumn('vf_members', 'steam_vac_banned', '`steam_vac_banned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `steam_country`');
        $ensureColumn('vf_members', 'steam_cs16_hours', '`steam_cs16_hours` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `steam_vac_banned`');
        $ensureColumn('vf_members', 'steam_cs2_hours', '`steam_cs2_hours` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `steam_cs16_hours`');
        $ensureColumn('vf_members', 'steam_linked_at', '`steam_linked_at` INT UNSIGNED NULL DEFAULT NULL AFTER `steam_cs2_hours`');
        try {
            $idxStmt = $db->query("SHOW INDEX FROM `vf_members` WHERE Key_name = 'idx_vf_members_verify_hash'");
            if (!$idxStmt->fetch()) {
                $db->exec('ALTER TABLE `vf_members` ADD KEY `idx_vf_members_verify_hash` (`email_verify_token_hash`)');
            }
            $idxSteam = $db->query("SHOW INDEX FROM `vf_members` WHERE Key_name = 'idx_vf_members_steam64'");
            if (!$idxSteam->fetch()) {
                $db->exec('ALTER TABLE `vf_members` ADD KEY `idx_vf_members_steam64` (`steam_id64`)');
            }
        } catch (\Throwable) {
            // Ignorujemy
        }
        $ensureColumn('vf_notifications', 'reaction_code', '`reaction_code` VARCHAR(48) NULL DEFAULT NULL AFTER `message`');
        $ensureColumn('vf_notifications', 'reaction_emoji', '`reaction_emoji` VARCHAR(32) NULL DEFAULT NULL AFTER `reaction_code`');
        $ensureColumn('vf_notifications', 'reaction_label', '`reaction_label` VARCHAR(64) NULL DEFAULT NULL AFTER `reaction_emoji`');
        $ensureColumn('vf_notifications', 'reaction_icon_url', '`reaction_icon_url` VARCHAR(512) NULL DEFAULT NULL AFTER `reaction_label`');
        $ensureColumn('vf_notifications', 'target_url', '`target_url` VARCHAR(512) NULL DEFAULT NULL AFTER `reaction_icon_url`');
        $ensureColumn('vf_conversations', 'is_group', '`is_group` TINYINT(1) NOT NULL DEFAULT 0 AFTER `subject`');

        try {
            $db->exec('ALTER TABLE `vf_chat_reactions` MODIFY COLUMN `emoji` VARCHAR(48) NOT NULL');
        } catch (\Throwable) {
            // Ignorujemy
        }
        try {
            $db->exec("ALTER TABLE `vf_notifications` MODIFY COLUMN `type` VARCHAR(24) NOT NULL DEFAULT 'reply'");
        } catch (\Throwable) {
            // Ignorujemy
        }

        $extraTables = [
            "CREATE TABLE IF NOT EXISTS `vf_custom_emojis` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(32) NOT NULL,
                `label` VARCHAR(64) NOT NULL,
                `image_url` TEXT NOT NULL,
                `category` VARCHAR(48) NOT NULL DEFAULT 'Społeczność',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `position` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vf_custom_emoji_code` (`code`),
                KEY `idx_vf_custom_emoji_active` (`is_active`, `position`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_chat_typing` (
                `member_id` BIGINT UNSIGNED NOT NULL,
                `username` VARCHAR(120) NOT NULL,
                `updated_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`member_id`),
                KEY `idx_vf_ct_updated` (`updated_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_chat_ban_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `moderator_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `moderator_name` VARCHAR(120) NOT NULL,
                `target_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `target_username` VARCHAR(120) NOT NULL,
                `action` VARCHAR(24) NOT NULL DEFAULT 'ban',
                `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
                `reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_vf_cbl_created` (`created_at` DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_daily_challenges` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(64) NOT NULL,
                `title` VARCHAR(120) NOT NULL,
                `description` VARCHAR(260) NOT NULL DEFAULT '',
                `action_type` ENUM('visit_forum', 'post_reply', 'create_topic', 'give_reaction', 'chat_message') NOT NULL DEFAULT 'post_reply',
                `target_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `reward_points` INT UNSIGNED NOT NULL DEFAULT 2,
                `icon` VARCHAR(32) NOT NULL DEFAULT 'flame',
                `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `position` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vf_dc_code` (`code`),
                KEY `idx_vf_dc_active_pos` (`is_active`, `position`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_member_challenge_progress` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `challenge_id` INT UNSIGNED NOT NULL,
                `member_id` BIGINT UNSIGNED NOT NULL,
                `day_key` CHAR(10) NOT NULL,
                `progress` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_claimed` TINYINT(1) NOT NULL DEFAULT 0,
                `claimed_at` INT UNSIGNED NULL DEFAULT NULL,
                `updated_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vf_mcp_day` (`challenge_id`, `member_id`, `day_key`),
                KEY `idx_vf_mcp_member_day` (`member_id`, `day_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_rate_limits` (
                `rate_key` VARCHAR(128) NOT NULL,
                `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
                `reset_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`rate_key`),
                KEY `idx_vf_rl_reset` (`reset_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_ip_bans` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ip_address` VARCHAR(45) NOT NULL,
                `reason` VARCHAR(255) NOT NULL DEFAULT '',
                `banned_by_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `banned_by_name` VARCHAR(120) NOT NULL DEFAULT 'System',
                `expires_at` INT UNSIGNED NULL DEFAULT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vf_ip_ban_addr` (`ip_address`),
                KEY `idx_vf_ip_ban_exp` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_security_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_type` VARCHAR(32) NOT NULL,
                `member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `username` VARCHAR(120) NOT NULL DEFAULT 'Gość',
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
                `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
                `details` VARCHAR(255) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_vf_seclog_created` (`created_at` DESC),
                KEY `idx_vf_seclog_type` (`event_type`, `created_at` DESC),
                KEY `idx_vf_seclog_ip` (`ip_address`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_member_ip_history` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `member_id` BIGINT UNSIGNED NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `event_type` VARCHAR(24) NOT NULL DEFAULT 'login',
                `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
                `seen_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `first_seen_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_seen_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vf_mip_hist` (`member_id`, `ip_address`, `event_type`),
                KEY `idx_vf_mip_member_last` (`member_id`, `last_seen_at` DESC),
                KEY `idx_vf_mip_ip` (`ip_address`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_topic_reads` (
                `topic_id` BIGINT UNSIGNED NOT NULL,
                `member_id` BIGINT UNSIGNED NOT NULL,
                `read_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`topic_id`, `member_id`),
                KEY `idx_vf_topic_reads_topic_time` (`topic_id`, `read_at` DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `vf_profile_visitors` (
                `profile_member_id` BIGINT UNSIGNED NOT NULL,
                `visitor_member_id` BIGINT UNSIGNED NOT NULL,
                `visited_at` INT UNSIGNED NOT NULL,
                `visits_count` INT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`profile_member_id`, `visitor_member_id`),
                KEY `idx_vf_pvis_profile_time` (`profile_member_id`, `visited_at` DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($extraTables as $ddl) {
            try {
                $db->exec($ddl);
            } catch (\Throwable) {
                // Pomijamy jeśli tabela istnieje
            }
        }
        try {
            $db->exec('ALTER TABLE `vf_custom_emojis` MODIFY COLUMN `image_url` TEXT NOT NULL');
        } catch (\Throwable) {
            // Ignorujemy
        }

        try {
            $svgUri = static fn (string $svg): string => 'data:image/svg+xml;utf8,' . rawurlencode(trim($svg));
            $badgeSvg = static fn (string $txt, string $c1, string $c2, int $fs = 21, string $tc = '#fff'): string => $svgUri(
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="b" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/></linearGradient></defs><rect x="4" y="4" width="56" height="56" rx="16" fill="url(#b)"/><text x="32" y="40" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="' . $fs . '" fill="' . $tc . '">' . $txt . '</text></svg>'
            );
            $defaultCustomEmojis = [
                ['gg', 'Good Game', 'Gaming', $badgeSvg('GG', '#2563eb', '#7c3aed', 25), 1],
                ['fire_pro', 'Ogień PRO', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="f" x1="0" y1="1" x2="0" y2="0"><stop offset="0%" stop-color="#ea580c"/><stop offset="60%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#fef08a"/></linearGradient></defs><path d="M33 6c3 11-7 16-7 25 0 4 3 7 6 7 5 0 8-5 7-12 7 5 12 13 12 22 0 10-8 14-19 14S13 56 13 46c0-13 12-23 20-40z" fill="url(#f)"/><path d="M32 34c4 4 7 8 7 13a7 7 0 1 1-14 0c0-5 4-9 7-13z" fill="#fff7ed" opacity="0.9"/></svg>'), 2],
                ['mvp', 'MVP Wątku', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="m" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#d97706"/></linearGradient></defs><polygon points="32,4 40,21 59,23 45,36 49,55 32,46 15,55 19,36 5,23 24,21" fill="url(#m)" stroke="#fef08a" stroke-width="2.5"/><text x="32" y="37" text-anchor="middle" font-family="Arial,sans-serif" font-weight="900" font-size="13" fill="#fff">MVP</text></svg>'), 3],
                ['heart_vip', 'Serce VIP', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="h" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#f43f5e"/><stop offset="100%" stop-color="#db2777"/></linearGradient></defs><path d="M32 56S8 41 8 23a13 13 0 0 1 24-7 13 13 0 0 1 24 7c0 18-24 33-24 33z" fill="url(#h)"/><circle cx="22" cy="22" r="4" fill="#fff" opacity="0.45"/></svg>'), 4],
                ['rocket_go', 'Rakieta', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="r" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#06b6d4"/><stop offset="100%" stop-color="#2563eb"/></linearGradient></defs><circle cx="32" cy="32" r="28" fill="#0f172a"/><path d="M44 16c-9 1-17 7-22 16l10 10c9-5 15-13 16-22 0-2-2-4-4-4z" fill="url(#r)"/><circle cx="36" cy="28" r="4" fill="#fff"/><path d="M22 36l-8 10 10-8z" fill="#f59e0b"/></svg>'), 5],
                ['crown_king', 'Korona', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="c" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#fde047"/><stop offset="100%" stop-color="#d97706"/></linearGradient></defs><path d="M8 46L12 20l12 12 8-16 8 16 12-12 4 26z" fill="url(#c)" stroke="#b45309" stroke-width="2" stroke-linejoin="round"/><rect x="10" y="48" width="44" height="7" rx="3.5" fill="#d97706"/></svg>'), 6],
                ['ez', 'Easy / Na luzie', 'Gaming', $badgeSvg('EZ', '#10b981', '#047857', 26), 7],
                ['pog', 'POG / Szok', 'Gaming', $badgeSvg('POG', '#f97316', '#dc2626', 19), 8],
                ['hype', 'HYPE!', 'Emocje', $badgeSvg('HYPE', '#ec4899', '#8b5cf6', 16), 9],
                ['clutch', 'Clutch!', 'Gaming', $badgeSvg('1v5', '#0ea5e9', '#1d4ed8', 20), 10],
                ['stonks', 'Stonks w górę', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#064e3b"/><polyline points="12,46 25,33 34,40 50,18" fill="none" stroke="#34d399" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/><polyline points="40,18 50,18 50,28" fill="none" stroke="#34d399" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/></svg>'), 11],
                ['brain_big', 'Big Brain', 'Emocje', $badgeSvg('IQ+', '#6366f1', '#4338ca', 21), 12],
                ['salute', 'Szacunek o7', 'Społeczność', $badgeSvg('o7', '#334155', '#0f172a', 26, '#fbbf24'), 13],
                ['dev_code', 'Kod / Dev', 'Tech', $badgeSvg('&lt;/&gt;', '#0f172a', '#1e293b', 22, '#38bdf8'), 14],
                ['bug_fix', 'Bug Fixed', 'Tech', $badgeSvg('FIX', '#059669', '#0d9488', 20), 15],
                ['coffee_dev', 'Kawa Deva', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#78350f"/><path d="M16 26h24v16a10 10 0 0 1-10 10h-4a10 10 0 0 1-10-10V26z" fill="#fef3c7"/><path d="M40 29h5a5 5 0 0 1 0 10h-5" fill="none" stroke="#fef3c7" stroke-width="4"/><path d="M23 15c0 4 3 4 3 7M31 15c0 4 3 4 3 7" stroke="#fde68a" stroke-width="3" stroke-linecap="round" fill="none"/></svg>'), 16],
                ['shield_mod', 'Tarcza Kadry', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="s" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2563eb"/><stop offset="100%" stop-color="#0ea5e9"/></linearGradient></defs><path d="M32 6l22 8v16c0 14-9 24-22 28C19 54 10 44 10 30V14l22-8z" fill="url(#s)"/><polyline points="22,32 29,39 43,24" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>'), 17],
                ['donor_gem', 'Diament Wspierającego', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="dg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#38bdf8"/><stop offset="50%" stop-color="#6366f1"/><stop offset="100%" stop-color="#a855f7"/></linearGradient></defs><polygon points="18,12 46,12 58,26 32,56 6,26" fill="url(#dg)"/><polygon points="18,12 46,12 32,26" fill="#fff" opacity="0.35"/><polygon points="6,26 32,26 32,56" fill="#0f172a" opacity="0.16"/></svg>'), 18],
                ['paypal_love', 'Wspieram Forum', 'Wsparcie', $badgeSvg('VIP', '#f59e0b', '#b45309', 20, '#fffbeb'), 19],
                ['party_pop', 'Impreza', 'Emocje', $badgeSvg('🎉', '#db2777', '#f59e0b', 28), 20],
                ['pro_100', '100% Racji', 'Emocje', $badgeSvg('100%', '#e11d48', '#be123c', 16), 21],
                ['bolt_fast', 'Błyskawica', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e1b4b"/><polygon points="36,8 14,36 30,36 26,56 50,28 34,28" fill="#facc15"/></svg>'), 22],
                ['headset_gg', 'Gracz Online', 'Gaming', $badgeSvg('GLHF', '#7c3aed', '#4f46e5', 16), 23],
                ['star_pro', 'Gwiazda Forum', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="sp" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fde047"/><stop offset="100%" stop-color="#f97316"/></linearGradient></defs><circle cx="32" cy="32" r="28" fill="#1e293b"/><polygon points="32,10 38,24 53,26 42,36 45,51 32,43 19,51 22,36 11,26 26,24" fill="url(#sp)"/></svg>'), 24],
                ['afk', 'AFK / Zaraz wracam', 'Gaming', $badgeSvg('AFK', '#475569', '#1e293b', 20), 25],
                ['brb', 'Zaraz wracam (BRB)', 'Gaming', $badgeSvg('BRB', '#0284c7', '#1d4ed8', 20), 26],
                ['wp', 'Well Played', 'Gaming', $badgeSvg('WP', '#059669', '#0f766e', 25), 27],
                ['nt', 'Nice Try', 'Gaming', $badgeSvg('NT', '#f59e0b', '#ea580c', 25), 28],
                ['ace', 'ACE! Czysta runda', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#111827"/><path d="M32 12C24 22 14 29 14 38a9 9 0 0 0 15 6.5L26 52h12l-3-7.5A9 9 0 0 0 50 38c0-9-10-16-18-26z" fill="#facc15"/></svg>'), 29],
                ['carry', 'Carry drużyny', 'Gaming', $badgeSvg('CARRY', '#7c3aed', '#c026d3', 13), 30],
                ['nerf', 'Do nerfa!', 'Gaming', $badgeSvg('NERF', '#e11d48', '#991b1b', 16), 31],
                ['buff', 'Buffuj to!', 'Gaming', $badgeSvg('BUFF', '#65a30d', '#15803d', 16), 32],
                ['lag', 'Wysoki ping / Lag', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#450a0a"/><rect x="14" y="40" width="7" height="12" rx="2" fill="#ef4444"/><rect x="25" y="32" width="7" height="20" rx="2" fill="#f97316" opacity="0.45"/><rect x="36" y="22" width="7" height="30" rx="2" fill="#f97316" opacity="0.25"/><text x="48" y="24" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="18" fill="#fde047">!</text></svg>'), 33],
                ['boss', 'Boss Fight', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e1b4b"/><circle cx="32" cy="30" r="16" fill="#e2e8f0"/><circle cx="26" cy="29" r="3.5" fill="#dc2626"/><circle cx="38" cy="29" r="3.5" fill="#dc2626"/><rect x="24" y="42" width="16" height="8" rx="3" fill="#e2e8f0"/><line x1="29" y1="42" x2="29" y2="50" stroke="#1e1b4b" stroke-width="2"/><line x1="35" y1="42" x2="35" y2="50" stroke="#1e1b4b" stroke-width="2"/></svg>'), 34],
                ['lol_pro', 'Śmiech LOL', 'Emocje', $badgeSvg('LOL', '#f59e0b', '#e11d48', 21), 35],
                ['kek', 'KEKW / Beka', 'Emocje', $badgeSvg('KEK', '#10b981', '#0891b2', 21), 36],
                ['rip', 'RIP / F', 'Emocje', $badgeSvg('RIP', '#334155', '#0f172a', 21, '#cbd5e1'), 37],
                ['bruh', 'Bruh...', 'Emocje', $badgeSvg('BRUH', '#4f46e5', '#334155', 15), 38],
                ['wtf', 'Co tu się?!', 'Emocje', $badgeSvg('WTF', '#dc2626', '#ea580c', 20), 39],
                ['omg', 'OMG! Niesamowite', 'Emocje', $badgeSvg('OMG', '#ec4899', '#be123c', 19), 40],
                ['based', 'RIGCZ / Based', 'Emocje', $badgeSvg('RIGCZ', '#2563eb', '#06b6d4', 13), 41],
                ['chill', 'Na chillu', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#0ea5e9"/><circle cx="32" cy="28" r="11" fill="#fde047"/><path d="M10 44c5-4 11-4 16 0s11 4 16 0 11-4 12 0v8H10z" fill="#0369a1"/></svg>'), 42],
                ['sadge', 'Smuteczek', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e3a8a"/><circle cx="32" cy="32" r="18" fill="#60a5fa"/><circle cx="26" cy="28" r="2.8" fill="#0f172a"/><circle cx="38" cy="28" r="2.8" fill="#0f172a"/><path d="M24 41c4-4 12-4 16 0" fill="none" stroke="#0f172a" stroke-width="3.2" stroke-linecap="round"/><path d="M42 32c2 3 2 6 0 7s-4-1-2-4z" fill="#e0f2fe"/></svg>'), 43],
                ['mind_blown', 'Eksplozja mózgu', 'Emocje', $badgeSvg('BOOM', '#f97316', '#c026d3', 15), 44],
                ['php_pro', 'PHP 8.3 PRO', 'Tech', $badgeSvg('PHP', '#4f46e5', '#7c3aed', 20), 45],
                ['sql_db', 'Baza SQL', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#0f172a"/><ellipse cx="32" cy="19" rx="16" ry="6" fill="#38bdf8"/><path d="M16 19v12c0 3.3 7.2 6 16 6s16-2.7 16-6V19" fill="none" stroke="#38bdf8" stroke-width="3.5"/><path d="M16 31v12c0 3.3 7.2 6 16 6s16-2.7 16-6V31" fill="none" stroke="#0ea5e9" stroke-width="3.5"/></svg>'), 46],
                ['api_ok', 'API 200 OK', 'Tech', $badgeSvg('200', '#10b981', '#15803d', 22), 47],
                ['err_404', 'Błąd 404', 'Tech', $badgeSvg('404', '#f43f5e', '#9f1239', 22), 48],
                ['git_push', 'Git Push!', 'Tech', $badgeSvg('GIT', '#ea580c', '#dc2626', 22), 49],
                ['linux_root', 'Root / Terminal', 'Tech', $badgeSvg('$_', '#0f172a', '#020617', 26, '#4ade80'), 50],
                ['deploy', 'Wdrożenie LIVE', 'Tech', $badgeSvg('LIVE', '#059669', '#0891b2', 16), 51],
                ['sec_lock', 'Bezpieczeństwo SSL', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#064e3b"/><path d="M22 29v-7a10 10 0 0 1 20 0v7" fill="none" stroke="#6ee7b7" stroke-width="4.5" stroke-linecap="round"/><rect x="17" y="29" width="30" height="22" rx="6" fill="#10b981"/><circle cx="32" cy="40" r="3.5" fill="#064e3b"/></svg>'), 52],
                ['ai_spark', 'Automatyzacja / Iskra', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="ai" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#8b5cf6"/><stop offset="100%" stop-color="#06b6d4"/></linearGradient></defs><rect x="4" y="4" width="56" height="56" rx="16" fill="url(#ai)"/><path d="M32 10l5 17 17 5-17 5-5 17-5-17-17-5 17-5z" fill="#fff"/></svg>'), 53],
                ['dark_mode', 'Tryb Ciemny', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#0f172a"/><path d="M41 39A16 16 0 0 1 25 15a16 16 0 1 0 22 22 15.8 15.8 0 0 1-6 2z" fill="#fde047"/><circle cx="44" cy="20" r="2.5" fill="#bae6fd"/></svg>'), 54],
                ['welcome', 'Witamy na forum!', 'Społeczność', $badgeSvg('HEJ!', '#2563eb', '#4f46e5', 17), 55],
                ['thx_pl', 'Dzięki wielkie!', 'Społeczność', $badgeSvg('THX', '#0d9488', '#059669', 20), 56],
                ['respect', 'Pełen szacun', 'Społeczność', $badgeSvg('PRO', '#d97706', '#f59e0b', 20), 57],
                ['legend', 'Legenda Forum', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#451a03"/><circle cx="32" cy="27" r="14" fill="#fbbf24" stroke="#fef08a" stroke-width="3"/><polygon points="24,40 20,55 32,49 44,55 40,40" fill="#ef4444"/><text x="32" y="32" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="14" fill="#78350f">★</text></svg>'), 58],
                ['helper', 'Pomocna Dłoń', 'Społeczność', $badgeSvg('HELP', '#0891b2', '#2563eb', 16), 59],
                ['pinned_ok', 'Przypięte / Ważne', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#7c2d12"/><circle cx="32" cy="24" r="11" fill="#fb923c"/><path d="M28 34h8l-4 18z" fill="#fed7aa"/></svg>'), 60],
                ['news_flash', 'Nowość!', 'Społeczność', $badgeSvg('NEW', '#9333ea', '#ec4899', 19), 61],
                ['rules_ok', 'Zgodne z regulaminem', 'Społeczność', $badgeSvg('OK!', '#16a34a', '#059669', 22), 62],
                ['top_1', 'Numer 1!', 'Społeczność', $badgeSvg('#1', '#eab308', '#ca8a04', 26, '#fffbeb'), 63],
                ['supporter', 'Patron Forum', 'Wsparcie', $badgeSvg('PATRON', '#d97706', '#ea580c', 11), 64],
                ['sponsor', 'Sponsor', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="27" fill="#f59e0b" stroke="#fde047" stroke-width="4"/><circle cx="32" cy="32" r="20" fill="#d97706"/><text x="32" y="41" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="26" fill="#fef08a">$</text></svg>'), 65],
                ['coffee_tip', 'Postaw kawę', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#9a3412"/><rect x="16" y="24" width="24" height="24" rx="8" fill="#fff7ed"/><path d="M40 28h5a5 5 0 0 1 0 10h-5" fill="none" stroke="#fff7ed" stroke-width="4"/><path d="M28 38s-6-4-6-8a3.5 3.5 0 0 1 6-2.4A3.5 3.5 0 0 1 34 30c0 4-6 8-6 8z" fill="#f43f5e"/></svg>'), 66],
                ['gift_box', 'Prezent', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#be185d"/><rect x="14" y="26" width="36" height="26" rx="4" fill="#fbcfe8"/><rect x="11" y="20" width="42" height="9" rx="3" fill="#f472b6"/><rect x="29" y="20" width="6" height="32" fill="#fde047"/><circle cx="26" cy="16" r="5" fill="#fde047"/><circle cx="38" cy="16" r="5" fill="#fde047"/></svg>'), 67],
                ['gold_heart', 'Złote Serce', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="gh" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fef08a"/><stop offset="100%" stop-color="#d97706"/></linearGradient></defs><path d="M32 56S8 41 8 23a13 13 0 0 1 24-7 13 13 0 0 1 24 7c0 18-24 33-24 33z" fill="url(#gh)"/><circle cx="22" cy="22" r="4" fill="#fff" opacity="0.55"/></svg>'), 68],
                ['plus_one', '+1 Zgadzam się', 'Reakcje', $badgeSvg('+1', '#2563eb', '#0284c7', 26), 69],
                ['plus_ten', '+10 Mega!', 'Reakcje', $badgeSvg('+10', '#4f46e5', '#7c3aed', 21), 70],
                ['check_yes', 'Zatwierdzone', 'Reakcje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="27" fill="#10b981"/><polyline points="19,33 28,42 46,23" fill="none" stroke="#fff" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round"/></svg>'), 71],
                ['cross_no', 'Nie zgadzam się', 'Reakcje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="27" fill="#ef4444"/><line x1="21" y1="21" x2="43" y2="43" stroke="#fff" stroke-width="6.5" stroke-linecap="round"/><line x1="43" y1="21" x2="21" y2="43" stroke="#fff" stroke-width="6.5" stroke-linecap="round"/></svg>'), 72],
                ['idea_bulb', 'Świetny pomysł', 'Reakcje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e293b"/><circle cx="32" cy="27" r="14" fill="#fde047"/><rect x="25" y="42" width="14" height="6" rx="2" fill="#94a3b8"/><rect x="27" y="49" width="10" height="4" rx="2" fill="#64748b"/></svg>'), 73],
                ['trophy_win', 'Zwycięzca', 'Reakcje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e1b4b"/><path d="M20 14h24v14a12 12 0 0 1-24 0V14z" fill="#fbbf24"/><rect x="29" y="38" width="6" height="9" fill="#f59e0b"/><rect x="22" y="47" width="20" height="5" rx="2" fill="#fde047"/></svg>'), 74],
                ['clap_gg', 'Oklaski / Brawo', 'Reakcje', $badgeSvg('BRAWO', '#e11d48', '#f59e0b', 12), 75],
                ['target_hit', 'W punkt!', 'Reakcje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="27" fill="#dc2626"/><circle cx="32" cy="32" r="18" fill="#fff"/><circle cx="32" cy="32" r="10" fill="#dc2626"/><circle cx="32" cy="32" r="4" fill="#fde047"/></svg>'), 76],
                ['headshot', 'Headshot!', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#0f172a"/><circle cx="32" cy="32" r="17" fill="none" stroke="#ef4444" stroke-width="4"/><line x1="32" y1="8" x2="32" y2="21" stroke="#ef4444" stroke-width="4" stroke-linecap="round"/><line x1="32" y1="43" x2="32" y2="56" stroke="#ef4444" stroke-width="4" stroke-linecap="round"/><line x1="8" y1="32" x2="21" y2="32" stroke="#ef4444" stroke-width="4" stroke-linecap="round"/><line x1="43" y1="32" x2="56" y2="32" stroke="#ef4444" stroke-width="4" stroke-linecap="round"/><circle cx="32" cy="32" r="4.5" fill="#fde047"/></svg>'), 77],
                ['clutch_king', 'Clutch 1v5', 'Gaming', $badgeSvg('1v5', '#eab308', '#dc2626', 21), 78],
                ['flashbang', 'Biały ekran / Flash', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#334155"/><circle cx="32" cy="32" r="21" fill="#fef08a" opacity="0.3"/><polygon points="32,10 37,25 53,23 41,33 50,48 34,40 24,54 25,38 11,34 25,27" fill="#fffbeb" stroke="#f59e0b" stroke-width="2.5" stroke-linejoin="round"/></svg>'), 79],
                ['smoke_mid', 'Smoke na mida', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e293b"/><circle cx="24" cy="36" r="12" fill="#cbd5e1"/><circle cx="39" cy="36" r="13" fill="#e2e8f0"/><circle cx="32" cy="26" r="13" fill="#f8fafc"/><circle cx="26" cy="29" r="3" fill="#94a3b8" opacity="0.5"/></svg>'), 80],
                ['defuse_kit', 'Rozbrojone (Defuse)', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#064e3b"/><rect x="14" y="18" width="36" height="28" rx="6" fill="#1e293b" stroke="#34d399" stroke-width="3"/><rect x="20" y="24" width="24" height="10" rx="2" fill="#10b981"/><text x="32" y="32" text-anchor="middle" font-family="monospace" font-weight="900" font-size="9" fill="#022c22">00:01</text><circle cx="23" cy="40" r="2.5" fill="#fbbf24"/><circle cx="32" cy="40" r="2.5" fill="#38bdf8"/><circle cx="41" cy="40" r="2.5" fill="#f43f5e"/></svg>'), 81],
                ['awp_shot', 'Strzał z AWP', 'Gaming', $badgeSvg('AWP', '#15803d', '#0f172a', 19, '#fde047'), 82],
                ['ping_999', 'Ping 999 ms', 'Gaming', $badgeSvg('999ms', '#991b1b', '#450a0a', 13, '#fca5a5'), 83],
                ['fps_boost', '500+ FPS Boost', 'Gaming', $badgeSvg('FPS+', '#0284c7', '#10b981', 16), 84],
                ['rgb_pc', 'Komputer RGB', 'Gaming', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="rgb" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#ec4899"/><stop offset="50%" stop-color="#8b5cf6"/><stop offset="100%" stop-color="#06b6d4"/></linearGradient></defs><rect x="4" y="4" width="56" height="56" rx="16" fill="#0f172a" stroke="url(#rgb)" stroke-width="4"/><rect x="16" y="13" width="32" height="38" rx="5" fill="#1e293b"/><circle cx="32" cy="27" r="9" fill="none" stroke="url(#rgb)" stroke-width="4"/><circle cx="32" cy="27" r="3" fill="#fff"/><rect x="21" y="41" width="22" height="4" rx="2" fill="url(#rgb)"/></svg>'), 85],
                ['banhammer', 'Młot Bana (Banhammer)', 'Moderacja', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#7f1d1d"/><rect x="15" y="14" width="34" height="16" rx="4" fill="#ef4444" stroke="#fecaca" stroke-width="2.5"/><rect x="28" y="30" width="8" height="23" rx="3" fill="#fde68a"/><text x="32" y="25" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="10" fill="#fff">BAN</text></svg>'), 86],
                ['modcheck', 'ModCheck / Gdzie mod?', 'Moderacja', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#1e3a8a"/><path d="M32 11l18 7v13c0 11-7.5 19-18 23-10.5-4-18-12-18-23V18l18-7z" fill="#3b82f6" stroke="#bfdbfe" stroke-width="2.5"/><circle cx="27" cy="29" r="3" fill="#fff"/><circle cx="37" cy="29" r="3" fill="#fff"/><path d="M26 39h12" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>'), 87],
                ['toxic_warn', 'Uwaga: Toksyczność', 'Moderacja', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#422006"/><polygon points="32,11 54,49 10,49" fill="#facc15" stroke="#fef08a" stroke-width="2.5" stroke-linejoin="round"/><rect x="29.5" y="23" width="5" height="14" rx="2" fill="#422006"/><circle cx="32" cy="43" r="3" fill="#422006"/></svg>'), 88],
                ['verified_ok', 'Zweryfikowane konto', 'Moderacja', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><polygon points="32,6 39,12 48,11 51,20 58,26 54,35 56,44 47,48 43,56 32,54 21,56 17,48 8,44 10,35 6,26 13,20 16,11 25,12" fill="#2563eb"/><polyline points="21,33 29,41 44,24" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg>'), 89],
                ['copium', 'Copium / Nadzieja', 'Emocje', $badgeSvg('COPE', '#0f766e', '#047857', 16, '#ccfbf1'), 90],
                ['salt_shaker', 'Sól / Salty', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#334155"/><rect x="22" y="13" width="20" height="8" rx="3" fill="#94a3b8"/><path d="M20 21h24l4 29a4 4 0 0 1-4 4H20a4 4 0 0 1-4-4l4-29z" fill="#f8fafc"/><text x="32" y="41" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="11" fill="#334155">NaCl</text></svg>'), 91],
                ['sus_eye', 'Podejrzane (SUS)', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#dc2626"/><ellipse cx="22" cy="33" rx="9" ry="7" fill="#fff"/><ellipse cx="42" cy="33" rx="9" ry="7" fill="#fff"/><circle cx="25" cy="33" r="3.5" fill="#0f172a"/><circle cx="45" cy="33" r="3.5" fill="#0f172a"/><line x1="13" y1="24" x2="31" y2="26" stroke="#7f1d1d" stroke-width="4" stroke-linecap="round"/><line x1="33" y1="26" x2="51" y2="24" stroke="#7f1d1d" stroke-width="4" stroke-linecap="round"/></svg>'), 92],
                ['ez_clap', 'EZ / Łatwizna', 'Reakcje', $badgeSvg('EZ!', '#059669', '#2563eb', 24), 93],
                ['thinking_cap', 'Głęboka rozkmina', 'Emocje', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="27" fill="#facc15"/><circle cx="23" cy="27" r="3.2" fill="#1e293b"/><circle cx="41" cy="27" r="3.2" fill="#1e293b"/><path d="M18 20l10 2" stroke="#78350f" stroke-width="3" stroke-linecap="round"/><path d="M36 22l10-3" stroke="#78350f" stroke-width="3" stroke-linecap="round"/><path d="M24 41c4-2 12-2 16 1" fill="none" stroke="#1e293b" stroke-width="3.5" stroke-linecap="round"/><circle cx="49" cy="14" r="6" fill="#38bdf8"/><text x="49" y="18" text-anchor="middle" font-family="Arial Black,sans-serif" font-weight="900" font-size="10" fill="#fff">?</text></svg>'), 94],
                ['no_cap', 'Bez ściemy (No Cap)', 'Reakcje', $badgeSvg('100%', '#4f46e5', '#06b6d4', 17), 95],
                ['server_up', 'Serwer ONLINE', 'Tech', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#0f172a"/><rect x="13" y="14" width="38" height="14" rx="4" fill="#1e293b" stroke="#334155" stroke-width="2"/><circle cx="21" cy="21" r="3" fill="#22c55e"/><rect x="28" y="19" width="16" height="4" rx="2" fill="#64748b"/><rect x="13" y="34" width="38" height="14" rx="4" fill="#1e293b" stroke="#334155" stroke-width="2"/><circle cx="21" cy="41" r="3" fill="#22c55e"/><rect x="28" y="39" width="16" height="4" rx="2" fill="#64748b"/></svg>'), 96],
                ['patch_notes', 'Aktualizacja / Patch', 'Tech', $badgeSvg('PATCH', '#2563eb', '#7c3aed', 13), 97],
                ['vip_gold', 'Złoty VIP', 'Wsparcie', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="vg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fde047"/><stop offset="100%" stop-color="#b45309"/></linearGradient></defs><rect x="4" y="4" width="56" height="56" rx="16" fill="#1c1917" stroke="url(#vg)" stroke-width="3.5"/><path d="M16 40l4-18 12 9 12-9 4 18H16z" fill="url(#vg)"/><rect x="16" y="43" width="32" height="5" rx="2.5" fill="#fde047"/></svg>'), 98],
                ['discord_vc', 'Kanał głosowy (VC)', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#4f46e5"/><path d="M18 35v-3a14 14 0 0 1 28 0v3" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round"/><rect x="13" y="33" width="9" height="16" rx="4" fill="#c7d2fe"/><rect x="42" y="33" width="9" height="16" rx="4" fill="#c7d2fe"/><circle cx="32" cy="49" r="3" fill="#4ade80"/></svg>'), 99],
                ['pl_flag', 'Polska Społeczność', 'Społeczność', $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="8" width="56" height="48" rx="12" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/><path d="M4 32h56v12a12 12 0 0 1-12 12H16A12 12 0 0 1 4 44V32z" fill="#dc2626"/></svg>'), 100],
            ];
            $emStmt = $db->prepare(
                'INSERT IGNORE INTO `vf_custom_emojis` (`code`, `label`, `image_url`, `category`, `is_active`, `position`, `created_at`)
                 VALUES (:code, :label, :url, :cat, 1, :pos, :at)'
            );
            $nowEm = time();
            foreach ($defaultCustomEmojis as $ce) {
                $emStmt->execute([
                    'code'  => $ce[0],
                    'label' => $ce[1],
                    'url'   => $ce[3],
                    'cat'   => $ce[2],
                    'pos'   => $ce[4],
                    'at'    => $nowEm,
                ]);
            }
        } catch (\Throwable) {
            // Ignorujemy błędy seedowania emotek
        }

        try {
            $db->exec("UPDATE `vf_reactions` SET `emoji` = '👍' WHERE `code` = 'like' AND (`emoji` IS NULL OR `emoji` = '')");
            $db->exec("UPDATE `vf_reactions` SET `emoji` = '🙏' WHERE `code` = 'thanks' AND (`emoji` IS NULL OR `emoji` = '')");
            $db->exec("UPDATE `vf_reactions` SET `emoji` = '⭐' WHERE `code` = 'helpful' AND (`emoji` IS NULL OR `emoji` = '')");
            $db->exec("UPDATE `vf_reactions` SET `emoji` = '💡' WHERE `code` = 'insightful' AND (`emoji` IS NULL OR `emoji` = '')");
        } catch (\Throwable) {
        }

        try {
            $chCount = (int) $db->query('SELECT COUNT(*) FROM `vf_daily_challenges`')->fetchColumn();
            if ($chCount === 0) {
                $nowCh = time();
                $chStmt = $db->prepare(
                    'INSERT IGNORE INTO `vf_daily_challenges`
                     (`code`, `title`, `description`, `action_type`, `target_count`, `reward_points`, `icon`, `color_hex`, `is_active`, `position`, `created_at`)
                     VALUES (:code, :title, :descr, :act, :target, :reward, :icon, :color, 1, :pos, :at)'
                );
                $defaultChallenges = [
                    ['daily-checkin', 'Codzienne zameldowanie', 'Odwiedź forum dzisiaj i odbierz szybką premię za aktywność.', 'visit_forum', 1, 1, 'star', '#2563eb', 1],
                    ['daily-replies', 'Aktywny rozmówca', 'Dodaj 2 pomocne odpowiedzi w wybranych tematach.', 'post_reply', 2, 3, 'flame', '#ea580c', 2],
                    ['daily-reactions', 'Doceniaj innych', 'Przyznaj 3 reakcje pod wartościowymi postami społeczności.', 'give_reaction', 3, 2, 'heart', '#db2777', 3],
                    ['daily-chat', 'Przywitaj się na czacie', 'Napisz przynajmniej 1 wiadomość na czacie społeczności.', 'chat_message', 1, 2, 'zap', '#7c3aed', 4],
                ];
                foreach ($defaultChallenges as $dc) {
                    $chStmt->execute([
                        'code'   => $dc[0],
                        'title'  => $dc[1],
                        'descr'  => $dc[2],
                        'act'    => $dc[3],
                        'target' => $dc[4],
                        'reward' => $dc[5],
                        'icon'   => $dc[6],
                        'color'  => $dc[7],
                        'pos'    => $dc[8],
                        'at'     => $nowCh,
                    ]);
                }
            }
        } catch (\Throwable) {
        }

        try {
            $achCount = (int) $db->query('SELECT COUNT(*) FROM `vf_achievements`')->fetchColumn();
            if ($achCount === 0) {
                $nowAch = time();
                $seedStmt = $db->prepare(
                    'INSERT IGNORE INTO `vf_achievements`
                     (`code`, `title`, `description`, `icon`, `color_hex`, `rule_type`, `rule_threshold`, `is_active`, `position`, `created_at`)
                     VALUES (:code, :title, :descr, :icon, :color, :rtype, :rthresh, 1, :pos, :at)'
                );
                $defaultAchievements = [
                    ['first-steps', 'Pierwsze kroki', 'Opublikowano pierwszy wpis na forum.', 'star', '#2563eb', 'posts_count', 1, 1],
                    ['active-voice', 'Aktywny dyskutant', 'Opublikowano co najmniej 50 odpowiedzi i postów.', 'flame', '#ea580c', 'posts_count', 50, 2],
                    ['topic-creator', 'Kreator dyskusji', 'Założono minimum 5 wartościowych tematów.', 'zap', '#7c3aed', 'topics_count', 5, 3],
                    ['authority', 'Autorytet społeczności', 'Zdobyto minimum 25 punktów reputacji.', 'trophy', '#d97706', 'reputation_points', 25, 4],
                    ['problem-solver', 'Mistrz rozwiązań', 'Co najmniej 3 odpowiedzi oznaczone jako najlepsze.', 'shield', '#059669', 'solved_count', 3, 5],
                    ['community-pioneer', 'Pionier społeczności', 'Wyróżnienie nadawane ręcznie przez administrację za szczególny wkład.', 'crown', '#dc2626', 'manual', 1, 6],
                ];
                foreach ($defaultAchievements as $ach) {
                    $seedStmt->execute([
                        'code'    => $ach[0],
                        'title'   => $ach[1],
                        'descr'   => $ach[2],
                        'icon'    => $ach[3],
                        'color'   => $ach[4],
                        'rtype'   => $ach[5],
                        'rthresh' => $ach[6],
                        'pos'     => $ach[7],
                        'at'      => $nowAch,
                    ]);
                }
            }
        } catch (\Throwable) {
            // Ignorujemy błąd seedowania osiągnięć
        }

        /** @var array<string, array<int, string>> $tableIndexCache */
        $tableIndexCache = [];
        $ensureIndex = static function (string $table, string $indexName, string $columnsSql) use ($db, &$tableIndexCache): void {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $indexName)) {
                return;
            }
            try {
                if (!array_key_exists($table, $tableIndexCache)) {
                    $rows = $db->query("SHOW INDEX FROM `{$table}`")?->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    $names = [];
                    foreach ($rows as $row) {
                        if (isset($row['Key_name'])) {
                            $names[] = (string) $row['Key_name'];
                        }
                    }
                    $tableIndexCache[$table] = array_values(array_unique($names));
                }
                if (!in_array($indexName, $tableIndexCache[$table], true)) {
                    $db->exec("CREATE INDEX `{$indexName}` ON `{$table}` ({$columnsSql})");
                    $tableIndexCache[$table][] = $indexName;
                }
            } catch (\Throwable) {
                // Pomijamy brak uprawnień lub istniejący indeks
            }
        };

        try {
            $nowChat = time();
            $chatDefaults = [
                'chat_enabled'         => '1',
                'chat_title'           => 'Czat społeczności',
                'chat_announcement'    => 'Witaj na czacie na żywo! Używaj @nick aby oznaczyć, /me dla akcji lub dodawaj GIF-y z Klipy.com.',
                'chat_position'        => 'top',
                'chat_max_length'      => '400',
                'chat_flood_seconds'   => '3',
                'chat_allow_guests'    => '1',
                'chat_allow_gif'          => '1',
                'chat_allow_reactions'    => '1',
                'word_filter_enabled'     => '0',
                'word_filter_words'       => '',
                'word_filter_replacement' => '***',
                'maintenance_mode'        => '0',
                'maintenance_message'     => 'Trwają zaplanowane prace serwisowe. Forum wróci w pełni sprawne za kilka minut.',
                'recent_online_window'    => '24',
                'servers_enabled'            => '1',
                'servers_title'              => 'Lista serwerów społeczności',
                'servers_position'           => 'top',
                'servers_refresh_seconds'    => '60',
                'servers_show_players_modal' => '1',
            ];
            $setStmt = $db->prepare('INSERT IGNORE INTO `vf_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES (:k, :v, :at)');
            foreach ($chatDefaults as $ck => $cv) {
                $setStmt->execute(['k' => $ck, 'v' => $cv, 'at' => $nowChat]);
            }
        } catch (\Throwable) {
            // Ignorujemy
        }

        try {
            $db->exec(
                "CREATE TABLE IF NOT EXISTS `vf_game_servers` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `name` VARCHAR(120) NOT NULL,
                  `game_type` VARCHAR(24) NOT NULL DEFAULT 'cs2',
                  `host` VARCHAR(253) NOT NULL,
                  `port` SMALLINT UNSIGNED NOT NULL DEFAULT 27015,
                  `query_port` SMALLINT UNSIGNED NOT NULL DEFAULT 27015,
                  `connect_url` VARCHAR(300) NULL DEFAULT NULL,
                  `shop_url` VARCHAR(300) NULL DEFAULT NULL,
                  `bans_url` VARCHAR(300) NULL DEFAULT NULL,
                  `gametracker_url` VARCHAR(300) NULL DEFAULT NULL,
                  `badge_label` VARCHAR(32) NULL DEFAULT NULL,
                  `owner_user_id` INT UNSIGNED NULL DEFAULT NULL,
                  `owner_user_ids_json` TEXT NULL DEFAULT NULL,
                  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
                  `position` INT NOT NULL DEFAULT 0,
                  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                  `amxbans_connected` TINYINT(1) NOT NULL DEFAULT 0,
                  `is_online` TINYINT(1) NOT NULL DEFAULT 0,
                  `current_players` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                  `max_players` SMALLINT UNSIGNED NOT NULL DEFAULT 32,
                  `map_name` VARCHAR(64) NOT NULL DEFAULT '—',
                  `motd` VARCHAR(160) NOT NULL DEFAULT '',
                  `ping_ms` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                  `players_json` MEDIUMTEXT NULL,
                  `last_queried_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `idx_vf_gs_active_pos` (`is_active`, `position`, `id`),
                  KEY `idx_vf_gs_owner` (`owner_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $ensureColumn('vf_game_servers', 'gametracker_url', '`gametracker_url` VARCHAR(300) NULL DEFAULT NULL AFTER `bans_url`');
            $ensureColumn('vf_game_servers', 'owner_user_id', '`owner_user_id` INT UNSIGNED NULL DEFAULT NULL AFTER `badge_label`');
            $ensureColumn('vf_game_servers', 'owner_user_ids_json', '`owner_user_ids_json` TEXT NULL DEFAULT NULL AFTER `owner_user_id`');
            if ($ensureColumn('vf_game_servers', 'amxbans_connected', '`amxbans_connected` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`')) {
                try {
                    $db->exec("UPDATE `vf_game_servers` SET `amxbans_connected` = 1 WHERE `game_type` = 'cs16'");
                } catch (\Throwable) {
                }
            }
            $ensureIndex('vf_game_servers', 'idx_vf_gs_owner', '`owner_user_id`');

            $hasServers = ((int) $db->query('SELECT COUNT(*) FROM `vf_game_servers`')->fetchColumn()) > 0;
            if (!$hasServers) {
                $nowSrv = time();
                $seedStmt = $db->prepare(
                    'INSERT INTO `vf_game_servers`
                        (`name`, `game_type`, `host`, `port`, `query_port`, `connect_url`, `shop_url`, `bans_url`, `badge_label`, `owner_user_id`, `owner_user_ids_json`, `color_hex`, `position`, `is_active`, `is_online`, `current_players`, `max_players`, `map_name`, `motd`, `ping_ms`, `players_json`, `last_queried_at`, `created_at`)
                     VALUES
                        (:name, :game_type, :host, :port, :query_port, :connect_url, :shop_url, :bans_url, :badge_label, :owner_user_id, :owner_user_ids_json, :color_hex, :position, 1, :is_online, :cur, :max, :map, :motd, :ping, :players, :queried_at, :created_at)'
                );
                $seedServers = [
                    [
                        'name' => '[PL] VeloCS #1 MIRAGE 128TR · VIP FREE',
                        'game_type' => 'cs2',
                        'host' => '145.239.23.140',
                        'port' => 27015,
                        'query_port' => 27015,
                        'connect_url' => 'steam://connect/145.239.23.140:27015',
                        'shop_url' => '/donations',
                        'bans_url' => null,
                        'badge_label' => '128TR',
                        'owner_user_id' => 1,
                        'owner_user_ids_json' => '[1,2]',
                        'color_hex' => '#ea580c',
                        'position' => 1,
                        'is_online' => 1,
                        'cur' => 24,
                        'max' => 32,
                        'map' => 'de_mirage',
                        'motd' => 'Polski serwer CS2 Mirage 24/7 — skiny, rangi i darmowy VIP.',
                        'ping' => 19,
                        'players' => '[{"name":"Kuba_AWP","score":34,"duration":2410},{"name":"MarekPL","score":27,"duration":1840},{"name":"NatiCS","score":22,"duration":1520},{"name":"VeloKrzys","score":18,"duration":980}]',
                    ],
                    [
                        'name' => '[PL] VeloCS #2 ONLY AWP + FASTDROP',
                        'game_type' => 'cs2',
                        'host' => '145.239.23.140',
                        'port' => 27025,
                        'query_port' => 27025,
                        'connect_url' => 'steam://connect/145.239.23.140:27025',
                        'shop_url' => '/donations',
                        'bans_url' => null,
                        'badge_label' => 'AWP',
                        'owner_user_id' => 2,
                        'owner_user_ids_json' => '[2]',
                        'color_hex' => '#d97706',
                        'position' => 2,
                        'is_online' => 1,
                        'cur' => 14,
                        'max' => 20,
                        'map' => 'awp_lego_2',
                        'motd' => 'Szybkie rundy AWP z rankingiem Top15.',
                        'ping' => 22,
                        'players' => '[{"name":"SniperPro","score":41,"duration":1920},{"name":"Zosia99","score":29,"duration":1260},{"name":"Borys","score":19,"duration":840}]',
                    ],
                    [
                        'name' => '[PL] VeloCraft 1.21 Survival + Działki',
                        'game_type' => 'minecraft',
                        'host' => 'play.veloforum.pl',
                        'port' => 25565,
                        'query_port' => 25565,
                        'connect_url' => null,
                        'shop_url' => '/donations',
                        'bans_url' => null,
                        'badge_label' => '1.21.4',
                        'owner_user_id' => 3,
                        'owner_user_ids_json' => '[3]',
                        'color_hex' => '#16a34a',
                        'position' => 3,
                        'is_online' => 1,
                        'cur' => 42,
                        'max' => 100,
                        'map' => 'Paper 1.21.4',
                        'motd' => 'Survival bez pay2win, ekonomia graczy i eventy weekendowe.',
                        'ping' => 16,
                        'players' => '[{"name":"BartekMC","score":0,"duration":3600},{"name":"KaroCraft","score":0,"duration":2900},{"name":"RedstoneDev","score":0,"duration":1410}]',
                    ],
                    [
                        'name' => '[PL] VeloRP FiveM · WL-OFF · Ekonomia Medium',
                        'game_type' => 'fivem',
                        'host' => 'rp.veloforum.pl',
                        'port' => 30120,
                        'query_port' => 30120,
                        'connect_url' => 'fivem://connect/rp.veloforum.pl:30120',
                        'shop_url' => '/donations',
                        'bans_url' => null,
                        'badge_label' => 'WL-OFF',
                        'owner_user_id' => 1,
                        'owner_user_ids_json' => '[1,3]',
                        'color_hex' => '#e11d48',
                        'position' => 4,
                        'is_online' => 1,
                        'cur' => 58,
                        'max' => 128,
                        'map' => 'Los Santos RP',
                        'motd' => 'Autorskie skrypty RP, stabilne 60+ FPS i aktywna administracja.',
                        'ping' => 24,
                        'players' => '[{"name":"Oficer_Adam","score":21,"duration":4200},{"name":"Mechanik_Tomek","score":18,"duration":3120}]',
                    ],
                ];
                foreach ($seedServers as $srv) {
                    $seedStmt->execute([
                        'name'                => $srv['name'],
                        'game_type'           => $srv['game_type'],
                        'host'                => $srv['host'],
                        'port'                => $srv['port'],
                        'query_port'          => $srv['query_port'],
                        'connect_url'         => $srv['connect_url'],
                        'shop_url'            => $srv['shop_url'],
                        'bans_url'            => $srv['bans_url'],
                        'badge_label'         => $srv['badge_label'],
                        'owner_user_id'       => $srv['owner_user_id'],
                        'owner_user_ids_json' => $srv['owner_user_ids_json'],
                        'color_hex'           => $srv['color_hex'],
                        'position'            => $srv['position'],
                        'is_online'           => $srv['is_online'],
                        'cur'           => $srv['cur'],
                        'max'           => $srv['max'],
                        'map'           => $srv['map'],
                        'motd'          => $srv['motd'],
                        'ping'          => $srv['ping'],
                        'players'       => $srv['players'],
                        'queried_at'    => $nowSrv,
                        'created_at'    => $nowSrv,
                    ]);
                }
            }
        } catch (\Throwable) {
            // Ignorujemy
        }

        // Moduł Aktualizacji statusów (v5.7)
        try {
            $db->exec(
                "CREATE TABLE IF NOT EXISTS `vf_status_updates` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `member_id` INT UNSIGNED NOT NULL,
                  `author_name` VARCHAR(64) NOT NULL,
                  `content` VARCHAR(320) NOT NULL,
                  `mood` VARCHAR(24) NOT NULL DEFAULT 'none',
                  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `idx_vf_su_created` (`created_at`, `id`),
                  KEY `idx_vf_su_member` (`member_id`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $db->exec(
                "CREATE TABLE IF NOT EXISTS `vf_status_replies` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `status_id` INT UNSIGNED NOT NULL,
                  `member_id` INT UNSIGNED NOT NULL,
                  `author_name` VARCHAR(64) NOT NULL,
                  `content` VARCHAR(280) NOT NULL,
                  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `idx_vf_sr_status` (`status_id`, `created_at`, `id`),
                  KEY `idx_vf_sr_member` (`member_id`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $db->exec(
                "CREATE TABLE IF NOT EXISTS `vf_status_reactions` (
                  `status_id` INT UNSIGNED NOT NULL,
                  `member_id` INT UNSIGNED NOT NULL,
                  `reaction_id` INT UNSIGNED NOT NULL,
                  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`status_id`, `member_id`),
                  KEY `idx_vf_srx_reaction` (`reaction_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $statusCount = (int) $db->query('SELECT COUNT(*) FROM vf_status_updates')->fetchColumn();
            if ($statusCount === 0) {
                $nowSt = time();
                $firstMembers = $db->query('SELECT id, username FROM vf_members ORDER BY id ASC LIMIT 3')->fetchAll();
                if ($firstMembers) {
                    $m1 = $firstMembers[0];
                    $m2 = $firstMembers[1] ?? $m1;
                    $m3 = $firstMembers[2] ?? $m1;
                    $stStmt = $db->prepare(
                        'INSERT INTO vf_status_updates (member_id, author_name, content, mood, created_at) VALUES (:mid, :aname, :content, :mood, :at)'
                    );
                    $stStmt->execute([
                        'mid'     => (int) $m1['id'],
                        'aname'   => (string) $m1['username'],
                        'content' => 'Właśnie wrzuciliśmy odświeżoną listę serwerów Bento oraz nowy moduł statusów — dajcie znać w odpowiedzi, jak Wam się podoba!',
                        'mood'    => 'coding',
                        'at'      => $nowSt - 1800,
                    ]);
                    $firstSid = (int) $db->lastInsertId();
                    $stStmt->execute([
                        'mid'     => (int) $m3['id'],
                        'aname'   => (string) $m3['username'],
                        'content' => 'Szukam 2 osób na Mirage 128TR dziś o 20:30 — gramy luźne miksy na naszym serwerze #1.',
                        'mood'    => 'gaming',
                        'at'      => $nowSt - 5400,
                    ]);
                    if ($firstSid > 0) {
                        $db->prepare(
                            'INSERT INTO vf_status_replies (status_id, member_id, author_name, content, created_at) VALUES (:sid, :mid, :aname, :content, :at)'
                        )->execute([
                            'sid'     => $firstSid,
                            'mid'     => (int) $m2['id'],
                            'aname'   => (string) $m2['username'],
                            'content' => 'Pierścienie zapełnienia na kartach serwerów wyglądają obłędnie i w ciemnym motywie super czytelnie!',
                            'at'      => $nowSt - 1100,
                        ]);
                        $db->prepare(
                            'INSERT IGNORE INTO vf_status_reactions (status_id, member_id, reaction_id, created_at) VALUES (:sid, :mid, 1, :at)'
                        )->execute([
                            'sid' => $firstSid,
                            'mid' => (int) $m2['id'],
                            'at'  => $nowSt - 1500,
                        ]);
                    }
                }
            }
        } catch (\Throwable) {
            // Ignorujemy
        }

        $ensureIndex('vf_topics', 'idx_vf_topics_approved_last', '`is_approved`, `last_post_at`');
        $ensureIndex('vf_topics', 'idx_vf_topics_pinned_last', '`is_approved`, `is_pinned`, `last_post_at`');
        $ensureIndex('vf_topics', 'idx_vf_topics_featured', '`is_approved`, `is_featured`, `last_post_at`');
        $ensureIndex('vf_posts', 'idx_vf_posts_approved_created', '`is_approved`, `created_at`');
        $ensureIndex('vf_post_reactions', 'idx_vf_pr_created', '`created_at`');
        $ensureIndex('vf_members', 'idx_vf_members_rep', '`is_banned`, `reputation_points`');
        $ensureIndex('vf_members', 'idx_vf_members_activity', '`is_banned`, `last_activity_at`');
        $ensureIndex('vf_chat_messages', 'idx_vf_chat_created', '`created_at` DESC, `id` DESC');
        $ensureIndex('vf_chat_messages', 'idx_vf_chat_pinned', '`is_pinned`, `id` DESC');

        try {
            $hasTopics = ((int) $db->query('SELECT COUNT(*) FROM vf_topics')->fetchColumn()) > 0;
            if ($hasTopics) {
                $db->exec(
                    'UPDATE vf_topics t
                     LEFT JOIN (
                         SELECT topic_id, COUNT(*) AS total_posts, MIN(id) AS first_pid, MAX(id) AS last_pid, MAX(created_at) AS max_created
                         FROM vf_posts WHERE is_approved = 1 GROUP BY topic_id
                     ) ps ON ps.topic_id = t.id
                     SET t.posts_count = GREATEST(1, COALESCE(ps.total_posts, 0)),
                         t.first_post_id = COALESCE(t.first_post_id, ps.first_pid),
                         t.last_post_id = COALESCE(ps.last_pid, t.last_post_id),
                         t.last_post_at = GREATEST(t.last_post_at, COALESCE(ps.max_created, 0))'
                );
                $db->exec(
                    'UPDATE vf_forums f
                     LEFT JOIN (
                         SELECT forum_id, COUNT(*) AS total_topics, COALESCE(SUM(posts_count), 0) AS total_posts
                         FROM vf_topics WHERE is_approved = 1 GROUP BY forum_id
                     ) ts ON ts.forum_id = f.id
                     SET f.topics_count = COALESCE(ts.total_topics, 0),
                         f.posts_count = COALESCE(ts.total_posts, 0),
                         f.last_topic_id = (
                             SELECT t.id FROM vf_topics t
                             WHERE t.forum_id = f.id AND t.is_approved = 1
                             ORDER BY t.last_post_at DESC, t.id DESC LIMIT 1
                         )'
                );
                $db->exec(
                    'UPDATE vf_forums f
                     LEFT JOIN vf_topics t ON t.id = f.last_topic_id
                     SET f.last_post_at = t.last_post_at,
                         f.last_poster_id = t.last_poster_id,
                         f.last_poster_name = t.last_poster_name'
                );
            }
        } catch (\Throwable) {
            // Ignorujemy jeśli synchronizacja liczników nie powiodła się
        }

        try {
            $now = time();
            $authDefaults = [
                'auth_captcha_enabled'            => '1',
                'auth_captcha_type'               => 'code',
                'auth_max_login_attempts'         => '5',
                'auth_lockout_minutes'            => '15',
                'surface_style'                   => 'classic',
                'email_verification_enabled'      => '1',
                'email_verification_expiry_hours' => '24',
                'email_from_name'                 => 'VeloForum',
                'email_from_address'              => 'noreply@veloforum.local',
                'email_verify_subject'            => \VeloForum\Service\MailService::defaultVerifySubject(),
                'email_verify_template'           => \VeloForum\Service\MailService::defaultVerifyTemplate(),
                'amxbans_appeal_forum_id'         => '0',
                'steam_web_api_key'               => '',
            ];
            $seedAuthStmt = $db->prepare(
                'INSERT IGNORE INTO vf_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :at)'
            );
            foreach ($authDefaults as $ak => $av) {
                $seedAuthStmt->execute(['k' => $ak, 'v' => $av, 'at' => $now]);
            }

            // v6.78: Prefiksy usług AMXBans (np. [ADMIN DD2], [VIP], [SVIP], [OPIEKUN])
            $db->exec("CREATE TABLE IF NOT EXISTS `vf_amxbans_service_prefixes` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(48) NOT NULL,
              `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
              `position` INT NOT NULL DEFAULT 1,
              `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_vf_amx_spfx_pos` (`position`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $spfxCount = (int) $db->query('SELECT COUNT(*) FROM vf_amxbans_service_prefixes')->fetchColumn();
                if ($spfxCount === 0) {
                    $seedSpfx = $db->prepare(
                        'INSERT INTO vf_amxbans_service_prefixes (name, color_hex, position, created_at) VALUES (:name, :color, :pos, :at)'
                    );
                    $defaultSpfx = [
                        ['ADMIN DD2', '#dc2626', 1],
                        ['OPIEKUN', '#7c3aed', 2],
                        ['VIP', '#d97706', 3],
                        ['SVIP', '#0891b2', 4],
                    ];
                    foreach ($defaultSpfx as [$spName, $spColor, $spPos]) {
                        $seedSpfx->execute(['name' => $spName, 'color' => $spColor, 'pos' => $spPos, 'at' => $now]);
                    }
                }
            } catch (\Throwable) {
            }

            // v6.19/v6.20/v6.78: Lokalne powiązania adminów/usług AMXBans z kontami forum, prefiksami i komentarzami do usług
            $db->exec("CREATE TABLE IF NOT EXISTS `vf_amxbans_admin_links` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `amx_admin_id` INT UNSIGNED NOT NULL,
              `steamid` VARCHAR(48) NOT NULL DEFAULT '',
              `nickname` VARCHAR(100) NOT NULL DEFAULT '',
              `forum_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `service_prefix_id` INT UNSIGNED NULL DEFAULT NULL,
              `service_label` VARCHAR(80) NOT NULL DEFAULT '',
              `service_comment` VARCHAR(255) NOT NULL DEFAULT '',
              `assigned_server_ids` VARCHAR(255) NULL DEFAULT NULL,
              `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_vf_amx_link_admin` (`amx_admin_id`),
              KEY `idx_vf_amx_link_member` (`forum_member_id`),
              KEY `idx_vf_amx_link_prefix` (`service_prefix_id`),
              KEY `idx_vf_amx_link_steam` (`steamid`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $amxLinkCols = $db->query('SHOW COLUMNS FROM vf_amxbans_admin_links')?->fetchAll(\PDO::FETCH_COLUMN) ?: [];
                if (!in_array('service_prefix_id', $amxLinkCols, true)) {
                    $db->exec("ALTER TABLE `vf_amxbans_admin_links` ADD COLUMN `service_prefix_id` INT UNSIGNED NULL DEFAULT NULL AFTER `forum_member_id`");
                }
                if (!in_array('service_comment', $amxLinkCols, true)) {
                    $db->exec("ALTER TABLE `vf_amxbans_admin_links` ADD COLUMN `service_comment` VARCHAR(255) NOT NULL DEFAULT '' AFTER `service_label`");
                }
                if (!in_array('assigned_server_ids', $amxLinkCols, true)) {
                    $db->exec("ALTER TABLE `vf_amxbans_admin_links` ADD COLUMN `assigned_server_ids` VARCHAR(255) NULL DEFAULT NULL AFTER `service_comment`");
                }
            } catch (\Throwable) {
            }

            $db->exec("CREATE TABLE IF NOT EXISTS `vf_amxbans_ban_meta` (
              `bid` INT UNSIGNED NOT NULL,
              `player_country_code` CHAR(2) NOT NULL DEFAULT 'PL',
              `admin_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (`bid`),
              KEY `idx_vf_amx_bmeta_admin` (`admin_member_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // v4.9: Szablony moderacyjne (vf_moderation_templates)
            $db->exec("CREATE TABLE IF NOT EXISTS `vf_moderation_templates` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `title` VARCHAR(120) NOT NULL,
              `description` VARCHAR(220) NOT NULL DEFAULT '',
              `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
              `content_html` MEDIUMTEXT NOT NULL,
              `allowed_group_ids` TEXT NOT NULL,
              `allowed_forum_ids` TEXT NOT NULL,
              `lock_action` ENUM('none', 'lock', 'unlock') NOT NULL DEFAULT 'none',
              `pin_action` ENUM('none', 'pin', 'unpin') NOT NULL DEFAULT 'none',
              `move_to_forum_id` INT UNSIGNED NULL DEFAULT NULL,
              `set_prefix_id` INT UNSIGNED NULL DEFAULT NULL,
              `title_prefix` VARCHAR(40) NOT NULL DEFAULT '',
              `title_suffix` VARCHAR(40) NOT NULL DEFAULT '',
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
              `position` INT NOT NULL DEFAULT 1,
              `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
              `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_vf_modtpl_active_pos` (`is_active`, `position`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $tplCount = (int) ($db->query('SELECT COUNT(*) FROM vf_moderation_templates')?->fetchColumn() ?? 0);
                if ($tplCount === 0) {
                    $seedTpl = $db->prepare(
                        'INSERT IGNORE INTO vf_moderation_templates
                            (id, title, description, color_hex, content_html, allowed_group_ids, allowed_forum_ids,
                             lock_action, pin_action, move_to_forum_id, set_prefix_id, title_prefix, title_suffix,
                             is_active, used_count, position, created_at, updated_at)
                         VALUES
                            (:id, :title, :desc, :color, :html, :groups, :forums,
                             :lock_act, :pin_act, NULL, NULL, :tpfx, :tsfx, 1, 0, :pos, :at1, :at2)'
                    );
                    $defaultTpls = [
                        [
                            'id' => 1, 'title' => 'Zamykam — sprawa rozwiązana',
                            'desc' => 'Publikuje podsumowanie rozwiązania problemu i zamyka temat w dowolnym dziale.',
                            'color' => '#059669',
                            'html' => '<p><strong><span style="color:#059669">Sprawa została rozwiązana.</span></strong></p><p>Dziękujemy za zgłoszenie, <strong>{{topic_author}}</strong>. Zamykam wątek w dziale <em>{{forum_name}}</em> — w razie dodatkowych pytań zapraszamy do utworzenia nowego tematu.</p><p>Pozdrawiamy,<br><em>{{moderator_name}} · {{date}}</em></p>',
                            'groups' => '[4,6]', 'forums' => '[]', 'lock_act' => 'lock', 'pin_act' => 'none',
                            'tpfx' => '', 'tsfx' => '', 'pos' => 1,
                        ],
                        [
                            'id' => 2, 'title' => 'Zaakceptowano — pozytywna decyzja',
                            'desc' => 'Zatwierdza zgłoszenie lub propozycję, dodaje odpowiedź i zamyka temat.',
                            'color' => '#2563eb',
                            'html' => '<p><strong><span style="color:#2563eb">Decyzja: ZAAKCEPTOWANO</span></strong></p><p>Cześć <strong>{{topic_author}}</strong>! Twoje zgłoszenie <em>„{{topic_title}}”</em> zostało rozpatrzone pozytywnie przez administrację.</p>',
                            'groups' => '[4,6]', 'forums' => '[]', 'lock_act' => 'lock', 'pin_act' => 'none',
                            'tpfx' => '[Zaakceptowano] ', 'tsfx' => '', 'pos' => 2,
                        ],
                        [
                            'id' => 3, 'title' => 'Naruszenie regulaminu — zamknięto',
                            'desc' => 'Informuje autora o naruszeniu regulaminu i natychmiast blokuje dalsze odpowiedzi.',
                            'color' => '#dc2626',
                            'html' => '<p><strong><span style="color:#dc2626">Temat został zamknięty z powodu naruszenia regulaminu.</span></strong></p><p>Wątek w dziale <em>{{forum_name}}</em> nie spełnia wymogów regulaminu społeczności.</p>',
                            'groups' => '[4,6]', 'forums' => '[]', 'lock_act' => 'lock', 'pin_act' => 'none',
                            'tpfx' => '', 'tsfx' => '', 'pos' => 3,
                        ],
                    ];
                    foreach ($defaultTpls as $dt) {
                        $seedTpl->execute($dt + ['at1' => $now, 'at2' => $now]);
                    }
                }
            } catch (\Throwable) {
                // Pomijamy błędy seedowania szablonów, aby nie blokować zapisu wersji schematu
            }

            try {
                $db->exec(
                    'CREATE TABLE IF NOT EXISTS `vf_remember_tokens` (
                        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                        `member_id` BIGINT UNSIGNED NOT NULL,
                        `selector` VARCHAR(32) NOT NULL,
                        `validator_hash` CHAR(64) NOT NULL,
                        `expires_at` INT UNSIGNED NOT NULL,
                        `created_at` INT UNSIGNED NOT NULL,
                        PRIMARY KEY (`id`),
                        UNIQUE KEY `uq_vf_remember_selector` (`selector`),
                        KEY `idx_vf_remember_member` (`member_id`),
                        KEY `idx_vf_remember_expires` (`expires_at`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
                );
            } catch (\Throwable) {
                // Pomijamy jeśli tabela już istnieje lub brak uprawnień DDL
            }

            $db->prepare(
                "INSERT IGNORE INTO vf_settings (setting_key, setting_value, updated_at) VALUES ('schema_version', :ver, :at)"
            )->execute(['ver' => $targetVersion, 'at' => $now]);
            $db->prepare(
                "UPDATE vf_settings SET setting_value = :ver, updated_at = :at WHERE setting_key = 'schema_version'"
            )->execute(['ver' => $targetVersion, 'at' => $now]);
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_vf_schema_ver'] = $targetVersion;
                $_SESSION['_vf_schema_ts'] = $now;
            }
        } catch (\Throwable) {
            // Ignorujemy jeśli zapis wersji się nie powiódł
        }
    }

    /** @return array<int, string> */
    private static function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $i += 2;
                    while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                        $i++;
                    }
                    $i++;
                    continue;
                }
                if ($ch === ';') {
                    $trimmed = trim($buffer);
                    if ($trimmed !== '') {
                        $statements[] = $trimmed;
                    }
                    $buffer = '';
                    continue;
                }
            }

            if ($ch === '\\' && ($inSingle || $inDouble)) {
                $buffer .= $ch;
                if ($i + 1 < $len) {
                    $buffer .= $sql[++$i];
                }
                continue;
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            }

            $buffer .= $ch;
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}
