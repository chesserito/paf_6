<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\Subscription;

class SubscriptionSyncController extends Controller
{
    public function sync(Request $r)
    {
        // Basic Auth app→app
        $id  = $r->getUser();
        $pwd = $r->getPassword();
        if (!hash_equals($id ?? '', config('sso.client_id', env('SSO_CLIENT_ID')))
            || !hash_equals($pwd ?? '', config('sso.client_secret', env('SSO_CLIENT_SECRET')))) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        $data = $r->validate([
            'idp_user_id'        => 'required|string',
            'plan_code'          => 'required|string',
            'status'             => 'required|string|in:active,canceled,past_due',
            'period_start'       => 'required|date',
            'period_end'         => 'required|date|after:period_start',
            'gateway'            => 'required|string',
            'external_reference' => 'required|string',
            'amount'             => 'required|integer',
            'currency'           => 'required|string|size:3',
            'source'             => 'nullable|string',
        ]);

        $user = User::find($data['idp_user_id']);
        if (!$user) {
            return response()->json(['error'=>'user_not_found'], 404);
        }

        // Idempotencia por external_reference + user
        $sub = Subscription::updateOrCreate(
            [
                'user_id'           => $user->id,
                'external_reference'=> $data['external_reference'],
            ],
            [
                'plan'         => $data['plan_code'],
                'status'       => $data['status'],
                'start_date'   => Carbon::parse($data['period_start']),
                'end_date'     => Carbon::parse($data['period_end']),
                'gateway'      => $data['gateway'],
                'amount'       => $data['amount'],
                'currency'     => strtoupper($data['currency']),
                'source'       => $data['source'] ?? 'P2',
            ]
        );

        Log::info('[P1][SYNC] subscription upsert', ['id'=>$sub->id,'user_id'=>$user->id]);

        // Opcional: devolver entitlements derivados
        $entitlements = [
            'portal2_access' => $sub->status === 'active' && $sub->end_date->isFuture(),
            'pdf_export'     => true,
            'videos'         => true,
            'admin'          => (bool)($user->is_admin ?? false),
        ];

        return response()->json([
            'ok' => true,
            'subscription_id' => $sub->id,
            'entitlements' => $entitlements,
        ]);
    }
}