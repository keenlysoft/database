<?php
namespace database;

/**
 * This file is part of keenly from.
 * 
 * @author brain_yang<qiaopi520@qq.com>
 * (c) brain_yang
 * github: https://github.com/keenlysoft/
 * @time 2018年1月27日
 * For the full copyright and license information, please view the LICENSE
 */
use keenly\config;
use keenly\base\Singleton;

class ActiveRecord extends BaseActiveRecord implements ActiveRecordInterface
{
    
    use Singleton;

    public $_params;

    public $pagination;

    protected $dbh;

    protected $select;

    private static $initDB = FALSE;

    private static $base = 'database\base';

    private static $SetDB = null;

    private $_sqlAR = [];

    private $sqlval = [];

    private $child;

    private $arWhere = '';

    private $querySuffix = '';

    protected static $Pre;

    protected $_pval = [];

    protected $isPretreatment = FALSE;

    private $isAr = FALSE;

    private $find = FALSE;

    private $sqlstr;

    public function init()
    {
        $this->select = '';
        $this->arWhere = '';
        $this->querySuffix = '';
        $this->sqlstr = '';
        $this->_pval = [];
        $this->isPretreatment = false;
        $this->isAr = false;
        $this->find = false;
    }

    /**
     * model::find([])->where([])->one();
     * $select,$boole = true
     *
     * @ $boole
     */
    public static function find()
    {
        $self = self::I();
        $self->init();
        $self->child = self::lectionClass(get_called_class());
        $self->find = true;
        $self->BindSelect();
        $self->_sqlAR['select'] = count(func_get_args()) == 1 ? func_get_args()['0'] : '*';
        $self->disposeSelectSQL();
        return $self;
    }

    // 绑定 select 设置数据库
    private function BindSelect()
    {
        $this->setDB();
    }

    private function setDB()
    {
        if ($this->DbInstanceExist()) {
            return $this;
        }
        $mysql = config::reload('database')->Get('mysql', "separation");
        if ($mysql && ! self::$SetDB) {
            self::$SetDB = $this->find ? 'vice-' : 'master';
        } elseif (! self::$SetDB) {
            self::$SetDB = 'master';
        }
        if (! isset($this->dbh) && empty($this->dbh)) {
            if (self::$initDB) {
                $this->dbh = self::lectionClass(self::$base, self::$SetDB, self::$initDB);
            } else {
                $this->dbh = self::lectionClass(self::$base, self::$SetDB);
            }
        }
        return $this;
    }

    // 切换数据库
    public static function SwitchDB($database)
    {
        return self::$SetDB = $database;
    }

    // 初始化
    public static function InitDB()
    {
        self::$Switch = self::$SetDB = null;
        self::$initDB = true;
    }

    private function disposeSelectSQL()
    {
        $fields = $this->_sqlAR['select'] ?? '*';
        if (is_array($fields)) {
            $fields = implode(', ', array_map([$this, 'quoteIdentifier'], $fields));
        }
        $this->select .= 'SELECT ' . ($fields ?: '*') . $this->ProcessingTable();
    }

    public function where()
    {
        if (! $args = func_get_args())
            return $this;
        $getArg = empty($args['0']) ? false : 1;
        if (empty($getArg)) {
            return $this;
        }
        return $this->disposeWhereParams(func_get_arg(0));
    }

    private function ProcessingTable()
    {
        return ' FROM ' . $this->GetTable();
    }

    /**
     *
     * @name Get Database table name;
     *      
     */
    public function GetTable()
    {
        if (! $this->dbh) {
            $this->setDB();
        }
        if (! $this->child)
            $this->child = self::lectionClass(get_called_class());
        if (isset($this->child->table))
            return $this->dbh->dh->db['prefix'] . $this->child->table;
    }

    /**
     * pwhere
     * example:pwhere(['id'=>'100','name'=>'ssc'])
     * example:pwhere('<',['id'=>'100','name'=>'ssc'])
     * example:pwhere(">",['id'=>'100','name'=>'ssc'],'and')
     * 
     * @return :
     */
    public function pwhere()
    {
        $this->find = true;
        $args = func_get_args();
        switch (func_num_args()) {
            case 1:
                $this->disposePrepare($args['0']);
                break;
            case 2:
                $this->disposePrepare($args['1'], $args['0']);
                break;
            case 3:
                $this->disposePrepare($args['1'], $args['0'], $args['2']);
                break;
        }
        return $this;
    }

