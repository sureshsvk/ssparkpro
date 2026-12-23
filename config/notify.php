<?php
// config/notify.php

define('NTFY_TOPIC', 'ssparkpro'); // Change this to your desired topic name
define('NTFY_SERVER', 'https://ntfy.sh/');

/**
 * Send a push notification to the owner's phone via ntfy
 *
 * @param string $title    Notification title
 * @param string $message  Notification body
 * @param string $priority min | low | default | high | urgent
 * @param string $tags     Comma-separated ntfy emoji tags
 * @param string $actions  Optional ntfy Actions header (e.g. Call / View buttons)
 */
function sendOwnerAlert($title, $message, $priority = 'default', $tags = 'car', $actions = '') {
    $url = rtrim(NTFY_SERVER, '/') . '/' . NTFY_TOPIC;

    $headers = [
        'Title: ' . $title,
        'Priority: ' . $priority,
        'Tags: ' . $tags,
        'Content-Type: text/plain'
    ];
    if (!empty($actions)) {
        $headers[] = 'Actions: ' . $actions;
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $message);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    curl_close($ch);
    return $response !== false;
}
?>