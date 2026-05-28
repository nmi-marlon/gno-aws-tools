<?php
error_reporting(0);
header('Content-Type: application/json');
define('CONN_FILE', __DIR__ . '/assets/connections.json');
define('SECRET_REVEAL_FLAG', __DIR__ . '/assets/.allow-secret-reveal');

function load() {
    if (!file_exists(CONN_FILE)) return array('sqs' => array(), 'ssm' => array());
    return json_decode(file_get_contents(CONN_FILE), true) ?: array('sqs' => array(), 'ssm' => array());
}

function save($data) {
    if (!is_dir(dirname(CONN_FILE))) mkdir(dirname(CONN_FILE), 0777, true);
    file_put_contents(CONN_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function secret_reveal_allowed() {
    return getenv('GNO_ALLOW_SECRET_REVEAL') === '1' || file_exists(SECRET_REVEAL_FLAG);
}

function wants_secret_reveal() {
    $value = isset($_POST['include_secrets']) ? $_POST['include_secrets'] : (isset($_GET['include_secrets']) ? $_GET['include_secrets'] : '');
    return $value === '1' && secret_reveal_allowed();
}

function public_connections($data, $includeSecrets = false) {
    foreach (array('sqs', 'ssm') as $service) {
        if (empty($data[$service]) || !is_array($data[$service])) continue;
        foreach ($data[$service] as &$conn) {
            if ($includeSecrets) continue;
            unset($conn['key'], $conn['secret']);
            $conn['secrets_hidden'] = true;
        }
        unset($conn);
    }
    return $data;
}

function find_connection($connections, $id) {
    foreach ($connections as $conn) {
        if (isset($conn['id']) && $conn['id'] === $id) return $conn;
    }
    return null;
}

$action  = isset($_POST['action'])  ? $_POST['action']  : (isset($_GET['action'])  ? $_GET['action']  : '');
$service = isset($_POST['service']) ? $_POST['service'] : (isset($_GET['service']) ? $_GET['service'] : '');

try {
    switch ($action) {
        case 'list':
            echo json_encode(public_connections(load(), wants_secret_reveal()));
            break;

        case 'save':
            $data = load();
            $id   = (isset($_POST['id']) && $_POST['id'] !== '') ? $_POST['id'] : ('conn-' . uniqid());
            if (!in_array($service, array('sqs', 'ssm'))) throw new Exception("Invalid service");
            $idx = array_search($id, array_column($data[$service], 'id'));
            $existing = ($idx !== false) ? $data[$service][$idx] : null;

            $key = isset($_POST['key']) ? $_POST['key'] : '';
            $secret = isset($_POST['secret']) ? $_POST['secret'] : '';
            if ($existing) {
                if ($key === '' || preg_match('/\*{4,}/', $key)) $key = isset($existing['key']) ? $existing['key'] : '';
                if ($secret === '' || preg_match('/\*{4,}/', $secret)) $secret = isset($existing['secret']) ? $existing['secret'] : '';
            }

            $conn = array(
                'id'     => $id,
                'label'  => isset($_POST['label'])  ? $_POST['label']  : '',
                'key'    => $key,
                'secret' => $secret,
                'region' => isset($_POST['region']) ? $_POST['region'] : 'us-east-1',
                'url'    => isset($_POST['url'])    ? $_POST['url']    : '',
                'queue_filter' => isset($_POST['queue_filter']) ? $_POST['queue_filter'] : '',
            );
            if ($idx !== false) {
                $data[$service][$idx] = $conn;
            } else {
                $data[$service][] = $conn;
            }
            save($data);
            echo json_encode(array('ok' => true));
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
