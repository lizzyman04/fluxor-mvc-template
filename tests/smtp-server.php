<?php

/**
 * Minimal SMTP server for MailerTest: accepts one message and prints it.
 */
$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";
$client = stream_socket_accept($server, 10);
$reply = static fn(string $line) => fwrite($client, $line . "\r\n");

$reply('220 test');
$inData = false;
while (($line = fgets($client)) !== false) {
    echo $line;
    $command = strtoupper(substr($line, 0, 4));
    if ($inData) {
        if (rtrim($line, "\r\n") === '.') {
            $inData = false;
            $reply('250 accepted');
        }
    } elseif ($command === 'DATA') {
        $inData = true;
        $reply('354 go ahead');
    } elseif ($command === 'QUIT') {
        $reply('221 bye');
        break;
    } else {
        $reply('250 ok');
    }
}
