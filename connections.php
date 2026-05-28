<?php
error_reporting(0);
header('Content-Type: application/json');
define('CONN_FILE', __DIR__ . '/assets/connections.json');

function load() {
    if (!file_exists(CONN_FILE)) return array('sqs' => array(), 'ssm' => array());
    return json_decode(file_get_contents(CONN_FILE), true) ?: array('sqs' => array(), 'ssm' => array());
}

function save($data) {
    if (!is_dir(dirname(CONN_FILE))) mkdir(dirname(CONN_FILE), 0777, true);
    file_put_contents(CONN_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

$action  = isset($_POST['action'])  ? $_POST['action']  : (isset($_GET['action'])  ? $_GET['action']  : '');
$service = isset($_POST['service']) ? $_POST['service'] : (isset($_GET['service']) ? $_GET['service'] : '');

try {
    switch ($action) {
        case 'list':
            echo json_encode(load());
            break;

        case 'save':
            $data = load();
            $id   = (isset($_POST['id']) && $_POST['id'] !== '') ? $_POST['id'] : ('conn-' . uniqid());
            $conn = array(
                'id'     => $id,
                'label'  => isset($_POST['label'])  ? $_POST['label']  : '',
                'key'    => isset($_POST['key'])    ? $_POST['key']    : '',
                'secret' => isset($_POST['secret']) ? $_POST['secret'] : '',
                'region' => isset($_POST['region']) ? $_POST['region'] : 'us-east-1',
                'url'    => isset($_POST['url'])    ? $_POST['url']    : '',
                'queue_filter' => isset($_POST['queue_filter']) ? $_POST['queue_filter'] : '',
            );
            if (!in_array($service, array('sqs', 'ssm'))) throw new Exception("Invalid service");
            $idx = array_search($id, array_column($data[$service], 'id'));
            if ($idx !== false) {
                $data[$service][$idx] = $conn;
            } else {
                $data[$service][] = $conn;
            }
            save($data);
            echo json_encode(array('ok' => true, 'conn' => $conn));
            break;

        case 'delete':
            $id   = isset($_POST['id']) ? $_POST['id'] : '';
            $data = load();
            if (!in_array($service, array('sqs', 'ssm'))) throw new Exception("Invalid service");
            $filtered = array();
            foreach ($data[$service] as $c) {
                if ($c['id'] !== $id) $filtered[] = $c;
            }
            $data[$service] = array_values($filtered);
            save($data);
            echo json_encode(array('ok' => true));
            break;

        default:
            echo json_encode(array('error' => 'Unknown action: ' . $action));
    }
} catch (Exception $e) {
    echo json_encode(array('error' => $e->getMessage()));
}