    /**
     *
     * @name like
     *       example:like('field','name',a);
     *       left = l || right = r || all = a
     */
    public function likeWhere($field, $key, $around = 'a')
    {
        if (!in_array($around, ['a', 'l', 'r'], true)) {
            throw new \InvalidArgumentException('Invalid LIKE direction.');
        }
        $field = $this->quoteIdentifier($field);
        $key = strtr((string) $key, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = ($around === 'l' ? '' : '%').$key.($around === 'r' ? '' : '%');
        return $this->appendPredicate($field.' LIKE '.$this->selectParam($pattern)." ESCAPE '!'");
    }

    /**
     *
     * @name limit
     * @param 开始数字 $m            
     * @param offset $n            
     */
    public function limit($m, $n = 0)
    {
        $m = $this->normalizeNonNegativeInteger($m, 'limit');
        $n = $this->normalizeNonNegativeInteger($n, 'offset');
        if ($n == 0) {
            $this->querySuffix .= " limit $m";
        } else {
            $this->querySuffix .= " limit $m,$n";
        }
        return $this;
    }

    /**
     *
     * @name offset
     * @param 开始数字 $m            
     * @param offset $n            
     */
    public function offset($n)
    {
        $n = $this->normalizeNonNegativeInteger($n, 'offset');
        $this->querySuffix .= " offset $n";
        return $this;
    }

    /**
     * orderBy("name desc');
     * 
     * @param
     *            $firldsort
     */
    public function orderBy($firldsort)
    {
        $this->querySuffix .= " ORDER BY ".$this->formatOrderBy($firldsort);
        return $this;
    }

    /**
     * groupBy('id')
     */
    public function groupBy($by)
    {
        $this->querySuffix .= " GROUP BY ".$this->formatIdentifierList($by);
        return $this;
    }

    /**
     * example:inwhere('filed',['q','b'])
     */
    public function inWhere()
    {
        if (func_num_args() !== 2) {
            throw new \InvalidArgumentException('Expected a field and a list of values.');
        }
        $field = $this->quoteIdentifier(func_get_arg(0));
        $values = func_get_arg(1);
        if (is_array($values)) {
            if (!$values) {
                return $this->appendPredicate('0 = 1');
            }
            $values = implode(', ', array_map([$this, 'selectParam'], $values));
        }
        // A raw subquery remains supported for trusted application code.
        return $this->appendPredicate($field.' IN ('.$values.')');
    }

    private function selectParam($value)
    {
        $this->isPretreatment = true;
        $key = ':p'.count($this->_pval);
        $this->_pval[$key] = $value;
        return $key;
    }

    private function appendPredicate($condition, $join = 'AND')
    {
        $this->arWhere .= ($this->arWhere === '' ? '' : ' '.$join.' ').$condition;
        return $this;
    }

    private function disposePrepare($params, $operator = '=', $bit = 'AND')
    {
        $operator = strtoupper(trim($operator));
        $bit = strtoupper(trim($bit));
        if (!in_array($operator, ['=', '!=', '<>', '<', '>', '<=', '>=', '<=>', 'LIKE', 'NOT LIKE'], true)
            || !in_array($bit, ['AND', 'OR'], true)) {
            throw new \InvalidArgumentException('Invalid comparison or logical operator.');
        }
        if (!is_array($params) || !$params) {
            throw new \InvalidArgumentException('Expected a non-empty set of conditions.');
        }
        foreach ($params as $field => $value) {
            $column = $this->quoteIdentifier($field);
            if ($value === null && in_array($operator, ['=', '!=', '<>'], true)) {
                $this->appendPredicate($column.($operator === '=' ? ' IS NULL' : ' IS NOT NULL'), $bit);
            } else {
                $this->appendPredicate($column.' '.$operator.' '.$this->selectParam($value), $bit);
            }
        }
        return $this;
    }

    public function inster()
    {
        return $this->Add($this->_ar);
    }

    /**
     *
     * @name 添加
     * @param ['name'=>'yang'] $data            
     */
    public function Add($data)
    {
        $sql = $this->dealInsertSQL($this->GetTable(), $data);
        $phl = $this->dbh->prepare($sql);
        $phl->execute($data);
        $this->initialize();
        return $this->ResultId();
    }

    /**
     *
     * @example
     *
     * @param ['filde'=>100,'index'=>100] $data            
     * @param ['filde'=>100,'index'=>100] $where            
     */
    public function Update($data, $where, $p = true)
    {
        $sql = $this->dealUpdateSQL($this->GetTable(), $data ?: $this->_ar, $where, $p);
        return $this->executeWrite($sql, $p);
    }

    public function Delete($where)
    {
        return $this->executeWrite($this->dealDeleteSQL($this->GetTable(), $where), false);
    }

    protected function executeWrite($sql, $returnSuccess)
    {
        $statement = $this->dbh->prepare($sql);
        $success = $statement->execute($this->writeParams);
        $this->writeParams = [];
        if ($returnSuccess) {
            $this->initialize();
            return $success;
        }
        return $success ? $statement->rowCount() : false;
    }

    private function disposeWhereParams($params)
    {
        $this->find = true;
        if (!$this->dbh) {
            $this->setDB();
            $this->disposeSelectSQL();
        }
        return is_array($params) ? $this->disposePrepare($params) : $this->appendPredicate($params);
    }

    /**
     * Grabbing all the data
     * 
     * @author brain_yang<qiaopi520@qq.com>
     *         (c) brain_yang
     *         github: https://github.com/keenlysoft/
     * @param
     *            true is defult || false is return sqlstr;
     *            @time 2018年2月27日
     *            For the full copyright and license information, please view the LICENSE
     */
    public function all($param = true)
    {
        $this->isAr = true;
        if ($this->isPretreatment) {
            self::$Pre = $this->bindSql();
            if (! $param)
                return self::$Pre->queryString;
            $rows = $this->dbh->pall(self::$Pre);
            $this->initialize();
            return $rows;
        }
        $bind = $this->bindSql();
        if (! $param)
            return $this->PrintSQL();
        $this->initialize();
        return $bind->all();
    }

    /**
     * Grabbing One the Data
     * 
     * @author brain_yang <qiaopi520@qq.com>
     *         (c) brain_yang
     *         github: https://github.com/keenlysoft/
     * @param
     *            true is defult || false is return sqlstr;
     *            @time 2018年2月27日
     *            For the full copyright and license information, please view the LICENSE
     */
    public function one($param = true)
    {
        $this->isAr = true;
        if ($this->isPretreatment) {
            self::$Pre = $this->bindSql();
            if (! $param)
                return self::$Pre->queryString;
            $row = $this->dbh->pone(self::$Pre);
            $this->initialize();
            return $row;
        }
        $bind = $this->bindSql();
        if (! $param)
            return $this->PrintSQL();
        $this->initialize();
        return $bind->one();
    }

    public function ResultId()
    {
        return $this->dbh->lastInsertId();
    }

    public function bindSql()
    {
        $sql = $this->sqlstr = $this->StringSql();
        if ($this->isPretreatment) {
            return $this->executeSelect($sql);
        } else {
            $this->initialize();
            return $this->query($sql);
        }
    }

    private function executeSelect($sql)
    {
        $statement = $this->dbh->prepare($sql);
        $statement->execute($this->_pval);
        return $statement;
    }

    private function isPrams()
    {
        return get_called_class();
    }

    public static function lectionClass($class, $classargs = null, $initdb = false)
    {
        if (empty($class))
            return false;
        $class = new \ReflectionClass($class);
        $args = empty($classargs) ? $class->newInstanceArgs() : $class->newInstanceArgs([
            $classargs,
            $initdb
        ]);
        return $args;
    }

    private function GetChild($child)
    {
        $this->child = $child;
    }

    /**
     * example:Count('id');
     * 
     * @param
     *            string defult *
     */
    public function Count($param = '*')
    {
        $select = "select count($param)" . $this->ProcessingTable();
        $sql = $this->StringSql($select);
        return (int) $this->executeSelect($sql)->fetchColumn();
    }

    /**
     * example:exist();
     * return bool
     */
    public function exist()
    {
        $sql = $this->StringSql();
        $existsSql = "exists (" . $sql . ")";
        $select = 'select ' . $existsSql;
        $exists = (bool) $this->executeSelect($select)->fetchColumn();
        $this->initialize();
        return $exists;
    }

    /**
     * example:top(50 PERCENT *) Take 50 percent
     * 
     * @param top $param            
     */
    public function top($param)
    {
        $this->resetSelet("top $param")->disposeSelectSQL();
        $this->initialize();
        return $this->bindSql()->all();
    }

    private function resetSelet($param)
    {
        $this->select = '';
        $this->_sqlAR['select'] = $param;
        return $this;
    }

    // 初始化
    private function initialize()
    {
        $this->_sqlAR['select'] = [];
        $this->sqlval = [];
        $this->arWhere = '';
        $this->querySuffix = '';
        $this->_pval = [];
        $this->_ar = [];
        $this->select = '';
        $this->isPretreatment = false;
        $this->isAr = false;
        $this->find = false;
    }

    // 打印预处理sql
    public static function PrintParamsSQL()
    {
        return self::$Pre->debugDumpParams();
    }

    // 打印sql
    private function PrintSQL()
    {
        return $this->sqlstr;
    }

    private function change_to_quotes($str)
    {
        return sprintf("'%s'", $str);
    }

    private function StringSql($select = null)
    {
        $where = $this->arWhere === '' ? '' : ' WHERE '.$this->arWhere;
        return ($select ?? $this->select).$where.$this->querySuffix;
    }

    private function normalizeNonNegativeInteger($value, $name)
    {
        if (!is_int($value) && !ctype_digit((string) $value)) {
            throw new \InvalidArgumentException("Invalid SQL $name value.");
        }
        $value = (int) $value;
        if ($value < 0) {
            throw new \InvalidArgumentException("Invalid SQL $name value.");
        }
        return $value;
    }

    private function formatOrderBy($orderBy)
    {
        $parts = array_map('trim', explode(',', (string) $orderBy));
        $formatted = [];
        foreach ($parts as $part) {
            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)(?:\s+(ASC|DESC))?$/i', $part, $matches)) {
                throw new \InvalidArgumentException('Invalid SQL order by clause.');
            }
            $direction = isset($matches[2]) ? ' '.strtoupper($matches[2]) : '';
            $formatted[] = $this->quoteIdentifier($matches[1]).$direction;
        }
        return implode(', ', $formatted);
    }

    private function formatIdentifierList($fields)
    {
        $parts = array_map('trim', explode(',', (string) $fields));
        return implode(', ', array_map(function ($field) {
            return $this->quoteIdentifier($field);
        }, $parts));
    }

    public function __call($func, $args)
    {
        if (! $this->DbInstanceExist()) {
            $this->setDB();
        }
        return call_user_func_array(array(
            &$this->dbh,
            $func
        ), $args);
    }

    public function close()
    {
        return $this->dbh->closeCursor();
    }

    /**
     *
     * @name 判断实例是否存在
     * @return boolean
     */
    protected function DbInstanceExist()
    {
        if (self::$initDB) {
            $this->dbh = null;
        }
        return isset($this->dbh) && ! empty($this->dbh) ? true : false;
    }

    /**
     *
     * @name 执行 update delete
     * @param
     *            sql
     * @author : brain
     *         @time 2019年1月8日 下午2:27:06
     */
    public function exec($sql)
    {
        if (! $this->dbh) {
            $this->setDB();
        }
        $this->sqlstr = $sql;
        return $this->dbh->exec($sql);
    }

    /**
     *
     * @name 执行 select
     * @param
     *            sql
     * @author : brain
     *         @time 2019年1月8日 下午2:27:06
     */
    public function query($sql)
    {
        if (! $this->dbh) {
            $this->setDB();
        }
        $this->sqlstr = $sql;
        return $this->dbh->query($sql);
    }
}

    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
