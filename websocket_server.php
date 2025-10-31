<?php
require_once 'config.php';
require_once 'classes/Cache.php';

class WebSocketServer {
    private $clients = [];
    private $cache;
    private $pdo;
    
    public function __construct($pdo, $cache) {
        $this->pdo = $pdo;
        $this->cache = $cache;
    }
    
    public function start($host = '127.0.0.1', $port = 8080) {
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        
        if (!$socket) {
            die("خطأ: لم يتمكن من إنشاء socket\n");
        }
        
        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
        
        if (!socket_bind($socket, $host, $port)) {
            die("خطأ: لم يتمكن من ربط السوكت\n");
        }
        
        socket_listen($socket);
        echo "WebSocket Server يعمل على: ws://$host:$port\n";
        
        while (true) {
            $readable = array_merge([$socket], array_keys($this->clients));
            
            if (socket_select($readable, $write = null, $except = null, 0, 100000) < 1) {
                continue;
            }
            
            if (in_array($socket, $readable)) {
                $client = socket_accept($socket);
                $this->handleNewConnection($client);
                
                $key = (int)$client;
                $this->clients[$key] = [
                    'socket' => $client,
                    'user_id' => null,
                    'subscriptions' => []
                ];
            }
            
            foreach ($this->clients as $key => $client_data) {
                $socket_res = $client_data['socket'];
                
                if (!in_array($socket_res, $readable)) {
                    continue;
                }
                
                $data = @socket_read($socket_res, 1024);
                
                if ($data === false || $data === '') {
                    $this->handleDisconnect($key);
                    continue;
                }
                
                $this->handleMessage($key, $data);
            }
            
            $this->broadcastPriceUpdates();
        }
    }
    
    private function handleNewConnection($socket) {
        $headers = [];
        $request = '';
        
        while (true) {
            $chunk = socket_read($socket, 1024);
            $request .= $chunk;
            
            if (strpos($request, "\r\n\r\n") !== false) {
                break;
            }
        }
        
        if (preg_match("/Sec-WebSocket-Key: (.*)\r\n/", $request, $matches)) {
            $key = $matches[1];
            $acceptKey = base64_encode(pack('H*', sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));
            
            $response = "HTTP/1.1 101 Switching Protocols\r\n";
            $response .= "Upgrade: websocket\r\n";
            $response .= "Connection: Upgrade\r\n";
            $response .= "Sec-WebSocket-Accept: $acceptKey\r\n\r\n";
            
            socket_write($socket, $response);
        }
    }
    
    private function handleMessage($key, $data) {
        $message = $this->unmask($data);
        $payload = json_decode($message, true);
        
        if (!$payload) {
            return;
        }
        
        switch ($payload['action'] ?? null) {
            case 'authenticate':
                $this->clients[$key]['user_id'] = $payload['user_id'] ?? null;
                break;
                
            case 'subscribe':
                $this->clients[$key]['subscriptions'][] = $payload['coin'] ?? null;
                break;
                
            case 'unsubscribe':
                $coin = $payload['coin'] ?? null;
                $this->clients[$key]['subscriptions'] = array_filter(
                    $this->clients[$key]['subscriptions'],
                    fn($c) => $c !== $coin
                );
                break;
        }
    }
    
    private function broadcastPriceUpdates() {
        $prices = $this->cache->getMarketPrices();
        
        if (empty($prices)) {
            return;
        }
        
        $message = [
            'type' => 'price_update',
            'prices' => $prices,
            'timestamp' => time()
        ];
        
        $frame = $this->mask(json_encode($message));
        
        foreach ($this->clients as $client_data) {
            @socket_write($client_data['socket'], $frame);
        }
    }
    
    private function handleDisconnect($key) {
        if (isset($this->clients[$key])) {
            @socket_close($this->clients[$key]['socket']);
            unset($this->clients[$key]);
        }
    }
    
    private function mask($text) {
        $b1 = 0x80 | (0x1 & 0x0f);
        $length = strlen($text);
        
        if ($length <= 125) {
            $header = pack('CC', $b1, $length);
        } elseif ($length <= 65535) {
            $header = pack('CCn', $b1, 126, $length);
        } else {
            $header = pack('CCNN', $b1, 127, $length);
        }
        
        return $header . $text;
    }
    
    private function unmask($payload) {
        $length = ord($payload[1]) & 127;
        
        if ($length == 126) {
            $masks = substr($payload, 4, 4);
            $data = substr($payload, 8);
        } elseif ($length == 127) {
            $masks = substr($payload, 10, 4);
            $data = substr($payload, 14);
        } else {
            $masks = substr($payload, 2, 4);
            $data = substr($payload, 6);
        }
        
        $text = '';
        for ($i = 0; $i < strlen($data); ++$i) {
            $text .= $data[$i] ^ $masks[$i % 4];
        }
        
        return $text;
    }
}

$cache = new Cache();
$server = new WebSocketServer($pdo, $cache);
$server->start();
?>
