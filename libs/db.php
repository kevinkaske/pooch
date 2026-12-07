<?php
//MysqliDb, plus a time zone set as soon as it connects. Controller uses it in place of
//MysqliDb only when $config['db_timezone'] is set (for example '+00:00'), so
//NOW(), TIMESTAMP columns and date functions all work in that zone.
class PoochDb extends MysqliDb {
	public $pooch_time_zone = '';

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
