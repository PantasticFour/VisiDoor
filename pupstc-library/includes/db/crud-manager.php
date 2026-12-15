<?php class CrudManager {
  private const PER_PAGE = 10;
  private const MIN_PASSWORD_LENGTH = 8;

  private PDO $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  // ---------------------------------------------------------------------
  // Visitors
  // ---------------------------------------------------------------------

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
    [$yearLevel, $section] = explode("-", trim($yearAndSection));

    $this->callProc(
      "CALL sp_log_visitor(
         :student_id, :first_name, :last_name, :abbr, :year_level,
         :section, :purpose, :middle_name, :suffix, :student_email
       )",
      [
        ":student_id" => $studentId,
        ":first_name" => $firstName,
        ":last_name" => $lastName,
        ":abbr" => $programAbbr,
        ":year_level" => (int) $yearLevel,
        ":section" => (int) $section,
        ":purpose" => $purpose,
        ":middle_name" => $middleName !== "" ? $middleName : null,
        ":suffix" => $suffix !== "" ? $suffix : null,
        ":student_email" => $studentEmail !== "" ? $studentEmail : null,
      ],
    );
  }

  // Latest known details for a student, or null. The kiosk role already has SELECT on these tables.
  public function findStudent(string $studentId): ?array {
    $stmt = $this->pdo->prepare(
      "SELECT s.first_name, s.middle_name, s.last_name, s.suffix, s.student_email,
              p.abbr, e.year_level || '-' || e.section AS year_section
       FROM students s
       LEFT JOIN student_enrollments e ON e.visitor_id = s.visitor_id
       LEFT JOIN programs p ON p.program_id = e.program_id
       WHERE s.student_id = :student_id
       ORDER BY e.academic_year_id DESC NULLS LAST
       LIMIT 1",
    );
    $stmt->execute([":student_id" => $studentId]);
    return $stmt->fetch() ?: null;
  }

  // $query = string-only GET params (see tbl_get()), $prefix = param prefix.
  public function getRecentVisitors(array $query = [], string $prefix = ""): array {
    $conditions = [];
    $bindings = [];

    $name = trim($query[$prefix . "q"] ?? "");
    if ($name !== "") {
      $conditions[] = "full_name ILIKE :name";
      $bindings[":name"] = "%$name%";
    }

    $date = $this->validDate($query[$prefix . "date"] ?? null);
    if ($date) {
      $conditions[] = "CAST(time_in AS date) = :date";
      $bindings[":date"] = $date;
    }

    foreach (["program", "section", "purpose"] as $column) {
      $value = $query[$prefix . $column] ?? "";
      if ($value !== "") {
        $conditions[] = "$column = :$column";
        $bindings[":$column"] = $value;
      }
    }

    return $this->paged(
      "vw_recent_visitors",
      ["time_in", "full_name", "program", "section", "purpose"],
      "time_in DESC, full_name",
      $conditions,
      $bindings,
      $query,
      $prefix,
    );
  }

  // Dropdown values for a visitor filter column.
  public function getVisitorOptions(string $column): array {
    return match ($column) {
      "program" => $this->pdo
        ->query("SELECT abbr FROM programs ORDER BY abbr")
        ->fetchAll(PDO::FETCH_COLUMN),
      "section" => $this->pdo
        ->query(
          "SELECT DISTINCT year_level || '-' || section AS sec
           FROM student_enrollments
           ORDER BY sec"
        )
        ->fetchAll(PDO::FETCH_COLUMN),
      "purpose" => $this->pdo
        ->query("SELECT DISTINCT purpose FROM visitor_logs ORDER BY purpose")
        ->fetchAll(PDO::FETCH_COLUMN),
      default => [],
    };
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

  // ---------------------------------------------------------------------
  // Dashboard
  // ---------------------------------------------------------------------

  public function getMetrics(): array {
    $stmt = $this->pdo->query("SELECT * FROM fn_get_overview_metrics()");
    return $stmt->fetch() ?: [
      "total_visitors" => 0,
      "total_unique_visitors" => 0,
      "monthly_visits" => 0,
    ];
  }

  public function getChangeLogs(array $query = [], string $prefix = ""): array {
    $conditions = [];
    $bindings = [];

    $search = trim($query[$prefix . "q"] ?? "");
    if ($search !== "") {
      $conditions[] = "(action ILIKE :search_action OR table_name ILIKE :search_table)";
      $bindings[":search_action"] = $bindings[":search_table"] = "%$search%";
    }

    $date = $this->validDate($query[$prefix . "date"] ?? null);
    if ($date) {
      $conditions[] = "CAST(changed_at AS date) = :date";
      $bindings[":date"] = $date;
    }

    $operation = $query[$prefix . "op"] ?? "";
    if (in_array($operation, ["INSERT", "UPDATE", "DELETE"], true)) {
      $conditions[] = "operation = :operation";
      $bindings[":operation"] = $operation;
    }

    return $this->paged(
      "change_logs",
      ["changed_at", "table_name", "operation", "action"],
      "change_id DESC",
      $conditions,
      $bindings,
      $query,
      $prefix,
    );
  }

  // ---------------------------------------------------------------------
  // Accounts
  // ---------------------------------------------------------------------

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

  public function getAccounts(): array {
    return $this->pdo
      ->query("SELECT account_id, username, email FROM accounts ORDER BY username")
      ->fetchAll();
  }

  public function createAccount(
    string $username,
    string $email,
    string $password,
  ): void {
    if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
      throw new InvalidArgumentException(
        "Password must be at least " . self::MIN_PASSWORD_LENGTH . " characters.",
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

  // An empty $newPassword keeps the current password.
  public function updateAccount(
    int $accountId,
    string $currentPassword,
    string $username,
    string $email,
    string $newPassword,
    string $confirmPassword,
  ): void {
    if ($newPassword !== "") {
      if (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
        throw new InvalidArgumentException(
          "New password must be at least " . self::MIN_PASSWORD_LENGTH . " characters.",
        );
      }
      if ($newPassword !== $confirmPassword) {
        throw new InvalidArgumentException("New passwords do not match.");
      }
      if ($newPassword === $currentPassword) {
        throw new InvalidArgumentException(
          "New password must differ from the current one.",
        );
      }
    }

    $currentHash = $this->verifiedHash($accountId, $currentPassword);

    $this->callProc(
      "CALL sp_update_account(:account_id, :current_hash, :username, :email, :new_hash)",
      [
        ":account_id" => $accountId,
        ":current_hash" => $currentHash,
        ":username" => $username,
        ":email" => $email,
        ":new_hash" =>
          $newPassword === "" ? null : password_hash($newPassword, PASSWORD_DEFAULT),
      ],
    );
  }

  public function deleteAccount(int $accountId, string $currentPassword): void {
    $currentHash = $this->verifiedHash($accountId, $currentPassword);

    $this->callProc("CALL sp_delete_account(:account_id, :current_hash)", [
      ":account_id" => $accountId,
      ":current_hash" => $currentHash,
    ]);
  }

  // ---------------------------------------------------------------------
  // Academic years
  // ---------------------------------------------------------------------

  public function getAcademicYears(): array {
    return $this->pdo
      ->query(
        "SELECT academic_year_id, academic_year, is_current FROM academic_years ORDER BY academic_year DESC",
      )
      ->fetchAll();
  }

  public function addAcademicYear(string $academicYear): void {
    $this->callProc("CALL sp_add_academic_year(:academic_year)", [
      ":academic_year" => $academicYear,
    ]);
  }

  public function setCurrentAcademicYear(int $academicYearId): void {
    $this->callProc("CALL sp_set_current_academic_year(:academic_year_id)", [
      ":academic_year_id" => $academicYearId,
    ]);
  }

  // ---------------------------------------------------------------------
  // Helpers
  // ---------------------------------------------------------------------

  // Runs a stored procedure. Validation lives in the procedures: P0001 is
  // their RAISE EXCEPTION, surfaced here as an InvalidArgumentException.
  private function callProc(string $sql, array $params): void {
    try {
      $this->pdo->prepare($sql)->execute($params);
    } catch (PDOException $e) {
      if ($e->getCode() === "P0001") {
        preg_match('/ERROR:\s+(.+)/', $e->errorInfo[2] ?? "", $match);
        throw new InvalidArgumentException($match[1] ?? $e->getMessage());
      }
      throw $e;
    }
  }

  // Returns the stored hash once $password checks out for the account.
  private function verifiedHash(int $accountId, string $password): string {
    $stmt = $this->pdo->prepare(
      "SELECT hashed_password FROM accounts WHERE account_id = :account_id",
    );
    $stmt->execute([":account_id" => $accountId]);
    $hash = $stmt->fetchColumn();

    if ($hash === false) {
      throw new InvalidArgumentException(
        "Account not found. Reload and try again.",
      );
    }
    if ($password === "" || !password_verify($password, $hash)) {
      throw new InvalidArgumentException(
        "Incorrect current password.",
      );
    }
    return $hash;
  }

  // One page of $source, sorted by a whitelisted column, plus paging info.
  private function paged(
    string $source,
    array $sortableColumns,
    string $tieBreaker,
    array $conditions,
    array $bindings,
    array $query,
    string $prefix,
  ): array {
    $sortRequested = in_array($query[$prefix . "sort"] ?? "", $sortableColumns, true);
    $sortColumn = $sortRequested ? $query[$prefix . "sort"] : $sortableColumns[0];
    $direction =
      !$sortRequested || ($query[$prefix . "dir"] ?? "") === "desc" ? "DESC" : "ASC";
    $whereSql = $conditions ? " WHERE " . implode(" AND ", $conditions) : "";

    $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM $source$whereSql");
    $stmt->execute($bindings);
    $total = (int) $stmt->fetchColumn();

    $perPage = self::PER_PAGE;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, (int) ($query[$prefix . "page"] ?? 1)), $pages);

    $stmt = $this->pdo->prepare(
      "SELECT * FROM $source$whereSql ORDER BY $sortColumn $direction, $tieBreaker " .
        "LIMIT $perPage OFFSET " . ($page - 1) * $perPage,
    );
    $stmt->execute($bindings);

    return [
      "rows" => $stmt->fetchAll(),
      "total" => $total,
      "page" => $page,
      "pages" => $pages,
      "per" => $perPage,
      "sort" => $sortColumn,
      "dir" => strtolower($direction),
    ];
  }

  // Returns $date when it is a real Y-m-d date, else null.
  private function validDate(?string $date): ?string {
    $parsed = DateTime::createFromFormat("Y-m-d", (string) $date);
    return $parsed && $parsed->format("Y-m-d") === $date ? $date : null;
  }
}
