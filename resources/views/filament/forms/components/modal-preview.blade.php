@php
    $record = $getRecord();
    $imageUrl = null;
    if ($record && $record->image) {
        $img = $record->image;
        if (str_starts_with($img, 'http')) {
            $imageUrl = $img;
        } elseif (str_starts_with($img, '/')) {
            $imageUrl = $img;
        } else {
            $imageUrl = asset('storage/' . $img);
        }
    }
@endphp

@if($record && $record->is_fixed && $imageUrl)
<div style="background: #f9fafb; border-radius: 8px; padding: 20px; border: 1px solid #e5e7eb;">
    <div style="margin-bottom: 15px;">
        <span style="font-weight: 600; font-size: 14px; color: #374151;">Изображение модального окна:</span>
    </div>
    <div style="max-width: 600px; margin: 0 auto;">
        <img src="{{ $imageUrl }}" alt="Превью модалки" style="width: 100%; height: auto; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    </div>
</div>
@endif

