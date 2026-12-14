<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of cURL timeout and SSL verification options.
 *
 * Independently developed:
 * - Reusable Paystack HTTP API client wrapper and key format validation.
 * - JSON payload encoding and gateway response parsing.
 */

require_once __DIR__.'/paystack_config.php';
// Change this explicit trusted origin when deploying. Never derive it from Host headers.
// Trusted origin is configured in paystack_config.php.
function pst_gateway(string $path, ?array $body = null): array {
    if (!preg_match('/^sk_test_[a-zA-Z0-9]{20,}$/', PAYSTACK_SECRET_KEY)) throw new RuntimeException('Configure Paystack secret key.');
    $ch = curl_init('https://api.paystack.co'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.PAYSTACK_SECRET_KEY,'Content-Type: application/json']]);
    if ($body !== null) { curl_setopt($ch,CURLOPT_POST,true); curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR)); }
    $raw=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    $r=json_decode((string)$raw,true);
    if ($code<200 || $code>=300 || !is_array($r) || ($r['status']??false)!==true || !is_array($r['data']??null)) throw new RuntimeException('Payment gateway request unsuccessful.');
    return $r['data'];
}
