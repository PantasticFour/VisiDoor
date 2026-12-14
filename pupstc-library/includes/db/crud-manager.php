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

   public function getMetrics() {
     $stmt = $this->pdo->query("SELECT * FROM fn_get_overview_metrics()");
     $metrics = $stmt->fetch() ?: [
       "total_visitors" => 0,
       "total_unique_visitors" => 0,
       "monthly_visits" => 0,
     ];
     return $metrics;
   }
 }
