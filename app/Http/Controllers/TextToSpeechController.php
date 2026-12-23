<?php

namespace App\Http\Controllers;

use App\Services\ElevenLabsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Exception;

class TextToSpeechController extends Controller
{
    public function __construct(
        protected ElevenLabsService $elevenLabsService
    ) {}

    public function index(): Response
    {
        return Inertia::render('leads/voice', [
            'voices'      => $this->elevenLabsService->getVoices(),
            'savedAudios' => $this->elevenLabsService->getSavedAudios(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $request->validate([
            'text'     => 'required|string|max:5000',
            'voice_id' => 'required|string',
            'voice_name' => 'nullable|string',
        ]);

        try {
            $audioUrl = $this->elevenLabsService->generateAudio(
                $request->input('text'),
                $request->input('voice_id'),
                $request->input('voice_name')
            );

            return back()->with('audioUrl', $audioUrl);
        } catch (Exception $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    public function destroy(string $filename): RedirectResponse
    {
        $this->elevenLabsService->deleteAudio($filename);

        return back();
    }
}
