<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

final class AdminRepository
{
    /** @var array<string, string>|null */
    private ?array $settingsCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $activeAnnouncementsCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $prefixesCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $profileFieldsCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $navMenuCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $groupsCache = null;

    public function __construct(private readonly PDO $db)
    {
    }

    public function dashboardStats(): array
    {
        return [
            'members'   => (int) $this->db->query('SELECT COUNT(*) FROM vf_members')->fetchColumn(),
            'banned'    => (int) $this->db->query('SELECT COUNT(*) FROM vf_members WHERE is_banned = 1')->fetchColumn(),
            'forums'    => (int) $this->db->query('SELECT COUNT(*) FROM vf_forums')->fetchColumn(),
            'topics'    => (int) $this->db->query('SELECT COUNT(*) FROM vf_topics')->fetchColumn(),
            'posts'     => (int) $this->db->query('SELECT COUNT(*) FROM vf_posts')->fetchColumn(),
            'reactions' => (int) $this->db->query('SELECT COUNT(*) FROM vf_post_reactions')->fetchColumn(),
        ];
    }

    /** @return array<string, string> */
    public function settings(): array
    {
        if ($this->settingsCache !== null) {
            return $this->settingsCache;
        }
        try {
            $rows = $this->db->query('SELECT setting_key, setting_value FROM vf_settings')->fetchAll();
            $out = [];
            foreach ($rows as $r) {
                $out[(string) $r['setting_key']] = (string) $r['setting_value'];
            }
            $this->settingsCache = $out;
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public function saveSetting(string $key, string $value): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vf_settings (setting_key, setting_value, updated_at)
             VALUES (:k, :v, :at)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)'
        );
        $stmt->execute(['k' => $key, 'v' => $value, 'at' => time()]);
        $this->settingsCache = null;
        if ($key === 'nav_menu_json') {
            $this->navMenuCache = null;
        }
    }

    /** @param array<string, string|int|float|bool|null> $pairs */
    public function saveSettings(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            $k = trim((string) $key);
            if ($k === '') {
                continue;
            }
            $this->saveSetting($k, (string) ($value ?? ''));
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function defaultNavMenu(): array
    {
        return [
            [
                'id'         => 'nav-home',
                'label'          => 'Forum',
                'href'           => '/',
                'icon'           => 'forum',
                'visibility'     => 'all',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => '',
            ],
            [
                'id'             => 'nav-donations',
                'label'          => 'Dotacje',
                'href'           => '/donations',
                'icon'           => 'donations',
                'visibility'     => 'all',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => 'PayPal',
            ],
            [
                'id'             => 'nav-bans',
                'label'          => 'Bany CS 1.6',
                'href'           => '/bans',
                'icon'           => 'bans',
                'visibility'     => 'all',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => 'AMXBans',
            ],
            [
                'id'             => 'nav-activity',
                'label'          => 'Co nowego',
                'href'           => '/activity',
                'icon'           => 'activity',
                'visibility'     => 'all',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => 'Live',
            ],
            [
                'id'             => 'nav-members',
                'label'          => 'Użytkownicy',
                'href'           => '/members',
                'icon'           => 'members',
                'visibility'     => 'all',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => false,
                'badge'          => '',
            ],
            [
                'id'             => 'nav-mod',
                'label'          => 'ModCP',
                'href'           => '/mod',
                'icon'           => 'mod',
                'visibility'     => 'staff',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => '',
            ],
            [
                'id'             => 'nav-acp',
                'label'          => 'ACP',
                'href'           => '/admin',
                'icon'           => 'acp',
                'visibility'     => 'staff',
                'new_tab'        => false,
                'enabled'        => true,
                'show_on_mobile' => true,
                'badge'          => '',
            ],
        ];
    }

    private function inferNavIcon(string $href): string
    {
        $path = strtolower(trim($href));
        if ($path === '/' || $path === '/forum') return 'forum';
        if (str_starts_with($path, '/bans') || str_starts_with($path, '/amxbans')) return 'bans';
        if (str_starts_with($path, '/donations') || str_starts_with($path, '/dotacje')) return 'donations';
        if (str_starts_with($path, '/activity')) return 'activity';
        if (str_starts_with($path, '/members')) return 'members';
        if (str_starts_with($path, '/bookmarks')) return 'bookmarks';
        if (str_starts_with($path, '/mod')) return 'mod';
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/acp')) return 'acp';
        if (str_starts_with($path, '/migrate')) return 'migrator';
        return 'link';
    }

    /** @return array<int, array<string, mixed>> */
    public function navMenu(): array
    {
        if ($this->navMenuCache !== null) {
            return $this->navMenuCache;
        }
        $settings = $this->settings();
        $rawJson = (string) ($settings['nav_menu_json'] ?? '');
        if ($rawJson === '') {
            return $this->navMenuCache = $this->defaultNavMenu();
        }
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded) || $decoded === []) {
            return $this->navMenuCache = $this->defaultNavMenu();
        }
        $allowedIcons = ['forum', 'bans', 'donations', 'activity', 'members', 'bookmarks', 'mod', 'acp', 'migrator', 'star', 'trophy', 'heart', 'link'];
        $out = [];
        foreach ($decoded as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $href = trim((string) ($row['href'] ?? $row['url'] ?? '/'));
            if ($href === '' || !preg_match('#^(https?://|/|\#)#i', $href)) {
                $href = '/';
            }
            $vis = (string) ($row['visibility'] ?? 'all');
            if (!in_array($vis, ['all', 'members', 'guests', 'staff'], true)) {
                $vis = 'all';
            }
            $icon = (string) ($row['icon'] ?? '');
            if (!in_array($icon, $allowedIcons, true)) {
                $icon = $this->inferNavIcon($href);
            }
            $out[] = [
                'id'             => preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($row['id'] ?? '')) ?: ('nav-' . ($idx + 1)),
                'label'          => mb_substr($label, 0, 40),
                'href'           => mb_substr($href, 0, 220),
                'icon'           => $icon,
                'visibility'     => $vis,
                'new_tab'        => !empty($row['new_tab']),
                'enabled'        => !array_key_exists('enabled', $row) || !empty($row['enabled']),
                'show_on_mobile' => !array_key_exists('show_on_mobile', $row) || !empty($row['show_on_mobile']),
                'badge'          => mb_substr(trim((string) ($row['badge'] ?? '')), 0, 14),
            ];
        }
        return $this->navMenuCache = ($out !== [] ? $out : $this->defaultNavMenu());
    }

    /** @param array<int, array<string, mixed>> $items */
    public function saveNavMenu(array $items): void
    {
        $allowedIcons = ['forum', 'bans', 'donations', 'activity', 'members', 'bookmarks', 'mod', 'acp', 'migrator', 'star', 'trophy', 'heart', 'link'];
        $clean = [];
        foreach (array_values($items) as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $href = trim((string) ($row['href'] ?? $row['url'] ?? '/'));
            if ($href === '' || !preg_match('#^(https?://|/|\#)#i', $href)) {
                $href = '/';
            }
            $vis = (string) ($row['visibility'] ?? 'all');
            if (!in_array($vis, ['all', 'members', 'guests', 'staff'], true)) {
                $vis = 'all';
            }
            $icon = (string) ($row['icon'] ?? '');
            if (!in_array($icon, $allowedIcons, true)) {
                $icon = $this->inferNavIcon($href);
            }
            $clean[] = [
                'id'             => preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($row['id'] ?? '')) ?: ('nav-' . time() . '-' . $idx),
                'label'          => mb_substr($label, 0, 40),
                'href'           => mb_substr($href, 0, 220),
                'icon'           => $icon,
                'visibility'     => $vis,
                'new_tab'        => !empty($row['new_tab']),
                'enabled'        => !empty($row['enabled']),
                'show_on_mobile' => !empty($row['show_on_mobile']),
                'badge'          => mb_substr(trim((string) ($row['badge'] ?? '')), 0, 14),
            ];
            if (count($clean) >= 24) {
                break;
            }
        }
        $this->saveSetting('nav_menu_json', json_encode($clean, JSON_UNESCAPED_UNICODE) ?: '[]');
        $this->navMenuCache = null;
    }

    /** @return array<int, array<string, mixed>> */
    public function migrationLogs(int $limit = 10): array
    {
        $stmt = $this->db->prepare('SELECT * FROM vf_migration_logs ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function saveForum(
        ?int $id,
        ?int $parentId,
        bool $isCategory,
        string $name,
        string $description,
        string $seoTitle,
        string $seoDescription,
        int $position,
        string $redirectUrl = '',
        bool $isLocked = false,
        bool $allowPolls = true,
        bool $allowBestAnswer = true,
        bool $requireApproval = false
    ): int {
        $slug = $this->slugify($name);
        $depth = 0;
        $parentPath = '';

        if ($id !== null && $id > 0 && $parentId !== null && $parentId > 0) {
            if ($parentId === $id || $this->wouldCreateCycle($id, $parentId)) {
                $existingRow = $this->db->prepare('SELECT parent_id FROM vf_forums WHERE id = :id LIMIT 1');
                $existingRow->execute(['id' => $id]);
                $prevParent = $existingRow->fetchColumn();
                $parentId = $prevParent !== false && $prevParent !== null ? (int) $prevParent : null;
            }
        }

        if ($parentId !== null && $parentId > 0) {
            $pStmt = $this->db->prepare('SELECT materialized_path, depth FROM vf_forums WHERE id = :pid LIMIT 1');
            $pStmt->execute(['pid' => $parentId]);
            $parent = $pStmt->fetch();
            if ($parent) {
                $depth = (int) $parent['depth'] + 1;
                $parentPath = (string) $parent['materialized_path'];
            } else {
                $parentId = null;
            }
        } else {
            $parentId = null;
        }

        $safeRedirect = trim($redirectUrl);
        if ($safeRedirect !== '' && !preg_match('#^(https?://|/)#i', $safeRedirect)) {
            $safeRedirect = '';
        }

        if ($id !== null && $id > 0) {
            $path = $parentPath !== '' ? "{$parentPath}/{$id}" : (string) $id;
            $stmt = $this->db->prepare(
                'UPDATE vf_forums
                 SET parent_id = :pid, materialized_path = :path, depth = :depth, is_category = :cat,
                     name = :name, slug = :slug, description = :desc, seo_title = :stitle,
                     seo_description = :sdesc, position = :pos, redirect_url = :redir,
                     is_locked = :locked, allow_polls = :polls, allow_best_answer = :best,
                     require_approval = :req_app
                 WHERE id = :id'
            );
            $stmt->execute([
                'pid'     => $parentId,
                'path'    => $path,
                'depth'   => $depth,
                'cat'     => $isCategory ? 1 : 0,
                'name'    => $name,
                'slug'    => $slug,
                'desc'    => $description,
                'stitle'  => $seoTitle !== '' ? $seoTitle : null,
                'sdesc'   => $seoDescription !== '' ? $seoDescription : null,
                'pos'     => $position,
                'redir'   => $safeRedirect !== '' ? $safeRedirect : null,
                'locked'  => $isLocked ? 1 : 0,
                'polls'   => $allowPolls ? 1 : 0,
                'best'    => $allowBestAnswer ? 1 : 0,
                'req_app' => $requireApproval ? 1 : 0,
                'id'      => $id,
            ]);
            $this->recomputeAllForumPaths();
            return $id;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO vf_forums
             (parent_id, materialized_path, depth, is_category, name, slug, description, seo_title, seo_description, position,
              redirect_url, is_locked, allow_polls, allow_best_answer, require_approval)
             VALUES (:pid, "", :depth, :cat, :name, :slug, :desc, :stitle, :sdesc, :pos, :redir, :locked, :polls, :best, :req_app)'
        );
        $stmt->execute([
            'pid'     => $parentId,
            'depth'   => $depth,
            'cat'     => $isCategory ? 1 : 0,
            'name'    => $name,
            'slug'    => $slug,
            'desc'    => $description,
            'stitle'  => $seoTitle !== '' ? $seoTitle : null,
            'sdesc'   => $seoDescription !== '' ? $seoDescription : null,
            'pos'     => $position,
            'redir'   => $safeRedirect !== '' ? $safeRedirect : null,
            'locked'  => $isLocked ? 1 : 0,
            'polls'   => $allowPolls ? 1 : 0,
            'best'    => $allowBestAnswer ? 1 : 0,
            'req_app' => $requireApproval ? 1 : 0,
        ]);
        $newId = (int) $this->db->lastInsertId();
        $path = $parentPath !== '' ? "{$parentPath}/{$newId}" : (string) $newId;
        $this->db->prepare('UPDATE vf_forums SET materialized_path = :path WHERE id = :id')
            ->execute(['path' => $path, 'id' => $newId]);

        return $newId;
    }

    public function reorderForum(int $id, string $direction): void
    {
        $rowStmt = $this->db->prepare('SELECT id, parent_id, position FROM vf_forums WHERE id = :id LIMIT 1');
        $rowStmt->execute(['id' => $id]);
        $target = $rowStmt->fetch();
        if (!$target) {
            return;
        }

        $parentId = $target['parent_id'] !== null ? (int) $target['parent_id'] : null;
        if ($parentId === null) {
            $sibStmt = $this->db->query('SELECT id, position FROM vf_forums WHERE parent_id IS NULL ORDER BY position ASC, id ASC');
        } else {
            $sibStmt = $this->db->prepare('SELECT id, position FROM vf_forums WHERE parent_id = :pid ORDER BY position ASC, id ASC');
            $sibStmt->execute(['pid' => $parentId]);
        }
        $siblings = $sibStmt->fetchAll();
        $idx = null;
        foreach ($siblings as $i => $s) {
            if ((int) $s['id'] === $id) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            return;
        }

        $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (!isset($siblings[$swapIdx])) {
            return;
        }

        $tmp = $siblings[$idx];
        $siblings[$idx] = $siblings[$swapIdx];
        $siblings[$swapIdx] = $tmp;

        $upd = $this->db->prepare('UPDATE vf_forums SET position = :pos WHERE id = :id');
        foreach ($siblings as $pos => $s) {
            $upd->execute(['pos' => $pos + 1, 'id' => (int) $s['id']]);
        }
    }

    public function moveForumParent(int $id, ?int $newParentId): bool
    {
        $rowStmt = $this->db->prepare('SELECT id, parent_id FROM vf_forums WHERE id = :id LIMIT 1');
        $rowStmt->execute(['id' => $id]);
        $target = $rowStmt->fetch();
        if (!$target) {
            return false;
        }
        $cleanParent = ($newParentId !== null && $newParentId > 0) ? $newParentId : null;
        if ($cleanParent !== null) {
            if ($cleanParent === $id || $this->wouldCreateCycle($id, $cleanParent)) {
                return false;
            }
            $chk = $this->db->prepare('SELECT id FROM vf_forums WHERE id = :pid LIMIT 1');
            $chk->execute(['pid' => $cleanParent]);
            if (!$chk->fetch()) {
                return false;
            }
        }
        if ($cleanParent === null) {
            $maxPos = (int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_forums WHERE parent_id IS NULL')->fetchColumn();
        } else {
            $posStmt = $this->db->prepare('SELECT COALESCE(MAX(position), 0) FROM vf_forums WHERE parent_id = :pid');
            $posStmt->execute(['pid' => $cleanParent]);
            $maxPos = (int) $posStmt->fetchColumn();
        }
        $upd = $this->db->prepare('UPDATE vf_forums SET parent_id = :pid, position = :pos WHERE id = :id');
        $upd->execute([
            'pid' => $cleanParent,
            'pos' => $maxPos + 1,
            'id'  => $id,
        ]);
        $this->recomputeAllForumPaths();
        return true;
    }

    public function toggleForumLock(int $id): ?bool
    {
        $stmt = $this->db->prepare('SELECT is_locked FROM vf_forums WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $val = $stmt->fetchColumn();
        if ($val === false) {
            return null;
        }
        $next = ((int) $val === 1) ? 0 : 1;
        $this->db->prepare('UPDATE vf_forums SET is_locked = :locked WHERE id = :id')
            ->execute(['locked' => $next, 'id' => $id]);
        return $next === 1;
    }

    /**
     * @return array{deleted: bool, forum_name: string, moved_topics: int, reparented_children: int, target_name: string}
     */
    public function deleteForum(int $id, int $targetForumId = 0): array
    {
        $stmt = $this->db->prepare('SELECT id, name, parent_id, is_category FROM vf_forums WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $forum = $stmt->fetch();
        if (!$forum) {
            return [
                'deleted'             => false,
                'forum_name'          => '',
                'moved_topics'        => 0,
                'reparented_children' => 0,
                'target_name'         => '',
            ];
        }

        $forumName = (string) ($forum['name'] ?? ('#' . $id));
        $parentId = $forum['parent_id'] !== null ? (int) $forum['parent_id'] : null;
        $movedTopics = 0;
        $reparentedChildren = 0;
        $targetName = '';

        // Validate target forum if topic migration requested
        $validTargetId = 0;
        if ($targetForumId > 0 && $targetForumId !== $id) {
            $tStmt = $this->db->prepare('SELECT id, name, is_category FROM vf_forums WHERE id = :tid LIMIT 1');
            $tStmt->execute(['tid' => $targetForumId]);
            $targetRow = $tStmt->fetch();
            if ($targetRow && (int) ($targetRow['is_category'] ?? 0) === 0) {
                $validTargetId = (int) $targetRow['id'];
                $targetName = (string) ($targetRow['name'] ?? ('#' . $validTargetId));
            }
        }

        $safeDeleteByIds = function (string $sql, array $ids): void {
            if ($ids === []) {
                return;
            }
            try {
                $this->db->prepare($sql)->execute($ids);
            } catch (\Throwable) {
                // Table or column may not exist on older installations
            }
        };

        try {
            $this->db->beginTransaction();

            // Check if this forum has any direct topics
            $directTopicCount = 0;
            try {
                $tcStmt = $this->db->prepare('SELECT COUNT(*) FROM vf_topics WHERE forum_id = :fid');
                $tcStmt->execute(['fid' => $id]);
                $directTopicCount = (int) $tcStmt->fetchColumn();
            } catch (\Throwable) {
                $directTopicCount = 0;
            }

            // Preserve children if migrating topics OR if explicitly moving/reparenting an empty category/forum
            if ($validTargetId > 0 || ($targetForumId === -1 && $directTopicCount === 0)) {
                $childStmt = $this->db->prepare('UPDATE vf_forums SET parent_id = :new_parent WHERE parent_id = :old_id');
                $childStmt->execute(['new_parent' => $parentId, 'old_id' => $id]);
                $reparentedChildren = $childStmt->rowCount();

                if ($validTargetId > 0 && $directTopicCount > 0) {
                    $moveStmt = $this->db->prepare('UPDATE vf_topics SET forum_id = :target WHERE forum_id = :src');
                    $moveStmt->execute(['target' => $validTargetId, 'src' => $id]);
                    $movedTopics = $moveStmt->rowCount();
                    $this->recalculateForumCounters($validTargetId);
                }

                $safeDeleteByIds('DELETE FROM vf_forum_permissions WHERE forum_id = ?', [$id]);
                $this->db->prepare('DELETE FROM vf_forums WHERE id = :id')->execute(['id' => $id]);
            } else {
                // Purge mode: collect forum and all descendant forums safely
                $allRows = $this->db->query('SELECT id, parent_id FROM vf_forums')->fetchAll();
                $removeIds = [$id];
                $changed = true;
                while ($changed) {
                    $changed = false;
                    foreach ($allRows as $r) {
                        $rid = (int) $r['id'];
                        $pid = $r['parent_id'] !== null ? (int) $r['parent_id'] : null;
                        if ($pid !== null && in_array($pid, $removeIds, true) && !in_array($rid, $removeIds, true)) {
                            $removeIds[] = $rid;
                            $changed = true;
                        }
                    }
                }
                $ph = implode(',', array_fill(0, count($removeIds), '?'));
                $tIdsStmt = $this->db->prepare("SELECT id FROM vf_topics WHERE forum_id IN ({$ph})");
                $tIdsStmt->execute($removeIds);
                $topicIds = array_map('intval', $tIdsStmt->fetchAll(PDO::FETCH_COLUMN));

                if ($topicIds !== []) {
                    $tph = implode(',', array_fill(0, count($topicIds), '?'));
                    $pIdsStmt = $this->db->prepare("SELECT id FROM vf_posts WHERE topic_id IN ({$tph})");
                    $pIdsStmt->execute($topicIds);
                    $postIds = array_map('intval', $pIdsStmt->fetchAll(PDO::FETCH_COLUMN));

                    if ($postIds !== []) {
                        $pph = implode(',', array_fill(0, count($postIds), '?'));
                        $safeDeleteByIds("DELETE FROM vf_post_reactions WHERE post_id IN ({$pph})", $postIds);
                        $safeDeleteByIds("DELETE FROM vf_attachments WHERE post_id IN ({$pph})", $postIds);
                        $safeDeleteByIds("DELETE FROM vf_reports WHERE post_id IN ({$pph})", $postIds);
                        $safeDeleteByIds("DELETE FROM vf_notifications WHERE post_id IN ({$pph})", $postIds);
                    }

                    $safeDeleteByIds("DELETE FROM vf_notifications WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_topic_follows WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_bookmarks WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_topic_reads WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_topic_tags WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_reports WHERE topic_id IN ({$tph})", $topicIds);
                    $safeDeleteByIds("DELETE FROM vf_polls WHERE topic_id IN ({$tph})", $topicIds);

                    $this->db->prepare("DELETE FROM vf_posts WHERE topic_id IN ({$tph})")->execute($topicIds);
                    $this->db->prepare("DELETE FROM vf_topics WHERE id IN ({$tph})")->execute($topicIds);
                }

                // Detach self-referencing parent_id inside the batch before deleting vf_forums rows
                $this->db->prepare("UPDATE vf_forums SET parent_id = NULL WHERE id IN ({$ph})")->execute($removeIds);
                $safeDeleteByIds("DELETE FROM vf_forum_permissions WHERE forum_id IN ({$ph})", $removeIds);
                $this->db->prepare("DELETE FROM vf_forums WHERE id IN ({$ph})")->execute($removeIds);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $this->recomputeAllForumPaths();

        return [
            'deleted'             => true,
            'forum_name'          => $forumName,
            'moved_topics'        => $movedTopics,
            'reparented_children' => $reparentedChildren,
            'target_name'         => $targetName,
        ];
    }

    private function recalculateForumCounters(int $forumId): void
    {
        $tStmt = $this->db->prepare(
            'SELECT COUNT(*) AS tc, COALESCE(SUM(posts_count), 0) AS pc
             FROM vf_topics
             WHERE forum_id = :fid AND is_hidden = 0'
        );
        $tStmt->execute(['fid' => $forumId]);
        $agg = $tStmt->fetch() ?: ['tc' => 0, 'pc' => 0];

        $lastStmt = $this->db->prepare(
            'SELECT id, last_post_at
             FROM vf_topics
             WHERE forum_id = :fid AND is_hidden = 0
             ORDER BY last_post_at DESC, id DESC
             LIMIT 1'
        );
        $lastStmt->execute(['fid' => $forumId]);
        $last = $lastStmt->fetch();

        $upd = $this->db->prepare(
            'UPDATE vf_forums
             SET topics_count = :tc,
                 posts_count = :pc,
                 last_topic_id = :ltid,
                 last_post_at = :lpat
             WHERE id = :fid'
        );
        $upd->execute([
            'tc'   => (int) ($agg['tc'] ?? 0),
            'pc'   => (int) ($agg['pc'] ?? 0),
            'ltid' => $last ? (int) $last['id'] : null,
            'lpat' => $last && !empty($last['last_post_at']) ? (int) $last['last_post_at'] : null,
            'fid'  => $forumId,
        ]);
    }

    private function wouldCreateCycle(int $forumId, int $candidateParentId): bool
    {
        $rows = $this->db->query('SELECT id, parent_id FROM vf_forums')->fetchAll();
        $parentMap = [];
        foreach ($rows as $r) {
            $parentMap[(int) $r['id']] = $r['parent_id'] !== null ? (int) $r['parent_id'] : null;
        }
        $curr = $candidateParentId;
        $guard = 0;
        while ($curr !== null && $guard < 32) {
            if ($curr === $forumId) {
                return true;
            }
            $curr = $parentMap[$curr] ?? null;
            $guard++;
        }
        return false;
    }

    private function recomputeAllForumPaths(): void
    {
        $rows = $this->db->query('SELECT id, parent_id FROM vf_forums')->fetchAll();
        $parentMap = [];
        foreach ($rows as $r) {
            $parentMap[(int) $r['id']] = $r['parent_id'] !== null ? (int) $r['parent_id'] : null;
        }
        $upd = $this->db->prepare('UPDATE vf_forums SET materialized_path = :path, depth = :depth WHERE id = :id');
        foreach (array_keys($parentMap) as $fid) {
            $chain = [];
            $curr = $fid;
            $visited = [];
            while ($curr !== null && !isset($visited[$curr]) && isset($parentMap[$curr]) && count($chain) < 16) {
                $visited[$curr] = true;
                array_unshift($chain, (string) $curr);
                $curr = $parentMap[$curr];
            }
            $upd->execute([
                'path'  => implode('/', $chain),
                'depth' => max(0, count($chain) - 1),
                'id'    => $fid,
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listMembers(string $query = '', int $limit = 50, string $filter = 'all'): array
    {
        $where = [];
        $params = [];
        if ($query !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
            $where[] = '(m.username LIKE :q1 OR m.email LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($filter === 'staff') {
            $where[] = '(g.is_admin = 1 OR g.is_moderator = 1)';
        } elseif ($filter === 'warned') {
            $where[] = 'm.warning_points > 0';
        } elseif ($filter === 'banned') {
            $where[] = 'm.is_banned = 1';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare(
            "SELECT m.*, g.name AS group_name, g.color_hex,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                    g.is_admin AS group_is_admin, g.is_moderator AS group_is_moderator
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id{$whereSql}
             ORDER BY m.id DESC
             LIMIT :limit"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array{all: int, staff: int, warned: int, banned: int} */
    public function memberStatusCounts(): array
    {
        return [
            'all'    => (int) $this->db->query('SELECT COUNT(*) FROM vf_members')->fetchColumn(),
            'staff'  => (int) $this->db->query('SELECT COUNT(*) FROM vf_members m INNER JOIN vf_groups g ON g.id = m.primary_group_id WHERE g.is_admin = 1 OR g.is_moderator = 1')->fetchColumn(),
            'warned' => (int) $this->db->query('SELECT COUNT(*) FROM vf_members WHERE warning_points > 0')->fetchColumn(),
            'banned' => (int) $this->db->query('SELECT COUNT(*) FROM vf_members WHERE is_banned = 1')->fetchColumn(),
        ];
    }

    public function findMemberById(int $memberId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vf_members WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $memberId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findMemberByUsernameExact(string $username): ?array
    {
        $clean = trim($username);
        if ($clean === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT m.id, m.username, m.slug, m.avatar_url, g.name AS group_name, g.color_hex
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE LOWER(m.username) = LOWER(:u)
             LIMIT 1'
        );
        $stmt->execute(['u' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findMembersBriefByIds(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($clean === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.avatar_url, g.name AS group_name, g.color_hex,
                    g.is_admin AS group_is_admin, g.is_moderator AS group_is_moderator
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id IN ({$placeholders})"
        );
        $stmt->execute($clean);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id']] = $row;
        }
        return $map;
    }

    /**
     * @param array<int, int> $secondaryGroupIds
     * @param array<string, string>|null $customFields
     */
    public function updateMemberAdvanced(
        int $memberId,
        string $username,
        string $email,
        int $groupId,
        array $secondaryGroupIds,
        string $memberTitle,
        string $avatarUrl,
        string $bio,
        string $signature,
        int $postsCount,
        int $reputationPoints,
        int $warningPoints,
        bool $isBanned,
        string $banReason,
        ?int $bannedUntil,
        ?string $newPlainPassword = null,
        ?array $customFields = null,
        ?string $coverUrl = null,
        ?string $musicUrl = null
    ): void {
        $sql = 'UPDATE vf_members
                SET username = :uname, slug = :slug, email = :email,
                    primary_group_id = :gid, secondary_group_ids = :sgids,
                    member_title = :title, avatar_url = :avatar, bio = :bio, signature = :sig,
                    posts_count = :posts, reputation_points = :rep, warning_points = :warn,
                    is_banned = :banned, ban_reason = :breason, banned_until = :buntil';

        $params = [
            'uname'   => $username,
            'slug'    => $this->slugify($username),
            'email'   => $email,
            'gid'     => $groupId,
            'sgids'   => json_encode(array_values(array_unique(array_map('intval', $secondaryGroupIds)))),
            'title'   => $memberTitle !== '' ? $memberTitle : null,
            'avatar'  => $avatarUrl !== '' ? $avatarUrl : null,
            'bio'     => $bio !== '' ? $bio : null,
            'sig'     => $signature !== '' ? $signature : null,
            'posts'   => max(0, $postsCount),
            'rep'     => $reputationPoints,
            'warn'    => max(0, min(10, $warningPoints)),
            'banned'  => $isBanned ? 1 : 0,
            'breason' => $isBanned && $banReason !== '' ? $banReason : null,
            'buntil'  => $isBanned ? $bannedUntil : null,
            'id'      => $memberId,
        ];

        if ($coverUrl !== null) {
            $sql .= ', cover_url = :cover';
            $params['cover'] = trim($coverUrl) !== '' ? mb_substr(trim($coverUrl), 0, 500) : null;
        }
        if ($musicUrl !== null) {
            $sql .= ', music_url = :music';
            $params['music'] = trim($musicUrl) !== '' ? mb_substr(trim($musicUrl), 0, 500) : null;
        }

        if ($customFields !== null) {
            $cleanFields = [];
            foreach ($customFields as $k => $v) {
                $key = preg_replace('/[^a-z0-9_]+/i', '', (string) $k) ?? '';
                $val = trim(mb_substr((string) $v, 0, 200));
                if ($key !== '' && $val !== '') {
                    $cleanFields[$key] = $val;
                }
            }
            $sql .= ', custom_fields = :cfields';
            $params['cfields'] = $cleanFields !== [] ? json_encode($cleanFields, JSON_UNESCAPED_UNICODE) : null;
        }

        if ($newPlainPassword !== null && $newPlainPassword !== '') {
            $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
            $algoName = defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
            $sql .= ', password_hash = :phash, legacy_salt = NULL, legacy_algo = "' . $algoName . '"';
            $params['phash'] = password_hash($newPlainPassword, $algo);
        }

        $sql .= ' WHERE id = :id';
        $this->db->prepare($sql)->execute($params);
    }

    public function createMember(
        string $username,
        string $email,
        string $plainPassword,
        int $groupId,
        string $memberTitle
    ): int {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $algoName = defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
        $stmt = $this->db->prepare(
            'INSERT INTO vf_members (username, slug, email, password_hash, legacy_algo, primary_group_id, member_title, joined_at)
             VALUES (:uname, :slug, :email, :phash, :algo, :gid, :title, :joined)'
        );
        $stmt->execute([
            'uname'  => $username,
            'slug'   => $this->slugify($username),
            'email'  => $email,
            'phash'  => password_hash($plainPassword, $algo),
            'algo'   => $algoName,
            'gid'    => $groupId,
            'title'  => $memberTitle !== '' ? $memberTitle : null,
            'joined' => time(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function listGroups(): array
    {
        if ($this->groupsCache !== null) {
            return $this->groupsCache;
        }
        try {
            return $this->groupsCache = $this->db->query('SELECT * FROM vf_groups ORDER BY legend_order ASC, id ASC')->fetchAll();
        } catch (\Throwable) {
            return $this->groupsCache = $this->db->query('SELECT * FROM vf_groups ORDER BY id ASC')->fetchAll();
        }
    }

    public function saveGroup(
        ?int $id,
        string $name,
        string $colorHex,
        bool $isAdmin,
        bool $isModerator,
        bool $canPost,
        string $description = '',
        string $prefixHtml = '',
        string $suffixHtml = '',
        bool $canCreatePolls = true,
        bool $canEditOwn = true,
        bool $canReport = true,
        bool $bypassFlood = false,
        int $floodSeconds = 30,
        bool $showInLegend = true,
        bool $canSetProfileCover = false,
        bool $canSetProfileMusic = false,
        bool $canUseChat = true,
        bool $canModerateChat = false,
        ?int $parentGroupId = null,
        int $dailyReactionLimit = 0
    ): int {
        $safeColor = preg_match('/^#[0-9a-fA-F]{6}$/', trim($colorHex)) === 1 ? trim($colorHex) : '#475569';
        $safeParentId = ($parentGroupId !== null && $parentGroupId > 0) ? $parentGroupId : null;
        if ($safeParentId !== null && $id !== null && $id > 0) {
            if ($safeParentId === $id || $this->wouldCreateGroupCycle($id, $safeParentId)) {
                $safeParentId = null;
            }
        }
        $safeDailyReactionLimit = max(0, min(10000, $dailyReactionLimit));

        if ($id !== null && $id > 0) {
            $this->db->prepare(
                'UPDATE vf_groups
                 SET name = :name, description = :descr, prefix_html = :prefix, suffix_html = :suffix,
                     color_hex = :color, show_in_legend = :legend, parent_group_id = :parent_gid,
                     is_admin = :admin, is_moderator = :mod, can_post = :post,
                     can_create_polls = :polls, can_edit_own = :edit, can_report = :report,
                     can_set_profile_cover = :cover, can_set_profile_music = :music,
                     can_use_chat = :chat_use, can_moderate_chat = :chat_mod,
                     bypass_flood = :bflood, flood_seconds = :fsec, daily_reaction_limit = :drlimit
                 WHERE id = :id'
            )->execute([
                'name'       => $name,
                'descr'      => $description !== '' ? $description : null,
                'prefix'     => $prefixHtml,
                'suffix'     => $suffixHtml,
                'color'      => $safeColor,
                'legend'     => $showInLegend ? 1 : 0,
                'parent_gid' => $safeParentId,
                'admin'      => $isAdmin ? 1 : 0,
                'mod'        => $isModerator ? 1 : 0,
                'post'       => $canPost ? 1 : 0,
                'polls'      => $canCreatePolls ? 1 : 0,
                'edit'       => $canEditOwn ? 1 : 0,
                'report'     => $canReport ? 1 : 0,
                'cover'      => $canSetProfileCover ? 1 : 0,
                'music'      => $canSetProfileMusic ? 1 : 0,
                'chat_use'   => $canUseChat ? 1 : 0,
                'chat_mod'   => $canModerateChat ? 1 : 0,
                'bflood'     => $bypassFlood ? 1 : 0,
                'fsec'       => max(0, $floodSeconds),
                'drlimit'    => $safeDailyReactionLimit,
                'id'         => $id,
            ]);
            $this->groupsCache = null;
            return $id;
        }

        $this->db->prepare(
            'INSERT INTO vf_groups
             (name, description, prefix_html, suffix_html, color_hex, show_in_legend, parent_group_id, is_admin, is_moderator, can_post,
              can_create_polls, can_edit_own, can_report, can_set_profile_cover, can_set_profile_music,
              can_use_chat, can_moderate_chat, bypass_flood, flood_seconds, daily_reaction_limit, created_at)
             VALUES (:name, :descr, :prefix, :suffix, :color, :legend, :parent_gid, :admin, :mod, :post, :polls, :edit, :report, :cover, :music, :chat_use, :chat_mod, :bflood, :fsec, :drlimit, :at)'
        )->execute([
            'name'       => $name,
            'descr'      => $description !== '' ? $description : null,
            'prefix'     => $prefixHtml,
            'suffix'     => $suffixHtml,
            'color'      => $safeColor,
            'legend'     => $showInLegend ? 1 : 0,
            'parent_gid' => $safeParentId,
            'admin'      => $isAdmin ? 1 : 0,
            'mod'        => $isModerator ? 1 : 0,
            'post'       => $canPost ? 1 : 0,
            'polls'      => $canCreatePolls ? 1 : 0,
            'edit'       => $canEditOwn ? 1 : 0,
            'report'     => $canReport ? 1 : 0,
            'cover'      => $canSetProfileCover ? 1 : 0,
            'music'      => $canSetProfileMusic ? 1 : 0,
            'chat_use'   => $canUseChat ? 1 : 0,
            'chat_mod'   => $canModerateChat ? 1 : 0,
            'bflood'     => $bypassFlood ? 1 : 0,
            'fsec'       => max(0, $floodSeconds),
            'drlimit'    => $safeDailyReactionLimit,
            'at'         => time(),
        ]);
        $this->groupsCache = null;
        return (int) $this->db->lastInsertId();
    }

    private function wouldCreateGroupCycle(int $groupId, int $candidateParentId): bool
    {
        $all = $this->listGroups();
        $parentMap = [];
        foreach ($all as $g) {
            $parentMap[(int) $g['id']] = isset($g['parent_group_id']) && $g['parent_group_id'] !== null
                ? (int) $g['parent_group_id']
                : null;
        }
        $cursor = $candidateParentId;
        $visited = [$groupId => true];
        $guard = 0;
        while ($cursor !== null && $guard < 64) {
            if (isset($visited[$cursor])) {
                return true;
            }
            $visited[$cursor] = true;
            $cursor = $parentMap[$cursor] ?? null;
            $guard++;
        }
        return false;
    }

    /**
     * Zbiorcza aktualizacja kolejności, widoczności i hierarchii grup w Legendzie grup (z walidacją cykli).
     *
     * @param array<int, array{id: int, legend_order: int, show_in_legend: bool, parent_group_id: ?int}> $rows
     */
    public function saveGroupLegendBulk(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $existing = [];
        foreach ($this->listGroups() as $g) {
            $existing[(int) $g['id']] = $g;
        }

        // Budujemy docelową mapę rodziców i eliminujemy cykle przed zapisem
        $proposedParents = [];
        foreach ($existing as $gid => $g) {
            $proposedParents[$gid] = isset($g['parent_group_id']) && $g['parent_group_id'] !== null
                ? (int) $g['parent_group_id']
                : null;
        }

        $sanitized = [];
        foreach ($rows as $row) {
            $gid = (int) ($row['id'] ?? 0);
            if ($gid <= 0 || !isset($existing[$gid])) {
                continue;
            }
            $order = max(0, min(9999, (int) ($row['legend_order'] ?? 0)));
            $show = !empty($row['show_in_legend']);
            $parentRaw = isset($row['parent_group_id']) && (int) $row['parent_group_id'] > 0
                ? (int) $row['parent_group_id']
                : null;
            if ($parentRaw === $gid || ($parentRaw !== null && !isset($existing[$parentRaw]))) {
                $parentRaw = null;
            }
            $proposedParents[$gid] = $parentRaw;
            $sanitized[$gid] = [
                'id'              => $gid,
                'legend_order'    => $order,
                'show_in_legend'  => $show ? 1 : 0,
                'parent_group_id' => $parentRaw,
            ];
        }

        // Walidacja cykli w docelowym grafie rodziców
        foreach ($sanitized as $gid => &$item) {
            $cursor = $item['parent_group_id'];
            $visited = [$gid => true];
            $guard = 0;
            while ($cursor !== null && $guard < 64) {
                if (isset($visited[$cursor])) {
                    $item['parent_group_id'] = null;
                    $proposedParents[$gid] = null;
                    break;
                }
                $visited[$cursor] = true;
                $cursor = $proposedParents[$cursor] ?? null;
                $guard++;
            }
        }
        unset($item);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE vf_groups
                 SET legend_order = :ord, show_in_legend = :show, parent_group_id = :pid
                 WHERE id = :id'
            );
            foreach ($sanitized as $item) {
                $stmt->execute([
                    'ord'  => $item['legend_order'],
                    'show' => $item['show_in_legend'],
                    'pid'  => $item['parent_group_id'],
                    'id'   => $item['id'],
                ]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        $this->groupsCache = null;
    }

    /**
     * @param array{
     *   acp_modules: string[],
     *   can_use_chat: bool,
     *   can_edit_own_chat: bool,
     *   can_edit_any_chat: bool,
     *   can_delete_own_chat: bool,
     *   can_delete_any_chat: bool,
     *   can_ban_chat: bool,
     *   can_unban_chat: bool,
     *   can_pin_chat: bool,
     *   can_add_mod_note: bool,
     *   can_edit_mod_note: bool,
     *   can_delete_mod_note: bool
     * } $data
     */
    public function saveGroupGranularPermissions(int $groupId, array $data): void
    {
        $canModerateChat = !empty($data['can_edit_any_chat'])
            || !empty($data['can_delete_any_chat'])
            || !empty($data['can_ban_chat'])
            || !empty($data['can_unban_chat'])
            || !empty($data['can_pin_chat']);

        $modulesJson = json_encode(array_values(array_unique($data['acp_modules'] ?? [])), JSON_UNESCAPED_UNICODE);

        $this->db->prepare(
            'UPDATE vf_groups
             SET acp_modules = :mods,
                 can_use_chat = :use_chat,
                 can_moderate_chat = :mod_chat,
                 can_edit_own_chat = :edit_own,
                 can_edit_any_chat = :edit_any,
                 can_delete_own_chat = :del_own,
                 can_delete_any_chat = :del_any,
                 can_ban_chat = :ban_chat,
                 can_unban_chat = :unban_chat,
                 can_pin_chat = :pin_chat,
                 can_add_mod_note = :add_note,
                 can_edit_mod_note = :edit_note,
                 can_delete_mod_note = :del_note,
                 can_manage_amxbans = :amxbans
             WHERE id = :id'
        )->execute([
            'mods'       => $modulesJson ?: '[]',
            'use_chat'   => !empty($data['can_use_chat']) ? 1 : 0,
            'mod_chat'   => $canModerateChat ? 1 : 0,
            'edit_own'   => !empty($data['can_edit_own_chat']) ? 1 : 0,
            'edit_any'   => !empty($data['can_edit_any_chat']) ? 1 : 0,
            'del_own'    => !empty($data['can_delete_own_chat']) ? 1 : 0,
            'del_any'    => !empty($data['can_delete_any_chat']) ? 1 : 0,
            'ban_chat'   => !empty($data['can_ban_chat']) ? 1 : 0,
            'unban_chat' => !empty($data['can_unban_chat']) ? 1 : 0,
            'pin_chat'   => !empty($data['can_pin_chat']) ? 1 : 0,
            'add_note'   => !empty($data['can_add_mod_note']) ? 1 : 0,
            'edit_note'  => !empty($data['can_edit_mod_note']) ? 1 : 0,
            'del_note'   => !empty($data['can_delete_mod_note']) ? 1 : 0,
            'amxbans'    => !empty($data['can_manage_amxbans']) ? 1 : 0,
            'id'         => $groupId,
        ]);
        $this->groupsCache = null;
    }

    /** @return array<int, array<int, array<string, mixed>>> */
    public function permissionsMatrix(): array
    {
        $rows = $this->db->query('SELECT * FROM vf_forum_permissions')->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['forum_id']][(int) $r['group_id']] = $r;
        }
        return $out;
    }

    /**
     * @param array<int, array{can_view: bool, can_read: bool, can_create_topic: bool, can_reply: bool, can_moderate: bool}> $permsByGroup
     */
    public function saveForumPermissions(int $forumId, array $permsByGroup, bool $cascadeChildren = false): void
    {
        $targetForumIds = [$forumId];
        if ($cascadeChildren) {
            $fStmt = $this->db->prepare('SELECT materialized_path FROM vf_forums WHERE id = :id LIMIT 1');
            $fStmt->execute(['id' => $forumId]);
            $path = (string) ($fStmt->fetchColumn() ?: $forumId);
            $cStmt = $this->db->prepare('SELECT id FROM vf_forums WHERE materialized_path LIKE :prefix');
            $cStmt->execute(['prefix' => $path . '/%']);
            foreach ($cStmt->fetchAll() as $c) {
                $targetForumIds[] = (int) $c['id'];
            }
        }

        $upsert = $this->db->prepare(
            'INSERT INTO vf_forum_permissions
             (forum_id, group_id, can_view, can_read, can_create_topic, can_reply, can_moderate)
             VALUES (:fid, :gid, :v, :r, :t, :rep, :mod)
             ON DUPLICATE KEY UPDATE
               can_view = VALUES(can_view),
               can_read = VALUES(can_read),
               can_create_topic = VALUES(can_create_topic),
               can_reply = VALUES(can_reply),
               can_moderate = VALUES(can_moderate)'
        );

        $this->db->beginTransaction();
        try {
            foreach (array_unique($targetForumIds) as $fid) {
                foreach ($permsByGroup as $gid => $p) {
                    $upsert->execute([
                        'fid' => $fid,
                        'gid' => (int) $gid,
                        'v'   => !empty($p['can_view']) ? 1 : 0,
                        'r'   => !empty($p['can_read']) ? 1 : 0,
                        't'   => !empty($p['can_create_topic']) ? 1 : 0,
                        'rep' => !empty($p['can_reply']) ? 1 : 0,
                        'mod' => !empty($p['can_moderate']) ? 1 : 0,
                    ]);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<int, array{can_view: bool, can_read: bool, can_create_topic: bool, can_reply: bool, can_moderate: bool}> $permsByForum
     */
    public function saveGroupPermissionsMatrix(int $groupId, array $permsByForum, bool $cascadeModeration = true): void
    {
        $allForums = $this->db->query('SELECT id, materialized_path FROM vf_forums')->fetchAll();
        $pathMap = [];
        foreach ($allForums as $f) {
            $pathMap[(int) $f['id']] = (string) $f['materialized_path'];
        }

        if ($cascadeModeration) {
            foreach ($permsByForum as $fid => $perm) {
                if (!empty($perm['can_moderate']) && isset($pathMap[$fid])) {
                    $prefix = $pathMap[$fid] . '/';
                    foreach ($pathMap as $candId => $candPath) {
                        if ($candId !== $fid && str_starts_with($candPath, $prefix)) {
                            if (!isset($permsByForum[$candId])) {
                                $permsByForum[$candId] = [
                                    'can_view'         => true,
                                    'can_read'         => true,
                                    'can_create_topic' => true,
                                    'can_reply'        => true,
                                    'can_moderate'     => true,
                                ];
                            } else {
                                $permsByForum[$candId]['can_moderate'] = true;
                            }
                        }
                    }
                }
            }
        }

        $upsert = $this->db->prepare(
            'INSERT INTO vf_forum_permissions
             (forum_id, group_id, can_view, can_read, can_create_topic, can_reply, can_moderate)
             VALUES (:fid, :gid, :v, :r, :t, :rep, :mod)
             ON DUPLICATE KEY UPDATE
               can_view = VALUES(can_view),
               can_read = VALUES(can_read),
               can_create_topic = VALUES(can_create_topic),
               can_reply = VALUES(can_reply),
               can_moderate = VALUES(can_moderate)'
        );

        $this->db->beginTransaction();
        try {
            foreach ($permsByForum as $fid => $p) {
                $upsert->execute([
                    'fid' => (int) $fid,
                    'gid' => $groupId,
                    'v'   => !empty($p['can_view']) ? 1 : 0,
                    'r'   => !empty($p['can_read']) ? 1 : 0,
                    't'   => !empty($p['can_create_topic']) ? 1 : 0,
                    'rep' => !empty($p['can_reply']) ? 1 : 0,
                    'mod' => !empty($p['can_moderate']) ? 1 : 0,
                ]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Kopiuje pełną macierz uprawnień dostępu do działów ze źródłowej grupy na docelową.
     * Zwraca liczbę zaktualizowanych działów.
     */
    public function copyGroupPermissions(int $sourceGroupId, int $targetGroupId): int
    {
        if ($sourceGroupId <= 0 || $targetGroupId <= 0 || $sourceGroupId === $targetGroupId) {
            return 0;
        }

        $srcGroupStmt = $this->db->prepare(
            'SELECT id, is_admin, is_moderator, can_post FROM vf_groups WHERE id = :id LIMIT 1'
        );
        $srcGroupStmt->execute(['id' => $sourceGroupId]);
        $srcGroup = $srcGroupStmt->fetch();
        if (!$srcGroup) {
            return 0;
        }

        $defaultCanPost = (int) ($srcGroup['can_post'] ?? 1) === 1;
        $defaultCanMod = (int) ($srcGroup['is_admin'] ?? 0) === 1 || (int) ($srcGroup['is_moderator'] ?? 0) === 1;

        $forumIds = array_map('intval', $this->db->query('SELECT id FROM vf_forums')->fetchAll(PDO::FETCH_COLUMN));
        if ($forumIds === []) {
            return 0;
        }

        $srcStmt = $this->db->prepare(
            'SELECT forum_id, can_view, can_read, can_create_topic, can_reply, can_moderate
             FROM vf_forum_permissions
             WHERE group_id = :gid'
        );
        $srcStmt->execute(['gid' => $sourceGroupId]);
        $srcMap = [];
        while ($row = $srcStmt->fetch()) {
            $srcMap[(int) $row['forum_id']] = [
                'can_view'         => (int) $row['can_view'] === 1,
                'can_read'         => (int) $row['can_read'] === 1,
                'can_create_topic' => (int) $row['can_create_topic'] === 1,
                'can_reply'        => (int) $row['can_reply'] === 1,
                'can_moderate'     => (int) $row['can_moderate'] === 1,
            ];
        }

        $permsByForum = [];
        foreach ($forumIds as $fid) {
            $permsByForum[$fid] = $srcMap[$fid] ?? [
                'can_view'         => true,
                'can_read'         => true,
                'can_create_topic' => $defaultCanPost,
                'can_reply'        => $defaultCanPost,
                'can_moderate'     => $defaultCanMod,
            ];
        }

        $this->saveGroupPermissionsMatrix($targetGroupId, $permsByForum, false);
        return count($permsByForum);
    }

    public function updateReaction(int $id, string $label, int $points, ?string $emoji = null, ?string $iconUrl = null): void
    {
        $safePoints = max(-10, min(20, $points));
        $sql = 'UPDATE vf_reactions SET label = :label, points = :pts';
        $params = [
            'label' => mb_substr(trim($label), 0, 64),
            'pts'   => $safePoints,
            'id'    => $id,
        ];
        if ($emoji !== null) {
            $sql .= ', emoji = :emoji';
            $params['emoji'] = trim($emoji) !== '' ? mb_substr(trim($emoji), 0, 16) : null;
        }
        if ($iconUrl !== null) {
            $safeIcon = \VeloForum\Core\View::safeMediaUrl($iconUrl);
            $sql .= ', icon_url = :icon_url';
            $params['icon_url'] = $safeIcon !== null ? mb_substr($safeIcon, 0, 512) : null;
        }
        $sql .= ' WHERE id = :id';
        $this->db->prepare($sql)->execute($params);
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    public function createReaction(string $code, string $label, int $points = 1, ?string $emoji = null, ?string $iconUrl = null): array
    {
        $cleanCode = strtolower(preg_replace('/[^a-z0-9_]+/i', '_', trim($code)) ?? '');
        $cleanCode = trim($cleanCode, '_');
        if (strlen($cleanCode) < 2) {
            $cleanCode = 'react_' . substr((string) time(), -4);
        }
        $cleanCode = substr($cleanCode, 0, 32);
        $safeLabel = mb_substr(trim($label), 0, 64);
        if ($safeLabel === '') {
            return ['ok' => false, 'error' => 'Podaj nazwę reakcji.'];
        }
        $safeIcon = $iconUrl !== null ? \VeloForum\Core\View::safeMediaUrl($iconUrl) : null;
        $safeEmoji = ($emoji !== null && trim($emoji) !== '') ? mb_substr(trim($emoji), 0, 16) : ($safeIcon === null ? '✨' : null);
        $nextPos = ((int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_reactions')->fetchColumn()) + 1;

        try {
            $this->db->prepare(
                'INSERT INTO vf_reactions (code, label, emoji, icon_url, points, position)
                 VALUES (:code, :label, :emoji, :icon_url, :pts, :pos)'
            )->execute([
                'code'     => $cleanCode,
                'label'    => $safeLabel,
                'emoji'    => $safeEmoji,
                'icon_url' => $safeIcon !== null ? mb_substr($safeIcon, 0, 512) : null,
                'pts'      => max(-10, min(20, $points)),
                'pos'      => $nextPos,
            ]);
            return ['ok' => true, 'id' => (int) $this->db->lastInsertId()];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'Reakcja o takim kodzie już istnieje.'];
        }
    }

    public function deleteReaction(int $id): bool
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM vf_reactions')->fetchColumn();
        if ($total <= 1) {
            return false;
        }
        $this->db->prepare('DELETE FROM vf_reactions WHERE id = :id')->execute(['id' => $id]);
        return true;
    }

    /** @return array<int, array<string, mixed>> */
    public function listAnnouncements(): array
    {
        try {
            return $this->db->query('SELECT * FROM vf_announcements ORDER BY id DESC')->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function activeAnnouncements(): array
    {
        if ($this->activeAnnouncementsCache !== null) {
            return $this->activeAnnouncementsCache;
        }
        try {
            $this->activeAnnouncementsCache = $this->db->query('SELECT * FROM vf_announcements WHERE is_active = 1 ORDER BY id DESC')->fetchAll();
            return $this->activeAnnouncementsCache;
        } catch (\Throwable) {
            return [];
        }
    }

    public function saveAnnouncement(
        ?int $id,
        string $title,
        string $content,
        string $tone,
        string $placement,
        string $linkLabel,
        string $linkUrl,
        bool $isActive = true
    ): int {
        $safeTone = in_array($tone, ['info', 'success', 'warning'], true) ? $tone : 'info';
        $safePlace = in_array($placement, ['home', 'all'], true) ? $placement : 'home';
        $safeUrl = trim($linkUrl);
        if ($safeUrl !== '' && !preg_match('#^(https?://|/|\#)#i', $safeUrl)) {
            $safeUrl = '';
        }
        $this->activeAnnouncementsCache = null;

        if ($id !== null && $id > 0) {
            $this->db->prepare(
                'UPDATE vf_announcements
                 SET title = :title, content = :content, tone = :tone, placement = :placement,
                     link_label = :ll, link_url = :lu, is_active = :active
                 WHERE id = :id'
            )->execute([
                'title'     => mb_substr(trim($title), 0, 160),
                'content'   => mb_substr(trim($content), 0, 600),
                'tone'      => $safeTone,
                'placement' => $safePlace,
                'll'        => trim($linkLabel) !== '' ? mb_substr(trim($linkLabel), 0, 80) : null,
                'lu'        => $safeUrl !== '' ? mb_substr($safeUrl, 0, 255) : null,
                'active'    => $isActive ? 1 : 0,
                'id'        => $id,
            ]);
            return $id;
        }

        $this->db->prepare(
            'INSERT INTO vf_announcements (title, content, tone, placement, link_label, link_url, is_active, created_at)
             VALUES (:title, :content, :tone, :placement, :ll, :lu, :active, :at)'
        )->execute([
            'title'     => mb_substr(trim($title), 0, 160),
            'content'   => mb_substr(trim($content), 0, 600),
            'tone'      => $safeTone,
            'placement' => $safePlace,
            'll'        => trim($linkLabel) !== '' ? mb_substr(trim($linkLabel), 0, 80) : null,
            'lu'        => $safeUrl !== '' ? mb_substr($safeUrl, 0, 255) : null,
            'active'    => $isActive ? 1 : 0,
            'at'        => time(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function toggleAnnouncement(int $id): void
    {
        $this->activeAnnouncementsCache = null;
        $this->db->prepare('UPDATE vf_announcements SET is_active = 1 - is_active WHERE id = :id')
            ->execute(['id' => $id]);
    }

    public function deleteAnnouncement(int $id): void
    {
        $this->activeAnnouncementsCache = null;
        $this->db->prepare('DELETE FROM vf_announcements WHERE id = :id')
            ->execute(['id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function listPrefixes(): array
    {
        if ($this->prefixesCache !== null) {
            return $this->prefixesCache;
        }
        try {
            $this->prefixesCache = $this->db->query('SELECT * FROM vf_topic_prefixes ORDER BY position ASC, id ASC')->fetchAll();
            return $this->prefixesCache;
        } catch (\Throwable) {
            return [];
        }
    }

    public function savePrefix(?int $id, string $label, string $colorHex, int $position = 0): int
    {
        $safeColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', trim($colorHex)) ? trim($colorHex) : '#2563eb';
        $safeLabel = mb_substr(trim($label), 0, 48);
        $this->prefixesCache = null;

        if ($id !== null && $id > 0) {
            $this->db->prepare(
                'UPDATE vf_topic_prefixes SET label = :lbl, color_hex = :col, position = :pos WHERE id = :id'
            )->execute([
                'lbl' => $safeLabel,
                'col' => $safeColor,
                'pos' => $position,
                'id'  => $id,
            ]);
            return $id;
        }

        $nextPos = $position > 0
            ? $position
            : ((int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_topic_prefixes')->fetchColumn()) + 1;

        $this->db->prepare(
            'INSERT INTO vf_topic_prefixes (label, color_hex, position) VALUES (:lbl, :col, :pos)'
        )->execute([
            'lbl' => $safeLabel,
            'col' => $safeColor,
            'pos' => $nextPos,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function deletePrefix(int $id): void
    {
        $this->prefixesCache = null;
        $this->db->prepare('UPDATE vf_topics SET prefix_id = NULL WHERE prefix_id = :id')->execute(['id' => $id]);
        $this->db->prepare('DELETE FROM vf_topic_prefixes WHERE id = :id')->execute(['id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function listProfileFields(): array
    {
        if ($this->profileFieldsCache !== null) {
            return $this->profileFieldsCache;
        }
        try {
            $this->profileFieldsCache = $this->db->query('SELECT * FROM vf_profile_fields ORDER BY position ASC, id ASC')->fetchAll();
            return $this->profileFieldsCache;
        } catch (\Throwable) {
            return [];
        }
    }

    public function saveProfileField(
        ?int $id,
        string $fieldKey,
        string $label,
        string $placeholder,
        bool $showInPost,
        int $position = 0
    ): int {
        $cleanKey = strtolower(preg_replace('/[^a-z0-9_]+/i', '_', trim($fieldKey)) ?? '');
        $cleanKey = trim($cleanKey, '_');
        if ($cleanKey === '') {
            $cleanKey = 'pole_' . substr((string) time(), -4);
        }
        $cleanKey = mb_substr($cleanKey, 0, 48);
        $this->profileFieldsCache = null;

        if ($id !== null && $id > 0) {
            $this->db->prepare(
                'UPDATE vf_profile_fields
                 SET field_key = :fkey, label = :lbl, placeholder = :ph, show_in_post = :sip, position = :pos
                 WHERE id = :id'
            )->execute([
                'fkey' => $cleanKey,
                'lbl'  => mb_substr(trim($label), 0, 80),
                'ph'   => trim($placeholder) !== '' ? mb_substr(trim($placeholder), 0, 120) : null,
                'sip'  => $showInPost ? 1 : 0,
                'pos'  => $position,
                'id'   => $id,
            ]);
            return $id;
        }

        $nextPos = $position > 0
            ? $position
            : ((int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_profile_fields')->fetchColumn()) + 1;

        $this->db->prepare(
            'INSERT INTO vf_profile_fields (field_key, label, placeholder, show_in_post, position)
             VALUES (:fkey, :lbl, :ph, :sip, :pos)'
        )->execute([
            'fkey' => $cleanKey,
            'lbl'  => mb_substr(trim($label), 0, 80),
            'ph'   => trim($placeholder) !== '' ? mb_substr(trim($placeholder), 0, 120) : null,
            'sip'  => $showInPost ? 1 : 0,
            'pos'  => $nextPos,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function deleteProfileField(int $id): void
    {
        $this->profileFieldsCache = null;
        $this->db->prepare('DELETE FROM vf_profile_fields WHERE id = :id')->execute(['id' => $id]);
    }

    public function recountAllCounters(): void
    {
        $this->db->exec(
            'UPDATE vf_topics t
             LEFT JOIN (
                 SELECT topic_id,
                        COUNT(*) AS total_posts,
                        MIN(id) AS first_pid,
                        MAX(id) AS last_pid,
                        MAX(created_at) AS max_created
                 FROM vf_posts
                 WHERE is_approved = 1
                 GROUP BY topic_id
             ) ps ON ps.topic_id = t.id
             SET t.posts_count = GREATEST(1, COALESCE(ps.total_posts, 0)),
                 t.first_post_id = COALESCE(t.first_post_id, ps.first_pid),
                 t.last_post_id = COALESCE(ps.last_pid, t.last_post_id),
                 t.last_post_at = GREATEST(t.last_post_at, COALESCE(ps.max_created, 0))'
        );

        $this->db->exec(
            'UPDATE vf_forums f
             LEFT JOIN (
                 SELECT forum_id,
                        COUNT(*) AS total_topics,
                        COALESCE(SUM(posts_count), 0) AS total_posts
                 FROM vf_topics
                 WHERE is_approved = 1
                 GROUP BY forum_id
             ) ts ON ts.forum_id = f.id
             SET f.topics_count = COALESCE(ts.total_topics, 0),
                 f.posts_count = COALESCE(ts.total_posts, 0),
                 f.last_topic_id = (
                     SELECT t.id FROM vf_topics t
                     WHERE t.forum_id = f.id AND t.is_approved = 1
                     ORDER BY t.last_post_at DESC, t.id DESC
                     LIMIT 1
                 )'
        );

        $this->db->exec(
            'UPDATE vf_forums f
             LEFT JOIN vf_topics t ON t.id = f.last_topic_id
             SET f.last_post_at = t.last_post_at,
                 f.last_poster_id = t.last_poster_id,
                 f.last_poster_name = t.last_poster_name'
        );

        $this->db->exec(
            'UPDATE vf_members m
             LEFT JOIN (
                 SELECT author_id, COUNT(*) AS total_posts
                 FROM vf_posts
                 WHERE is_approved = 1 AND author_id IS NOT NULL
                 GROUP BY author_id
             ) mp ON mp.author_id = m.id
             SET m.posts_count = COALESCE(mp.total_posts, 0)'
        );
    }

    public function prunePresence(int $windowSeconds = 1200): int
    {
        try {
            $cutoff = time() - $windowSeconds;
            $stmt = $this->db->prepare('DELETE FROM vf_presence WHERE updated_at < :cutoff');
            $stmt->execute(['cutoff' => $cutoff]);
            return $stmt->rowCount();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array{files: int, total_bytes: int, active_presence: int, unread_reports: int} */
    public function systemHealthStats(string $publicRoot): array
    {
        $files = 0;
        $bytes = 0;
        $uploadsDir = rtrim($publicRoot, '/') . '/uploads';
        if (is_dir($uploadsDir)) {
            try {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($uploadsDir, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($it as $file) {
                    if ($file instanceof \SplFileInfo && $file->isFile()) {
                        $files++;
                        $bytes += (int) $file->getSize();
                    }
                }
            } catch (\Throwable) {
                // Ignorujemy
            }
        }
        $activePresence = 0;
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_presence WHERE updated_at >= :cutoff');
            $stmt->execute(['cutoff' => time() - 1200]);
            $activePresence = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            // Ignorujemy
        }
        $openReports = 0;
        try {
            $openReports = (int) $this->db->query("SELECT COUNT(*) FROM vf_reports WHERE status = 'open'")->fetchColumn();
        } catch (\Throwable) {
            // Ignorujemy
        }
        return [
            'files'           => $files,
            'total_bytes'     => $bytes,
            'active_presence' => $activePresence,
            'open_reports'    => $openReports,
        ];
    }

    /** @return array<string, mixed> */
    public function exportStructureJson(): array
    {
        $forums = $this->db->query(
            'SELECT id, parent_id, is_category, name, slug, description, position, topics_count, posts_count
             FROM vf_forums ORDER BY position ASC, id ASC'
        )->fetchAll();
        $groups = $this->db->query(
            'SELECT id, name, color_hex, show_in_legend, is_admin, is_moderator, can_post, can_create_polls,
                    can_set_profile_cover, can_set_profile_music, can_use_chat, can_moderate_chat
             FROM vf_groups ORDER BY id ASC'
        )->fetchAll();
        $prefixes = $this->listPrefixes();
        $rawSettings = $this->settings();
        $sensitiveExactKeys = [
            'paypal_client_secret' => true,
            'paypal_client_id'     => true,
            'amxbans_db_pass'      => true,
            'amxbans_db_password'  => true,
            'amxbans_db_user'      => true,
            'amxbans_db_host'      => true,
            'amxbans_db_name'      => true,
            'steam_web_api_key'    => true,
            'klipy_api_key'        => true,
            'smtp_password'        => true,
            'smtp_pass'            => true,
            'smtp_user'            => true,
            'smtp_username'        => true,
            'turnstile_secret_key' => true,
            'hcaptcha_secret_key'  => true,
            'recaptcha_secret_key' => true,
        ];
        $exportSettings = [];
        foreach ($rawSettings as $settingKey => $settingValue) {
            $normKey = strtolower((string) $settingKey);
            if (
                isset($sensitiveExactKeys[$normKey])
                || preg_match('/(secret|pass|password|api_?key|token|private_?key|webhook|credential|auth_?key|db_user|db_pass)/i', $normKey) === 1
            ) {
                continue;
            }
            $exportSettings[$settingKey] = $settingValue;
        }

        return [
            'exported_at'    => gmdate('c'),
            'schema_version' => '3.7',
            'forums'         => $forums,
            'groups'         => $groups,
            'topic_prefixes' => $prefixes,
            'settings'       => $exportSettings,
        ];
    }

    /**
     * Lista użytkowników wraz z adresami IP oraz liczbą kont współdzielących ten sam adres IP.
     *
     * @return array{members: array<int, array<string, mixed>>, unique_ips: int, shared_ips: int}
     */
    public function listMembersWithIps(string $search = '', bool $onlyShared = false, int $limit = 150): array
    {
        try {
            $rows = $this->db->query(
                'SELECT m.id, m.username, m.slug, m.email, m.joined_at, m.last_activity_at,
                        m.registration_ip, m.last_ip, m.login_count, m.is_banned,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_members m
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 ORDER BY m.last_activity_at DESC, m.id DESC
                 LIMIT 500'
            )->fetchAll();
        } catch (\Throwable) {
            return ['members' => [], 'unique_ips' => 0, 'shared_ips' => 0];
        }

        $ipMap = [];
        foreach ($rows as $row) {
            $mid = (int) $row['id'];
            foreach ([(string) ($row['last_ip'] ?? ''), (string) ($row['registration_ip'] ?? '')] as $ip) {
                $clean = trim($ip);
                if ($clean !== '') {
                    $ipMap[$clean][$mid] = true;
                }
            }
        }

        $sharedIps = 0;
        foreach ($ipMap as $ids) {
            if (count($ids) >= 2) {
                $sharedIps++;
            }
        }

        $q = mb_strtolower(trim($search));
        $filtered = [];
        foreach ($rows as $row) {
            $regIp = trim((string) ($row['registration_ip'] ?? ''));
            $lastIp = trim((string) ($row['last_ip'] ?? ''));
            $sharedLast = $lastIp !== '' ? count($ipMap[$lastIp] ?? []) : 0;
            $sharedReg = $regIp !== '' ? count($ipMap[$regIp] ?? []) : 0;
            $sharedCount = max($sharedLast, $sharedReg);
            $row['shared_ip_count'] = $sharedCount;

            if ($onlyShared && $sharedCount < 2) {
                continue;
            }
            if ($q !== '') {
                $hay = mb_strtolower(
                    (string) $row['username'] . ' ' . (string) $row['email'] . ' ' . $regIp . ' ' . $lastIp
                );
                if (!str_contains($hay, $q)) {
                    continue;
                }
            }
            $filtered[] = $row;
            if (count($filtered) >= $limit) {
                break;
            }
        }

        return [
            'members'    => $filtered,
            'unique_ips' => count($ipMap),
            'shared_ips' => $sharedIps,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function listIpBans(): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM vf_ip_bans
                 WHERE expires_at IS NULL OR expires_at > :now
                 ORDER BY created_at DESC, id DESC'
            );
            $stmt->execute(['now' => time()]);
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function banIp(
        string $ipAddress,
        string $reason,
        ?int $bannedById,
        string $bannedByName,
        ?int $durationHours
    ): bool {
        $cleanIp = trim($ipAddress);
        if (filter_var($cleanIp, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $cleanReason = mb_substr(trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars($reason)), 0, 220);
        if ($cleanReason === '') {
            $cleanReason = 'Ręczna blokada adresu IP w ACP';
        }
        $now = time();
        $expiresAt = ($durationHours !== null && $durationHours > 0) ? $now + ($durationHours * 3600) : null;
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_ip_bans (ip_address, reason, banned_by_id, banned_by_name, expires_at, created_at)
                 VALUES (:ip, :reason, :by_id, :by_name, :exp, :now)
                 ON DUPLICATE KEY UPDATE
                   reason = VALUES(reason),
                   banned_by_id = VALUES(banned_by_id),
                   banned_by_name = VALUES(banned_by_name),
                   expires_at = VALUES(expires_at),
                   created_at = VALUES(created_at)'
            );
            $stmt->execute([
                'ip'      => $cleanIp,
                'reason'  => $cleanReason,
                'by_id'   => $bannedById,
                'by_name' => mb_substr($bannedByName, 0, 120),
                'exp'     => $expiresAt,
                'now'     => $now,
            ]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function unbanIp(int $id): ?string
    {
        try {
            $find = $this->db->prepare('SELECT ip_address FROM vf_ip_bans WHERE id = :id LIMIT 1');
            $find->execute(['id' => $id]);
            $ip = $find->fetchColumn();
            $this->db->prepare('DELETE FROM vf_ip_bans WHERE id = :id')->execute(['id' => $id]);
            return is_string($ip) ? $ip : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listSecurityLogs(string $filter = 'all', int $limit = 80): array
    {
        $safeLimit = max(1, min(200, $limit));
        $where = '';
        if ($filter === 'logins') {
            $where = "WHERE event_type = 'login_ok'";
        } elseif ($filter === 'failures') {
            $where = "WHERE event_type IN ('login_fail', 'session_alert')";
        } elseif ($filter === 'blocks') {
            $where = "WHERE event_type IN ('ip_blocked', 'spam_blocked', 'xss_sanitized')";
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM vf_security_logs {$where} ORDER BY created_at DESC, id DESC LIMIT :lim"
            );
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Zwraca pełną historię adresów IP pojedynczego użytkownika wraz z wykrywaniem współdzielonych IP (multikont).
     *
     * @return array{
     *   entries: array<int, array<string, mixed>>,
     *   unique_ips: int,
     *   shared_by_ip: array<string, array<int, array{id: int, username: string}>>
     * }
     */
    public function getMemberIpHistory(int $memberId, ?array $memberRow = null): array
    {
        $entries = [];
        try {
            $stmt = $this->db->prepare(
                'SELECT ip_address, event_type, user_agent, seen_count, first_seen_at, last_seen_at
                 FROM vf_member_ip_history
                 WHERE member_id = :mid
                 ORDER BY last_seen_at DESC, id DESC
                 LIMIT 60'
            );
            $stmt->execute(['mid' => $memberId]);
            $entries = $stmt->fetchAll();
        } catch (\Throwable) {
            $entries = [];
        }

        if ($entries === [] && $memberRow !== null) {
            $lastIp = trim((string) ($memberRow['last_ip'] ?? ''));
            $regIp = trim((string) ($memberRow['registration_ip'] ?? ''));
            if ($lastIp !== '') {
                $entries[] = [
                    'ip_address'    => $lastIp,
                    'event_type'    => 'login',
                    'user_agent'    => '',
                    'seen_count'    => max(1, (int) ($memberRow['login_count'] ?? 1)),
                    'first_seen_at' => (int) ($memberRow['last_activity_at'] ?? $memberRow['joined_at'] ?? 0),
                    'last_seen_at'  => (int) ($memberRow['last_activity_at'] ?? $memberRow['joined_at'] ?? 0),
                ];
            }
            if ($regIp !== '' && $regIp !== $lastIp) {
                $entries[] = [
                    'ip_address'    => $regIp,
                    'event_type'    => 'register',
                    'user_agent'    => '',
                    'seen_count'    => 1,
                    'first_seen_at' => (int) ($memberRow['joined_at'] ?? 0),
                    'last_seen_at'  => (int) ($memberRow['joined_at'] ?? 0),
                ];
            }
        }

        $ipSet = [];
        foreach ($entries as $e) {
            $ip = trim((string) ($e['ip_address'] ?? ''));
            if ($ip !== '') {
                $ipSet[$ip] = true;
            }
        }
        $uniqueIps = array_keys($ipSet);
        $sharedByIp = [];

        if ($uniqueIps !== []) {
            $placeholders = implode(',', array_fill(0, count($uniqueIps), '?'));
            // Sprawdzamy inne konta z historii IP oraz kolumn registration_ip / last_ip
            try {
                $hStmt = $this->db->prepare(
                    "SELECT DISTINCT h.ip_address, m.id, m.username
                     FROM vf_member_ip_history h
                     INNER JOIN vf_members m ON m.id = h.member_id
                     WHERE h.member_id <> ? AND h.ip_address IN ({$placeholders})
                     LIMIT 60"
                );
                $hStmt->execute(array_merge([$memberId], $uniqueIps));
                foreach ($hStmt->fetchAll() as $row) {
                    $ip = (string) $row['ip_address'];
                    $sharedByIp[$ip][(int) $row['id']] = [
                        'id'       => (int) $row['id'],
                        'username' => (string) $row['username'],
                    ];
                }
            } catch (\Throwable) {
                // Pomijamy
            }

            try {
                $mStmt = $this->db->prepare(
                    "SELECT id, username, registration_ip, last_ip
                     FROM vf_members
                     WHERE id <> ? AND (last_ip IN ({$placeholders}) OR registration_ip IN ({$placeholders}))
                     LIMIT 60"
                );
                $mStmt->execute(array_merge([$memberId], $uniqueIps, $uniqueIps));
                foreach ($mStmt->fetchAll() as $row) {
                    foreach ([(string) ($row['last_ip'] ?? ''), (string) ($row['registration_ip'] ?? '')] as $ip) {
                        if ($ip !== '' && isset($ipSet[$ip])) {
                            $sharedByIp[$ip][(int) $row['id']] = [
                                'id'       => (int) $row['id'],
                                'username' => (string) $row['username'],
                            ];
                        }
                    }
                }
            } catch (\Throwable) {
                // Pomijamy
            }
        }

        $normalizedShared = [];
        foreach ($sharedByIp as $ip => $map) {
            $normalizedShared[$ip] = array_values($map);
        }

        return [
            'entries'      => $entries,
            'unique_ips'   => count($uniqueIps),
            'shared_by_ip' => $normalizedShared,
        ];
    }

    private function slugify(string $text): string
    {
        $slug = mb_strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? 'dzial';
        return trim($slug, '-') ?: 'dzial';
    }
}
