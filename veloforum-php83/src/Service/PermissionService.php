<?php

declare(strict_types=1);

namespace VeloForum\Service;

use PDO;

/**
 * Serwis rozstrzygania uprawnień działów i grup zgodny z Invision Community 5:
 * - obsługa wielu grup użytkownika (primary_group_id + secondary_group_ids) poprzez sumę logiczną OR,
 * - dziedziczenie can_moderate z kategorii/działu nadrzędnego w dół drzewa parent_id,
 * - zakres Panelu Moderatora (ModCP) ograniczony do nadzorowanych kategorii/działów.
 */
final class PermissionService
{
    /** @var string[] */
    public const ACP_MODULES = [
        'overview',
        'forums',
        'members',
        'groups',
        'group_legend',
        'servers',
        'donations',
        'staff_contact',
        'chat',
        'reactions',
        'emojis',
        'challenges',
        'achievements',
        'menu',
        'customize',
        'mod_templates',
        'amxbans',
        'security',
        'settings',
    ];

    /** @var array<int, array<string, mixed>>|null */
    private ?array $groupsCache = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $forumsCache = null;

    /** @var array<int, array<int, array<string, mixed>>>|null */
    private ?array $permsCache = null;

    /** @var array<int, array<int, array<string, mixed>>> */
    private array $modGroupsCache = [];

    /** @var array<string, string[]> */
    private array $acpModulesCache = [];

    /** @var array<string, array<string, bool>> */
    private array $chatPermsCache = [];

    /** @var array<string, array<string, bool>> */
    private array $modNotePermsCache = [];

    /** @var array<int, bool> */
    private array $memberAdminCache = [];

    public function __construct(private readonly PDO $db)
    {
    }

    public function resetCache(): void
    {
        $this->groupsCache = null;
        $this->forumsCache = null;
        $this->permsCache = null;
        $this->modGroupsCache = [];
        $this->acpModulesCache = [];
        $this->chatPermsCache = [];
        $this->modNotePermsCache = [];
        $this->memberAdminCache = [];
    }

    /**
     * @return array<int, array{key: string, label: string, description: string, group: string}>
     */
    public static function acpModuleCatalog(): array
    {
        return [
            ['key' => 'overview',     'label' => 'Przegląd ACP',        'description' => 'Statystyki, status bazy, logi i szybki podgląd',         'group' => 'System'],
            ['key' => 'forums',       'label' => 'Działy i struktura',  'description' => 'Kategorie, działy, kolejność i matryca działów',         'group' => 'Treść'],
            ['key' => 'members',      'label' => 'Użytkownicy',         'description' => 'Edycja kont, grupy, bany, reputacja i tworzenie kont',   'group' => 'Społeczność'],
            ['key' => 'groups',       'label' => 'Grupy, Role i Uprawnienia', 'description' => 'Role, kolory, dostęp do ACP, czatu, notatek i działów', 'group' => 'Społeczność'],
            ['key' => 'group_legend', 'label' => 'Legenda grup',              'description' => 'Dynamiczna kolejność, widoczność i podgrupy w legendzie strony głównej', 'group' => 'Społeczność'],
            ['key' => 'servers',       'label' => 'Serwery gier (GameQ)','description' => 'Dodawanie, edycja i odświeżanie serwerów GameQ',         'group' => 'Moduły'],
            ['key' => 'donations',     'label' => 'Dotacje PayPal',      'description' => 'Konfiguracja PayPal, cel miesięczny i historia wpłat',   'group' => 'Moduły'],
            ['key' => 'staff_contact', 'label' => 'Kontakt z administracją', 'description' => 'Konfiguracja opiekunów, kanałów kontaktu i widżetu bocznego', 'group' => 'Moduły'],
            ['key' => 'chat',          'label' => 'Czat na żywo',        'description' => 'Ustawienia czatu, limit znaków, GIF-y i blokady',        'group' => 'Moduły'],
            ['key' => 'reactions',    'label' => 'Reakcje i reputacja', 'description' => 'Definicje reakcji, ikonki i punktacja reputacji',        'group' => 'Treść'],
            ['key' => 'emojis',       'label' => 'Własne emotikony',    'description' => 'Zarządzanie własnymi emotkami i kategoriami',            'group' => 'Treść'],
            ['key' => 'challenges',   'label' => 'Wyzwania dnia',       'description' => 'Konfiguracja dziennych zadań i nagród reputacji',        'group' => 'Społeczność'],
            ['key' => 'achievements', 'label' => 'Osiągnięcia',         'description' => 'Odznaki automatyczne, ręczne przyznawanie i ikony',      'group' => 'Społeczność'],
            ['key' => 'menu',         'label' => 'Menu nawigacji',      'description' => 'Edycja linków menu górnego i paska mobilnego',           'group' => 'Wygląd'],
            ['key' => 'customize',    'label' => 'Wygląd i motywy',     'description' => 'Kolor akcentu, logo, baner powitalny i ogłoszenia',      'group' => 'Wygląd'],
            ['key' => 'mod_templates','label' => 'Szablony moderacyjne','description' => 'Gotowe odpowiedzi moderacyjne z edytorem postów, kontrolą grup i działów', 'group' => 'Moduły'],
            ['key' => 'amxbans',      'label' => 'AMXBans CS 1.6',      'description' => 'Połączenie z bazą MySQL AMXBans CS 1.6, zarządzanie adminami AMXX i banami', 'group' => 'Moduły'],
            ['key' => 'security',     'label' => 'Podgląd IP i bezpieczeństwo', 'description' => 'Adresy IP kont, wykrywanie multikont, bany IP i dziennik zdarzeń', 'group' => 'System'],
            ['key' => 'settings',     'label' => 'Ustawienia globalne', 'description' => 'Nazwa forum, CAPTCHA, limity logowania, SEO i konserwacja', 'group' => 'System'],
        ];
    }

