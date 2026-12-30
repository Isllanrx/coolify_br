$team = App\Models\Team::findOrFail(0);
$origem = $team->emailNotificationSettings->use_instance_email_settings ? instanceSettings() : $team->emailNotificationSettings;
$ligado = ($origem->resend_enabled && filled($origem->resend_api_key)) || $origem->smtp_enabled;
if (! $ligado || ! in_array(App\Notifications\Channels\EmailChannel::class, $team->getEnabledChannels('status_change'), true)) { echo 'ALERTA_DESLIGADO'; return; }
$aviso = new class(json_decode(getenv('ALERTA'), true, flags: JSON_THROW_ON_ERROR)) extends Illuminate\Notifications\Notification {
    public function __construct(public array $a) {}
    public function toMail($notifiable) {
        $recurso = filled($this->a['uuid']) ? App\Models\Application::where('uuid', $this->a['uuid'])->first() : null;
        $html = Illuminate\Support\Facades\Blade::render('<x-emails.layout :tom="$tom" :situacao="$situacao" :titulo="$titulo" :link="$link" :dados="$dados">{{ $texto }}</x-emails.layout>', [
            ...$this->a,
            'link' => $recurso?->link() ?? base_url(),
            'dados' => [...$this->a['dados'], 'Horário' => now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')],
        ]);
        return (new Illuminate\Notifications\Messages\MailMessage)->subject($this->a['assunto'])->view(['html' => new Illuminate\Support\HtmlString($html)]);
    }
};
(new App\Notifications\Channels\EmailChannel)->send($team, $aviso);
echo 'ALERTA_OK';
