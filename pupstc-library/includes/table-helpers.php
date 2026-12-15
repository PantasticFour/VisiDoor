<?php
// Shared helpers for sortable, paginated tables. State lives in GET params (prefixed per table).

function escapeHtml($text): string {
  return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Only string GET params, so array-style params can't reach the queries.
function tbl_get(): array {
  return array_filter($_GET, "is_string");
}

function tbl_url(array $overrides, string $hash): string {
  return "?" . http_build_query(array_merge(tbl_get(), $overrides)) . "#" . $hash;
}

// Sortable <th>: first click asc, click again desc.
function tbl_th(
  string $label,
  string $column,
  array $table,
  string $prefix,
  string $hash,
): string {
  $isSorted = $table["sort"] === $column;
  $isAscending = $table["dir"] === "asc";
  $nextDirection = $isSorted && $isAscending ? "desc" : "asc";
  $arrow = $isSorted ? ($isAscending ? " &#9650;" : " &#9660;") : "";
  $ariaSort = $isSorted
    ? ' aria-sort="' . ($isAscending ? "ascending" : "descending") . '"'
    : "";
  $href = escapeHtml(
    tbl_url(
      [
        $prefix . "sort" => $column,
        $prefix . "dir" => $nextDirection,
        $prefix . "page" => 1,
      ],
      $hash,
    ),
  );

  return "<th$ariaSort><a class=\"sort-link\" href=\"$href\">" .
    escapeHtml($label) .
    "$arrow</a></th>";
}

// "Showing 1-10 of N <noun>" plus previous/next buttons.
function tbl_pager(array $table, string $prefix, string $hash, string $noun): string {
  $firstRow = $table["total"] ? ($table["page"] - 1) * $table["per"] + 1 : 0;
  $lastRow = min($table["total"], $table["page"] * $table["per"]);

  $button = function (
    string $icon,
    string $label,
    int $targetPage,
    bool $isDisabled,
  ) use ($prefix, $hash) {
    if ($isDisabled) {
      return "<button class=\"pagination-btn\" type=\"button\" aria-label=\"$label\" disabled>$icon</button>";
    }
    $href = escapeHtml(tbl_url([$prefix . "page" => $targetPage], $hash));
    return "<a class=\"pagination-btn\" aria-label=\"$label\" href=\"$href\">$icon</a>";
  };

  return "<div class=\"table-footer\"><span>Showing $firstRow&ndash;$lastRow of {$table["total"]} $noun</span>" .
    "<div class=\"pagination-controls\">" .
    $button("&#9664;", "Previous page", $table["page"] - 1, $table["page"] <= 1) .
    $button("&#9654;", "Next page", $table["page"] + 1, $table["page"] >= $table["pages"]) .
    "</div></div>";
}
