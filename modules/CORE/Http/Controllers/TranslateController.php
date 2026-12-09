<?php

namespace Modules\CORE\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * English → Bangla for admin Bangla fields.
 *
 * Uses Google's public translate endpoint from the server (no CORS, no
 * API key). Editors stay on the form; the Bangla box is filled in place.
 */
class TranslateController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'texts' => ['required', 'array', 'min:1', 'max:40'],
            'texts.*' => ['nullable', 'string', 'max:5000'],
        ]);

        $out = [];

        foreach ($validated['texts'] as $text) {
            $text = trim((string) $text);
            $out[] = $text === '' ? '' : $this->translate($text);
        }

        return response()->json(['translations' => $out]);
    }

    private function translate(string $text): string
    {
        try {
            $response = Http::timeout(20)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get('https://translate.googleapis.com/translate_a/single', [
                    'client' => 'gtx',
                    'sl' => 'en',
                    'tl' => 'bn',
                    'dt' => 't',
                    'q' => $text,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $parts = is_array($json[0] ?? null) ? $json[0] : [];
                $joined = '';
                foreach ($parts as $part) {
                    if (is_array($part) && isset($part[0]) && is_string($part[0])) {
                        $joined .= $part[0];
                    }
                }
                if ($joined !== '') {
                    return $joined;
                }
            }
        } catch (\Throwable) {
            // Fall through to the public MyMemory backup.
        }

        try {
            $backup = Http::timeout(20)->get('https://api.mymemory.translated.net/get', [
                'q' => mb_substr($text, 0, 500),
                'langpair' => 'en|bn',
            ]);

            $translated = $backup->json('responseData.translatedText');
            if (is_string($translated) && $translated !== '') {
                return html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        } catch (\Throwable) {
            //
        }

        abort(502, 'Translation is unavailable right now. Try again in a moment.');
    }
}
