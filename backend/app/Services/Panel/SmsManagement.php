<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SmsManagement
{
    public function __construct(private readonly PanelContext $panel) {}

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        // SMS audit logs store metadata only; mask the destination before rendering.
        $logs = PanelTable::page(DB::table('um_sms_logs')->orderByDesc('id'), ['id', 'provider_reference'], ['sms' => 'status']);

        $logs->getCollection()->transform(function (object $log): object {
            $log->mobile_no = $this->maskPhone((string) $log->mobile_no);

            return $log;
        });

        return [
            'logs' => $logs,
        ];
    }

    private function maskPhone(string $phone): string
    {
        $length = strlen($phone);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return substr($phone, 0, 3)
            .str_repeat('*', $length - 5)
            .substr($phone, -2);
    }
}
