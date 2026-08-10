<?php
/**
 * Shim que reimplementa la API de PDO sobre mysqli.
 *
 * Motivo: el servidor de producción (AppServ 2008, PHP 5.2.6) tiene cargada
 * la extensión `mysqli` pero NO `pdo_mysql`. Como todo el código del proyecto
 * ya estaba escrito contra la API de PDO (prepare/execute/fetch/fetchAll/
 * fetchColumn/rowCount/lastInsertId/exec/query), en lugar de reescribir las
 * ~25 consultas de funciones.php, proveemos un wrapper que expone esa misma
 * API pero usa mysqli por debajo.
 *
 * Decisiones de diseño:
 *   - Emula prepares (igual que PDO::ATTR_EMULATE_PREPARES=true): tomamos la
 *     SQL con placeholders `?`, escapeamos cada parámetro con
 *     mysqli::real_escape_string y sustituimos. Esto evita el check estricto
 *     de collation utf8mb3 vs utf8mb4 que rompía con native prepares.
 *   - Lanza PDOException (la clase existe porque la extensión PDO base SÍ
 *     está cargada, solo falta pdo_mysql) para que los `catch (PDOException)`
 *     del código existente sigan funcionando.
 *   - No soporta `?` dentro de literales string de la SQL — en este código
 *     todos los `?` son placeholders, no hay literales con `?`.
 *   - No soporta named placeholders `:name` — el código no los usa.
 *   - Para SELECT se usa mysqli_result->fetch_assoc() (devuelve array
 *     asociativo, igual que PDO::FETCH_ASSOC).
 */

