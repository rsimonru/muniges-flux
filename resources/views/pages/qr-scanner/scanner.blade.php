<?php

use App\Classes\emtSign;
use App\Models\ShowsEventsSession;
use App\Models\ShowsTicket;
use App\Models\SportsInstallationsPass;
use App\Models\SportsInstallationsReservation;
use App\Models\SportsInstallationsResourcesGroup;
use App\Models\TownHall;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component
{
    public ?int $groups_id = null;

    public ?int $sessions_id = null;

    public string $description = '';

    public int $t_validated = 0;

    public function mount(int $id, string $type)
    {
        $this->t_validated = 0;
        if ($type == 'group') {
            $this->groups_id = $id;
            $this->sessions_id = 0;
            $group = SportsInstallationsResourcesGroup::emtGet($this->groups_id);
            $this->description = $group->sports_installation->name." - ".$group->name;
        }
        if ($type == 'session') {
            $this->sessions_id = $id;
            $this->groups_id = 0;
            $session = ShowsEventsSession::emtGet($this->sessions_id);
            $date = new Carbon($session->date);
            $this->description = substr($session->shows_event->description, 0, 20)." - ".$date->format("d ").$date->locale(app()->getLocale())->shortMonthName.$date->format(" H:i");

            $validated = ShowsTicket::emtGet(0, -1, [], [
                'sessions_id' => $this->sessions_id,
                'validated' => 1,
            ]);
            $this->t_validated = length($validated);
        }
    }

    public function with(): array
    {
        return [
            'pageTitle' => __('generic.home'),
            'breadcrumbs' => [
                ['label' => __('generic.home'), 'url' => null],
            ],

        ];
    }

    /**
     * Validate a scanned QR code against the current group or session.
     *
     * @return array{error?: string, message?: string}
     */
    public function validateTicket(string $qr_data): array
    {
        $townhall = session('townhall_id') ? TownHall::find(session('townhall_id')) : null;
        $values = explode('|', $qr_data);

        if (length($values) != 2 || ! emtSign::hasValidSignature($values[0], $values[1], $townhall?->app_secret)) {
            return ['error' => __('generic.qr_not_valid')];
        }

        if ($this->sessions_id > 0) {
            return $this->validateSessionTicket($values[0]);
        }

        if ($this->groups_id > 0) {
            return $this->validateGroupTicket($values[0]);
        }

        return ['error' => __('generic.qr_not_valid')];
    }

    private function validateSessionTicket(string $data): array
    {
        $values = explode(',', $data);

        if ((int) ($values[1] ?? 0) !== $this->sessions_id || empty($values[2])) {
            return ['error' => __('tickets.error_session')];
        }

        $ticket = ShowsTicket::emtGet((int) $values[2]);

        if (! $ticket) {
            return ['error' => __('tickets.error_session')];
        }

        $val_data = $ticket->val_data ?: [];

        if ($ticket->used_at) {
            $val_data[] = ['result' => 'err_dup', 'date' => now()];
            $ticket->val_data = $val_data;
            $ticket->save();

            return [
                'error' => __('tickets.error_ticket_validated').' '.$ticket->used_at->diffForHumans(now())
                    .' ('.sprintf('%03d', $ticket->sequential).')',
            ];
        }

        $val_data[] = ['result' => 'ok', 'date' => now()];
        $ticket->val_data = $val_data;
        $ticket->used_at = now();
        $ticket->save();

        $this->t_validated = $this->countValidatedTickets();

        return ['message' => __('generic.qr_valid')];
    }

    private function validateGroupTicket(string $data): array
    {
        $values = explode(',', $data);

        if ((int) ($values[0] ?? 0) !== $this->groups_id || empty($values[2])) {
            return ['error' => __('sports.error_group')];
        }

        if (length($values) == 4 && $values[3] == 'pass') {
            return $this->validateGroupPass($values);
        }

        $reservation = SportsInstallationsReservation::emtGet((int) $values[2]);

        if (! $reservation) {
            return ['error' => __('sports.error_group')];
        }

        if ($reservation->used_at) {
            return ['error' => __('sports.error_ticket_validated')];
        }

        $val_data = $reservation->val_data ?: [];
        $val_data[] = ['result' => 'ok', 'date' => now()];
        $reservation->val_data = $val_data;
        $reservation->used_at = now();
        $reservation->save();

        $this->t_validated = $this->countValidatedReservations();

        return ['message' => __('generic.qr_valid')];
    }

    private function validateGroupPass(array $values): array
    {
        $pass = SportsInstallationsPass::emtGet((int) $values[2], -1, [], [], ['sports_installations_config_pass']);

        if (! $pass) {
            return ['error' => __('sports.error_group')];
        }

        if ($pass->used_tickets == $pass->tickets) {
            return ['error' => __('sports.error_ticket_validated')];
        }

        $val_data = $pass->val_data ?: [];
        $used_at = $pass->used_at ?: [];

        $val_data[] = ['result' => 'ok', 'date' => now()];
        $used_at[] = now();

        $pass->val_data = $val_data;
        $pass->used_at = $used_at;
        $pass->used_tickets++;
        $pass->save();

        $this->t_validated = $this->countValidatedReservations();

        return [
            'message' => __('generic.qr_valid').' - '.__('sports.used_tickets').': '.$pass->used_tickets.' / '.$pass->tickets
                .' ('.$pass->sports_installations_config_pass->name.')',
        ];
    }

    private function countValidatedTickets(): int
    {
        return length(ShowsTicket::emtGet(0, -1, [], [
            'sessions_id' => $this->sessions_id,
            'validated' => 1,
        ]));
    }

    private function countValidatedReservations(): int
    {
        return length(SportsInstallationsReservation::emtGet(0, -1, [], [
            'groups_id' => $this->groups_id,
            'validated' => 1,
        ]));
    }
}; ?>
@push('head-scripts')
    @vite('resources/js/qr-scanner.js')