    /** @return int[] */
    public function memberGroupIds(?array $member): array
    {
        if (!$member) {
            return [2]; // Goście
        }

        $ids = [];
        $primary = (int) ($member['primary_group_id'] ?? 3);
        if ($primary > 0) {
            $ids[$primary] = $primary;
        }

        $rawSec = $member['secondary_group_ids'] ?? '[]';
        $secList = is_array($rawSec) ? $rawSec : json_decode((string) $rawSec, true);
        if (is_array($secList)) {
            foreach ($secList as $gid) {
                $id = (int) $gid;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    /** @return array<int, array<string, mixed>> */
    public function memberGroups(?array $member): array
    {
        $groups = $this->allGroups();
        $out = [];
        foreach ($this->memberGroupIds($member) as $gid) {
            if (isset($groups[$gid])) {
                $out[] = $groups[$gid];
            }
        }
        return $out;
    }

    public function isGlobalAdmin(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ((int) ($member['is_admin'] ?? 0) === 1) {
            return true;
        }
        foreach ($this->memberGroups($member) as $g) {
            if ((int) ($g['is_admin'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    public function isGlobalStaff(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ((int) ($member['is_admin'] ?? 0) === 1 || (int) ($member['is_moderator'] ?? 0) === 1) {
            return true;
        }
        foreach ($this->memberGroups($member) as $g) {
            if ((int) ($g['is_admin'] ?? 0) === 1 || (int) ($g['is_moderator'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    public function isStaff(?array $member): bool
    {
        return $this->isGlobalStaff($member);
    }

    public function canSetProfileCover(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ($this->isGlobalAdmin($member)) {
            return true;
        }
        foreach ($this->memberGroups($member) as $g) {
            if ((int) ($g['is_admin'] ?? 0) === 1 || (int) ($g['can_set_profile_cover'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    public function canSetProfileMusic(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ($this->isGlobalAdmin($member)) {
            return true;
        }
        foreach ($this->memberGroups($member) as $g) {
            if ((int) ($g['is_admin'] ?? 0) === 1 || (int) ($g['can_set_profile_music'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    /** @return string[] */
    public function parseGroupAcpModules(array $group): array
    {
        if ((int) ($group['is_admin'] ?? 0) === 1) {
            return self::ACP_MODULES;
        }
        $raw = $group['acp_modules'] ?? null;
        if ($raw === null || $raw === '') {
            return [];
        }
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        if (in_array('*', $decoded, true)) {
            return self::ACP_MODULES;
        }
        $valid = array_flip(self::ACP_MODULES);
        $out = [];
        foreach ($decoded as $item) {
            $k = (string) $item;
            if (isset($valid[$k])) {
                $out[$k] = $k;
            }
        }
        return array_values($out);
    }

    /** @return string[] */
    public function allowedAcpModules(?array $member): array
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return [];
        }
        $cacheKey = 'm_' . (int) ($member['id'] ?? 0);
        if (isset($this->acpModulesCache[$cacheKey])) {
            return $this->acpModulesCache[$cacheKey];
        }
        if ($this->isGlobalAdmin($member)) {
            return $this->acpModulesCache[$cacheKey] = self::ACP_MODULES;
        }
        $allowed = [];
        foreach ($this->memberGroups($member) as $g) {
            foreach ($this->parseGroupAcpModules($g) as $mod) {
                $allowed[$mod] = true;
            }
        }
        $ordered = array_values(array_filter(self::ACP_MODULES, static fn (string $m): bool => isset($allowed[$m])));
        return $this->acpModulesCache[$cacheKey] = $ordered;
    }

    public function canAccessAcp(?array $member): bool
    {
        return count($this->allowedAcpModules($member)) > 0;
    }

    public function canAccessAcpModule(?array $member, string $module): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ($this->isGlobalAdmin($member)) {
            return true;
        }
        return in_array($module, $this->allowedAcpModules($member), true);
    }

    public function canManageAmxBans(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if ($this->isGlobalAdmin($member) || $this->canAccessAcpModule($member, 'amxbans')) {
            return true;
        }
        foreach ($this->memberGroups($member) as $g) {
            if ((int) ($g['can_manage_amxbans'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{
     *   can_use: bool,
     *   can_edit_own: bool,
     *   can_edit_any: bool,
     *   can_delete_own: bool,
     *   can_delete_any: bool,
     *   can_ban: bool,
     *   can_unban: bool,
     *   can_pin: bool,
     *   can_clear: bool,
     *   can_moderate_any: bool
     * }
     */
    public function chatPermissions(?array $member): array
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return [
                'can_use'          => false,
                'can_edit_own'     => false,
                'can_edit_any'     => false,
                'can_delete_own'   => false,
                'can_delete_any'   => false,
                'can_ban'          => false,
                'can_unban'        => false,
                'can_pin'          => false,
                'can_clear'        => false,
                'can_moderate_any' => false,
            ];
        }
        $cacheKey = 'm_' . (int) ($member['id'] ?? 0);
        if (isset($this->chatPermsCache[$cacheKey])) {
            return $this->chatPermsCache[$cacheKey];
        }
        if ($this->isGlobalAdmin($member)) {
            return $this->chatPermsCache[$cacheKey] = [
                'can_use'          => true,
                'can_edit_own'     => true,
                'can_edit_any'     => true,
                'can_delete_own'   => true,
                'can_delete_any'   => true,
                'can_ban'          => true,
                'can_unban'        => true,
                'can_pin'          => true,
                'can_clear'        => true,
                'can_moderate_any' => true,
            ];
        }

        $p = [
            'can_use'        => false,
            'can_edit_own'   => false,
            'can_edit_any'   => false,
            'can_delete_own' => false,
            'can_delete_any' => false,
            'can_ban'        => false,
            'can_unban'      => false,
            'can_pin'        => false,
            'can_clear'      => false,
        ];

        foreach ($this->memberGroups($member) as $g) {
            $isMod = (int) ($g['is_moderator'] ?? 0) === 1;
            $legacyMod = (int) ($g['can_moderate_chat'] ?? 0) === 1;
            if ((int) ($g['can_use_chat'] ?? 1) === 1) {
                $p['can_use'] = true;
            }
            if ((int) ($g['can_edit_own_chat'] ?? 1) === 1) {
                $p['can_edit_own'] = true;
            }
            if ((int) ($g['can_edit_any_chat'] ?? ($isMod || $legacyMod ? 1 : 0)) === 1) {
                $p['can_edit_any'] = true;
            }
            if ((int) ($g['can_delete_own_chat'] ?? 1) === 1) {
                $p['can_delete_own'] = true;
            }
            if ((int) ($g['can_delete_any_chat'] ?? ($isMod || $legacyMod ? 1 : 0)) === 1) {
                $p['can_delete_any'] = true;
            }
            if ((int) ($g['can_ban_chat'] ?? ($isMod || $legacyMod ? 1 : 0)) === 1) {
                $p['can_ban'] = true;
            }
            if ((int) ($g['can_unban_chat'] ?? ($isMod || $legacyMod ? 1 : 0)) === 1) {
                $p['can_unban'] = true;
            }
            if ((int) ($g['can_pin_chat'] ?? ($isMod || $legacyMod ? 1 : 0)) === 1) {
                $p['can_pin'] = true;
            }
            if ($isMod || $legacyMod) {
                $p['can_clear'] = true;
            }
        }

        if ($this->canAccessAcpModule($member, 'chat')) {
            $p['can_clear'] = true;
        }

        $p['can_moderate_any'] = $p['can_edit_any'] || $p['can_delete_any'] || $p['can_ban'] || $p['can_unban'] || $p['can_pin'] || $p['can_clear'];
        return $this->chatPermsCache[$cacheKey] = $p;
    }

    /**
     * Resolve effective daily reaction limit across a member's primary & secondary groups.
     * Returns 0 for unlimited (admins, or any assigned group with daily_reaction_limit = 0).
     */
    public function dailyReactionLimit(?array $member): int
    {
        if ($member === null) {
            return 0;
        }
        if ($this->isGlobalAdmin($member)) {
            return 0;
        }
        $groups = $this->memberGroups($member);
        if ($groups === []) {
            return 0;
        }
        $best = 0;
        foreach ($groups as $g) {
            $limit = max(0, (int) ($g['daily_reaction_limit'] ?? 0));
            if ($limit === 0) {
                return 0;
            }
            if ($limit > $best) {
                $best = $limit;
            }
        }
        return $best;
    }

    public function countDailyReactionsByMember(int $memberId): int
    {
        if ($memberId <= 0) {
            return 0;
        }
        $since = strtotime('today') ?: (time() - 86400);
        $total = 0;
        $queries = [
            'SELECT COUNT(*) FROM vf_post_reactions WHERE member_id = :mid AND created_at >= :since',
            'SELECT COUNT(*) FROM vf_chat_reactions WHERE member_id = :mid AND created_at >= :since',
            'SELECT COUNT(*) FROM vf_status_reactions WHERE member_id = :mid AND created_at >= :since',
        ];
        foreach ($queries as $sql) {
            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute(['mid' => $memberId, 'since' => $since]);
                $total += (int) $stmt->fetchColumn();
            } catch (\Throwable) {
            }
        }
        return $total;
    }

    /**
     * Checks whether a member can give a NEW reaction today.
     * Removing or switching an already existing reaction on the same item is always allowed.
     *
     * @return array{limit: int, used: int, error: string}|null Null when allowed, error payload when limit reached.
     */
    public function checkDailyReactionQuota(?array $member, string $targetType, int $targetId): ?array
    {
        if ($member === null) {
            return null;
        }
        $limit = $this->dailyReactionLimit($member);
        if ($limit <= 0) {
            return null;
        }
        $memberId = (int) ($member['id'] ?? 0);
        if ($memberId <= 0) {
            return null;
        }

        // Always allow toggling off or changing an existing reaction on the same target
        $existsSql = match ($targetType) {
            'post'   => 'SELECT 1 FROM vf_post_reactions WHERE post_id = :tid AND member_id = :mid LIMIT 1',
            'chat'   => 'SELECT 1 FROM vf_chat_reactions WHERE message_id = :tid AND member_id = :mid LIMIT 1',
            'status' => 'SELECT 1 FROM vf_status_reactions WHERE status_id = :tid AND member_id = :mid LIMIT 1',
            default  => null,
        };
        if ($existsSql !== null && $targetId > 0) {
            try {
                $chk = $this->db->prepare($existsSql);
                $chk->execute(['tid' => $targetId, 'mid' => $memberId]);
                if ($chk->fetchColumn() !== false) {
                    return null;
                }
            } catch (\Throwable) {
            }
        }

        $used = $this->countDailyReactionsByMember($memberId);
        if ($used >= $limit) {
            return [
                'limit' => $limit,
                'used'  => $used,
                'error' => "Osiągnięto dzienny limit reakcji dla Twojej grupy ({$used}/{$limit}). Kolejne reakcje przyznasz jutro.",
            ];
        }
        return null;
    }

    public function isMemberIdAdmin(int $memberId): bool
    {
        if ($memberId <= 0) {
            return false;
        }
        if (isset($this->memberAdminCache[$memberId])) {
            return $this->memberAdminCache[$memberId];
        }
        try {
            $stmt = $this->db->prepare('SELECT primary_group_id, secondary_group_ids, is_banned FROM vf_members WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $memberId]);
            $row = $stmt->fetch();
            if (!$row) {
                return $this->memberAdminCache[$memberId] = false;
            }
            $groups = $this->allGroups();
            $primary = (int) ($row['primary_group_id'] ?? 0);
            if ($primary > 0 && (int) ($groups[$primary]['is_admin'] ?? 0) === 1) {
                return $this->memberAdminCache[$memberId] = true;
            }
            $sec = json_decode((string) ($row['secondary_group_ids'] ?? '[]'), true);
            if (is_array($sec)) {
                foreach ($sec as $gid) {
                    if ((int) ($groups[(int) $gid]['is_admin'] ?? 0) === 1) {
                        return $this->memberAdminCache[$memberId] = true;
                    }
                }
            }
        } catch (\Throwable) {
        }
        return $this->memberAdminCache[$memberId] = false;
    }

    /**
     * Chroni konta Administratorów przed moderowaniem/banowaniem/edytowaniem przez osoby niebędące Super Adminem.
     */
    public function canTargetChatMember(?array $actor, int $targetMemberId): bool
    {
        if (!$actor || $targetMemberId <= 0) {
            return false;
        }
        if ((int) ($actor['id'] ?? 0) === $targetMemberId) {
            return true;
        }
        if ($this->isGlobalAdmin($actor)) {
            return true;
        }
        return !$this->isMemberIdAdmin($targetMemberId);
    }

    /**
     * @return array{can_add: bool, can_edit: bool, can_delete: bool}
     */
    public function modNotePermissions(?array $member, bool $canModerateForum = false): array
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return ['can_add' => false, 'can_edit' => false, 'can_delete' => false];
        }
        $cacheKey = 'm_' . (int) ($member['id'] ?? 0) . '_' . ($canModerateForum ? '1' : '0');
        if (isset($this->modNotePermsCache[$cacheKey])) {
            return $this->modNotePermsCache[$cacheKey];
        }
        if ($this->isGlobalAdmin($member)) {
            return $this->modNotePermsCache[$cacheKey] = ['can_add' => true, 'can_edit' => true, 'can_delete' => true];
        }

        $canAdd = false;
        $canEdit = false;
        $canDelete = false;
        foreach ($this->memberGroups($member) as $g) {
            $isMod = (int) ($g['is_moderator'] ?? 0) === 1;
            if ((int) ($g['can_add_mod_note'] ?? ($isMod ? 1 : 0)) === 1) {
                $canAdd = true;
            }
            if ((int) ($g['can_edit_mod_note'] ?? ($isMod ? 1 : 0)) === 1) {
                $canEdit = true;
            }
            if ((int) ($g['can_delete_mod_note'] ?? ($isMod ? 1 : 0)) === 1) {
                $canDelete = true;
            }
        }
        if ($canModerateForum && !$canAdd && !$canEdit && !$canDelete) {
            $canAdd = true;
            $canEdit = true;
        }
        return $this->modNotePermsCache[$cacheKey] = [
            'can_add'    => $canAdd,
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
        ];
    }

    public function canUseChat(?array $member): bool
    {
        return $this->chatPermissions($member)['can_use'];
    }

    public function canModerateChat(?array $member): bool
    {
        return $this->chatPermissions($member)['can_moderate_any'];
    }

    public function isChatMuted(?array $member): bool
    {
        if (!$member) {
            return false;
        }
        $until = (int) ($member['chat_muted_until'] ?? 0);
        return $until > time();
    }

    /** @return int[] */
    public function ancestorChain(int $forumId): array
    {
        $forums = $this->allForums();
        $chain = [];
        $visited = [];
        $current = $forumId;

        while ($current > 0 && !isset($visited[$current]) && isset($forums[$current]) && count($chain) < 16) {
            $visited[$current] = true;
            $chain[] = $current;
            $parent = $forums[$current]['parent_id'] ?? null;
            $current = $parent !== null ? (int) $parent : 0;
        }

        return $chain;
    }

    /** @return int[] */
    public function descendantIds(int $rootId): array
    {
        $forums = $this->allForums();
        $result = [];
        $queue = [$rootId];
        $visited = [];

        while ($queue !== []) {
            $id = array_shift($queue);
            if ($id === null || isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            foreach ($forums as $fid => $f) {
                if ((int) ($f['parent_id'] ?? 0) === $id && !isset($visited[$fid])) {
                    $result[] = $fid;
                    $queue[] = $fid;
                }
            }
        }

        return $result;
    }

    /**
     * @return array{can_view: bool, can_read: bool, can_create_topic: bool, can_reply: bool, can_moderate: bool}
     */
    public function explicitOrInheritedGroupPermission(int $forumId, int $groupId): array
    {
        $groups = $this->allGroups();
        $group = $groups[$groupId] ?? null;
        $perms = $this->allPermissions();
        $chain = $this->ancestorChain($forumId);
        $groupIsStaff = $group !== null && ((int) ($group['is_admin'] ?? 0) === 1 || (int) ($group['is_moderator'] ?? 0) === 1);

        $inheritedMod = false;
        foreach ($chain as $ancId) {
            if (!empty($perms[$ancId][$groupId]['can_moderate'])) {
                $inheritedMod = true;
                break;
            }
        }

        if (isset($perms[$forumId][$groupId])) {
            $direct = $perms[$forumId][$groupId];
            return [
                'can_view'         => (int) $direct['can_view'] === 1,
                'can_read'         => (int) $direct['can_read'] === 1,
                'can_create_topic' => (int) $direct['can_create_topic'] === 1,
                'can_reply'        => (int) $direct['can_reply'] === 1,
                'can_moderate'     => ((int) $direct['can_moderate'] === 1) || $inheritedMod || $groupIsStaff,
            ];
        }

        foreach (array_slice($chain, 1) as $ancId) {
            if (isset($perms[$ancId][$groupId])) {
                $anc = $perms[$ancId][$groupId];
                return [
                    'can_view'         => (int) $anc['can_view'] === 1,
                    'can_read'         => (int) $anc['can_read'] === 1,
                    'can_create_topic' => (int) $anc['can_create_topic'] === 1,
                    'can_reply'        => (int) $anc['can_reply'] === 1,
                    'can_moderate'     => $inheritedMod || $groupIsStaff,
                ];
            }
        }

        $defaultPost = $group !== null && (int) ($group['can_post'] ?? 1) === 1;
        return [
            'can_view'         => true,
            'can_read'         => true,
            'can_create_topic' => $defaultPost,
            'can_reply'        => $defaultPost,
            'can_moderate'     => $inheritedMod || $groupIsStaff,
        ];
    }

    /**
     * @return array{
     *   can_view: bool,
     *   can_read: bool,
     *   can_create_topic: bool,
     *   can_reply: bool,
     *   can_moderate: bool,
     *   can_create_polls: bool,
     *   can_edit_own: bool,
     *   can_report: bool
     * }
     */
    public function forForum(?array $member, int $forumId): array
    {
        if (!$member) {
            $guestPerm = $this->explicitOrInheritedGroupPermission($forumId, 2);
            return [
                'can_view'         => $guestPerm['can_view'],
                'can_read'         => $guestPerm['can_read'],
                'can_create_topic' => false,
                'can_reply'        => false,
                'can_moderate'     => false,
                'can_create_polls' => false,
                'can_edit_own'     => false,
                'can_report'       => false,
            ];
        }

        if ((int) ($member['is_banned'] ?? 0) === 1) {
            return [
                'can_view'         => true,
                'can_read'         => true,
                'can_create_topic' => false,
                'can_reply'        => false,
                'can_moderate'     => false,
                'can_create_polls' => false,
                'can_edit_own'     => false,
                'can_report'       => false,
            ];
        }

        if ($this->isGlobalAdmin($member)) {
            return [
                'can_view'         => true,
                'can_read'         => true,
                'can_create_topic' => true,
                'can_reply'        => true,
                'can_moderate'     => true,
                'can_create_polls' => true,
                'can_edit_own'     => true,
                'can_report'       => true,
            ];
        }

        $groups = $this->memberGroups($member);
        $isGlobalMod = $this->isGlobalStaff($member);
        $canView = false;
        $canRead = false;
        $canCreateTopic = false;
        $canReply = false;
        $canModerate = $isGlobalMod;

        foreach ($this->memberGroupIds($member) as $gid) {
            $p = $this->explicitOrInheritedGroupPermission($forumId, $gid);
            if ($p['can_view']) {
                $canView = true;
            }
            if ($p['can_read']) {
                $canRead = true;
            }
            if ($p['can_create_topic']) {
                $canCreateTopic = true;
            }
            if ($p['can_reply']) {
                $canReply = true;
            }
            if ($p['can_moderate']) {
                $canModerate = true;
            }
        }

        if ($canModerate) {
            $canView = true;
            $canRead = true;
        }

        $canPolls = false;
        $canEdit = false;
        $canReport = false;
        foreach ($groups as $g) {
            if ((int) ($g['is_admin'] ?? 0) === 1 || (int) ($g['is_moderator'] ?? 0) === 1 || (int) ($g['can_create_polls'] ?? $g['can_post'] ?? 1) === 1) {
                $canPolls = true;
            }
            if ((int) ($g['is_admin'] ?? 0) === 1 || (int) ($g['is_moderator'] ?? 0) === 1 || (int) ($g['can_edit_own'] ?? 1) === 1) {
                $canEdit = true;
            }
            if ((int) ($g['can_report'] ?? 1) === 1) {
                $canReport = true;
            }
        }

        return [
            'can_view'         => $canView,
            'can_read'         => $canRead,
            'can_create_topic' => $canCreateTopic,
            'can_reply'        => $canReply,
            'can_moderate'     => $canModerate,
            'can_create_polls' => $canPolls,
            'can_edit_own'     => $canEdit,
            'can_report'       => $canReport,
        ];
    }

    /** @return int[] */
    public function moderatedForumIds(?array $member): array
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return [];
        }
        $ids = [];
        foreach (array_keys($this->allForums()) as $fid) {
            $eff = $this->forForum($member, (int) $fid);
            if ($eff['can_moderate']) {
                $ids[] = (int) $fid;
            }
        }
        return $ids;
    }

    public function canAccessModCp(?array $member): bool
    {
        if (!$member || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        return $this->isGlobalStaff($member) || count($this->moderatedForumIds($member)) > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function categoryModeratorGroups(int $forumId): array
    {
        if (isset($this->modGroupsCache[$forumId])) {
            return $this->modGroupsCache[$forumId];
        }

        $chain = $this->ancestorChain($forumId);
        $perms = $this->allPermissions();
        $groups = $this->allGroups();
        $modGroupIds = [];

        foreach ($chain as $ancId) {
            foreach ($perms[$ancId] ?? [] as $gid => $row) {
                if ((int) ($row['can_moderate'] ?? 0) === 1) {
                    $modGroupIds[(int) $gid] = true;
                }
            }
        }

        $out = [];
        foreach (array_keys($modGroupIds) as $gid) {
            $g = $groups[$gid] ?? null;
            if ($g && (int) ($g['is_admin'] ?? 0) === 0 && (int) ($g['is_moderator'] ?? 0) === 0) {
                $out[] = $g;
            }
        }
        $this->modGroupsCache[$forumId] = $out;
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public function allGroups(): array
    {
        if ($this->groupsCache !== null) {
            return $this->groupsCache;
        }
        $rows = $this->db->query('SELECT * FROM vf_groups ORDER BY id ASC')->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r;
        }
        $this->groupsCache = $map;
        return $map;
    }

    /** @return array<int, array<string, mixed>> */
    public function allForums(): array
    {
        if ($this->forumsCache !== null) {
            return $this->forumsCache;
        }
        $rows = $this->db->query('SELECT * FROM vf_forums ORDER BY position ASC, id ASC')->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r;
        }
        $this->forumsCache = $map;
        return $map;
    }

    /** @return array<int, array<int, array<string, mixed>>> */
    public function allPermissions(): array
    {
        if ($this->permsCache !== null) {
            return $this->permsCache;
        }
        $rows = $this->db->query('SELECT * FROM vf_forum_permissions')->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['forum_id']][(int) $r['group_id']] = $r;
        }
        $this->permsCache = $map;
        return $map;
    }
}