if (!class_exists('MysqliPdoStatement', false)) {
class MysqliPdoStatement {
    private $_mysqli;
    private $_sql;
    private $_result;     // mysqli_result o true (INSERT/UPDATE) o null
    private $_fetchedAll = false;
    private $_fetchedRow = false;

    public function __construct($mysqli, $sql) {
        $this->_mysqli = $mysqli;
        $this->_sql = $sql;
    }

    /**
     * Ejecuta la sentencia. $params es un array posicional de valores
     * que se sustituyen en los `?` de la SQL, escapeados.
     */
    public function execute($params = null) {
        if ($params === null) $params = array();
        if (!is_array($params)) {
            $params = array($params);
        }
        $built = $this->_bindParams($this->_sql, $params);
        $res = $this->_mysqli->query($built);
        if ($res === false) {
            throw new PDOException(
                $this->_mysqli->error . ' [SQL: ' . $built . ']'
            );
        }
        $this->_result = $res;
        $this->_fetchedAll = false;
        $this->_fetchedRow = false;
        return true;
    }

    /**
     * Devuelve una fila asociativa, o false si no hay más.
     */
    public function fetch($mode = null) {
        if (!$this->_result || $this->_result === true) {
            return false;
        }
        return $this->_result->fetch_assoc();
    }

    /**
     * Devuelve todas las filas.
     * - Sin modo o PDO::FETCH_ASSOC: array de arrays asociativos.
     * - PDO::FETCH_COLUMN: array plano con los valores de la primera columna.
     */
    public function fetchAll($mode = null) {
        if (!$this->_result || $this->_result === true) {
            return array();
        }
        if (defined('PDO::FETCH_COLUMN') && $mode === PDO::FETCH_COLUMN) {
            $cols = array();
            while ($row = $this->_result->fetch_row()) {
                $cols[] = $row[0];
            }
            return $cols;
        }
        $rows = array();
        while ($row = $this->_result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Devuelve la primera columna de la primera fila, o false.
     */
    public function fetchColumn($colnum = 0) {
        $row = $this->fetch();
        if (!$row) return false;
        $values = array_values($row);
        return isset($values[$colnum]) ? $values[$colnum] : false;
    }

    /**
     * Filas afectadas por la última execute (INSERT/UPDATE/DELETE).
     * Para SELECT, mysqli->affected_rows devuelve -1; en ese caso
     * devolvemos el num_rows del result.
     */
    public function rowCount() {
        $af = $this->_mysqli->affected_rows;
        if ($af === -1 && $this->_result && $this->_result !== true) {
            return $this->_result->num_rows;
        }
        return (int)$af;
    }

    /**
     * No-op (compatibilidad con PDO). mysqli no tiene cursor cliente-side.
     */
    public function closeCursor() {
        if ($this->_result && $this->_result !== true) {
            $this->_result->free();
        }
        $this->_result = null;
        return true;
    }

    public function errorCode() { return $this->_mysqli->errno ? $this->_mysqli->sqlstate : null; }
    public function errorInfo() {
        return array($this->_mysqli->sqlstate, $this->_mysqli->errno, $this->_mysqli->error);
    }

    /**
     * Sustituye los `?` por valores escapeados.
     * No maneja `?` dentro de strings literales de la SQL — el código
     * del proyecto no usa literales con `?`.
     */
    private function _bindParams($sql, $params) {
        if (empty($params)) return $sql;
        $out = '';
        $len = strlen($sql);
        $idx = 0;
        $count = count($params);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($c === '?') {
                if ($idx >= $count) {
                    throw new PDOException(
                        'Falta parámetro #' . ($idx + 1) . ' para la SQL: ' . $sql
                    );
                }
                $out .= $this->_escape($params[$idx]);
                $idx++;
            } else {
                $out .= $c;
            }
        }
        if ($idx < $count) {
            throw new PDOException(
                'Demasiados parámetros: se esperaban ' . $idx . ' pero se pasaron ' . $count
            );
        }
        return $out;
    }

    private function _escape($v) {
        if ($v === null) return 'NULL';
        if (is_bool($v)) return $v ? '1' : '0';
        if (is_int($v)) return (string)$v;
        if (is_float($v)) return (string)$v;
        return "'" . $this->_mysqli->real_escape_string((string)$v) . "'";
    }
}
}

if (!class_exists('MysqliPdo', false)) {
class MysqliPdo {
    public $mysqli;
    private $_inTransaction = false;
    private $_txSavepoints = 0;

    /**
     * Constructor.
     * @param string $host
     * @param string $dbname
     * @param string $user
     * @param string $pass
     * @param string $charset  (utf8 o utf8mb4)
     */
    public function __construct($host, $dbname, $user, $pass, $charset = 'utf8mb4') {
        $this->mysqli = new mysqli($host, $user, $pass, $dbname);
        if ($this->mysqli->connect_errno) {
            throw new PDOException(
                'Connect failed: [' . $this->mysqli->connect_errno . '] '
                . $this->mysqli->connect_error
            );
        }
        // utf8mb4 puede no estar soportado en MySQL antiguo < 5.5.3 — en ese
        // caso, mysqli::set_charset lanza un warning y devuelve false. Lo
        // intentamos y, si falla, caemos a utf8.
        if (!$this->mysqli->set_charset($charset)) {
            if ($charset !== 'utf8') {
                $this->mysqli->set_charset('utf8');
            }
        }
    }

    public function prepare($sql) {
        return new MysqliPdoStatement($this->mysqli, $sql);
    }

    public function query($sql) {
        $stmt = new MysqliPdoStatement($this->mysqli, $sql);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Ejecuta una SQL sin parámetros y devuelve filas afectadas (int).
     */
    public function exec($sql) {
        $res = $this->mysqli->query($sql);
        if ($res === false) {
            throw new PDOException($this->mysqli->error . ' [SQL: ' . $sql . ']');
        }
        return (int)$this->mysqli->affected_rows;
    }

    public function lastInsertId($name = null) {
        return (string)$this->mysqli->insert_id;
    }

    public function quote($value, $type = null) {
        if ($value === null) return 'NULL';
        if (is_int($value)) return (string)$value;
        if (is_float($value)) return (string)$value;
        if (is_bool($value)) return $value ? '1' : '0';
        return "'" . $this->mysqli->real_escape_string((string)$value) . "'";
    }

    public function beginTransaction() {
        if ($this->_inTransaction) {
            // emulate savepoint
            $this->mysqli->query('SAVEPOINT sp' . (++$this->_txSavepoints));
            return true;
        }
        $ok = $this->mysqli->query('START TRANSACTION');
        if (!$ok) throw new PDOException($this->mysqli->error);
        $this->_inTransaction = true;
        return true;
    }

    public function commit() {
        if ($this->_txSavepoints > 0) {
            $this->mysqli->query('RELEASE SAVEPOINT sp' . ($this->_txSavepoints--));
            return true;
        }
        $ok = $this->mysqli->query('COMMIT');
        if (!$ok) throw new PDOException($this->mysqli->error);
        $this->_inTransaction = false;
        return true;
    }

    public function rollBack() {
        if ($this->_txSavepoints > 0) {
            $this->mysqli->query('ROLLBACK TO SAVEPOINT sp' . ($this->_txSavepoints--));
            return true;
        }
        $ok = $this->mysqli->query('ROLLBACK');
        if (!$ok) throw new PDOException($this->mysqli->error);
        $this->_inTransaction = false;
        return true;
    }

    public function inTransaction() { return $this->_inTransaction; }

    public function errorCode() { return $this->mysqli->errno ? $this->mysqli->sqlstate : null; }
    public function errorInfo() {
        return array($this->mysqli->sqlstate, $this->mysqli->errno, $this->mysqli->error);
    }

    public function getAttribute($attr) { return null; }
    public function setAttribute($attr, $val) { return true; }
}
}