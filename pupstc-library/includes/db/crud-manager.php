<?php class CrudManager {
  private PDO $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  private const PER_PAGE = 10;

  private function paged(
    string $from,
    array $cols,
    string $tie,
    array $where,
    array $args,
    array $q,
    string $p,
  ): array {
    $picked = in_array($q[$p . "sort"] ?? "", $cols, true);
    $sort = $picked ? $q[$p . "sort"] : $cols[0];
    $dir = !$picked || ($q[$p . "dir"] ?? "") === "desc" ? "DESC" : "ASC";
    $w = $where ? " WHERE " . implode(" AND ", $where) : "";

    $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM $from$w");
    $stmt->execute($args);
    $total = (int) $stmt->fetchColumn();

    $per = self::PER_PAGE;
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, (int) ($q[$p . "page"] ?? 1)), $pages);

    $stmt = $this->pdo->prepare(
      "SELECT * FROM $from$w ORDER BY $sort $dir, $tie LIMIT $per OFFSET " .
        ($page - 1) * $per,
    );
    $stmt->execute($args);

    return [
      "rows" => $stmt->fetchAll(),
      "total" => $total,
      "page" => $page,
      "pages" => $pages,
      "per" => $per,
      "sort" => $sort,
      "dir" => strtolower($dir),
    ];
  }

  private function validDate(?string $d): ?string {
    $x = DateTime::createFromFormat("Y-m-d", (string) $d);
    return $x && $x->format("Y-m-d") === $d ? $d : null;
  }

  // $q = string-only GET params (see tbl_get()), $p = param prefix.
  public function getRecentVisitors(array $q = [], string $p = ""): array {
    $where = [];
    $args = [];
    $name = trim($q[$p . "q"] ?? "");
    if ($name !== "") {
      $where[] = "full_name ILIKE :q";
      $args[":q"] = "%$name%";
    }
    if ($d = $this->validDate($q[$p . "date"] ?? null)) {
      $where[] = "CAST(time_in AS date) = :d";
      $args[":d"] = $d;
    }
    foreach (["program", "section", "purpose"] as $col) {
      if (($q[$p . $col] ?? "") !== "") {
        $where[] = "$col = :$col";
        $args[":$col"] = $q[$p . $col];
      }
    }
    return $this->paged(
      "vw_recent_visitors",
      ["time_in", "full_name", "program", "section", "purpose"],
      "time_in DESC, full_name",
      $where,
      $args,
      $q,
      $p,
    );
  }

  // Dropdown values for a visitor filter column.
  public function getVisitorOptions(string $col): array {
    if (!in_array($col, ["program", "section", "purpose"], true)) {
      return [];
    }
    return $this->pdo
      ->query(
        "SELECT DISTINCT $col FROM vw_recent_visitors WHERE $col IS NOT NULL ORDER BY $col",
      )
      ->fetchAll(PDO::FETCH_COLUMN);
  }

  public function getChangeLogs(array $q = [], string $p = ""): array {
    $where = [];
    $args = [];
    $text = trim($q[$p . "q"] ?? "");
    if ($text !== "") {
      $where[] = "(action ILIKE :q1 OR table_name ILIKE :q2)";
      $args[":q1"] = $args[":q2"] = "%$text%";
    }
    if ($d = $this->validDate($q[$p . "date"] ?? null)) {
      $where[] = "CAST(changed_at AS date) = :d";
      $args[":d"] = $d;
    }
    $op = $q[$p . "op"] ?? "";
    if (in_array($op, ["INSERT", "UPDATE", "DELETE"], true)) {
      $where[] = "operation = :op";
      $args[":op"] = $op;
    }
    return $this->paged(
      "change_logs",
      ["changed_at", "table_name", "operation", "action"],
      "change_id DESC",
      $where,
      $args,
      $q,
      $p,
    );
  }

  public function logVisitor(
    string $studentId,
    string $firstName,
    string $lastName,
    string $programAbbr,
    string $yearAndSection,
    string $purpose,
    ?string $middleName = null,
    ?string $suffix = null,
    ?string $studentEmail = null,
  ): void {
    $parts = explode("-", trim($yearAndSection));
    $yearLevel = (int) $parts[0];
    $section = (int) $parts[1];

    $sql = 'CALL sp_log_visitor(
              :student_id,
              :first_name,
              :last_name,
              :abbr,
              :year_level,
              :section,
              :purpose,
              :middle_name,
              :suffix,
              :student_email
          )';

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([
      ":student_id" => $studentId,
      ":first_name" => $firstName,
      ":last_name" => $lastName,
      ":abbr" => $programAbbr,
      ":year_level" => $yearLevel,
      ":section" => $section,
      ":purpose" => $purpose,
      ":middle_name" => $middleName !== "" ? $middleName : null,
      ":suffix" => $suffix !== "" ? $suffix : null,
      ":student_email" => $studentEmail !== "" ? $studentEmail : null,
    ]);
  }

  public function getMetrics() {
    $stmt = $this->pdo->query("SELECT * FROM fn_get_overview_metrics()");
    $metrics = $stmt->fetch() ?: [
      "total_visitors" => 0,
      "total_unique_visitors" => 0,
      "monthly_visits" => 0,
    ];
    return $metrics;
  }

  public function createAccount(
    string $username,
    string $email,
    string $password,
  ): void {
    if (strlen($password) < 8) {
      throw new InvalidArgumentException(
        "Password must be at least 8 characters.",
      );
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
      throw new RuntimeException("Failed to hash password.");
    }

    $stmt = $this->pdo->prepare(
      "CALL sp_create_account(:username, :email, :hashed_password)",
    );
    $stmt->execute([
      ":username" => $username,
      ":email" => $email,
      ":hashed_password" => $hash,
    ]);
  }

  public function getAcademicYears(): array {
    return $this->pdo
      ->query(
        "SELECT academic_year_id, academic_year, is_current FROM academic_years ORDER BY academic_year DESC",
      )
      ->fetchAll();
  }

  // Atomic: the kiosk (sp_log_visitor) must never see zero or two current years.
  public function setCurrentAcademicYear(int $id): void {
    $this->pdo->beginTransaction();
    try {
      $this->pdo->exec(
        "UPDATE academic_years SET is_current = FALSE WHERE is_current",
      );
      $stmt = $this->pdo->prepare(
        "UPDATE academic_years SET is_current = TRUE WHERE academic_year_id = :id",
      );
      $stmt->execute([":id" => $id]);
      if ($stmt->rowCount() !== 1) {
        throw new InvalidArgumentException("Academic year not found.");
      }
      $this->pdo->commit();
    } catch (Throwable $e) {
      $this->pdo->rollBack();
      throw $e;
    }
  }

  public function addAcademicYear(string $year): void {
    if (
      !preg_match('/^(\d{4})-(\d{4})$/', $year, $m) ||
      (int) $m[2] !== (int) $m[1] + 1
    ) {
      throw new InvalidArgumentException(
        "Use the format 2027-2028 (consecutive years).",
      );
    }
    try {
      $stmt = $this->pdo->prepare(
        "INSERT INTO academic_years (academic_year, is_current) VALUES (:y, FALSE)",
      );
      $stmt->execute([":y" => $year]);
    } catch (PDOException $e) {
      if ($e->getCode() === "23505") {
        throw new InvalidArgumentException("$year already exists.");
      }
      throw $e;
    }
  }

  public function login(string $username, string $password): ?array {
    if ($username === "" || $password === "") {
      return null;
    }

    $stmt = $this->pdo->prepare(
      "SELECT account_id, username, hashed_password FROM accounts WHERE username = :username LIMIT 1",
    );
    $stmt->execute([":username" => $username]);
    $account = $stmt->fetch();

    if (!$account || !password_verify($password, $account["hashed_password"])) {
      return null;
    }

    return [
      "account_id" => (int) $account["account_id"],
      "username" => $account["username"],
    ];
  }
}
