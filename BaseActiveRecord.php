<?php
namespace database;
/**
 * This file is part of keenly from.
 * @brain_yang<qiaopi520@qq.com>
 * (c) brain_yang
 * github: https://github.com/keenlysoft/
 * @time 2018年8月27日
 * For the full copyright and license information, please view the LICENSE
 */
class BaseActiveRecord {
    
    
    public static $Switch;
    
    private   $_paramssql;
    
    private   $intStr;
    
    private   $valueStr;

    private   $arVal;
    
    protected $writeParams = [];

    public static function className()
    {
        return get_called_class();
    }
    
    private function Inseter($Table){
        $this->_paramssql = "insert into ".$Table.' ';
        $this->intStr = '';
        $this->valueStr = '';
        return $this;
    }
   
    
    private function desoSql($ar){
        if(is_array($ar) && count($ar) >= 1){
           $key = array_keys($ar);
           $this->intStr = implode(",", array_map(function ($v){
               return $this->quoteIdentifier($v);
           }, $key));
           $this->valueStr = implode(",", array_map(function ($v){
                    return ':'.$this->placeholderName($v);
                    },$key
           ));
        }
    }
   
    protected function dealUpdateSQL($t, $a, $w, $p = true)
    {
        $this->writeParams = [];
        if (is_array($a)) {
            $assignments = [];
            foreach ($a as $field => $value) {
                $column = $this->quoteIdentifier($field);
                $assignments[] = $column.' = :'.$field;
                $this->writeParams[$field] = $value;
            }
            $a = implode(' , ', $assignments);
        }
        return 'UPDATE '.$t.' SET '.$a.$this->BindWhere($w);
    }

    protected function dealDeleteSQL($t, $w)
    {
        $this->writeParams = [];
        return 'DELETE FROM '.$t.$this->BindWhere($w);
    }

    private function BindWhere($where)
    {
        if (is_string($where) && trim($where) !== '') {
            return ' WHERE '.$where;
        }
        if (!is_array($where) || !$where) {
            throw new \InvalidArgumentException('A write condition is required.');
        }
        $conditions = [];
        foreach ($where as $field => $value) {
            $column = $this->quoteIdentifier($field);
            if ($value === null) {
                $conditions[] = $column.' IS NULL';
                continue;
            }
            // SET and WHERE can refer to the same column.
            $key = 'where_'.count($conditions);
            while (array_key_exists($key, $this->writeParams)) {
                $key = '_'.$key;
            }
            $conditions[] = $column.' = :'.$key;
            $this->writeParams[$key] = $value;
        }
        return ' WHERE '.implode(' AND ', $conditions);
    }

    protected function endkey($array){
        end($array);
        return key($array);
    }
    /**
     * @name deal insert sql
     * @param table $t
     * @param _ar $a
     */
    protected function dealInsertSQL($t,$a){
        $this->Inseter($t)->desoSql($a);
        $this->_paramssql .= "($this->intStr)".' values '."({$this->valueStr})";
        return $this->_paramssql;
    }
   
    /**
     * Additional parameter operator 
     * @author brain_yang<qiaopi520@qq.com>
     * (c) brain_yang
     * github: https://github.com/keenlysoft/
     * @time 2018年2月27日
     * For the full copyright and license information, please view the LICENSE
     */
    protected function judgeCount( $num , $seg = ' , '){
        return count($num) > 1 ? $seg : '';
    }

    protected function quoteIdentifier($identifier)
    {
        if (!is_string($identifier) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException('Invalid SQL identifier.');
        }
        return '`'.$identifier.'`';
    }

    protected function placeholderName($identifier)
    {
        if (!is_string($identifier) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException('Invalid SQL placeholder.');
        }
        return $identifier;
    }

}
