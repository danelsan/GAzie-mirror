<?php
// prevent direct access
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!$isAjax) {
    $user_error = 'Access denied - not an AJAX request...';
    trigger_error($user_error, E_USER_ERROR);
}

require("../../library/include/datlib.inc.php");
$admin_aziend = checkAdmin();

header('Content-Type: application/json');

// Legge il payload JSON inviato da AJAX
$input = file_get_contents('php://input');
$dati = json_decode($input, true);

if (!$dati || !isset($dati['elementi'])) {
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => 'Dati non validi']);
  exit;
}

try {
  if ($dati['mode'] === 'm2') { // ordinare il menù 2: cambio solo  weight di menu_module
    $order = 5;
    foreach ($dati['elementi'] as $el) {
      gaz_dbi_put_row($gTables['menu_module'],'id',$el['id_menu_module'],'weight',$order);
      $order += 5;
      //error_log(json_encode($el));
    }
  } else if ($dati['mode'] === 'm3') { // qui non so cosa è stato spostato quindi devo riprendere tutto il menù e controllare se e cosa è cambiato
    foreach ($dati['elementi'] as $el) {
      //error_log(json_encode($el));
    }
  }
  echo json_encode(['status' => 'success', 'data' => $dati]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
