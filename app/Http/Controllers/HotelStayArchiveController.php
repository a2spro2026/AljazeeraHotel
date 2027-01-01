<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\HotelStayArchive;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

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

        return response()->download($path, 'Archive-journalier-'.$id.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function view(Request $request, string $id): Response
    {
        abort_unless($this->allowed($request), 403, 'Autorisation insuffisante.');
        $path = HotelStayArchive::pdfPath($id);
        abort_unless($path !== null, 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Archive-journalier-'.$id.'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function allowed(Request $request): bool
    {
        return AdminAccess::canReadMenus($request, [
            'mon-arch-jour', 'adm-archive', 'adm-archive-sejours',
            'mon-tresorerie', 'mon-partenaire', 'mon-avances', 'mon-caisse',
        ]);
    }
}
