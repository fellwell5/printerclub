<?php
namespace Bon;

/** Feature wishes of the users, ranked by votes. */
class Ideas
{
    public const STATUS = ["new", "planned", "done", "declined"];
    public const PER_DAY = 5;

    private static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = \Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Open ideas first, then by votes. Nobody sees who had an idea. */
    public static function all(int $user_id): array
    {
        $rows = self::query(
            "SELECT ideas.idea_id, ideas.user_id, title, text, status, created_at, COUNT(idea_votes.user_id) AS votes,
                SUM(CASE WHEN idea_votes.user_id = ? THEN 1 ELSE 0 END) AS voted
             FROM ideas LEFT JOIN idea_votes ON idea_votes.idea_id = ideas.idea_id
             GROUP BY ideas.idea_id, ideas.user_id, title, text, status, created_at
             ORDER BY CASE WHEN status IN ('new', 'planned') THEN 0 ELSE 1 END, votes DESC, created_at, ideas.idea_id LIMIT 300", [$user_id])->fetchAll();
        return array_map(fn($r) => [
            "idea_id" => (int) $r["idea_id"], "title" => $r["title"], "text" => $r["text"], "status" => $r["status"],
            "votes" => (int) $r["votes"], "voted" => (bool) $r["voted"], "mine" => (int) $r["user_id"] === $user_id,
        ], $rows);
    }

    public static function add(int $user_id, string $title, string $text): void
    {
        $title = mb_substr(trim(preg_replace('/\s+/u', " ", mb_scrub($title, "UTF-8"))), 0, 100);
        if ($title === "") {
            throw new \InvalidArgumentException(Lang::t("Bitte gib deiner Idee einen Titel."));
        }
        if ((int) self::query("SELECT COUNT(*) FROM ideas WHERE user_id = ? AND created_at > ?", [$user_id, time() - 86400])->fetchColumn() >= self::PER_DAY) {
            throw new \InvalidArgumentException(Lang::t("Mehr als %d Ideen am Tag gehen nicht. Morgen wieder!", self::PER_DAY));
        }
        self::query("INSERT INTO ideas (user_id, title, text, status, created_at) VALUES (?, ?, ?, 'new', ?)", [$user_id, $title, mb_substr(trim(mb_scrub($text, "UTF-8")), 0, 1000), time()]);
        self::vote($user_id, (int) \Databases::pdo()->lastInsertId(), true);
    }

    public static function vote(int $user_id, int $idea_id, bool $on): bool
    {
        if (!self::query("SELECT 1 FROM ideas WHERE idea_id = ? AND status IN ('new', 'planned')", [$idea_id])->fetch()) {
            return false;
        }
        self::query("DELETE FROM idea_votes WHERE idea_id = ? AND user_id = ?", [$idea_id, $user_id]);
        if ($on) {
            self::query("INSERT INTO idea_votes (idea_id, user_id) VALUES (?, ?)", [$idea_id, $user_id]);
        }
        return true;
    }

    /** Users can take back an idea nobody else has voted for */
    public static function delete(int $user_id, int $idea_id): bool
    {
        if (self::query("SELECT 1 FROM idea_votes WHERE idea_id = ? AND user_id <> ?", [$idea_id, $user_id])->fetch()) {
            return false;
        }
        return self::query("DELETE FROM ideas WHERE idea_id = ? AND user_id = ?", [$idea_id, $user_id])->rowCount() === 1;
    }

    /** Only for bin/ideas.php */
    public static function setStatus(int $idea_id, string $status): bool
    {
        if (!in_array($status, self::STATUS, true) || !self::query("SELECT 1 FROM ideas WHERE idea_id = ?", [$idea_id])->fetch()) {
            return false;
        }
        self::query("UPDATE ideas SET status = ? WHERE idea_id = ?", [$status, $idea_id]);
        return true;
    }
}
