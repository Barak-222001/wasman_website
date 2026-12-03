<?php

namespace App\View\Components\Admin;

use App\Services\CloudflareAudienceService;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class AudienceInsights extends Component
{
    public function __construct(public string $period = '24h')
    {
    }

    public function render(): View
    {
        return view('components.admin.audience-insights', [
            'audience' => app(CloudflareAudienceService::class)->breakdown($this->period),
        ]);
    }
}
