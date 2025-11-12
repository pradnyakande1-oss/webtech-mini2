<?php
// backend/config/supabase.php
// Lightweight Supabase REST helper (cURL). Keep your keys secret.

$SUPABASE_URL = getenv('SUPABASE_URL') ?: 'http://localhost:8000/frontend/register.html';
$SUPABASE_KEY = getenv('SUPABASE_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImdrYnh6bGFmZ3Zvb2V6aGNreXZlIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjI2MjU5MzAsImV4cCI6MjA3ODIwMTkzMH0.qEaycW2PBA6hmlJQA2gfRLNqCvu9NW-tE6A-OaYcKeE';

/**
 * Make a request to Supabase REST endpoint (rest/v1/{table})
 * $method: 'GET','POST','PATCH','DELETE'
 * $tableOrQuery: for GET this can include query string, e.g. "users?select=*"
 * $data: payload (array) for POST/PATCH
 */
function supabaseRequest($method, $tableOrQuery, $data = null) {
    global $SUPABASE_URL, $SUPABASE_KEY;
    $url = rtrim($SUPABASE_URL, '/') . '/rest/v1/' . $tableOrQuery;

    $ch = curl_init($url);

    $headers = [
        "apikey: $SUPABASE_KEY",
        "Authorization: Bearer $SUPABASE_KEY",
        "Content-Type: application/json",
        // optional: return representation on inserts
        "Prefer: return=representation"
    ];

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $method = strtoupper($method);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif (in_array($method, ['PATCH','PUT','DELETE'])) {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['error' => $err];
    }
    curl_close($ch);

    $decoded = json_decode($response, true);
    return $decoded === null ? $response : $decoded;
}
