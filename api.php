<?php
error_reporting(0);
header('Content-Type: application/json');

$action  = isset($_POST['action'])  ? $_POST['action']  : (isset($_GET['action'])  ? $_GET['action']  : '');
$service = isset($_POST['service']) ? $_POST['service'] : (isset($_GET['service']) ? $_GET['service'] : '');
$connId  = isset($_POST['conn_id']) ? $_POST['conn_id'] : (isset($_GET['conn_id']) ? $_GET['conn_id'] : '');

function load_conn($service, $id) {
    $data = json_decode(file_get_contents(__DIR__ . '/assets/connections.json'), true);
    foreach ($data[$service] as $c) {
        if ($c['id'] === $id) return $c;
    }
    throw new Exception("Connection '$id' not found");
}

function sig4($svc, $region, $key, $secret, $method, $endpoint, $queryString, $extraHeaders, $body, &$amzDate = null) {
    $amzDate = gmdate('Ymd\THis\Z');
    $date    = gmdate('Ymd');
    $host    = parse_url($endpoint, PHP_URL_HOST);
    $uri     = parse_url($endpoint, PHP_URL_PATH) ?: '/';

    $headers = array_merge(array('host' => $host, 'x-amz-date' => $amzDate), $extraHeaders);
    ksort($headers);

    $canonicalHeaders = '';
    foreach ($headers as $k => $v) $canonicalHeaders .= "$k:$v\n";
    $signedHeaders    = implode(';', array_keys($headers));
    $payloadHash      = hash('sha256', $body);
    $canonicalRequest = "$method\n$uri\n$queryString\n$canonicalHeaders\n$signedHeaders\n$payloadHash";

    $credScope  = "$date/$region/$svc/aws4_request";
    $stringSign = "AWS4-HMAC-SHA256\n$amzDate\n$credScope\n" . hash('sha256', $canonicalRequest);

    $sig = bin2hex(hash_hmac('sha256', $stringSign,
        hash_hmac('sha256', 'aws4_request',
        hash_hmac('sha256', $svc,
        hash_hmac('sha256', $region,
        hash_hmac('sha256', $date, "AWS4$secret", true), true), true), true), true));

    return "AWS4-HMAC-SHA256 Credential=$key/$credScope, SignedHeaders=$signedHeaders, Signature=$sig";
}

function sqs_call($cfg, $action, $params = array(), $queueUrl = '') {
    $region       = $cfg['region'];
    $baseEndpoint = "https://sqs.$region.amazonaws.com";

    if ($action === 'ListQueues') {
        $endpoint = $baseEndpoint;
    } else {
        $endpoint = $queueUrl ?: (rtrim($cfg['url'], '/') ?: $baseEndpoint);
    }

    $params = array_merge(array('Action' => $action, 'Version' => '2012-11-05'), $params);
    ksort($params);
    $qs   = http_build_query($params);
    $auth = sig4('sqs', $region, $cfg['key'], $cfg['secret'], 'GET', $endpoint, $qs, array(), '', $amzDate);
    $ctx  = stream_context_create(array('http' => array(
        'method'        => 'GET',
        'header'        => "Authorization: $auth\r\nX-Amz-Date: $amzDate\r\n",
        'ignore_errors' => true,
    )));
    $res = file_get_contents("$endpoint?$qs", false, $ctx);
    $xml = @simplexml_load_string($res);
    return $xml ? json_decode(json_encode($xml), true) : array('raw' => $res);
}

function queue_filter_terms($filter) {
    $filter = trim((string)$filter);
    if ($filter === '') return array();
    $parts = preg_split('/[\r\n,]+/', $filter);
    $terms = array();
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') $terms[] = strtolower($part);
    }
    return $terms;
}

function queue_name_matches_filter($queueUrl, $terms) {
    if (!$terms) return true;
    $name = strtolower(basename(parse_url($queueUrl, PHP_URL_PATH) ?: $queueUrl));
    foreach ($terms as $term) {
        if (strpos($name, $term) === false) return false;
    }
    return true;
}

function apply_queue_filter($response, $filter) {
    $terms = queue_filter_terms($filter);
    if (!$terms) return $response;

    $path = null;
    if (isset($response['ListQueuesResponse']['ListQueuesResult'])) {
        $path = array('ListQueuesResponse', 'ListQueuesResult');
    } elseif (isset($response['ListQueuesResult'])) {
        $path = array('ListQueuesResult');
    }
    if (!$path) return $response;

    $result =& $response;
    foreach ($path as $key) $result =& $result[$key];
    if (empty($result['QueueUrl'])) return $response;

    $raw = $result['QueueUrl'];
    $urls = is_array($raw) ? $raw : array($raw);
    $filtered = array();
    foreach ($urls as $url) {
        if (queue_name_matches_filter($url, $terms)) $filtered[] = $url;
    }

    if (!$filtered) {
        unset($result['QueueUrl']);
    } elseif (count($filtered) === 1) {
        $result['QueueUrl'] = $filtered[0];
    } else {
        $result['QueueUrl'] = array_values($filtered);
    }
    return $response;
}

