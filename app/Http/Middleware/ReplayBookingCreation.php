<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ReplayBookingCreation
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || $key === '') {
            return $next($request);
        }

        $identity = [
            'user_id' => $request->user()->getAuthIdentifier(),
            'key_hash' => hash('sha256', $key),
        ];

        return DB::transaction(function () use ($request, $next, $identity): Response {
            // The unique key makes concurrent requests wait for the first transaction.
            DB::table('booking_idempotency_keys')->insertOrIgnore($identity);
            $entry = DB::table('booking_idempotency_keys')->where($identity);
            $body = $entry->lockForUpdate()->value('response_body');

            if ($body !== null) {
                return response($body, Response::HTTP_CREATED, ['Content-Type' => 'application/json']);
            }

            $response = $next($request);

            if ($response->getStatusCode() === Response::HTTP_CREATED) {
                $entry->update(['response_body' => $response->getContent()]);
            } else {
                $entry->delete();
            }

            return $response;
        });
    }
}
