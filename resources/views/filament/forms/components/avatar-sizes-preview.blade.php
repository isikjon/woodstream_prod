@php
    $sizes = config('product_images.sizes', [
        'admin' => ['width' => 380, 'height' => 507, 'label' => 'Админка'],
        'product' => ['width' => 440, 'height' => 540, 'label' => 'Товар (3:4)'],
        'catalog' => ['width' => 390, 'height' => 520, 'label' => 'Каталог (3:4)'],
        'home' => ['width' => 270, 'height' => 360, 'label' => 'Главная'],
    ]);
    $record = $getRecord();
    $avatarSizes = $record?->avatar_sizes;
    if (is_string($avatarSizes)) {
        $avatarSizes = json_decode($avatarSizes, true) ?: [];
    }
    $avatar = $record?->avatar;
    $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
    $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');
    if (!$avatarSizes && $avatar) {
        $avatarSizes = array_fill_keys(array_keys($sizes), $avatar);
    }
    $resolveUrl = function($path) use ($primaryBase, $fallbackBase) {
        if (!$path || str_starts_with($path, 'http')) return $path;
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        $base = \Illuminate\Support\Facades\File::exists(public_path($cleanPath)) ? $primaryBase : $fallbackBase;
        return $base . '/' . $cleanPath;
    };
@endphp
@if($avatarSizes && count($avatarSizes) > 0)
<div class="avatar-sizes-preview grid grid-cols-2 gap-3 mt-4">
    @foreach($sizes as $key => $cfg)
        @php
            $url = $resolveUrl($avatarSizes[$key] ?? $avatar ?? null);
        @endphp
        @if($url)
        <div class="border rounded-lg overflow-hidden bg-gray-50 dark:bg-gray-800">
            <div class="px-2 py-1 text-xs font-semibold bg-amber-200 dark:bg-amber-800 text-dark">{{ $cfg['label'] }}</div>
            <div class="p-2 flex justify-center">
                <img src="{{ $url }}" alt="{{ $cfg['label'] }}" class="max-w-full h-auto object-contain" style="max-height: 120px;" loading="lazy">
            </div>
            <div class="px-2 py-1 text-xs text-gray-500">{{ $cfg['width'] }}×{{ $cfg['height'] }}</div>
        </div>
        @endif
    @endforeach
</div>
@endif
