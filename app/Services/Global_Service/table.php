<?php

namespace App\Services\Global_Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class table
{
    /**
     * Universal table engine with
     * search, filter, sorting, join, meta, relations
     */
    public function getTableData(array $config = [])
    {
        $table       = $config['table'];
        $page    = isset($_GET['page'])  ? (int)$_GET['page']  : 1;
        $perPage = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $searchCols  = $config['search_columns'] ?? [];
        $search      = $config['search'] ?? null;
        $sortField   = $config['sort_field'] ?? "$table.id";
        $sortOrder   = $config['sort_order'] ?? 'DESC';
        $select      = $config['select'] ?? ["$table.*"];
        $filters     = $config['filters'] ?? [];
        $joins       = $config['joins'] ?? []; 
        $meta        = $config['meta'] ?? [];
        $customQuery = $config['custom_query'] ?? null;
        $groupBy = $config['group_by'] ?? [];


        $query = DB::table($table)->select($select);

        // ------------------------------
        // APPLY JOINS (FIXED)
        // ------------------------------
        foreach ($joins as $join) {
            $type = $join['type'] ?? 'left';
            
            // Check if closure is provided for complex joins
            if (isset($join['closure']) && $join['closure'] instanceof \Closure) {
                if ($type === 'right') {
                    $query->rightJoin($join['table'], $join['closure']);
                } elseif ($type === 'inner') {
                    $query->join($join['table'], $join['closure']);
                } else {
                    $query->leftJoin($join['table'], $join['closure']);
                }
            } else {
                // Standard join with ON condition
                $joinClosure = function($joinQuery) use ($join) {
                    // Apply primary ON condition
                    $joinQuery->on($join['on'][0], $join['on'][1], $join['on'][2]);
                    
                    // Apply additional ON conditions
                    if (isset($join['additional_on'])) {
                        foreach ($join['additional_on'] as $condition) {
                            $joinQuery->on($condition[0], $condition[1], $condition[2]);
                        }
                    }
                    
                    // Apply WHERE conditions within JOIN
                    if (isset($join['where'])) {
                        foreach ($join['where'] as $where) {
                            if (count($where) == 2) {
                                $joinQuery->where($where[0], $where[1]);
                            } else {
                                $joinQuery->where($where[0], $where[1], $where[2]);
                            }
                        }
                    }
                    
                    // Apply OR WHERE conditions
                    if (isset($join['or_where'])) {
                        foreach ($join['or_where'] as $where) {
                            if (count($where) == 2) {
                                $joinQuery->orWhere($where[0], $where[1]);
                            } else {
                                $joinQuery->orWhere($where[0], $where[1], $where[2]);
                            }
                        }
                    }
                    
                    // Apply whereIn conditions
                    if (isset($join['where_in'])) {
                        foreach ($join['where_in'] as $col => $values) {
                            $joinQuery->whereIn($col, $values);
                        }
                    }
                    
                    // Apply whereNull conditions
                    if (isset($join['where_null'])) {
                        foreach ($join['where_null'] as $col) {
                            $joinQuery->whereNull($col);
                        }
                    }
                    
                    // Apply whereNotNull conditions
                    if (isset($join['where_not_null'])) {
                        foreach ($join['where_not_null'] as $col) {
                            $joinQuery->whereNotNull($col);
                        }
                    }
                };
                
                // Apply join with correct syntax
                if ($type === 'right') {
                    $query->rightJoin($join['table'], $joinClosure);
                } elseif ($type === 'inner') {
                    $query->join($join['table'], $joinClosure);
                } else {
                    $query->leftJoin($join['table'], $joinClosure);
                }
            }
        }

        // ------------------------------
        // APPLY SEARCH
        // ------------------------------
        if ($search && !empty($searchCols)) {
            $query->where(function ($q) use ($searchCols, $search) {
                foreach ($searchCols as $col) {
                    $q->orWhere($col, 'LIKE', "%$search%");
                }
            });
        }

        // ------------------------------
        // APPLY FILTERS
        // ------------------------------
        // ADVANCED FILTER SYSTEM (LIKE / BETWEEN / > < / != / IN)
        foreach ($filters as $key => $value) {
        
            // LIKE: ['like' => '%abc%']
            if (is_array($value) && isset($value['like'])) {
                $query->where($key, 'LIKE', "%{$value['like']}%");
                continue;
            }
        
            // Starts with: ['start' => 'abc']
            if (is_array($value) && isset($value['start'])) {
                $query->where($key, 'LIKE', "{$value['start']}%");
                continue;
            }
        
            // Ends with: ['end' => 'xyz']
            if (is_array($value) && isset($value['end'])) {
                $query->where($key, 'LIKE', "%{$value['end']}");
                continue;
            }
        
            // Range: ['between' => ['2024-01-01','2024-01-31']]
            if (is_array($value) && isset($value['between'])) {
                $query->whereBetween($key, $value['between']);
                continue;
            }
        
            // IN condition: ['in' => [1,2,3]]
            if (is_array($value) && isset($value['in'])) {
                $query->whereIn($key, $value['in']);
                continue;
            }
        
            // Custom operator: ['>' => 500]
            if (is_array($value)) {
                foreach ($value as $operator => $val) {
                    $query->where($key, $operator, $val);
                }
                continue;
            }
        
            // Default equals
            if ($value !== null && $value !== '') {
                $query->where($key, $value);
            }
        }

        
        // ------------------------------
        // AUTO PERMISSION SYSTEM
        // ------------------------------
        if (!empty($config['permissions'])) {
            foreach ($config['permissions'] as $col => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                if (strpos($col, '.') !== false) {
                    [$tbl, $column] = explode('.', $col);
                } else {
                    $tbl = $table;
                    $column = $col;
                }
        
                if (Schema::hasColumn($tbl, $column)) {
                    $query->where($col, $val);
                }
            }
        }
        
        
        // ------------------------------
            // APPLY GROUP BY
        // ------------------------------
        if (!empty($groupBy)) {
            foreach ((array) $groupBy as $group) {
                $query->groupBy($group);
            }
        }

        
        
        // ------------------------------
        // APPLY SORTING
        // ------------------------------
        $query->orderBy($sortField, $sortOrder);

        // ------------------------------
        // CUSTOM WHERE BLOCK
        // ------------------------------
        if ($customQuery instanceof \Closure) {
            $query = $customQuery($query);
        }

        // FETCH TOTAL BEFORE PAGINATION
        if (!empty($groupBy)) {
            $countQuery = clone $query;
            $total = $countQuery->get()->count();
        } else {
            $total = $query->count();
        }


        $data = $query->skip(($page - 1) * $perPage)
                      ->take($perPage)
                      ->get();
        
        return [
            'data'         => $data,
            'meta'         => [
                'total'       => $total, 
                'active_page' => $page, 
                'limit'       => $perPage, 
                'pages'       => ceil($total / $perPage)
            ]     
        ];
    }
}