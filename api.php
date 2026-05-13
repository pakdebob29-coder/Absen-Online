<?php
require_once dirname(__FILE__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
$action = isset($_GET['action']) ? $_GET['action'] : '';
if ($action == 'status') {
  echo json_encode(array('ok'=>true,'app'=>setting('app_title','Absensi Online'),'date'=>app_date_label(),'locked'=>array('add_employee'=>feature_locked('feature_add_employee'),'face'=>feature_locked('feature_face'),'map'=>feature_locked('feature_map'))));
  exit;
}
echo json_encode(array('ok'=>false,'message'=>'Action tidak ditemukan.'));
?>
