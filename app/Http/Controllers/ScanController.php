<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ScanController extends Controller
{
    public function show(string $token): View
    {
        $archive = ArchiveBox::with(['department', 'entries', 'activeMovement'])
            ->where('qr_token', $token)
            ->firstOrFail();

        $qrSvg = QrCode::format('svg')->size(120)->margin(1)->generate($archive->scan_url);

        return view('scan.show', compact('archive', 'qrSvg'));
    }
}
