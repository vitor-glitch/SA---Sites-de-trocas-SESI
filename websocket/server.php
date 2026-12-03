<?php
// Serviço PHP independente: php websocket/server.php
$host = '127.0.0.1';
$port = 8080;
$socket = stream_socket_server("tcp://{$host}:{$port}", $errno, $errstr);
if (!$socket) {
    fwrite(STDERR, "Erro: {$errstr}\n");
    exit(1);
}
$clients = [];
echo "TrocaAÍ WebSocket em ws://{$host}:{$port}\n";
while (true) {
    $read = array_merge([$socket], array_column($clients, 'stream'));
    $write = null;
    $except = null;
    if (stream_select($read, $write, $except, 30) === false) continue;

    foreach ($read as $stream) {
        if ($stream === $socket) {
            $client = @stream_socket_accept($socket, 0);
            if ($client) {
                stream_set_blocking($client, false);
                $clients[(int)$client] = ['stream' => $client, 'handshake' => false];
            }
            continue;
        }

        $key = (int)$stream;
        if (!isset($clients[$key])) continue;
        $raw = fread($stream, 8192);
        if ($raw === '' || feof($stream)) {
            fclose($stream);
            unset($clients[$key]);
            continue;
        }

        if (!$clients[$key]['handshake']) {
            preg_match('/Sec-WebSocket-Key:\s*(.+)\r\n/i', $raw, $match);
            if (isset($match[1])) {
                $accept = base64_encode(pack('H*', sha1(trim($match[1]) . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));
                fwrite($stream, "HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: {$accept}\r\n\r\n");
                $clients[$key]['handshake'] = true;
            }
            continue;
        }

        foreach ($clients as $other) {
            if ($other['handshake']) {
                fwrite($other['stream'], "\x81" . chr(strlen($raw)) . $raw);
            }
        }
    }
}