function ssm_call($cfg, $target, $payload) {
    $region   = $cfg['region'];
    $endpoint = $cfg['url'] ?: "https://ssm.$region.amazonaws.com";
    $body     = json_encode($payload);
    $extra    = array('content-type' => 'application/x-amz-json-1.1', 'x-amz-target' => $target);
    $auth     = sig4('ssm', $region, $cfg['key'], $cfg['secret'], 'POST', $endpoint, '', $extra, $body);
    $amzDate  = gmdate('Ymd\THis\Z');
    $ctx = stream_context_create(array('http' => array(
        'method'        => 'POST',
        'header'        => "Authorization: $auth\r\nContent-Type: application/x-amz-json-1.1\r\nX-Amz-Date: $amzDate\r\nX-Amz-Target: $target\r\n",
        'content'       => $body,
        'ignore_errors' => true,
    )));
    $res = file_get_contents($endpoint, false, $ctx);
    return json_decode($res, true) ?: array('raw' => $res);
}

// ── Route ────────────────────────────────────────────────────────────────────
try {
    $cfg = load_conn($service, $connId);
    $q   = isset($_POST['queue_url']) ? $_POST['queue_url'] : '';

    if ($service === 'sqs') {
        switch ($action) {
            case 'list_queues':
                $params = array();
                if (!empty($_POST['prefix'])) $params['QueueNamePrefix'] = $_POST['prefix'];
                $response = sqs_call($cfg, 'ListQueues', $params);
                echo json_encode(apply_queue_filter($response, isset($cfg['queue_filter']) ? $cfg['queue_filter'] : '')); break;
            case 'get_attributes':
                echo json_encode(sqs_call($cfg, 'GetQueueAttributes', array('AttributeName.1' => 'All'), $q)); break;
            case 'receive_messages':
                echo json_encode(sqs_call($cfg, 'ReceiveMessage', array('MaxNumberOfMessages' => 10, 'AttributeName.1' => 'All', 'WaitTimeSeconds' => 3), $q)); break;
            case 'purge':
                echo json_encode(sqs_call($cfg, 'PurgeQueue', array(), $q)); break;
            case 'send_message':
                $m = isset($_POST['message']) ? $_POST['message'] : '';
                echo json_encode(sqs_call($cfg, 'SendMessage', array('MessageBody' => $m), $q)); break;
            case 'delete_message':
                $rh = isset($_POST['receipt_handle']) ? $_POST['receipt_handle'] : '';
                echo json_encode(sqs_call($cfg, 'DeleteMessage', array('ReceiptHandle' => $rh), $q)); break;
            default:
                echo json_encode(array('error' => 'Unknown SQS action'));
        }
    } elseif ($service === 'ssm') {
        switch ($action) {
            case 'list_parameters':
                $path = isset($_POST['path']) ? $_POST['path'] : '/';
                echo json_encode(ssm_call($cfg, 'AmazonSSM.GetParametersByPath',
                    array('Path' => $path, 'Recursive' => true, 'WithDecryption' => false))); break;
            case 'get_parameter':
                $name = isset($_POST['name']) ? $_POST['name'] : '';
                echo json_encode(ssm_call($cfg, 'AmazonSSM.GetParameter',
                    array('Name' => $name, 'WithDecryption' => true))); break;
            case 'put_parameter':
                $name  = isset($_POST['name'])  ? $_POST['name']  : '';
                $value = isset($_POST['value']) ? $_POST['value'] : '';
                $type  = isset($_POST['type'])  ? $_POST['type']  : 'String';
                echo json_encode(ssm_call($cfg, 'AmazonSSM.PutParameter',
                    array('Name' => $name, 'Value' => $value, 'Type' => $type, 'Overwrite' => true))); break;
            case 'delete_parameter':
                $name = isset($_POST['name']) ? $_POST['name'] : '';
                echo json_encode(ssm_call($cfg, 'AmazonSSM.DeleteParameter', array('Name' => $name))); break;
            default:
                echo json_encode(array('error' => 'Unknown SSM action'));
        }
    } else {
        echo json_encode(array('error' => 'Unknown service'));
    }
} catch (Exception $e) {
    echo json_encode(array('error' => $e->getMessage()));
}
