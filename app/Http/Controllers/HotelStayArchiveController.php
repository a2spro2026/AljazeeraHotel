<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\HotelStayArchive;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HotelStayArchiveController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($this->allowed($request), 403, 'Autorisation insuffisante.');
        HotelStayArchive::catchUp();

        return response()->json([
            'ok' => true,
            'items' => HotelStayArchive::list(),
        ])->header('Cache-Control', 'no-store');
    }

    public function download(Request $request, string $id): BinaryFileResponse
    {
        abort_unless($this->allowed($request), 403, 'Autorisation insuffisante.');
        $path = HotelStayArchive::pdfPath($id);
        abort_unless($path !== null, 404);

        return response()->download($path, 'Archive-sejours-'.$id.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function allowed(Request $request): bool
    {
        return AdminAccess::canReadMenus($request, ['adm-archive', 'adm-archive-sejours']);
    }
}
