<?php

namespace munkireport\lib;

use \PDO;

class Tablequery
{

    private $cfg = array();

    public function __construct($cfg = '')
    {
        $this->cfg = $cfg;
    }

    // Clean unsafe strings
    public function dirify($string, $chars = '\w')
    {
        return preg_replace("/[^$chars]/", '', $string);
    }

    private function sanitize_column_name($string)
    {
        return preg_replace("/[^a-zA-Z0-9._]/", '', $string);
    }

    private function sanitize_sort_order($string)
    {
        return preg_replace("/[^a-zA-Z]/", '', $string);
    }

    // ------------------------------------------------------------------------

    /**
     * Split a global search string into LIKE terms.
     * Unquoted tokens split on whitespace / , / ; (multi-term OR).
     * Double-quoted spans stay as one phrase: "Adobe Photoshop".
     */
    private function parseGlobalSearchTerms($search)
    {
        $terms = array();
        $search = trim((string) $search);
        if ($search === '') {
            return $terms;
        }

        if (preg_match_all('/"([^"]*)"|([^\s,;]+)/', $search, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (isset($match[0][0]) && $match[0][0] === '"') {
                    $term = $match[1];
                } else {
                    $term = $match[2];
                }
                if ($term === '') {
                    continue;
                }
                $terms[] = $term;
            }
        }

        return array_slice($terms, 0, 100);
    }

