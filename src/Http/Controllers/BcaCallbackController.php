<?php

namespace ESolution\BCAPayment\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use ESolution\BCAPayment\Models\BcaPaymentLog;

class BcaCallbackController extends Controller
{
    public function va(Request $request)
    {
        BcaPaymentLog::create([
            'client_id' => $request->input('client_id',),
            'channel' => 'va',
            'request_payload' => $request->all(),
            'response_payload' => ['received' => true],
            'status' => $request->input('status'),
            'ip' => $request->ip()
        ]);

        return response()->json(['status' => "000"]);
    }

    public function qris(Request $request)
    {
        BcaPaymentLog::create([
            'client_id' => $request->input('client_id', ''),
            'channel' => 'qris',
            'request_payload' => $request->all(),
            'response_payload' => ['received' => true],
            'status' => $request->input('status'),
            'ip' => $request->ip()
        ]);

        return response()->json(['status' => "000"]);
    }
}
