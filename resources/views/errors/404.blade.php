<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الصفحة مش موجودة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:'Cairo',sans-serif}</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-4 text-slate-700">
    <div class="text-center">
        <div class="text-7xl">🔎</div>
        <h1 class="mt-4 text-2xl font-bold">الصفحة مش موجودة</h1>
        <p class="mt-2 text-slate-500">{{ (in_array($exception->getMessage(), ['', 'This action is unauthorized.'], true) ? null : $exception->getMessage()) ?: 'العنصر اللي بتدور عليه مش موجود أو اتمسح.' }}</p>
        <a href="{{ url('/') }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-5 py-2 text-white hover:bg-indigo-700">الرجوع للرئيسية</a>
    </div>
</body>
</html>
