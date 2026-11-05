<x-layouts::auth :title="__('E-mailadres bevestigen')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Controleer je e-mail')"
            :description="__('Vul de 6-cijferige code in die we naar je e-mailadres hebben gestuurd. De code is 10 minuten geldig.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.verify.submit') }}" class="flex flex-col gap-6">
            @csrf
            <flux:input
                name="code"
                :label="__('Verificatiecode')"
                type="text"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="one-time-code"
                required
                autofocus
            />

            <flux:button type="submit" variant="primary" class="w-full">
                {{ __('Bevestig e-mailadres') }}
            </flux:button>
        </form>

        <form
            method="POST"
            action="{{ route('register.verify.resend') }}"
            class="text-center"
            data-resend-cooldown="{{ $resendCooldownSeconds }}"
            data-button-label="{{ __('Stuur een nieuwe code') }}"
            data-countdown-label="{{ __('Nieuwe code aanvragen over :time') }}"
        >
            @csrf
            <flux:button type="submit" variant="ghost">
                {{ __('Stuur een nieuwe code') }}
            </flux:button>
        </form>
    </div>

    <script>
        const resendForm = document.querySelector('[data-resend-cooldown]');

        if (resendForm) {
            const resendButton = resendForm.querySelector('button[type="submit"]');
            const buttonLabel = resendForm.dataset.buttonLabel;
            const countdownLabel = resendForm.dataset.countdownLabel;
            let secondsRemaining = Number(resendForm.dataset.resendCooldown);

            const updateResendButton = () => {
                resendButton.disabled = secondsRemaining > 0;
                resendButton.textContent = secondsRemaining > 0
                    ? countdownLabel.replace(':time', `${Math.floor(secondsRemaining / 60)}:${String(secondsRemaining % 60).padStart(2, '0')}`)
                    : buttonLabel;

                if (secondsRemaining > 0) {
                    secondsRemaining -= 1;
                    window.setTimeout(updateResendButton, 1000);
                }
            };

            updateResendButton();
        }
    </script>
</x-layouts::auth>
