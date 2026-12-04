<?php

namespace App\Http\Controllers;

use App\Models\MetaTemplatePreview;
use Illuminate\Support\Facades\Storage;

class MetaTemplatePreviewController extends Controller
{
    public function show(string $templateId)
    {
        $preview = MetaTemplatePreview::query()
            ->where('template_id', $templateId)
            ->firstOrFail();

        $disk = Storage::disk('local');
        abort_unless($disk->exists($preview->image_path), 404);

        return $disk->response($preview->image_path, null, [
            'Content-Type' => $preview->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
