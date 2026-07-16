<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        return view('pos.index', [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
            'drawerEnabled' => setting('cash_drawer_enabled') === '1',
            'barcodeEnabled' => setting('barcode_enabled') === '1',
        ]);
    }

    /**
     * Fire the cash drawer via an ESC/POS "drawer kick" sent to a
     * network receipt printer (raw port 9100). Common real-world setup:
     * the cash drawer is wired to the receipt printer's RJ11 port.
     */
    public function openDrawer(Request $request)
    {
        if (setting('cash_drawer_enabled') !== '1') {
            return response()->json(['ok' => false, 'reason' => 'disabled'], 422);
        }

        $ip = trim((string) setting('drawer_printer_ip'));
        $port = (int) (setting('drawer_printer_port') ?: 9100);

        if ($ip === '') {
            // No printer configured — acknowledge so the UI can fall back
            // to the browser print dialog (which kicks the drawer via driver).
            return response()->json(['ok' => true, 'method' => 'browser']);
        }

        // ESC/POS drawer kick: ESC p m t1 t2  (0x1B 0x70 0x00 0x19 0xFA)
        $kick = "\x1B\x70\x00\x19\xFA";

        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($ip, $port, $errno, $errstr, 1.5);
        if (! $fp) {
            return response()->json(['ok' => false, 'reason' => $errstr ?: 'unreachable'], 502);
        }
        fwrite($fp, $kick);
        fclose($fp);

        return response()->json(['ok' => true, 'method' => 'escpos']);
    }
}
