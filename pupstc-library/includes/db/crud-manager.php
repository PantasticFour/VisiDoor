 <?php class CrudManager {
   private PDO $pdo;

   public function __construct(PDO $pdo) {
     $this->pdo = $pdo;
   }

   // TODO: pagination
   public function getRecentVisitors() {
     $stmt = $this->pdo->query(
       "SELECT *
        FROM vw_recent_visitors
        ORDER BY time_in DESC
        LIMIT 10",
     );
     return $stmt->fetchAll();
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

   public function login(string $username, string $password): ?array {
     if ($username === "" || $password === "") {
       return null;
     }

     $stmt = $this->pdo->prepare(
       "SELECT account_id, username, hashed_password FROM accounts WHERE username = :username LIMIT 1",
     );
     $stmt->execute([":username" => $username]);
     $account = $stmt->fetch();

     if (
       !$account ||
       !password_verify($password, $account["hashed_password"])
     ) {
       return null;
     }

     return [
       "account_id" => (int) $account["account_id"],
       "username" => $account["username"],
     ];
   }
 }
