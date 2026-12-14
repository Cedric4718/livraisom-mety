<?php
/**
 * Minimal PDO-like wrapper around SQLite using python3 (works when pdo_sqlite is missing).
 * Supports: exec, query, prepare/execute/fetchAll, setAttribute.
 */
class DB {
    private $path;
    public $lastError = '';
    public function __construct($path) {
        $this->path = $path;
    }
    public function setAttribute($a, $b) {}
    public function exec($sql) {
        $this->run($sql);
        return 0;
    }
    public function query($sql) {
        $rows = $this->run($sql, true);
        return new DBStmt($rows);
    }
    public function prepare($sql) {
        return new DBPrepared($this, $sql);
    }
    public function run($sql, $fetch = false) {
        $script = <<<'PY'
import sqlite3, sys, json
db = sys.argv[1]
sql = sys.stdin.read()
con = sqlite3.connect(db)
con.row_factory = sqlite3.Row
con.execute("PRAGMA foreign_keys=ON")
try:
    cur = con.cursor()
    cur.executescript(sql) if (not sys.argv[2]=='fetch' and ';' in sql.strip().rstrip(';')) else cur.execute(sql)
    if sys.argv[2]=='fetch':
        rows = [dict(r) for r in cur.fetchall()]
        sys.stdout.write(json.dumps(rows, ensure_ascii=False))
    else:
        # try fetch in case it's a select
        try:
            rows = [dict(r) for r in cur.fetchall()]
            sys.stdout.write(json.dumps(rows, ensure_ascii=False))
        except:
            con.commit()
            sys.stdout.write("[]")
    con.commit()
except Exception as e:
    sys.stderr.write(str(e))
    sys.exit(1)
finally:
    con.close()
PY;
        $mode = $fetch ? 'fetch' : 'exec';
        $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
        $proc = proc_open(['python3','-c',$script, $this->path, $mode], $descriptors, $pipes);
        if (!is_resource($proc)) throw new Exception('Cannot start python3');
        fwrite($pipes[0], $sql);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $code = proc_close($proc);
        if ($code !== 0) throw new Exception('SQL error: '.$err.' | SQL: '.substr($sql,0,200));
        $out = trim($out);
        if ($out === '') return [];
        $rows = json_decode($out, true);
        return is_array($rows) ? $rows : [];
    }
}

class DBStmt {
    private $rows;
    public function __construct($rows) { $this->rows = $rows; }
    public function fetchAll($mode = null) { return $this->rows; }
    public function fetch($mode = null) { return $this->rows[0] ?? false; }
}

class DBPrepared {
    private $db; private $sql; private $rows = [];
    public function __construct($db, $sql) { $this->db = $db; $this->sql = $sql; }
    public function execute($params = []) {
        $sql = $this->sql;
        // replace named params (longest first to avoid prefix collisions)
        $keys = array_keys($params);
        usort($keys, function($a,$b){ return strlen((string)$b) - strlen((string)$a); });
        foreach ($keys as $k) {
            $v = $params[$k];
            $name = ($k[0] === ':') ? $k : ':'.$k;
            $val = $this->quote($v);
            $sql = preg_replace('/' . preg_quote($name, '/') . '(?![a-zA-Z0-9_])/', $val, $sql);
        }
        $this->rows = $this->db->run($sql, true);
        return true;
    }
    public function fetchAll($mode = null) { return $this->rows; }
    public function fetch($mode = null) { return $this->rows[0] ?? false; }
    private function quote($v) {
        if ($v === null) return 'NULL';
        if (is_int($v) || is_float($v)) return (string)$v;
        return "'" . str_replace("'", "''", (string)$v) . "'";
    }
}