@endpush
<section class="flex h-full w-full"
    data-text-qr-read="{{ __('generic.scanner_qr_read') }}"
    data-text-error="{{ __('generic.scanner_error') }}"
    data-text-no-camera="{{ __('generic.scanner_no_camera') }}">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex h-full min-h-0 flex-col gap-4">
            <div class="relative flex min-h-0 flex-1 items-center justify-center" wire:ignore>
                <video id="qr-area" wire:ignore class="h-full w-auto max-w-full rounded-xl border-2 border-neutral-200 bg-black object-contain dark:border-neutral-700" muted playsinline></video>
            </div>

            <div class="mt-4 flex shrink-0 flex-wrap justify-center gap-2" wire:ignore>
                <flux:button id="btn_start" icon="play" variant="primary">{{ __('generic.scanner_start') }}</flux:button>
                <flux:button id="btn_stop" icon="stop" variant="danger" class="hidden!">{{ __('generic.scanner_stop') }}</flux:button>
                <flux:button id="btn_lightbulb" icon="light-bulb" class="hidden!">{{ __('generic.scanner_flashlight') }}</flux:button>
            </div>
            <div class="flex w-full shrink-0 flex-wrap justify-center lg:flex-nowrap">
                <span id="text-validated" class="h-8 w-full text-center">{{ __('tickets.validated').': '.$t_validated }}</span>
            </div>

            <flux:modal name="scanner-message" class="md:w-96">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg" id="scanner-modal-title"></flux:heading>
                        <flux:text class="mt-2 break-all" id="scanner-modal-text"></flux:text>
                    </div>
                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button variant="primary" id="btn_scanner_accept">{{ __('generic.accept') }}</flux:button>
                    </div>
                </div>
            </flux:modal>
        </div>
    </x-document.layout>
</section>

