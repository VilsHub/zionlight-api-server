<?php
/**
 * One page of the rows of a query, with what is needed to show the others
 */
class Paginator implements JsonSerializable
{
    public $rows;       //the rows of this page, an empty list when there are none
    public $page;       //the page asked for, from 1. It can be past the last one
    public $pages;      //how many pages there are, at least 1
    public $total;      //how many rows there are on all pages
    public $perPage;

    private $name;

    public static function read($db, $sql, $values = [], $perPage = 20, $countSql = null, $name = "page"){
        /**
         * @param string $sql       a SELECT with its ORDER BY and without a LIMIT, which is added here
         * @param string $countSql  counts the rows, with the same values. Only for a query that cannot be counted as it is
         * @param string $name      the name in the address that holds the page, for two lists on one page
         */
        if (!is_int($perPage) || $perPage < 1) throw new InvalidArgumentException("The rows of a page are a whole number from 1");
        $sql = rtrim($sql, "; \t\r\n");

        $list          = new self;
        $list->name    = $name;
        $list->perPage = $perPage;
        $list->page    = self::asked($name);
        $count         = $db->run($countSql ?? "SELECT COUNT(*) FROM ({$sql}\n) AS `all_rows`", $values);
        if (!is_array($count["data"]) || count($count["data"]) != 1 || count($count["data"][0]) != 1) throw new InvalidArgumentException("The query that counts must give one row with one number, how many rows there are");
        $list->total   = (int) current($count["data"][0]);
        $list->pages   = max(1, (int) ceil($list->total / $perPage));

        //Both are whole numbers made here, never text of the visitor
        $offset     = ($list->page - 1) * $perPage;
        $list->rows = $offset < $list->total ? ($db->run("{$sql}\nLIMIT {$perPage} OFFSET {$offset}", $values)["data"] ?: []) : [];
        return $list;
    }
    private static function asked($name){
        $page = $_GET[$name] ?? null;
        return is_string($page) && preg_match('/^[1-9][0-9]{0,8}$/D', $page) ? (int) $page : 1;
    }
    public function url($page){
        //Only the query string, with the visitor's other values kept. A browser adds it to the address it is at
        $query = $_GET;
        unset($query[$this->name]);
        if ($page > 1) $query[$this->name] = $page;
        return "?".http_build_query($query);
    }
    public function links($previous = "Previous", $next = "Next"){
        /**
         * @return string the HTML of the links, empty when there is only one page
         */
        if ($this->pages == 1 && $this->page == 1) return "";
        $here  = min($this->page, $this->pages + 1);
        $parts = [];
        if ($here > 1) $parts[] = $this->link($here - 1, $previous, ' rel="prev"');
        $last   = 0;
        $around = range(max(1, $here - 2), max(1, min($this->pages, $here + 2)));
        foreach (array_unique(array_merge([1], $around, [$this->pages])) as $page) { //the first, the last and those around this one
            if ($page > $last + 1) $parts[] = "<span>&hellip;</span>";
            $parts[] = $page == $this->page ? '<span aria-current="page">'.$page.'</span>' : $this->link($page, $page);
            $last = $page;
        }
        if ($here < $this->pages) $parts[] = $this->link($here + 1, $next, ' rel="next"');
        return '<nav class="pages" aria-label="Pages">'.implode(" ", $parts)."</nav>";
    }
    private function link($page, $text, $more = ""){
        return '<a href="'.htmlspecialchars($this->url($page)).'"'.$more.'>'.htmlspecialchars((string) $text).'</a>';
    }
    public function jsonSerialize(): array { //what json_encode() makes of it
        return ["data" => $this->rows, "page" => $this->page, "pages" => $this->pages, "perPage" => $this->perPage, "total" => $this->total];
    }
}
?>