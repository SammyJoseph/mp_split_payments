<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Pago Exitoso!</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="max-w-md w-full">
            <div class="bg-white rounded-lg shadow-xl overflow-hidden">
                {{-- Header con check animado --}}
                <div class="bg-gradient-to-r from-green-500 to-green-600 px-6 py-8 text-center">
                    <div class="mb-4">
                        <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-full">
                            <svg class="w-12 h-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </div>
                    <h1 class="text-2xl font-bold text-white">¡Pago Exitoso!</h1>
                    <p class="mt-2 text-green-100">El split payment se realizó correctamente</p>
                </div>

                {{-- Detalles del pago --}}
                <div class="px-6 py-6 space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <div class="text-sm text-gray-500 mb-1">ID de Pago</div>
                        <div class="font-mono text-sm font-semibold text-gray-900">{{ $paymentId }}</div>
                    </div>

                    @if($seller)
                        <div class="bg-blue-50 rounded-lg p-4">
                            <div class="text-sm text-gray-500 mb-1">Vendedor</div>
                            <div class="font-semibold text-gray-900">{{ $seller->name }}</div>
                            <div class="text-sm text-gray-600">{{ $seller->email }}</div>
                        </div>
                    @endif

                    {{-- División del pago --}}
                    <div class="border-t border-gray-200 pt-4">
                        <h3 class="font-semibold text-gray-900 mb-3">💰 División del Pago (Split)</h3>
                        
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Monto total:</span>
                                <span class="font-semibold text-gray-900">S/ {{ number_format($amount ?? 0, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center text-green-600">
                                <span>Tu comisión ({{ $seller->commission_percentage ?? 0 }}%):</span>
                                <span class="font-semibold">S/ {{ number_format($commission ?? 0, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center text-blue-600">
                                <span>Vendedor recibe:</span>
                                <span class="font-semibold">S/ {{ number_format(($amount ?? 0) - ($commission ?? 0), 2) }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Información adicional --}}
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm text-yellow-800">
                            <strong>✨ ¡Funciona!</strong> El dinero ya fue dividido automáticamente:
                        </p>
                        <ul class="mt-2 text-sm text-yellow-700 space-y-1">
                            <li>• El vendedor recibió su parte en su cuenta MP</li>
                            <li>• Tú recibiste la comisión en tu cuenta marketplace</li>
                            <li>• Todo automático, sin transferencias manuales</li>
                        </ul>
                    </div>

                    {{-- Botones de acción --}}
                    <div class="space-y-2 pt-4">
                        <a href="{{ route('sellers.index') }}" 
                           class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center font-semibold py-3 rounded-lg transition duration-200">
                            Volver al Dashboard
                        </a>
                        
                        @if($seller)
                            <a href="{{ route('checkout.show', $seller) }}" 
                               class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-center font-semibold py-3 rounded-lg transition duration-200">
                                Hacer otra compra
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Nota técnica --}}
            <div class="mt-6 text-center text-sm text-gray-500">
                <p>Revisa los logs de Laravel para ver los detalles técnicos del split</p>
            </div>
        </div>
    </div>
</body>
</html>