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

  // Every visit in the current month (DB clock, Asia/Manila), oldest first.
  public function getMonthlyVisitors(): array {
    $month = $this->pdo
      ->query("SELECT to_char(CURRENT_DATE, 'YYYY-MM')")
      ->fetchColumn();
    $rows = $this->pdo
      ->query(
        "SELECT full_name, program, section, purpose, time_in
         FROM vw_recent_visitors
         WHERE time_in >= date_trunc('month', CURRENT_DATE)
           AND time_in < date_trunc('month', CURRENT_DATE) + interval '1 month'
         ORDER BY time_in",
      )
      ->fetchAll();
    return ["month" => $month, "rows" => $rows];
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

    $this->callProc($sql, [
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

  // Latest known details for a student, or null. Kiosk role already has SELECT on these tables.
  public function findStudent(string $studentId): ?array {
    $stmt = $this->pdo->prepare(
      "SELECT s.first_name, s.middle_name, s.last_name, s.suffix, s.student_email,
              p.abbr, e.year_level || '-' || e.section AS year_section
       FROM students s
       LEFT JOIN student_enrollments e ON e.visitor_id = s.visitor_id
       LEFT JOIN programs p ON p.program_id = e.program_id
       WHERE s.student_id = :id
       ORDER BY e.academic_year_id DESC NULLS LAST
       LIMIT 1",
    );
    $stmt->execute([":id" => $studentId]);
    return $stmt->fetch() ?: null;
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

    $this->callProc(
      "CALL sp_create_account(:username, :email, :hashed_password)",
      [
        ":username" => $username,
        ":email" => $email,
        ":hashed_password" => $hash,
      ],
    );
  }

  public function getAccounts(): array {
    return $this->pdo
      ->query("SELECT account_id, username, email FROM accounts ORDER BY username")
      ->fetchAll();
  }

  // Returns the stored hash once the password checks out. Same message for
  // "no such account" and "wrong password" is not needed: the admin picked the row.
  private function verifiedHash(int $id, string $password): string {
    $stmt = $this->pdo->prepare(
      "SELECT hashed_password FROM accounts WHERE account_id = :id",
    );
    $stmt->execute([":id" => $id]);
    $hash = $stmt->fetchColumn();
    if ($hash === false) {
      throw new InvalidArgumentException("Account not found. Reload and try again.");
    }
    if ($password === "" || !password_verify($password, $hash)) {
      throw new InvalidArgumentException(
        "Incorrect current password. Check spelling and make sure Caps Lock is off.",
      );
    }
    return $hash;
  }

  // Empty $new = keep the current password.
  public function updateAccount(
    int $id,
    string $current,
    string $username,
    string $email,
    string $new,
    string $confirm,
  ): void {
    if ($new !== "") {
      if (strlen($new) < 8) {
        throw new InvalidArgumentException("New password must be at least 8 characters.");
      }
      if ($new !== $confirm) {
        throw new InvalidArgumentException("New passwords do not match.");
      }
      if ($new === $current) {
        throw new InvalidArgumentException("New password must differ from the current one.");
      }
    }
    $hash = $this->verifiedHash($id, $current);
    $this->callProc("CALL sp_update_account(:id, :cur, :u, :e, :n)", [
      ":id" => $id,
      ":cur" => $hash,
      ":u" => $username,
      ":e" => $email,
      ":n" => $new === "" ? null : password_hash($new, PASSWORD_DEFAULT),
    ]);
  }

  public function deleteAccount(int $id, string $current): void {
    $hash = $this->verifiedHash($id, $current);
    $this->callProc("CALL sp_delete_account(:id, :cur)", [
      ":id" => $id,
      ":cur" => $hash,
    ]);
  }

  public function getAcademicYears(): array {
    return $this->pdo
      ->query(
        "SELECT academic_year_id, academic_year, is_current FROM academic_years ORDER BY academic_year DESC",
      )
      ->fetchAll();
  }

  // Validation lives in the stored procedures; P0001 = their RAISE EXCEPTION.
  private function callProc(string $sql, array $params): void {
    try {
      $this->pdo->prepare($sql)->execute($params);
    } catch (PDOException $e) {
      if ($e->getCode() === "P0001") {
        preg_match('/ERROR:\s+(.+)/', $e->errorInfo[2] ?? "", $m);
        throw new InvalidArgumentException($m[1] ?? $e->getMessage());
      }
      throw $e;
    }
  }

  public function setCurrentAcademicYear(int $id): void {
    $this->callProc("CALL sp_set_current_academic_year(:id)", [":id" => $id]);
  }

  public function addAcademicYear(string $year): void {
    $this->callProc("CALL sp_add_academic_year(:y)", [":y" => $year]);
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
