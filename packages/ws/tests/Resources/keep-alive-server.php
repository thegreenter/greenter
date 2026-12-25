<?php

/**
 * Servidor SOAP que mantiene abierta la conexión. Escribe su dirección al iniciar, responde a `getStatus` con el número
 * de conexión, y demora 2 segundos si el ticket es `slow`.
 */

declare(strict_types=1);

$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";

for ($number = 1; $connection = @stream_socket_accept($server, 30); $number++) {
    while (true) {
        $length = 0;
        while (($line = fgets($connection)) !== false && trim($line) !== '') {
            if (stripos($line, 'Content-Length:') === 0) {
                $length = (int)substr($line, 15);
            }
        }
        if ($line === false) {
            break;
        }

        $request = (string)stream_get_contents($connection, $length);
        if (strpos($request, 'slow') !== false) {
            sleep(2);
        }

        $body = '<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/"><s:Body>'
            .'<r:getStatusResponse xmlns:r="http://service.sunat.gob.pe"><status>'
            ."<statusCode>$number</statusCode></status></r:getStatusResponse></s:Body></s:Envelope>";
        @fwrite($connection, "HTTP/1.1 200 OK\r\nContent-Type: text/xml\r\nContent-Length: ".strlen($body)."\r\n\r\n$body");
    }
    fclose($connection);
}
