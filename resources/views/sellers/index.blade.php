{{-- resources/views/sellers/index.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendedores/Referidos - Split Payments Demo</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Sistema de Referidos - Split Payments</h1>
            <p class="mt-2 text-gray-600">Gestiona tus vendedores/referidos y sus comisiones automáticas</p>
        </div>

        {{-- Mensajes de éxito/error --}}
        @if(session('success'))
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <p class="text-green-800">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
                <p class="text-red-800">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Botón para crear vendedor de prueba --}}
        <div class="mb-6">
            <form action="{{ route('sellers.store') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    + Crear Vendedor de Prueba
                </button>
            </form>
        </div>

        {{-- Lista de vendedores --}}
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendedor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Comisión</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado MP</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($sellers as $seller)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium text-gray-900">{{ $seller->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $seller->email }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-semibold text-green-600">{{ $seller->commission_percentage }}%</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($seller->isConnectedToMercadopago())
                                    <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">
                                        ✓ Conectado
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">
                                        Pendiente
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                @if($seller->isConnectedToMercadopago())
                                    <a href="{{ route('checkout.show', $seller) }}" 
                                       class="text-blue-600 hover:text-blue-800 font-medium">
                                        🛒 Comprar
                                    </a>
                                @else
                                    <a href="{{ route('sellers.connect', $seller) }}" 
                                       class="text-green-600 hover:text-green-800 font-medium">
                                        🔗 Conectar MP
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                No hay vendedores. Crea uno para comenzar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Información útil --}}
        <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h3 class="font-semibold text-blue-900 mb-2">📋 Cómo funciona:</h3>
            <ol class="list-decimal list-inside space-y-1 text-blue-800 text-sm">
                <li>Crea un vendedor/referido de prueba</li>
                <li>Conéctalo con su cuenta de Mercadopago (OAuth)</li>
                <li>Realiza una compra - el pago se dividirá automáticamente</li>
                <li>El vendedor recibe su parte, tú recibes la comisión</li>
            </ol>
        </div>
    </div>
</body>
</html>