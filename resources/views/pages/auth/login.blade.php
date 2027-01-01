<x-layouts::auth :title="__('Masuk Staf')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col items-center gap-1.5 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-landing-mist px-3 py-1 text-[11px] font-bold tracking-[0.12em] text-landing-primary uppercase">
                <span class="size-1.5 rounded-full bg-landing-primary"></span>
                {{ __('Portal Staf') }}
            </span>
            <flux:heading size="xl" level="1" class="mt-1 text-2xl font-bold tracking-tight text-landing-ink!">{{ __('Masuk ke Auflow') }}</flux:heading>
            <flux:text class="text-sm text-landing-muted!">{{ __('Gunakan email dan kata sandi akun staf Anda.') }}</flux:text>
        </div>

        <x-auth-session-status :status="session('status')" />

        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="flex flex-col gap-4 [&_input]:min-h-[46px]"
            x-data="{ submitting: false }"
            x-on:submit="submitting = true"
        >
            @csrf

            <flux:input
                name="email"
                :label="__('Email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@contoh.com"
            />

            <flux:input
                name="password"
                :label="__('Kata sandi')"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                viewable
            />

            <div class="pt-0.5">
                <flux:checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />
            </div>

            <flux:button
                variant="primary"
                type="submit"
                class="auth-btn-primary mt-1 h-12! w-full rounded-xl! border-0! text-sm! font-semibold!"
                data-test="login-button"
                x-bind:disabled="submitting"
            >
                <span x-show="! submitting">{{ __('Masuk') }}</span>
                <span x-show="submitting" x-cloak>{{ __('Memproses…') }}</span>
            </flux:button>
        </form>

        <div class="flex flex-col gap-1.5 rounded-2xl border border-landing-primary/12 bg-landing-mist/80 p-4 text-xs leading-relaxed text-landing-body">
            <p>{{ __('Lupa kata sandi? Hubungi Admin Cabang atau Super Admin untuk mengatur ulang.') }}</p>
            <p>{{ __('Kurir dapat masuk lewat website ini atau aplikasi Android Auflow.') }}</p>
        </div>
    </div>
</x-layouts::auth>