<script>
    const rootElem = document.querySelector('section[data-text-qr-read]');
    const videoElem = document.getElementById('qr-area');
    const btnStart = document.getElementById('btn_start');
    const btnStop = document.getElementById('btn_stop');
    const btnLight = document.getElementById('btn_lightbulb');
    const btnAccept = document.getElementById('btn_scanner_accept');
    const modalTitle = document.getElementById('scanner-modal-title');
    const modalText = document.getElementById('scanner-modal-text');

    const textQrRead = rootElem.dataset.textQrRead;
    const textError = rootElem.dataset.textError;
    const textNoCamera = rootElem.dataset.textNoCamera;

    // On mobile the video box hugs the camera stream ratio (portrait streams
    // get a portrait box) instead of a fixed landscape ratio.
    function updateVideoRatio() {
        if (videoElem.videoWidth && videoElem.videoHeight) {
            videoElem.style.aspectRatio = videoElem.videoWidth + ' / ' + videoElem.videoHeight;
        }
    }

    videoElem.addEventListener('loadedmetadata', updateVideoRatio);
    videoElem.addEventListener('resize', updateVideoRatio);

    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    let cameras = [];
    let onAcceptCallback = null;

    function beep(frequency = 880, duration = 0.15, type = 'sine') {
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();

        oscillator.type = type;
        oscillator.frequency.value = frequency;
        gain.gain.value = 0.2;
        oscillator.connect(gain);
        gain.connect(audioContext.destination);
        oscillator.start();
        oscillator.stop(audioContext.currentTime + duration);
    }

    function beepError() {
        beep(220, 0.3, 'square');
    }

    function unlockAudio() {
        // iOS only allows audio after a user gesture
        audioContext.resume();

        const source = audioContext.createBufferSource();
        source.buffer = audioContext.createBuffer(1, 1, 22050);
        source.connect(audioContext.destination);
        source.start(0);
    }

    function showMessage(title, text, onAccept = null) {
        modalTitle.textContent = title;
        modalText.textContent = text;
        onAcceptCallback = onAccept;
        document.dispatchEvent(new CustomEvent('modal-show', { detail: { name: 'scanner-message' } }));
    }

    btnAccept.addEventListener('click', () => {
        document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: 'scanner-message' } }));

        if (onAcceptCallback) {
            onAcceptCallback();
            onAcceptCallback = null;
        }
    });

    if (typeof QrScanner === 'undefined') {
        console.error('QrScanner is not available: check that the layout loads the qr-scanner Vite entry.');
    } else {
        QrScanner.hasCamera().then((hasCamera) => {
            if (hasCamera) {
                QrScanner.listCameras(true).then((list) => cameras = list);
            }
        });

        const qrScanner = new QrScanner(videoElem, (result) => {
            if (! result.data) {
                return;
            }

            qrScanner.pause();

            $wire.validateTicket(result.data).then((response) => {
                if (response.error) {
                    beepError();
                    showMessage(textError, response.error, () => qrScanner.start());
                } else {
                    beep();
                    showMessage(textQrRead, response.message, () => qrScanner.start());
                }
            }).catch((error) => {
                console.error('Ticket validation failed:', error);
                beepError();
                showMessage(textError, error.message || String(error), () => qrScanner.start());
            });
        }, { highlightScanRegion: true });

        btnStart.addEventListener('click', () => {
            if (cameras.length === 0) {
                showMessage('', textNoCamera);

                return;
            }

            qrScanner.start().catch(() => showMessage('', textNoCamera));
            btnStart.classList.add('hidden!');
            btnStop.classList.remove('hidden!');
            btnLight.classList.remove('hidden!');
            unlockAudio();
        });

        btnStop.addEventListener('click', () => {
            qrScanner.stop();
            btnStart.classList.remove('hidden!');
            btnStop.classList.add('hidden!');
            btnLight.classList.add('hidden!');
        });

        btnLight.addEventListener('click', () => {
            if (cameras.length === 0) {
                showMessage('', textNoCamera);

                return;
            }

            qrScanner.toggleFlash();
        });
    }
</script>
