<?php
// worker/worker.php
declare(strict_types=1);

// RabbitMQ PHP library files (copy them into /rabbitmq_lib)
require_once(__DIR__ . '/../rabbitmq_lib/path.inc');
require_once(__DIR__ . '/../rabbitmq_lib/get_host_info.inc');
require_once(__DIR__ . '/../rabbitmq_lib/rabbitMQLib.inc');

require_once(__DIR__ . '/db.php');

function requestProcessor($request)
{
    if (!is_array($request)) {
        return ['success' => false, 'message' => 'Invalid request format.'];
    }

    $type = $request['type'] ?? '';
    $username = (string)($request['username'] ?? '');
    $password = (string)($request['password'] ?? '');

    try {
        switch ($type) {
            case 'Register':
                return registerUser($username, $password);

            case 'Login':
                return loginUser($username, $password);

            default:
                return ['success' => false, 'message' => 'Unknown request type.'];
        }
    } catch (Throwable $e) {
        // Don’t leak internals
        return ['success' => false, 'message' => 'Worker server error.'];
    }
}

// IMPORTANT: "testServer" must match your testRabbitMQ.ini section name
$server = new rabbitMQServer(__DIR__ . '/../testRabbitMQ.ini', 'testServer');
echo " [*] Auth Worker running. Waiting for requests...\n";
$server->process_requests('requestProcessor');