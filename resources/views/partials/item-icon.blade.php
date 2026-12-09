@php
    $size = $size ?? 'w-14 h-14';
    $text = $text ?? 'text-5xl';
    $ext  = strtolower((string) ($model->extension ?? ''));
    $isImageFile = ($type ?? '') === 'file' && in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true);
    $map  = [
        'pdf' => '📕', 'doc' => '📘', 'docx' => '📘', 'xls' => '📗', 'xlsx' => '📗',
        'ppt' => '📙', 'pptx' => '📙', 'txt' => '📄', 'csv' => '📊',
        'png' => '🖼️', 'jpg' => '🖼️', 'jpeg' => '🖼️', 'webp' => '🖼️', 'gif' => '🖼️', 'zip' => '🗜️',
    ];
    $fallback = $type === 'folder' ? '📁' : ($map[$ext] ?? '📄');
@endphp
@if ($model->icon)
    <img src="{{ $model->icon->url }}" alt="{{ $model->icon->name }}" class="{{ $size }} object-contain">
@elseif ($isImageFile)
    <img src="{{ route('files.preview', $model) }}" alt="{{ $model->name }}" loading="lazy"
         class="{{ $size }} rounded-lg border border-slate-200 bg-slate-50 object-cover">
@else
    <span class="{{ $text }} leading-none">{{ $fallback }}</span>
@endif
