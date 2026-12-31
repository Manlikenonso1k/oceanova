<?php

namespace App\Filament\Pages;

use App\Services\GateService;
use App\Support\Staff;
use Filament\Pages\Page;

/** Staff check a card, a member number or a room booking at the entrance. */
class GateCheck extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'Members';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.gate-check';

    public string $code = '';

    public string $kind = 'entrance';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public static function canAccess(array $parameters = []): bool
    {
        return Staff::is(Staff::GATE);
    }

    public function check(?string $card = null): void
    {
        abort_unless(static::canAccess(), 403);

        $code = trim($card ?? $this->code);
        $this->code = '';

        if ($code === '' || strlen($code) > 60) {
            return;
        }

        $this->result = app(GateService::class)->scan($code, $this->kind === 'swim' ? 'swim' : 'entrance', null, auth()->id());
    }
}
