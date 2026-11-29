<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrController extends Controller
{
    public function svg(Request $request, string $token)
    {
        $url = url('/scan/'.$token);
        $svg = QrCode::format('svg')->size((int) $request->integer('size', 180))->margin(1)->generate($url);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }
}
