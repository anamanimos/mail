<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIngestSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('tempmail.ingest_hmac_secret', '');
        if ($secret === '') {
            return response()->json(['ok' => false, 'message' => 'Ingest secret not configured.'], 500);
        }

        $timestamp = (string) $request->header('X-Timestamp', '');
        $signature = strtolower(trim((string) $request->header('X-Signature', '')));
        $idempotencyKey = trim((string) $request->header('X-Idempotency-Key', ''));

        if ($timestamp === '' || ! ctype_digit($timestamp) || $signature === '' || $idempotencyKey === '') {
            return response()->json(['ok' => false, 'message' => 'Missing required ingest signature headers.'], 401);
        }

        $maxSkew = (int) config('tempmail.max_timestamp_skew_seconds', 300);
        if (abs(time() - (int) $timestamp) > $maxSkew) {
            return response()->json(['ok' => false, 'message' => 'Ingest timestamp expired.'], 401);
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$request->getContent()}", $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['ok' => false, 'message' => 'Invalid ingest signature.'], 401);
        }

        return $next($request);
    }
}
