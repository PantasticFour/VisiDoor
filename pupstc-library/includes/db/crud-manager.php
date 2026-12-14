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
 }
