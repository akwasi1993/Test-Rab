<?php
// rabbitmq_lib/rabbitMQLib.inc

require_once(__DIR__ . '/get_host_info.inc');

class rabbitMQClient
{
    private $connection;
    private $channel;
    private $queue;

    public function __construct($iniFile, $section)
    {
        $config = getHostInfo($iniFile, $section);

        $host = $config['BROKER_HOST'];
        $port = $config['BROKER_PORT'];
        $user = $config['USER'];
        $pass = $config['PASSWORD'];
        $vhost = $config['VHOST'];
        $this->queue = $config['QUEUE'];

        $this->connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);
        $this->channel = $this->connection->channel();
        $this->channel->queue_declare($this->queue, false, false, false, false);
    }

    public function send_request($request)
    {
        $msg = new AMQPMessage(json_encode($request));
        $this->channel->basic_publish($msg, '', $this->queue);

        // For simplicity: no reply queue here (sync simulation)
        return ['success' => true, 'message' => 'Request sent to worker'];
    }
}

class rabbitMQServer
{
    private $connection;
    private $channel;
    private $queue;

    public function __construct($iniFile, $section)
    {
        $config = getHostInfo($iniFile, $section);

        $host = $config['BROKER_HOST'];
        $port = $config['BROKER_PORT'];
        $user = $config['USER'];
        $pass = $config['PASSWORD'];
        $vhost = $config['VHOST'];
        $this->queue = $config['QUEUE'];

        $this->connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);
        $this->channel = $this->connection->channel();
        $this->channel->queue_declare($this->queue, false, false, false, false);
    }

    public function process_requests($callback)
    {
        $this->channel->basic_consume(
            $this->queue,
            '',
            false,
            true,
            false,
            false,
            function ($msg) use ($callback) {
                $data = json_decode($msg->body, true);
                $response = $callback($data);
                echo "Processed request\n";
            }
        );

        while ($this->channel->is_consuming()) {
            $this->channel->wait();
        }
    }
}