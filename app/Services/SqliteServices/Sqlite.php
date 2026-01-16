<?php

namespace App\Services\SqliteServices;

use PDO;
use Exception;

class Sqlite {

    protected $db;
    protected $table;

    public function __construct(string $filePath = "/tmp/location_buffer.db")
    {
        $this->db = new PDO("sqlite:$filePath");
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Performance Boost
        $this->db->exec("PRAGMA journal_mode = WAL;");
        $this->db->exec("PRAGMA synchronous = NORMAL;");
    }

    public function table(string $table)
    {
        $this->table = $table;
        return $this;
    }

    /* ========== AUTO CREATE TABLE IF NOT EXISTS ========== */
    public function createTableIfNotExists(array $columns)
    {
        if(!$this->table) throw new Exception("Table name not set, use ->table('name') first.");

        $defs = [];
        foreach($columns as $name => $type){
            $defs[] = "$name $type";
        }

        $schema = implode(", ", $defs);

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} ($schema)";
        return $this->db->exec($sql);
    }

    /* ========== INSERT SINGLE RECORD ========== */
    public function insert(array $data)
    {
        $columns = implode(",", array_keys($data));
        $placeholders = ":" . implode(",:", array_keys($data));

        $stmt = $this->db->prepare("INSERT INTO {$this->table} ($columns) VALUES ($placeholders)");

        foreach($data as $key=>$val){
            $stmt->bindValue(":$key",$val);
        }

        return $stmt->execute();
    }

    /* ========== BULK INSERT ========== */
    public function insertBulk(array $rows)
    {
        if(empty($rows)) return false;

        $columns = implode(",", array_keys($rows[0]));
        $values = [];

        foreach($rows as $row){
            $rowVals = array_map(fn($v)=>$this->db->quote($v), $row);
            $values[] = "(" . implode(",",$rowVals) . ")";
        }

        $sql = "INSERT INTO {$this->table} ($columns) VALUES " . implode(",", $values);
        return $this->db->exec($sql);
    }

    /* ========== FETCH RECORDS ========== */
    public function fetch($limit=null)
    {
        $query = "SELECT * FROM {$this->table}";
        if($limit) $query .= " LIMIT $limit";

        return $this->db->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ========== COUNT ROWS ========== */
    public function count()
    {
        return $this->db->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
    }

    /* ========== CLEAR TABLE ========== */
    public function clear()
    {
        return $this->db->exec("DELETE FROM {$this->table}");
    }

    /* ========== DELETE by CONDITION ========== */
    public function deleteWhere(string $condition)
    {
        return $this->db->exec("DELETE FROM {$this->table} WHERE $condition");
    }
}
