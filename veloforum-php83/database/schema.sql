-- ============================================================================
-- VeloForum PHP 8.3+ — Pełny schemat relacyjny MySQL 8.0 / MariaDB 10.11
-- Projektowany z myślą o 100% zgodności migracji z Invision Community 5
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `vf_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `prefix_html` VARCHAR(255) NOT NULL DEFAULT '',
  `suffix_html` VARCHAR(255) NOT NULL DEFAULT '',
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#475569',
  `show_in_legend` TINYINT(1) NOT NULL DEFAULT 1,
  `legend_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `parent_group_id` INT UNSIGNED NULL DEFAULT NULL,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `is_moderator` TINYINT(1) NOT NULL DEFAULT 0,
  `can_post` TINYINT(1) NOT NULL DEFAULT 1,
  `can_create_polls` TINYINT(1) NOT NULL DEFAULT 1,
  `can_edit_own` TINYINT(1) NOT NULL DEFAULT 1,
  `can_report` TINYINT(1) NOT NULL DEFAULT 1,
  `can_set_profile_cover` TINYINT(1) NOT NULL DEFAULT 0,
  `can_set_profile_music` TINYINT(1) NOT NULL DEFAULT 0,
  `can_use_chat` TINYINT(1) NOT NULL DEFAULT 1,
  `can_moderate_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `acp_modules` TEXT NULL DEFAULT NULL,
  `can_edit_own_chat` TINYINT(1) NOT NULL DEFAULT 1,
  `can_edit_any_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete_own_chat` TINYINT(1) NOT NULL DEFAULT 1,
  `can_delete_any_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `can_ban_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `can_unban_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `can_pin_chat` TINYINT(1) NOT NULL DEFAULT 0,
  `can_add_mod_note` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit_mod_note` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete_mod_note` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_amxbans` TINYINT(1) NOT NULL DEFAULT 0,
  `bypass_flood` TINYINT(1) NOT NULL DEFAULT 0,
  `flood_seconds` INT UNSIGNED NOT NULL DEFAULT 30,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_groups_parent` (`parent_group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `legacy_salt` VARCHAR(64) NULL DEFAULT NULL,
  `legacy_algo` ENUM('bcrypt', 'ips3_md5', 'argon2id') NOT NULL DEFAULT 'bcrypt',
  `primary_group_id` INT UNSIGNED NOT NULL DEFAULT 3,
  `secondary_group_ids` JSON NULL,
  `avatar_url` VARCHAR(512) NULL DEFAULT NULL,
  `cover_url` VARCHAR(512) NULL DEFAULT NULL,
  `music_url` VARCHAR(512) NULL DEFAULT NULL,
  `chat_muted_until` INT UNSIGNED NULL DEFAULT NULL,
  `chat_mute_reason` VARCHAR(255) NULL DEFAULT NULL,
  `member_title` VARCHAR(120) NULL DEFAULT NULL,
  `bio` TEXT NULL,
  `signature` VARCHAR(400) NULL DEFAULT NULL,
  `custom_fields` JSON NULL,
  `posts_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `reputation_points` INT NOT NULL DEFAULT 0,
  `daily_streak` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_challenge_day` CHAR(10) NULL DEFAULT NULL,
  `warning_points` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `joined_at` INT UNSIGNED NOT NULL,
  `last_activity_at` INT UNSIGNED NULL DEFAULT NULL,
  `registration_ip` VARCHAR(45) NULL DEFAULT NULL,
  `last_ip` VARCHAR(45) NULL DEFAULT NULL,
  `login_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_banned` TINYINT(1) NOT NULL DEFAULT 0,
  `ban_reason` VARCHAR(255) NULL DEFAULT NULL,
  `banned_until` INT UNSIGNED NULL DEFAULT NULL,
  `email_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verify_token_hash` CHAR(64) NULL DEFAULT NULL,
  `email_verify_expires_at` INT UNSIGNED NULL DEFAULT NULL,
  `email_verified_at` INT UNSIGNED NULL DEFAULT NULL,
  `steam_id64` VARCHAR(24) NULL DEFAULT NULL,
  `steam_id2` VARCHAR(36) NULL DEFAULT NULL,
  `steam_id3` VARCHAR(36) NULL DEFAULT NULL,
  `steam_persona` VARCHAR(80) NULL DEFAULT NULL,
  `steam_avatar_url` VARCHAR(512) NULL DEFAULT NULL,
  `steam_profile_url` VARCHAR(255) NULL DEFAULT NULL,
  `steam_level` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `steam_country` CHAR(2) NULL DEFAULT NULL,
  `steam_vac_banned` TINYINT(1) NOT NULL DEFAULT 0,
  `steam_cs16_hours` INT UNSIGNED NOT NULL DEFAULT 0,
  `steam_cs2_hours` INT UNSIGNED NOT NULL DEFAULT 0,
  `steam_linked_at` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_members_username` (`username`),
  UNIQUE KEY `uniq_vf_members_email` (`email`),
  KEY `idx_vf_members_group` (`primary_group_id`),
  KEY `idx_vf_members_last_ip` (`last_ip`),
  KEY `idx_vf_members_verify_hash` (`email_verify_token_hash`),
  KEY `idx_vf_members_steam64` (`steam_id64`),
  CONSTRAINT `fk_vf_members_group`
    FOREIGN KEY (`primary_group_id`) REFERENCES `vf_groups` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Samoreferencyjna tabela kategorii, działów i zagnieżdżonych podkategorii
CREATE TABLE IF NOT EXISTS `vf_forums` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED NULL DEFAULT NULL,
  `materialized_path` VARCHAR(255) NOT NULL DEFAULT '',
  `depth` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `is_category` TINYINT(1) NOT NULL DEFAULT 0,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `seo_title` VARCHAR(255) NULL DEFAULT NULL,
  `seo_description` VARCHAR(320) NULL DEFAULT NULL,
  `position` INT NOT NULL DEFAULT 0,
  `topics_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `posts_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_topic_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_post_at` INT UNSIGNED NULL DEFAULT NULL,
  `last_poster_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_poster_name` VARCHAR(120) NULL DEFAULT NULL,
  `redirect_url` VARCHAR(512) NULL DEFAULT NULL,
  `can_view_others` TINYINT(1) NOT NULL DEFAULT 1,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_polls` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_best_answer` TINYINT(1) NOT NULL DEFAULT 1,
  `require_approval` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_vf_forums_parent` (`parent_id`, `position`),
  KEY `idx_vf_forums_path` (`materialized_path`),
  CONSTRAINT `fk_vf_forums_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `vf_forums` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_topics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `forum_id` INT UNSIGNED NOT NULL,
  `prefix_id` INT UNSIGNED NULL DEFAULT NULL,
  `author_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `posts_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `first_post_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_post_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `best_answer_post_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  `last_post_at` INT UNSIGNED NOT NULL,
  `last_poster_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_poster_name` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_topics_forum_sort` (`forum_id`, `is_approved`, `is_pinned`, `last_post_at`),
  KEY `idx_vf_topics_featured` (`is_approved`, `is_featured`, `last_post_at`),
  KEY `idx_vf_topics_prefix` (`prefix_id`),
  KEY `idx_vf_topics_author` (`author_id`),
  CONSTRAINT `fk_vf_topics_forum`
    FOREIGN KEY (`forum_id`) REFERENCES `vf_forums` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_topics_author`
    FOREIGN KEY (`author_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_posts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `author_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `content_html` MEDIUMTEXT NOT NULL,
  `is_first_post` TINYINT(1) NOT NULL DEFAULT 0,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
  `created_at` INT UNSIGNED NOT NULL,
  `edited_at` INT UNSIGNED NULL DEFAULT NULL,
  `edited_by_name` VARCHAR(120) NULL DEFAULT NULL,
  `mod_note` TEXT NULL DEFAULT NULL,
  `mod_note_type` VARCHAR(24) NOT NULL DEFAULT 'warning',
  `mod_note_author_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `mod_note_author` VARCHAR(120) NULL DEFAULT NULL,
  `mod_note_at` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_posts_topic_date` (`topic_id`, `is_approved`, `created_at`),
  KEY `idx_vf_posts_author` (`author_id`),
  CONSTRAINT `fk_vf_posts_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_posts_author`
    FOREIGN KEY (`author_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_reactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(32) NOT NULL,
  `label` VARCHAR(64) NOT NULL,
  `emoji` VARCHAR(16) NULL DEFAULT NULL,
  `icon_url` VARCHAR(512) NULL DEFAULT NULL,
  `points` TINYINT NOT NULL DEFAULT 1,
  `position` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_reactions_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_post_reactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `reaction_id` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_post_member_reaction` (`post_id`, `member_id`),
  KEY `idx_vf_post_reactions_post` (`post_id`),
  CONSTRAINT `fk_vf_pr_post`
    FOREIGN KEY (`post_id`) REFERENCES `vf_posts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_pr_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_pr_reaction`
    FOREIGN KEY (`reaction_id`) REFERENCES `vf_reactions` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_id` BIGINT UNSIGNED NOT NULL,
  `actor_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `actor_name` VARCHAR(120) NOT NULL,
  `type` VARCHAR(24) NOT NULL DEFAULT 'reply',
  `topic_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `post_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `message` VARCHAR(255) NOT NULL,
  `reaction_code` VARCHAR(48) NULL DEFAULT NULL,
  `reaction_emoji` VARCHAR(32) NULL DEFAULT NULL,
  `reaction_label` VARCHAR(64) NULL DEFAULT NULL,
  `reaction_icon_url` VARCHAR(512) NULL DEFAULT NULL,
  `target_url` VARCHAR(512) NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_notif_recipient_read` (`recipient_id`, `is_read`, `created_at`),
  KEY `idx_vf_notif_recipient_id` (`recipient_id`, `id`),
  KEY `idx_vf_notif_recipient_read_id` (`recipient_id`, `is_read`, `id`),
  CONSTRAINT `fk_vf_notif_recipient`
    FOREIGN KEY (`recipient_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_notif_actor`
    FOREIGN KEY (`actor_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_vf_notif_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_notif_post`
    FOREIGN KEY (`post_id`) REFERENCES `vf_posts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_forum_permissions` (
  `forum_id` INT UNSIGNED NOT NULL,
  `group_id` INT UNSIGNED NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 1,
  `can_read` TINYINT(1) NOT NULL DEFAULT 1,
  `can_create_topic` TINYINT(1) NOT NULL DEFAULT 1,
  `can_reply` TINYINT(1) NOT NULL DEFAULT 1,
  `can_moderate` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`forum_id`, `group_id`),
  CONSTRAINT `fk_vf_perm_forum`
    FOREIGN KEY (`forum_id`) REFERENCES `vf_forums` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_perm_group`
    FOREIGN KEY (`group_id`) REFERENCES `vf_groups` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_follows` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `target_type` ENUM('forum', 'topic') NOT NULL,
  `target_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vf_follow` (`target_type`, `target_id`, `member_id`),
  KEY `idx_vf_follow_target` (`target_type`, `target_id`),
  CONSTRAINT `fk_vf_follow_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_migration_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_polls` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `question` VARCHAR(255) NOT NULL,
  `allows_multiple` TINYINT(1) NOT NULL DEFAULT 0,
  `closes_at` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_polls_topic` (`topic_id`),
  CONSTRAINT `fk_vf_polls_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_poll_options` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `poll_id` BIGINT UNSIGNED NOT NULL,
  `label` VARCHAR(180) NOT NULL,
  `votes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `position` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_vf_poll_opt_poll`
    FOREIGN KEY (`poll_id`) REFERENCES `vf_polls` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_poll_votes` (
  `poll_id` BIGINT UNSIGNED NOT NULL,
  `option_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `voted_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`poll_id`, `member_id`),
  CONSTRAINT `fk_vf_pv_poll`
    FOREIGN KEY (`poll_id`) REFERENCES `vf_polls` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_pv_option`
    FOREIGN KEY (`option_id`) REFERENCES `vf_poll_options` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_pv_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_topic_bookmarks` (
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`topic_id`, `member_id`),
  CONSTRAINT `fk_vf_tb_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_tb_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_topic_reads` (
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `read_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`topic_id`, `member_id`),
  KEY `idx_vf_topic_reads_topic_time` (`topic_id`, `read_at` DESC),
  CONSTRAINT `fk_vf_tr_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_tr_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_post_mentions` (
  `post_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `member_id`),
  KEY `idx_vf_pm_member` (`member_id`),
  CONSTRAINT `fk_vf_pm_post`
    FOREIGN KEY (`post_id`) REFERENCES `vf_posts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_pm_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_topic_tags` (
  `topic_id` BIGINT UNSIGNED NOT NULL,
  `tag_slug` VARCHAR(64) NOT NULL,
  `tag_label` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`topic_id`, `tag_slug`),
  KEY `idx_vf_tt_slug` (`tag_slug`),
  CONSTRAINT `fk_vf_tt_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_reports` (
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
  PRIMARY KEY (`id`),
  KEY `idx_vf_reports_status` (`status`, `created_at`),
  CONSTRAINT `fk_vf_rep_post`
    FOREIGN KEY (`post_id`) REFERENCES `vf_posts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_rep_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_mod_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moderator_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `moderator_name` VARCHAR(120) NOT NULL,
  `action` VARCHAR(64) NOT NULL,
  `target_type` ENUM('topic', 'post', 'member', 'report') NOT NULL,
  `target_id` BIGINT UNSIGNED NOT NULL,
  `details` VARCHAR(255) NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_mod_logs_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `content` VARCHAR(600) NOT NULL,
  `tone` ENUM('info', 'success', 'warning') NOT NULL DEFAULT 'info',
  `placement` ENUM('home', 'all') NOT NULL DEFAULT 'home',
  `link_label` VARCHAR(80) NULL DEFAULT NULL,
  `link_url` VARCHAR(255) NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_ann_active` (`is_active`, `placement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_topic_prefixes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(48) NOT NULL,
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
  `position` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_vf_tp_pos` (`position`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_profile_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `field_key` VARCHAR(48) NOT NULL,
  `label` VARCHAR(80) NOT NULL,
  `placeholder` VARCHAR(120) NULL DEFAULT NULL,
  `show_in_post` TINYINT(1) NOT NULL DEFAULT 0,
  `position` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_pf_key` (`field_key`),
  KEY `idx_vf_pf_pos` (`position`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_presence` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_profile_visitors` (
  `profile_member_id` BIGINT UNSIGNED NOT NULL,
  `visitor_member_id` BIGINT UNSIGNED NOT NULL,
  `visited_at` INT UNSIGNED NOT NULL,
  `visits_count` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`profile_member_id`, `visitor_member_id`),
  KEY `idx_vf_pvis_profile_time` (`profile_member_id`, `visited_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_attachments` (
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
  KEY `idx_vf_att_topic` (`topic_id`),
  KEY `idx_vf_att_uploader_created` (`uploader_id`, `created_at`),
  CONSTRAINT `fk_vf_att_post`
    FOREIGN KEY (`post_id`) REFERENCES `vf_posts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_att_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `vf_topics` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_conversations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject` VARCHAR(190) NOT NULL,
  `is_group` TINYINT(1) NOT NULL DEFAULT 0,
  `starter_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_message_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `last_message_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_conv_last_at` (`last_message_at` DESC),
  CONSTRAINT `fk_vf_conv_starter`
    FOREIGN KEY (`starter_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_conversation_participants` (
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `last_read_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `joined_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`conversation_id`, `member_id`),
  KEY `idx_vf_cp_member` (`member_id`, `is_deleted`, `last_read_at`),
  CONSTRAINT `fk_vf_cp_conv`
    FOREIGN KEY (`conversation_id`) REFERENCES `vf_conversations` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_cp_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `sender_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `sender_name` VARCHAR(120) NOT NULL,
  `content_html` MEDIUMTEXT NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  `pinned_at` INT UNSIGNED NULL DEFAULT NULL,
  `pinned_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_msg_conv_created` (`conversation_id`, `created_at` ASC, `id` ASC),
  KEY `idx_vf_msg_conv_pinned` (`conversation_id`, `pinned_at` DESC),
  CONSTRAINT `fk_vf_msg_conv`
    FOREIGN KEY (`conversation_id`) REFERENCES `vf_conversations` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_msg_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_message_reactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `emoji` VARCHAR(64) NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_msg_react` (`message_id`, `member_id`),
  KEY `idx_vf_msg_react_msg` (`message_id`),
  CONSTRAINT `fk_vf_msg_react_msg`
    FOREIGN KEY (`message_id`) REFERENCES `vf_messages` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_msg_react_mem`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_member_online_daily` (
  `member_id` BIGINT UNSIGNED NOT NULL,
  `day_ymd` DATE NOT NULL,
  `seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_ping_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`member_id`, `day_ymd`),
  KEY `idx_vf_ot_day` (`day_ymd`, `seconds`),
  CONSTRAINT `fk_vf_ot_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_achievements` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_member_achievements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `achievement_id` INT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `awarded_by_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `awarded_by_name` VARCHAR(120) NULL DEFAULT NULL,
  `note` VARCHAR(255) NULL DEFAULT NULL,
  `awarded_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_ma_member_ach` (`achievement_id`, `member_id`),
  KEY `idx_vf_ma_member` (`member_id`, `awarded_at`),
  CONSTRAINT `fk_vf_ma_ach`
    FOREIGN KEY (`achievement_id`) REFERENCES `vf_achievements` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_ma_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_chat_messages` (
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
  KEY `idx_vf_chat_pinned` (`is_pinned`, `id` DESC),
  CONSTRAINT `fk_vf_chat_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_chat_reactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id` BIGINT UNSIGNED NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `emoji` VARCHAR(48) NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_chat_react` (`message_id`, `member_id`, `emoji`),
  KEY `idx_vf_chat_react_msg` (`message_id`),
  CONSTRAINT `fk_vf_cr_msg`
    FOREIGN KEY (`message_id`) REFERENCES `vf_chat_messages` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_cr_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_chat_typing` (
  `member_id` BIGINT UNSIGNED NOT NULL,
  `username` VARCHAR(120) NOT NULL,
  `updated_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`member_id`),
  KEY `idx_vf_ct_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_chat_ban_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_custom_emojis` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_daily_challenges` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_member_challenge_progress` (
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
  KEY `idx_vf_mcp_member_day` (`member_id`, `day_key`),
  CONSTRAINT `fk_vf_mcp_ch`
    FOREIGN KEY (`challenge_id`) REFERENCES `vf_daily_challenges` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vf_mcp_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_rate_limits` (
  `rate_key` VARCHAR(128) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `reset_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`rate_key`),
  KEY `idx_vf_rl_reset` (`reset_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_groups` (`id`, `name`, `description`, `prefix_html`, `suffix_html`, `color_hex`, `show_in_legend`, `legend_order`, `parent_group_id`, `is_admin`, `is_moderator`, `can_post`, `can_create_polls`, `can_edit_own`, `can_report`, `can_set_profile_cover`, `can_set_profile_music`, `can_use_chat`, `can_moderate_chat`, `acp_modules`, `can_edit_own_chat`, `can_edit_any_chat`, `can_delete_own_chat`, `can_delete_any_chat`, `can_ban_chat`, `can_unban_chat`, `can_pin_chat`, `can_add_mod_note`, `can_edit_mod_note`, `can_delete_mod_note`, `can_manage_amxbans`, `bypass_flood`, `flood_seconds`, `created_at`) VALUES
  (1, 'Oczekujący', 'Konta oczekujące na pełną aktywację.', '', '', '#64748b', 0, 10, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '[]', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 60, UNIX_TIMESTAMP()),
  (2, 'Goście', 'Niezalogowani odwiedzający forum.', '', '', '#94a3b8', 0, 20, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '[]', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 60, UNIX_TIMESTAMP()),
  (3, 'Użytkownicy', 'Standardowa grupa zarejestrowanych użytkowników społeczności.', '<span style="color:#2563eb;font-weight:600">', '</span>', '#2563eb', 1, 3, NULL, 0, 0, 1, 1, 1, 1, 0, 0, 1, 0, '[]', 1, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 30, UNIX_TIMESTAMP()),
  (4, 'Administratorzy', 'Pełny dostęp do Panelu Administratora (ACP), konfiguracji grup i migratora IC5.', '<span style="color:#dc2626;font-weight:700">', '</span>', '#dc2626', 1, 1, NULL, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, '["*"]', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, UNIX_TIMESTAMP()),
  (6, 'Moderatorzy', 'Globalni super-moderatorzy mający dostęp do Panelu Moderatora oraz delegowanych modułów ACP (Czat, Użytkownicy).', '<span style="color:#059669;font-weight:700">', '</span>', '#059669', 1, 2, NULL, 0, 1, 1, 1, 1, 1, 1, 1, 1, 1, '["overview","chat","members","amxbans"]', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0, UNIX_TIMESTAMP()),
  (7, 'Opiekunowie Strefy Tech', 'Grupa z lokalnymi uprawnieniami moderacyjnymi w Strefie Technicznej oraz dostępem do listy serwerów w ACP.', '<span style="color:#7c3aed;font-weight:700">', ' ★</span>', '#7c3aed', 1, 1, 6, 0, 0, 1, 1, 1, 1, 1, 1, 1, 0, '["overview","servers"]', 1, 0, 1, 0, 0, 0, 0, 1, 1, 0, 0, 1, 0, UNIX_TIMESTAMP()),
  (8, 'Junior Moderator', 'Młodsza kadra moderacyjna wspierająca porządek na czacie i w działach ogólnych.', '<span style="color:#0d9488;font-weight:700">[J-MOD] ', '</span>', '#0d9488', 1, 2, 6, 0, 1, 1, 1, 1, 1, 1, 0, 1, 1, '["chat"]', 1, 0, 1, 1, 1, 0, 0, 1, 0, 0, 0, 1, 0, UNIX_TIMESTAMP());

INSERT IGNORE INTO `vf_achievements` (`id`, `code`, `title`, `description`, `icon`, `color_hex`, `rule_type`, `rule_threshold`, `is_active`, `position`, `created_at`) VALUES
  (1, 'first-steps', 'Pierwsze kroki', 'Opublikowano pierwszy wpis na forum.', 'star', '#2563eb', 'posts_count', 1, 1, 1, UNIX_TIMESTAMP()),
  (2, 'active-voice', 'Aktywny dyskutant', 'Opublikowano co najmniej 50 odpowiedzi i postów.', 'flame', '#ea580c', 'posts_count', 50, 1, 2, UNIX_TIMESTAMP()),
  (3, 'topic-creator', 'Kreator dyskusji', 'Założono minimum 5 wartościowych tematów.', 'zap', '#7c3aed', 'topics_count', 5, 1, 3, UNIX_TIMESTAMP()),
  (4, 'authority', 'Autorytet społeczności', 'Zdobyto minimum 25 punktów reputacji.', 'trophy', '#d97706', 'reputation_points', 25, 1, 4, UNIX_TIMESTAMP()),
  (5, 'problem-solver', 'Mistrz rozwiązań', 'Co najmniej 3 odpowiedzi oznaczone jako najlepsze.', 'shield', '#059669', 'solved_count', 3, 1, 5, UNIX_TIMESTAMP()),
  (6, 'community-pioneer', 'Pionier społeczności', 'Wyróżnienie nadawane ręcznie przez administrację za szczególny wkład.', 'crown', '#dc2626', 'manual', 1, 1, 6, UNIX_TIMESTAMP());

INSERT IGNORE INTO `vf_reactions` (`id`, `code`, `label`, `emoji`, `points`, `position`) VALUES
  (1, 'like', 'Lubię to', '👍', 1, 1),
  (2, 'thanks', 'Dzięki', '❤️', 1, 2),
  (3, 'helpful', 'Pomocne', '🙌', 2, 3),
  (4, 'insightful', 'Cenne', '💡', 1, 4);

INSERT IGNORE INTO `vf_daily_challenges` (`id`, `code`, `title`, `description`, `action_type`, `target_count`, `reward_points`, `icon`, `color_hex`, `is_active`, `position`, `created_at`) VALUES
  (1, 'daily_checkin', 'Codzienne zameldowanie', 'Odwiedź forum i odbierz dzienny bonus reputacji za aktywność.', 'visit_forum', 1, 2, 'flame', '#f59e0b', 1, 1, UNIX_TIMESTAMP()),
  (2, 'daily_reply', 'Aktywny dyskutant', 'Dodaj przynajmniej 1 merytoryczną odpowiedź w dowolnym temacie.', 'post_reply', 1, 4, 'message', '#2563eb', 1, 2, UNIX_TIMESTAMP()),
  (3, 'daily_react', 'Doceniaj społeczność', 'Przyznaj 2 reakcje pod pomocnymi postami innych użytkowników.', 'give_reaction', 2, 3, 'heart', '#e11d48', 1, 3, UNIX_TIMESTAMP()),
  (4, 'daily_chat', 'Przywitaj się na czacie', 'Napisz 1 wiadomość na czacie społeczności na żywo.', 'chat_message', 1, 2, 'sparkles', '#7c3aed', 1, 4, UNIX_TIMESTAMP());

INSERT IGNORE INTO `vf_topic_prefixes` (`id`, `label`, `color_hex`, `position`) VALUES
  (1, 'Poradnik', '#059669', 1),
  (2, 'Dyskusja', '#2563eb', 2),
  (3, 'Wydanie', '#7c3aed', 3),
  (4, 'Propozycja', '#d97706', 4);

INSERT IGNORE INTO `vf_profile_fields` (`id`, `field_key`, `label`, `placeholder`, `show_in_post`, `position`) VALUES
  (1, 'location', 'Lokalizacja', 'np. Warszawa, Polska', 1, 1),
  (2, 'website', 'GitHub / Strona WWW', 'https://...', 0, 2),
  (3, 'stack', 'Specjalizacja / Środowisko', 'np. PHP 8.3 · MySQL 8.0 · IC5', 1, 3);

INSERT IGNORE INTO `vf_announcements` (`id`, `title`, `content`, `tone`, `placement`, `link_label`, `link_url`, `is_active`, `created_at`) VALUES
  (1, 'Nowość: Studio Wyglądu i Modułów już dostępne w ACP', 'Możesz zmieniać paletę akcentów, przełączać widok działów (Lista / Siatka / Kompakt), układać widżety paska bocznego oraz dodawać prefiksy tematów i własne pola profilowe.', 'info', 'home', 'Otwórz ACP', '/admin?tab=customize', 1, UNIX_TIMESTAMP()),
  (2, 'Migrator IC5: Dziedziczenie uprawnień moderacyjnych na kategorie', 'Uprawnienia przypisane grupom w kategorii nadrzędnej automatycznie obejmują wszystkie jej działy i podkategorie zarówno w podglądzie, jak i w paczce PHP 8.3.', 'success', 'all', NULL, NULL, 1, UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_donations` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
  ('site_name', 'VeloForum', UNIX_TIMESTAMP()),
  ('site_description', 'Nowoczesne forum dyskusyjne społeczności oparte na PHP 8.3 i MySQL 8.0.', UNIX_TIMESTAMP()),
  ('registration_enabled', '1', UNIX_TIMESTAMP()),
  ('topics_per_page', '25', UNIX_TIMESTAMP()),
  ('posts_per_page', '20', UNIX_TIMESTAMP()),
  ('accent_color', 'blue', UNIX_TIMESTAMP()),
  ('forum_layout', 'list', UNIX_TIMESTAMP()),
  ('sidebar_position', 'right', UNIX_TIMESTAMP()),
  ('hero_enabled', '1', UNIX_TIMESTAMP()),
  ('hero_title', 'Witaj w społeczności VeloForum', UNIX_TIMESTAMP()),
  ('hero_subtitle', 'Buduj wartościowe dyskusje, zdobywaj reputację i konfiguruj moduły forum w panelu administracyjnym.', UNIX_TIMESTAMP()),
  ('hero_style', 'dark-gradient', UNIX_TIMESTAMP()),
  ('surface_style', 'classic', UNIX_TIMESTAMP()),
  ('sidebar_widgets_json', '[{"id":"statuses","label":"Aktualizacje statusów","enabled":true},{"id":"donations","label":"Wsparcie forum (Dotacje)","enabled":true},{"id":"custom","label":"Blok własny HTML/CTA","enabled":true},{"id":"activity","label":"Ostatnia aktywność","enabled":true},{"id":"reputation","label":"Liderzy reputacji","enabled":true},{"id":"tags","label":"Popularne tagi","enabled":true},{"id":"reactions","label":"Statystyka reakcji","enabled":true},{"id":"stats","label":"Statystyki forum","enabled":true}]', UNIX_TIMESTAMP()),
  ('custom_widget_title', 'Szybki start społeczności', UNIX_TIMESTAMP()),
  ('custom_widget_body', 'Poznaj członków społeczności, uzupełnij swój profil oraz konfiguruj układ forum w ACP.', UNIX_TIMESTAMP()),
  ('custom_widget_link_label', 'Lista członków', UNIX_TIMESTAMP()),
  ('custom_widget_link_url', '/members', UNIX_TIMESTAMP()),
  ('klipy_api_key', '', UNIX_TIMESTAMP()),
  ('chat_enabled', '1', UNIX_TIMESTAMP()),
  ('chat_title', 'Czat społeczności', UNIX_TIMESTAMP()),
  ('chat_announcement', 'Witaj na czacie na żywo! Używaj @nick aby oznaczyć, /me dla akcji lub dodawaj GIF-y z Klipy.com.', UNIX_TIMESTAMP()),
  ('chat_position', 'top', UNIX_TIMESTAMP()),
  ('chat_max_length', '400', UNIX_TIMESTAMP()),
  ('chat_flood_seconds', '3', UNIX_TIMESTAMP()),
  ('chat_allow_guests', '1', UNIX_TIMESTAMP()),
  ('chat_allow_gif', '1', UNIX_TIMESTAMP()),
  ('chat_allow_reactions', '1', UNIX_TIMESTAMP()),
  ('donations_enabled', '1', UNIX_TIMESTAMP()),
  ('paypal_mode', 'sandbox', UNIX_TIMESTAMP()),
  ('paypal_client_id', '', UNIX_TIMESTAMP()),
  ('paypal_client_secret', '', UNIX_TIMESTAMP()),
  ('donation_currency', 'PLN', UNIX_TIMESTAMP()),
  ('donation_monthly_goal', '500', UNIX_TIMESTAMP()),
  ('donation_min_amount', '5', UNIX_TIMESTAMP()),
  ('donation_presets', '10,25,50,100', UNIX_TIMESTAMP()),
  ('donation_forum_id', '0', UNIX_TIMESTAMP()),
  ('donation_auto_topic', '1', UNIX_TIMESTAMP()),
  ('donation_topic_title', '💙 Nowa dotacja: {donor} wsparł(a) forum kwotą {amount} {currency}!', UNIX_TIMESTAMP()),
  ('donation_topic_body', '<p>Serdecznie dziękujemy <strong>{donor}</strong> za wsparcie społeczności kwotą <strong>{amount} {currency}</strong> przez PayPal!</p><p><strong>Wiadomość od wspierającego:</strong> {message}</p><p>Aktualny cel miesięczny: <strong>{goal_raised} / {goal_target} {currency} ({goal_percent}%)</strong>.</p>', UNIX_TIMESTAMP()),
  ('donation_rep_bonus', '15', UNIX_TIMESTAMP()),
  ('donation_allow_anonymous', '1', UNIX_TIMESTAMP()),
  ('donation_description', 'Twoje wsparcie pomaga utrzymać serwer, opłacić domenę oraz rozwijać nowe funkcje społeczności.', UNIX_TIMESTAMP()),
  ('recent_online_window', '24', UNIX_TIMESTAMP()),
  ('servers_enabled', '1', UNIX_TIMESTAMP()),
  ('servers_title', 'Lista serwerów społeczności', UNIX_TIMESTAMP()),
  ('servers_position', 'top', UNIX_TIMESTAMP()),
  ('servers_refresh_seconds', '60', UNIX_TIMESTAMP()),
  ('servers_show_players_modal', '1', UNIX_TIMESTAMP()),
  ('auth_captcha_enabled', '1', UNIX_TIMESTAMP()),
  ('auth_captcha_type', 'math', UNIX_TIMESTAMP()),
  ('auth_max_login_attempts', '5', UNIX_TIMESTAMP()),
  ('auth_lockout_minutes', '15', UNIX_TIMESTAMP()),
  ('amxbans_enabled', '1', UNIX_TIMESTAMP()),
  ('amxbans_page_title', 'AMXBans CS 1.6', UNIX_TIMESTAMP()),
  ('amxbans_page_subtitle', 'Centralna lista banów i administracji serwerów Counter-Strike 1.6 (AMX Mod X)', UNIX_TIMESTAMP()),
  ('amxbans_db_host', '', UNIX_TIMESTAMP()),
  ('amxbans_db_port', '3306', UNIX_TIMESTAMP()),
  ('amxbans_db_name', '', UNIX_TIMESTAMP()),
  ('amxbans_db_user', '', UNIX_TIMESTAMP()),
  ('amxbans_db_pass', '', UNIX_TIMESTAMP()),
  ('amxbans_db_prefix', 'amx_', UNIX_TIMESTAMP()),
  ('amxbans_per_page', '20', UNIX_TIMESTAMP()),
  ('amxbans_show_ip_public', '0', UNIX_TIMESTAMP()),
  ('amxbans_show_admins_tab', '1', UNIX_TIMESTAMP()),
  ('amxbans_appeal_forum_id', '0', UNIX_TIMESTAMP()),
  ('steam_web_api_key', '', UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_amxbans_admin_links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `amx_admin_id` INT UNSIGNED NOT NULL,
  `steamid` VARCHAR(48) NOT NULL DEFAULT '',
  `nickname` VARCHAR(100) NOT NULL DEFAULT '',
  `forum_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `service_label` VARCHAR(80) NOT NULL DEFAULT '',
  `service_comment` VARCHAR(255) NOT NULL DEFAULT '',
  `assigned_server_ids` VARCHAR(255) NULL DEFAULT NULL,
  `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vf_amx_link_admin` (`amx_admin_id`),
  KEY `idx_vf_amx_link_member` (`forum_member_id`),
  KEY `idx_vf_amx_link_steam` (`steamid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_amxbans_ban_meta` (
  `bid` INT UNSIGNED NOT NULL,
  `player_country_code` CHAR(2) NOT NULL DEFAULT 'PL',
  `admin_member_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`bid`),
  KEY `idx_vf_amx_bmeta_admin` (`admin_member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_game_servers` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_game_servers` (`id`, `name`, `game_type`, `host`, `port`, `query_port`, `connect_url`, `shop_url`, `bans_url`, `badge_label`, `owner_user_id`, `color_hex`, `position`, `is_active`, `amxbans_connected`, `is_online`, `current_players`, `max_players`, `map_name`, `motd`, `ping_ms`, `players_json`, `last_queried_at`, `created_at`) VALUES
  (1, '[PL] VeloCS #1 ONLY DD2 [1000 FPS | FreeVIP]', 'cs16', '145.239.237.108', 27015, 27015, 'steam://connect/145.239.237.108:27015', '/donations', '/bans', 'CS 1.6 · AMXBans', 1, '#0284c7', 1, 1, 1, 1, 28, 32, 'de_dust2', 'Klasyczny polski serwer CS 1.6 Only Dust2 — 1000 FPS, FreeVIP i pełna integracja z AMXBans.', 14, '[{"name":"Marek [DD2]","score":42,"duration":2910},{"name":"Karo * AWP","score":31,"duration":1940},{"name":"Piotr_DD2","score":25,"duration":1480},{"name":"SzybkiSnajper","score":19,"duration":820}]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (2, '[PL] VeloCS #2 4FUN + AWP [Modele | Skiny]', 'cs16', '51.83.214.12', 27015, 27015, 'steam://connect/51.83.214.12:27015', '/donations', '/bans', 'CS 1.6 · AMXBans', 2, '#0ea5e9', 2, 1, 1, 1, 19, 24, 'awp_india', 'Luźny serwer 4FUN CS 1.6 z unikalnymi mapami, skinami i synchronizacją AMXBans.', 18, '[{"name":"AnnaVIP","score":29,"duration":2100},{"name":"Zosia99","score":22,"duration":1320},{"name":"Borys","score":16,"duration":840}]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (3, '[PL] VeloCS #3 MIRAGE 128TR · CS2', 'cs2', '145.239.23.140', 27015, 27015, 'steam://connect/145.239.23.140:27015', '/donations', NULL, 'CS2 · 128TR', 1, '#ea580c', 3, 1, 0, 1, 24, 32, 'de_mirage', 'Polski serwer CS2 Mirage 24/7 — niezależny system banów (niepodłączony do AMXBans CS 1.6).', 19, '[{"name":"Kuba_AWP","score":34,"duration":2410},{"name":"NatiCS","score":22,"duration":1520}]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (4, '[PL] VeloCraft 1.21 Survival + Działki', 'minecraft', 'play.veloforum.pl', 25565, 25565, NULL, '/donations', NULL, '1.21.4', 3, '#16a34a', 4, 1, 0, 1, 42, 100, 'Paper 1.21.4', 'Survival bez pay2win, ekonomia graczy i eventy weekendowe.', 16, '[{"name":"BartekMC","score":0,"duration":3600},{"name":"KaroCraft","score":0,"duration":2900}]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (5, '[PL] VeloRP FiveM · WL-OFF · Ekonomia Medium', 'fivem', 'rp.veloforum.pl', 30120, 30120, 'fivem://connect/rp.veloforum.pl:30120', '/donations', NULL, 'WL-OFF', 1, '#e11d48', 5, 1, 0, 1, 58, 128, 'Los Santos RP', 'Autorskie skrypty RP, stabilne 60+ FPS i aktywna administracja.', 24, '[{"name":"Oficer_Adam","score":21,"duration":4200},{"name":"Mechanik_Tomek","score":18,"duration":3120}]', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_status_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `author_name` VARCHAR(64) NOT NULL,
  `content` VARCHAR(320) NOT NULL,
  `mood` VARCHAR(24) NOT NULL DEFAULT 'none',
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_vf_su_created` (`created_at`, `id`),
  KEY `idx_vf_su_member` (`member_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_status_replies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `author_name` VARCHAR(64) NOT NULL,
  `content` VARCHAR(280) NOT NULL,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_vf_sr_status` (`status_id`, `created_at`, `id`),
  KEY `idx_vf_sr_member` (`member_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_status_reactions` (
  `status_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `reaction_id` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`status_id`, `member_id`),
  KEY `idx_vf_srx_reaction` (`reaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_status_updates` (`id`, `member_id`, `author_name`, `content`, `mood`, `created_at`) VALUES
  (1, 1, 'MarekKowalski', 'Właśnie wrzuciliśmy odświeżoną listę serwerów Bento oraz nowy moduł statusów — dajcie znać w odpowiedzi, jak Wam się podoba!', 'coding', UNIX_TIMESTAMP() - 1800),
  (2, 3, 'TomaszZielinski', 'Szukam 2 osób na Mirage 128TR dziś o 20:30 — gramy luźne miksy na naszym serwerze #1.', 'gaming', UNIX_TIMESTAMP() - 5400),
  (3, 2, 'KarolinaNowak', 'Porządkujemy poradniki migracji z IC5 — jeśli brakuje Wam jakiegoś konkretnego tematu, napiszcie tutaj.', 'idea', UNIX_TIMESTAMP() - 12600);

INSERT IGNORE INTO `vf_status_replies` (`id`, `status_id`, `member_id`, `author_name`, `content`, `created_at`) VALUES
  (1, 1, 2, 'KarolinaNowak', 'Pierścienie zapełnienia na kartach serwerów wyglądają obłędnie i w ciemnym motywie super czytelnie!', UNIX_TIMESTAMP() - 1100),
  (2, 1, 3, 'TomaszZielinski', 'Potwierdzam, przełącznik komfortu czytania też robi robotę na laptopie.', UNIX_TIMESTAMP() - 620),
  (3, 2, 1, 'MarekKowalski', 'Wbijam! Zarezerwuję slot i podrzucę IP na czacie przed startem.', UNIX_TIMESTAMP() - 3600);

INSERT IGNORE INTO `vf_status_reactions` (`status_id`, `member_id`, `reaction_id`, `created_at`) VALUES
  (1, 2, 1, UNIX_TIMESTAMP() - 1500),
  (1, 3, 4, UNIX_TIMESTAMP() - 1200),
  (2, 1, 1, UNIX_TIMESTAMP() - 4200),
  (3, 1, 2, UNIX_TIMESTAMP() - 11200);

CREATE TABLE IF NOT EXISTS `vf_ip_bans` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_security_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vf_member_ip_history` (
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
  KEY `idx_vf_mip_ip` (`ip_address`),
  CONSTRAINT `fk_vf_mip_member`
    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
  ('email_verification_enabled', '1', UNIX_TIMESTAMP()),
  ('email_verification_expiry_hours', '24', UNIX_TIMESTAMP()),
  ('email_from_name', 'VeloForum', UNIX_TIMESTAMP()),
  ('email_from_address', 'noreply@veloforum.local', UNIX_TIMESTAMP()),
  ('email_verify_subject', '[{{site_name}}] Potwierdź swój adres e-mail, aby aktywować konto', UNIX_TIMESTAMP()),
  ('email_verify_template', '<div style="font-family:Inter,Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;color:#0f172a;"><h2 style="margin:0 0 12px;font-size:20px;color:#0f172a;">Witaj {{username}} w {{site_name}}!</h2><p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">Dziękujemy za rejestrację konta na adres <strong>{{email}}</strong>. Aby uzyskać pełny dostęp do forum, potwierdź swój adres e-mail klikając poniższy przycisk:</p><p style="margin:20px 0;"><a href="{{verify_url}}" style="display:inline-block;padding:11px 20px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Potwierdź adres e-mail i aktywuj konto</a></p><p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#64748b;">Link aktywacyjny jest jednorazowy i ważny przez <strong>{{expires_hours}} godz.</strong> Do momentu potwierdzenia konto pozostaje zablokowane.</p><p style="margin:0;font-size:12px;line-height:1.5;color:#94a3b8;word-break:break-all;">Jeśli przycisk nie działa, skopiuj link: {{verify_url}}</p></div>', UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_moderation_templates` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_moderation_templates`
  (`id`, `title`, `description`, `color_hex`, `content_html`, `allowed_group_ids`, `allowed_forum_ids`, `lock_action`, `pin_action`, `move_to_forum_id`, `set_prefix_id`, `title_prefix`, `title_suffix`, `is_active`, `used_count`, `position`, `created_at`, `updated_at`)
VALUES
  (1, 'Zamykam — sprawa rozwiązana', 'Publikuje podsumowanie rozwiązania problemu i zamyka temat w dowolnym dziale.', '#059669', '<p><strong><span style="color:#059669">Sprawa została rozwiązana.</span></strong></p><p>Dziękujemy za zgłoszenie, <strong>{{topic_author}}</strong>. Zamykam wątek w dziale <em>{{forum_name}}</em> — w razie dodatkowych pytań zapraszamy do utworzenia nowego tematu lub kontaktu z kadrą.</p><p>Pozdrawiamy,<br><em>{{moderator_name}} · {{date}}</em></p>', '[4,6]', '[]', 'lock', 'none', NULL, NULL, '', '', 1, 14, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (2, 'Zaakceptowano — pozytywna decyzja', 'Zatwierdza zgłoszenie lub propozycję, dodaje odpowiedź i zamyka temat.', '#2563eb', '<p><strong><span style="color:#2563eb">Decyzja: ZAAKCEPTOWANO</span></strong></p><p>Cześć <strong>{{topic_author}}</strong>! Twoje zgłoszenie <em>„{{topic_title}}”</em> zostało rozpatrzone pozytywnie przez administrację. Wkrótce otrzymasz dalsze instrukcje w wiadomości prywatnej.</p>', '[4,6]', '[]', 'lock', 'none', NULL, 4, '[Zaakceptowano] ', '', 1, 9, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (3, 'Naruszenie regulaminu — zamknięto', 'Informuje autora o naruszeniu regulaminu i natychmiast blokuje dalsze odpowiedzi.', '#dc2626', '<p><strong><span style="color:#dc2626">Temat został zamknięty z powodu naruszenia regulaminu.</span></strong></p><p>Wątek w dziale <em>{{forum_name}}</em> nie spełnia wymogów regulaminu społeczności. Prosimy o zapoznanie się z zasadami przed opublikowaniem kolejnego wpisu.</p>', '[4,6]', '[]', 'lock', 'none', NULL, NULL, '', '', 1, 5, 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (4, 'Wątek przypięty — ważne ogłoszenie', 'Przypina temat na górze działu i dodaje krótką informację od moderatora.', '#7c3aed', '<p><strong><span style="color:#7c3aed">Wątek został przypięty przez kadrę.</span></strong></p><p>Ze względu na istotne informacje dla społeczności temat pozostaje wyróżniony na górze działu <em>{{forum_name}}</em>.</p>', '[4]', '[]', 'none', 'pin', NULL, 3, '', '', 1, 3, 4, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_amxbans_service_prefixes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(48) NOT NULL,
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
  `position` INT NOT NULL DEFAULT 1,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_vf_amx_spfx_pos` (`position`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `vf_amxbans_service_prefixes` (`id`, `name`, `color_hex`, `position`, `created_at`) VALUES
  (1, 'ADMIN DD2', '#dc2626', 1, UNIX_TIMESTAMP()),
  (2, 'OPIEKUN', '#7c3aed', 2, UNIX_TIMESTAMP()),
  (3, 'VIP', '#d97706', 3, UNIX_TIMESTAMP()),
  (4, 'SVIP', '#0891b2', 4, UNIX_TIMESTAMP());

CREATE TABLE IF NOT EXISTS `vf_amxbans_admin_links` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
