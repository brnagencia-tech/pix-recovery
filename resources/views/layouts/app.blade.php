<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Pix Recovery') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-900">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white shadow-sm">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-semibold">Pix Recovery</h1>
                    <p class="text-sm text-slate-500">Recuperação de carrinhos via WhatsApp</p>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    @auth
                        <span class="font-medium">{{ auth()->user()->name }}</span>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ ucfirst(auth()->user()->role->value) }}
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-red-600 hover:text-red-500">Sair</button>
                        </form>
                    @endauth
                </div>
            </div>
            @auth
                <nav class="bg-slate-50 border-t border-slate-200">
                    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <ul class="flex gap-6 text-sm py-3">
                            @if(auth()->user()->role === \App\Enums\UserRole::MASTER)
                                <li><a href="{{ route('master.dashboard') }}" class="{{ request()->routeIs('master.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600' }}">Master</a></li>
                            @endif
                            @if(in_array(auth()->user()->role, [\App\Enums\UserRole::MASTER, \App\Enums\UserRole::ADMIN], true))
                                <li><a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600' }}">Admin</a></li>
                            @endif
                            @if(in_array(auth()->user()->role, [\App\Enums\UserRole::MASTER, \App\Enums\UserRole::ADMIN, \App\Enums\UserRole::STAFF], true))
                                <li><a href="{{ route('staff.dashboard') }}" class="{{ request()->routeIs('staff.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600' }}">Funcionário</a></li>
                            @endif
                        </ul>
                    </div>
                </nav>
            @endauth
        </header>

        <main class="flex-1">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
                @if(session('status'))
                    <div class="mb-6 rounded-md bg-green-100 border border-green-200 px-4 py-3 text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 rounded-md bg-red-100 border border-red-200 px-4 py-3 text-sm text-red-800">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Pix Recovery - Recuperação inteligente via Pix e WhatsApp.
        </footer>
    </div>
</body>
</html>
