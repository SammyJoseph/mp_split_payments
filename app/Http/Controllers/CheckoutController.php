<?php

namespace App\Http\Controllers;

use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

class CheckoutController extends Controller
{
    /**
     * Mostrar página de checkout para comprar producto de un vendedor/referido
     */
    public function show(Seller $seller)
    {
        if (!$seller->isConnectedToMercadopago()) {
            return redirect()->route('sellers.index')
                ->with('error', 'Este vendedor aún no ha conectado su cuenta de Mercadopago');
        }

        // Producto de ejemplo
        $product = [
            'name' => 'Producto de Prueba',
            'price' => 100.00,
            'description' => 'Producto para probar split payments',
        ];

        return view('checkout.show', compact('seller', 'product'));
    }

    /**
     * Procesar pago con split automático
     */
    public function process(Request $request, Seller $seller)
    {
        $request->validate([
            'card_token' => 'required|string',
            'email' => 'required|email',
            'amount' => 'required|numeric|min:1',
        ]);

        try {
            // IMPORTANTE: Usar el access_token del VENDEDOR
            // Esto hace que el dinero vaya primero a la cuenta del vendedor
            MercadoPagoConfig::setAccessToken($seller->mercadopago_access_token);

            $client = new PaymentClient();

            // Calcular comisiones
            $totalAmount = floatval($request->amount);
            $commissionPercentage = floatval($seller->commission_percentage);
            $yourCommission = round($totalAmount * ($commissionPercentage / 100), 2);

            // Crear el pago con split automático
            $payment = $client->create([
                "transaction_amount" => $totalAmount,
                "token" => $request->card_token,
                "description" => $request->description ?? "Compra de producto",
                "installments" => 1,
                "payment_method_id" => $request->payment_method_id ?? "visa",
                "payer" => [
                    "email" => $request->email,
                ],
                
                // 🎯 AQUÍ ESTÁ EL SPLIT PAYMENT MÁGICO
                // application_fee: El monto que TÚ (marketplace) recibes
                // El vendedor recibe: $totalAmount - $yourCommission
                // 
                // Ejemplo: Si el producto cuesta $100 y la comisión es 30%
                // - application_fee = $30 (va a TI como dueño del marketplace)
                // - Vendedor recibe = $70 ($100 - $30)
                "application_fee" => $yourCommission,
                
                // Metadata para tracking interno
                "metadata" => [
                    "seller_id" => $seller->id,
                    "seller_name" => $seller->name,
                    "commission_percentage" => $commissionPercentage,
                    "marketplace_commission" => $yourCommission,
                    "seller_receives" => $totalAmount - $yourCommission,
                ]
            ]);

            // Log detallado del split
            Log::info('✅ Pago procesado con SPLIT automático', [
                'payment_id' => $payment->id,
                'seller_id' => $seller->id,
                'seller_name' => $seller->name,
                'total_amount' => $totalAmount,
                'marketplace_fee' => $yourCommission,
                'seller_receives' => $totalAmount - $yourCommission,
                'status' => $payment->status,
                'status_detail' => $payment->status_detail ?? null,
            ]);

            // Redirigir según el estado del pago
            if ($payment->status === 'approved') {
                return redirect()->route('checkout.success', [
                    'payment_id' => $payment->id,
                    'seller_id' => $seller->id,
                    'amount' => $totalAmount,
                    'commission' => $yourCommission,
                ])->with('success', '¡Pago aprobado! La comisión se dividió automáticamente.');
            }

            if ($payment->status === 'pending') {
                return redirect()->route('checkout.show', $seller)
                    ->with('warning', "Pago pendiente. Estado: {$payment->status_detail}");
            }

            return redirect()->route('checkout.show', $seller)
                ->with('error', "Pago rechazado. Estado: {$payment->status}");

        } catch (MPApiException $e) {
            Log::error('❌ Error API Mercadopago en split payment', [
                'seller_id' => $seller->id,
                'status_code' => $e->getApiResponse()->getStatusCode(),
                'content' => $e->getApiResponse()->getContent(),
            ]);

            return redirect()->route('checkout.show', $seller)
                ->with('error', 'Error al procesar pago: ' . $e->getMessage());

        } catch (\Exception $e) {
            Log::error('❌ Error inesperado procesando split payment', [
                'seller_id' => $seller->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('checkout.show', $seller)
                ->with('error', 'Error inesperado: ' . $e->getMessage());
        }
    }

    /**
     * Página de éxito después del pago
     */
    public function success(Request $request)
    {
        $paymentId = $request->query('payment_id');
        $sellerId = $request->query('seller_id');
        $amount = $request->query('amount', 0);
        $commission = $request->query('commission', 0);
        
        $seller = Seller::find($sellerId);

        return view('checkout.success', compact('paymentId', 'seller', 'amount', 'commission'));
    }

    /**
     * Webhook para recibir notificaciones de Mercadopago
     * URL: https://tudominio.com/webhook/mercadopago
     * 
     * IMPORTANTE: Debes configurar esta URL en tu panel de Mercadopago
     */
    public function webhook(Request $request)
    {
        Log::info('🔔 Webhook recibido de Mercadopago', [
            'headers' => $request->headers->all(),
            'body' => $request->all(),
        ]);

        $type = $request->input('type');
        
        if ($type === 'payment') {
            $paymentId = $request->input('data.id');
            
            // Aquí puedes:
            // 1. Consultar el pago completo con la API
            // 2. Actualizar el estado en tu base de datos
            // 3. Enviar emails de confirmación
            // 4. Activar productos/servicios
            
            Log::info('💰 Notificación de pago recibida', [
                'payment_id' => $paymentId,
                'action' => $request->input('action'),
            ]);
        }

        // IMPORTANTE: Siempre devolver 200 OK para que MP no reintente
        return response()->json(['status' => 'received'], 200);
    }
}
