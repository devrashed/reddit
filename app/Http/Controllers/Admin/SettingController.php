<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\Ai\AiProviderSettings;
use App\Services\Ai\AiSettings;
use App\Services\Reddit\CommentCollectionSettings;
use App\Services\Reddit\PostQualificationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly AiSettings $aiSettings,
        private readonly AiProviderSettings $providerSettings,
        private readonly PostQualificationSettings $qualificationSettings,
        private readonly CommentCollectionSettings $commentCollectionSettings
    ) {}

    /**
     * Display the application settings.
     */
    public function index(): View
    {
        $providerValues = $this->providerSettings->all();

        return view('admin.settings.index', [
            'aiValues' => $this->aiSettings->all(),
            'providerValues' => $providerValues,
            'apiKeyConfigured' => $providerValues['api_key_configured'],
            'qualificationValues' => $this->qualificationSettings->all(),
            'commentsValues' => $this->commentCollectionSettings->all(),
        ]);
    }

    /**
     * Persist qualification and AI analysis settings.
     */
    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $this->qualificationSettings->save($request->validated());
            $this->commentCollectionSettings->save($request->validated());
            $this->aiSettings->save($request->validated());
            $this->providerSettings->save($request->validated());
        });

        return back()->with('success', 'Application settings saved.');
    }
}
