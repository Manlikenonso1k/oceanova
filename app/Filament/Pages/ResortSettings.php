<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\PaymentGatewayService;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ResortSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?int $navigationSort = 9;

    protected static string $view = 'filament.pages.resort-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(array $parameters = []): bool
    {
        return Staff::is(['super_admin', 'admin']);
    }

    public function mount(): void
    {
        $swim = Setting::get('swim_fee_kobo');

        $this->form->fill([
            'online_payment' => Setting::int('online_payment') === 1,
            'payment_provider' => Setting::get('payment_provider'),
            'hold_minutes' => Setting::int('hold_minutes'),
            'max_nights' => Setting::int('max_nights'),
            'service_charge_percent' => Setting::int('service_charge_percent'),
            'swim_fee' => $swim === null ? null : $swim / 100,
        ]);
    }

    public function form(Form $form): Form
    {
        $gateway = app(PaymentGatewayService::class);
        $ready = collect(PaymentGatewayService::PROVIDERS)->filter(fn ($label, $name): bool => $gateway->provider($name)->isConfigured())->implode(', ');

        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Online payment')->columns(2)->schema([
                Forms\Components\Toggle::make('online_payment')->label('Take payment on the website')->columnSpanFull()
                    ->helperText('When this is off, bookings arrive as requests for staff to answer.'),
                Forms\Components\Select::make('payment_provider')->options(PaymentGatewayService::PROVIDERS)->required()->selectablePlaceholder(false)
                    ->helperText('Keys found on the server for: '.($ready ?: 'none yet').'.'),
                Forms\Components\TextInput::make('hold_minutes')->label('Keep dates while the guest pays')->suffix('minutes')->integer()->minValue(5)->maxValue(120)->required(),
            ]),
            Forms\Components\Section::make('Prices and limits')->columns(3)->schema([
                Forms\Components\TextInput::make('service_charge_percent')->label('Service charge on food packages')->suffix('%')->integer()->minValue(0)->maxValue(50)->required(),
                Forms\Components\TextInput::make('swim_fee')->label('Swimming, one person')->prefix('₦')->numeric()->minValue(0)->helperText('Leave empty until the price is known.'),
                Forms\Components\TextInput::make('max_nights')->label('Longest online room booking')->suffix('nights')->integer()->minValue(1)->maxValue(365)->required(),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();

        Setting::put('online_payment', $data['online_payment'] ? '1' : '0');
        foreach (['payment_provider', 'hold_minutes', 'max_nights', 'service_charge_percent'] as $key) {
            Setting::put($key, $data[$key]);
        }
        Setting::put('swim_fee_kobo', blank($data['swim_fee']) ? null : (int) round($data['swim_fee'] * 100));

        Notification::make()->success()->title('Settings saved')->send();
    }
}