    /**
     * Retrieve all entries for serial
     *
     * @param string serial
     * @return array
     * @author abn290
     **/
    public function fetch($cfg)
    {

        // Quick debug
        $debug = false;

        $dbh = getdbh();

        // Initial value
        $recordsTotal = 0;

        // Output array
        $output = array(
            "draw" => intval($cfg['draw']),
            "data" => array()
        );

        // Get tables from column names
        $tables = array();

        // Add the reportdata table
        $tables['reportdata'] = 1;

        $formatted_columns = $columns = $search_cols = array();
        foreach ($cfg['columns'] as $pos => $column) {
            $column_name = $this->sanitize_column_name($column['name']);
            $tbl_col_array = explode('.', $column_name);
            if (count($tbl_col_array) == 2) {
            // Store table name
                $tables[$tbl_col_array[0]] = 1;
                // Format column name
                $formatted_columns[$pos] = sprintf(
                    '`%s`.`%s`',
                    $tbl_col_array[0],
                    $tbl_col_array[1]
                );
            } else {
                $formatted_columns[$pos] = sprintf('`%s`', $column_name);
            }
            $columns[$pos] = $column_name;

            // Check if search in column
            if (isset($column['search']['value']) && $column['search']['value']) {
                $search_cols[$pos] = $column['search']['value'];
            }
        }

        // Select
        $select = "SELECT ".implode(',', $formatted_columns);

        $tbl_list = array_keys($tables);

        // From
        $from = 'FROM ' . array_shift($tbl_list);

        // Join
        foreach ($tbl_list as $name) {
            $from .= " LEFT JOIN $name USING (serial_number)";
        }

        // Where not empty
        $where = '';
        if ($cfg['mrColNotEmpty']) {
            $where = sprintf('WHERE %s IS NOT NULL', $this->sanitize_column_name($cfg['mrColNotEmpty']));
        }

        // Where not empty or blank
        if ($cfg['mrColNotEmptyBlank']) {
            $where = sprintf("WHERE %s != ''", $this->sanitize_column_name($cfg['mrColNotEmptyBlank']));
        }

        $bindings = array();

        // Extra where clause (can only do is equal)
        if (is_array($cfg['where'])) {
            foreach ($cfg['where'] as $entry) {
                $operator = isset($entry['operator']) ? $entry['operator'] : '=';

                // Sanitize input
                $entry['table'] = $this->dirify($entry['table']);
                $entry['column'] = $this->dirify($entry['column']);
                $operator = $this->dirify($operator, '!=<>');
                $bindings[] = $entry['value'];

                $my_where = sprintf("%s.%s $operator ?", $entry['table'], $entry['column']);
                if ($where) {
                    $where .= ' AND (' . $my_where . ')';
                } else {
                    $where = 'WHERE (' .$my_where . ')';
                }
            }
        }

        // Business unit filter
        if ($where) {
            $where .= get_machine_group_filter('AND');
        } else {
            $where = get_machine_group_filter();
        }

        // Get total records
        $sql = "
            SELECT COUNT(1) as count
            $from
            $where";

        if ($debug) {
            print $sql;
        }

        if (! $stmt = $dbh->prepare($sql)) {
            $err = $dbh->errorInfo();
            die($err[2]);
        }
        $stmt->execute($bindings);// $bindings );
        if ($rs = $stmt->fetch(PDO::FETCH_OBJ)) {
            $recordsTotal = $rs->count;
        }

        // Paging
        $sLimit = sprintf(
            ' LIMIT %d,%d',
            filter_var($cfg['start'], FILTER_SANITIZE_NUMBER_INT),
            filter_var($cfg['length'], FILTER_SANITIZE_NUMBER_INT)
        );

        // Show all
        if ($cfg['length'] == -1) {
            $sLimit = '';
        }

        // Ordering
        $sOrder = "";
        if (count($cfg['order'])) {
            $sOrder = "ORDER BY  ";
            $order_arr = [];
            foreach ($cfg['order'] as $order_entry) {
                $order_arr[] = sprintf('%s %s', 
                    $this->sanitize_column_name($formatted_columns[$order_entry['column']]),
                    $this->sanitize_sort_order($order_entry['dir'])
                );
            }
            $sOrder = "ORDER BY  ".implode(',', $order_arr);
        }

        // Search
        // Search columns overrides global search
        $sWhere = $where;
        if ($search_cols) {
            $sWhere = $where ? $where . " AND (" : "WHERE (";
            foreach ($search_cols as $pos => $val) {
                if (preg_match('/^([<>=!]+)\s*(\d+(?:\.\d+)?)$/', $val, $m)) {
                    $operator = $this->dirify($m[1], '!=<>');
                    $bindings[] = $m[2];
                    $compstr = " $operator ?";
                } elseif (preg_match('/^BETWEEN\s+(\d+)\s+AND\s+(\d+)$/i', $val, $m)) {
                    $bindings[] = $m[1];
                    $bindings[] = $m[2];
                    $compstr = " BETWEEN ? AND ?";
                } elseif (preg_match('/[%_]+/', $val)) {
                    $bindings[] = $val;
                    $compstr = " LIKE ?";
                } else {
                    $bindings[] = $val;
                    $compstr = " = ?";
                }

                $sWhere .= $formatted_columns[$pos].$compstr." OR ";
            }
            $sWhere = substr_replace($sWhere, "", -3);
            $sWhere .= ')';
        } elseif ($cfg['search']) {
            // Multi-term OR across columns (spaces / , / ;). Double-quoted spans stay one phrase.
            $search_terms = $this->parseGlobalSearchTerms($cfg['search']);

            if (!empty($search_terms)) {
                $sWhere = $where ? $where . " AND (" : "WHERE (";
                $term_clauses = array();
                foreach ($search_terms as $term) {
                    $col_clauses = array();
                    foreach ($formatted_columns as $col) {
                        $bindings[] = '%'.$term.'%';
                        $col_clauses[] = $col." LIKE ?";
                    }
                    $term_clauses[] = '(' . implode(' OR ', $col_clauses) . ')';
                }
                $sWhere .= implode(' OR ', $term_clauses);
                $sWhere .= ')';
            }
        }


        // Get filtered results count
        $recordsFiltered = $recordsTotal;
        if ($sWhere) {
            $sql = "
                SELECT COUNT(*) as count
                $from
                $sWhere";

            if ($debug) {
                echo "\nFiltered count: $sql";
                print_r($bindings);
            }

            if (! $stmt = $dbh->prepare($sql)) {
                $err = $dbh->errorInfo();
                die($err[2]);
            }
            $stmt->execute($bindings);//  );
            if ($rs = $stmt->fetch(PDO::FETCH_OBJ)) {
                $recordsFiltered = $rs->count;
            }
        }

        $output["recordsTotal"] = $recordsTotal;
        $output["recordsFiltered"] = $recordsFiltered;


        $sql = "
        $select
        $from
        $sWhere
        $sOrder
        $sLimit
        ";

        if ($debug) {
            echo "\nFiltered: $sql";
        }

        // When in debug mode, send sql as well
        if (conf('debug')) {
            $output['sql'] = str_replace("\n", '', $sql);
        }

        if (! $stmt = $dbh->prepare($sql)) {
            $err = $dbh->errorInfo();
            die($err[2]);
        }
        $stmt->execute($bindings);// $bindings );
        $arr=array();
        while ($rs = $stmt->fetch(PDO::FETCH_NUM)) {
            $output['data'][] = $rs;
        }

        return $output;
    }
}
