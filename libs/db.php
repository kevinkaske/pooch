<?php
//MysqliDb, as $this->db in every controller, with two additions:
//
//- With $config['db_timezone'] set (for example '+00:00'), the time zone is set as soon as
//  it connects, so NOW(), TIMESTAMP columns and date functions all work in that zone.
//- A query that throws (a duplicate key, a value too long for its column...) doesn't leave
//  its where(), orderBy() and values behind. MysqliDb only clears them after a query that
//  works, so after catching such an error every later query on the connection failed, or
//  ran with the failed query's conditions added to its own.
class PoochDb extends MysqliDb {
	public $pooch_time_zone = '';

	public function rawQuery($query, $bindParams = null){ return $this->poochClearOnFailure(fn() => parent::rawQuery($query, $bindParams)); }
	public function rawQueryOne($query, $bindParams = null){ return $this->poochClearOnFailure(fn() => parent::rawQueryOne($query, $bindParams)); }
	public function rawQueryValue($query, $bindParams = null){ return $this->poochClearOnFailure(fn() => parent::rawQueryValue($query, $bindParams)); }
	public function query($query, $numRows = null){ return $this->poochClearOnFailure(fn() => parent::query($query, $numRows)); }
	public function get($tableName, $numRows = null, $columns = '*'){ return $this->poochClearOnFailure(fn() => parent::get($tableName, $numRows, $columns)); }
	public function getOne($tableName, $columns = '*'){ return $this->poochClearOnFailure(fn() => parent::getOne($tableName, $columns)); }
	public function getValue($tableName, $column, $limit = 1){ return $this->poochClearOnFailure(fn() => parent::getValue($tableName, $column, $limit)); }
	public function insert($tableName, $insertData){ return $this->poochClearOnFailure(fn() => parent::insert($tableName, $insertData)); }
	public function insertMulti($tableName, array $multiInsertData, ?array $dataKeys = null){ return $this->poochClearOnFailure(fn() => parent::insertMulti($tableName, $multiInsertData, $dataKeys)); }
	public function replace($tableName, $insertData){ return $this->poochClearOnFailure(fn() => parent::replace($tableName, $insertData)); }
	public function has($tableName){ return $this->poochClearOnFailure(fn() => parent::has($tableName)); }
	public function update($tableName, $tableData, $numRows = null){ return $this->poochClearOnFailure(fn() => parent::update($tableName, $tableData, $numRows)); }
	public function delete($tableName, $numRows = null){ return $this->poochClearOnFailure(fn() => parent::delete($tableName, $numRows)); }
	public function tableExists($tables){ return $this->poochClearOnFailure(fn() => parent::tableExists($tables)); }
	public function paginate($table, $page, $fields = null){ return $this->poochClearOnFailure(fn() => parent::paginate($table, $page, $fields)); }

	private function poochClearOnFailure(Closure $query){
		try {
			return $query();
		} catch (Throwable $e) {
			$this->reset();
			throw $e;
		}
	}

	public function connect($connectionName = 'default'){
		parent::connect($connectionName);

		if($this->pooch_time_zone === '' || !isset($this->_mysqli[$connectionName])){
			return;
		}
		$mysqli = $this->_mysqli[$connectionName];
		if($mysqli->query("SET time_zone = '".$mysqli->real_escape_string($this->pooch_time_zone)."'") === false){
			error_log('Pooch: could not set the database time zone to "'.$this->pooch_time_zone.'": '.$mysqli->error);
		}
	}
}
?>
