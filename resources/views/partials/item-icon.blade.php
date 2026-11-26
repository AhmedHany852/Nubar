@php
    $size = $size ?? 'w-14 h-14';
    $text = $text ?? 'text-5xl';
    $map  = [
        'pdf' => '📕', 'doc' => '📘', 'docx' => '📘', 'xls' => '📗', 'xlsx' => '📗',
        'ppt' => '📙', 'pptx' => '📙', 'txt' => '📄', 'csv' => '📊',
        'png' => '🖼️', 'jpg' => '🖼️', 'jpeg' => '🖼️', 'zip' => '🗜️',
    ];
    $fallback = $type === 'folder' ? '📁' : ($map[$model->extension ?? ''] ?? '📄');
@endphp
@if ($model->icon)
    <img src="{{ $model->icon->url }}" alt="{{ $model->icon->name }}" class="{{ $size }} object-contain">
@else
    <span class="{{ $text }} leading-none">{{ $fallback }}</span>
@endif
