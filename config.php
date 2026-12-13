<?php
/* include this first to every webpage */
// for php stuff
define("ROOT_DIR", __DIR__);
define("INCLUDES_DIR", ROOT_DIR . "/pupstc-library/includes");

// for html stuff
define("BASE_URL", "/VisiDoor/pupstc-library");
define("ASSETS_DIR", BASE_URL . "/assets");

// bootstrap
define("BS_CSS", "/VisiDoor/node_modules/bootstrap/dist/css/bootstrap.min.css");
define(
  "BS_JS",
  "/VisiDoor/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js",
);

// fontawesome
define(
  "FA_CSS",
  "/VisiDoor/node_modules/@fortawesome/fontawesome-free/css/all.min.css",
);

// db stuff
$localConfigPath = ROOT_DIR . "/config.local.php";
$localConfig = file_exists($localConfigPath) ? require $localConfigPath : [];

define("DB_HOST", $localConfig["db_host"] ?? "localhost");
define("DB_NAME", $localConfig["db_name"] ?? "visidoor");
define("DB_USER", $localConfig["db_user"] ?? "postgres");
define("DB_PASS", $localConfig["db_pass"] ?? "");

define("DB_ADMIN_HOST", $localConfig["db_admin_host"] ?? "localhost");
define("DB_ADMIN_NAME", $localConfig["db_admin_name"] ?? "visidoor");
define("DB_ADMIN_USER", $localConfig["db_admin_user"] ?? "postgres");
define("DB_ADMIN_PASS", $localConfig["db_admin_pass"] ?? "");
