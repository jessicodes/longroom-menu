<?php
header('Content-type: application/json');

// connect to db via notorm/pdo
include_once("../db/db_connect.php");

// passed data, if any
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

$beer_id = isset($input['beer_id']) ? (int) $input['beer_id'] : 0;

$result['message'] = '';
$result['error']  = false;

$beer = $beer_id ? $db->library->beer[$beer_id] : null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$beer) {
  $result['error'] = 'This beer could not be found.';
  echo json_encode($result);
  exit;
}

// take the beer off the menu, then delete it (all or nothing)
$db->library->transaction = 'BEGIN';
try {
  $success = true;

  foreach ($db->library->menu() as $menu) {
    $menu_ids = array_filter(explode(',', (string) $menu['beer_ids']), 'strlen');
    $keep_ids = array_diff($menu_ids, array($beer_id));
    if (count($keep_ids) !== count($menu_ids)) {
      $updated = $menu->update(array(
        "beer_ids" => implode(',', $keep_ids),
        "updated" => new NotORM_Literal("NOW()")
      ));
      $success = $success && $updated !== false;
    }
  }

  $success = $success && $db->library->beer("id", $beer_id)->delete();
} catch (Exception $e) {
  $success = false;
}
$db->library->transaction = $success ? 'COMMIT' : 'ROLLBACK';

if ($success) {
  $result['message'] = 'Beer deleted.';

  // Update JSON of all beers
  include_once("create_beers_json.php");
} else {
  $result['error'] = 'The beer could not be deleted.';
}

echo json_encode($result);
