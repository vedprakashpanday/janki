<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\TelecallerAllocation;
use Illuminate\Support\Facades\DB;

class WhatsAppWebhookController extends Controller
{
    // Meta Webhook Verification
    public function verify(Request $request)
    {
        $verifyToken = env('META_WEBHOOK_VERIFY_TOKEN');
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            return response($challenge, 200);
        }
        return response('Forbidden', 403);
    }

    // Receive incoming message and reply
    public function receive(Request $request)
    {
        $payload = $request->all();

        if (isset($payload['object']) && $payload['object'] === 'whatsapp_business_account') {
            $messageData = $payload['entry'][0]['changes'][0]['value']['messages'][0] ?? null;

            if ($messageData && $messageData['type'] === 'text') {
                $incomingText = strtolower(trim($messageData['text']['body']));
                $senderPhone = $messageData['from'];

                // Agar CEO 'report' ya 'update' likhe
                if (in_array($incomingText, ['report', 'update'])) {
                    $this->sendReportTo($senderPhone);
                }
            }
        }
        return response('EVENT_RECEIVED', 200); // Meta ko 200 OK dena zaroori hai
    }

    private function sendReportTo($targetPhone)
    {
        $today = now()->toDateString();
        $stats = TelecallerAllocation::select(
                'assignee_id', 'assignee_type',
                DB::raw('COUNT(id) as total_assigned'),
                DB::raw('SUM(CASE WHEN is_rollover = 1 THEN 1 ELSE 0 END) as total_rollover'),
                DB::raw('SUM(CASE WHEN is_rollover = 0 THEN 1 ELSE 0 END) as total_fresh'),
                DB::raw('SUM(CASE WHEN call_status NOT IN ("Pending", "pending", "Pending status", "") THEN 1 ELSE 0 END) as total_called'),
                DB::raw('SUM(CASE WHEN call_status LIKE "%Interested%" THEN 1 ELSE 0 END) as total_interested')
            )
            ->whereDate('created_at', $today)
            ->with('assignee:id,full_name')
            ->groupBy('assignee_id', 'assignee_type')
            ->get();

        if ($stats->isEmpty()) {
            $messageText = "📊 No telecalling records found for today (" . now()->format('d/m/Y') . ").";
        } else {
            $reportUrl = url('/admin/telecalling/print-report?date=' . $today);
            $messageText = "📊 *DAILY REPORT (" . now()->format('d/m/Y') . ")*\n------------------------\n";
            foreach ($stats as $stat) {
                $name = $stat->assignee->full_name ?? 'Unknown';
                $messageText .= "👤 *{$name}*\n• Assigned: {$stat->total_assigned}\n• Called: {$stat->total_called}\n• Interested: {$stat->total_interested}\n\n";
            }
            $messageText .= "🌐 Link: {$reportUrl}";
        }

        // Send Reply via Meta API
        Http::withToken(env('META_WA_TOKEN'))->post(
            "https://graph.facebook.com/v17.0/" . env('META_WA_PHONE_ID') . "/messages",
            [
                "messaging_product" => "whatsapp",
                "to" => $targetPhone,
                "type" => "text",
                "text" => ["body" => $messageText]
            ]
        );
    }
}