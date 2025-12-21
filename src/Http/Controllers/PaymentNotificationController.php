<?php

namespace ESolution\BCAPayment\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ESolution\BCAPayment\Models\BcaPaymentLog;
use ESolution\BCAPayment\Events\BcaPaymentReceived;

class PaymentNotificationController extends Controller
{
    public function receive(Request $request)
    {
        $data = $request->all();

        $log = BcaPaymentLog::create([
            'client_id' => $request->input('client_id',),
            'channel' => 'va',
            'request_payload' => $data,
            'response_payload' => ['status' => '000'],
            'status' => '000',
            'ip' => $request->ip()
        ]);

        event(new BcaPaymentReceived($data, $log->id));
        return response()->json(['status' => '000']);
    }
}
