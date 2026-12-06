@props(['phone' => null, 'name' => null])

@php
    $url = \App\Support\WhatsappContact::url($phone);
    $label = 'Chat WhatsApp '.($name ?: 'pelanggan').' di '.$phone.' (tab baru)';
@endphp

<span class="inline-flex max-w-full flex-wrap items-center gap-x-2 align-middle">
    <span class="min-w-0 break-words">{{ $phone }}</span>
    @if ($url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}" title="{{ $label }}"
            class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:text-emerald-400 dark:hover:bg-emerald-950 dark:focus-visible:outline-emerald-400">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5" aria-hidden="true" focusable="false">
                <path d="M20.52 3.48A11.91 11.91 0 0 0 12.04 0C5.44 0 .07 5.37.07 11.97c0 2.11.55 4.17 1.6 5.99L0 24l6.2-1.63a11.94 11.94 0 0 0 5.83 1.49h.01c6.6 0 11.97-5.37 11.97-11.97a11.9 11.9 0 0 0-3.49-8.41ZM12.04 21.84h-.01a9.92 9.92 0 0 1-5.06-1.38l-.36-.21-3.68.96.98-3.59-.24-.37a9.89 9.89 0 0 1-1.52-5.28c0-5.49 4.47-9.96 9.97-9.96a9.89 9.89 0 0 1 7.04 2.92 9.9 9.9 0 0 1 2.92 7.05c0 5.49-4.47 9.96-9.97 9.96Zm5.47-7.45c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15s-.77.97-.94 1.17c-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.2 5.09 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.77-.73 2.02-1.44.25-.71.25-1.32.17-1.44-.07-.13-.27-.2-.57-.35Z" />
            </svg>
        </a>
    @endif
</span>
