<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class CheckInQrController extends Controller
{
    public function __invoke(): Response
    {
        abort(410, 'QR check-in sudah tidak tersedia.');
    }
}
