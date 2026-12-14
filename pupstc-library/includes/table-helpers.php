<?php
// Shared helpers for sortable, paginated tables. State lives in GET params (prefixed per table).
function h($s): string {
  return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
}

function tbl_get(): array {
  return array_filter($_GET, "is_string");
}

function tbl_url(array $over, string $hash): string {
  return "?" . http_build_query(array_merge(tbl_get(), $over)) . "#" . $hash;
}

// Sortable <th>: first click asc, click again desc.
function tbl_th(
  string $label,
  string $col,
  array $t,
  string $p,
  string $hash,
): string {
  $on = $t["sort"] === $col;
  $next = $on && $t["dir"] === "asc" ? "desc" : "asc";
  $arrow = $on ? ($t["dir"] === "asc" ? " &#9650;" : " &#9660;") : "";
  $aria = $on
    ? ' aria-sort="' . ($t["dir"] === "asc" ? "ascending" : "descending") . '"'
    : "";
  $href = h(
    tbl_url(
      [$p . "sort" => $col, $p . "dir" => $next, $p . "page" => 1],
      $hash,
    ),
  );
  return "<th$aria><a class=\"sort-link\" href=\"$href\">" .
    h($label) .
    "$arrow</a></th>";
}

function tbl_pager(array $t, string $p, string $hash, string $noun): string {
  $from = $t["total"] ? ($t["page"] - 1) * $t["per"] + 1 : 0;
  $to = min($t["total"], $t["page"] * $t["per"]);
  $btn = function (string $icon, string $label, int $pg, bool $off) use (
    $p,
    $hash,
  ) {
    return $off
      ? "<button class=\"pagination-btn\" type=\"button\" aria-label=\"$label\" disabled>$icon</button>"
      : "<a class=\"pagination-btn\" aria-label=\"$label\" href=\"" .
          h(tbl_url([$p . "page" => $pg], $hash)) .
          "\">$icon</a>";
  };
  return "<div class=\"table-footer\"><span>Showing $from&ndash;$to of {$t["total"]} $noun</span>" .
    "<div class=\"pagination-controls\">" .
    $btn("&#9664;", "Previous page", $t["page"] - 1, $t["page"] <= 1) .
    $btn("&#9654;", "Next page", $t["page"] + 1, $t["page"] >= $t["pages"]) .
    "</div></div>";
}
