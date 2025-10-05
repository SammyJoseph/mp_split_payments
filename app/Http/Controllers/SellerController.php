<?php

namespace App\Http\Controllers;

use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SellerController extends Controller
{
    /**
     * Mostrar lista de vendedores/referidos
     */
    public function index()
    {
        $sellers = Seller::latest()->get();
        return view('sellers.index', compact('sellers'));
    }

    /**
     * Iniciar proceso OAuth para conectar vendedor con Mercadopago
     */
    public function connect(Seller $seller)
    {
        $appId = config('services.mercadopago.app_id');
        $redirectUri = config('services.mercadopago.redirect_uri');
        
        $authUrl = "https://auth.mercadopago.com.pe/authorization?" . http_build_query([
            'client_id' => $appId,
            'response_type' => 'code',
            'platform_id' => 'mp',
            'state' => $seller->id,
            'redirect_uri' => $redirectUri,
        ]);

        return redirect($authUrl);
    }

    /**
     * Callback después de autorización OAuth
     */
    public function callback(Request $request)
    {
        if (!$request->has('code')) {
            return redirect()->route('sellers.index')
                ->with('error', 'No se recibió código de autorización');
        }

        $sellerId = $request->input('state');
        $seller = Seller::findOrFail($sellerId);

        try {
            $response = Http::asForm()->post('https://api.mercadopago.com/oauth/token', [
                'client_id' => config('services.mercadopago.app_id'),
                'client_secret' => config('services.mercadopago.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $request->input('code'),
                'redirect_uri' => config('services.mercadopago.redirect_uri'),
            ]);

            if ($response->successful()) {
                $data = $response->json();

                $seller->update([
                    'mercadopago_user_id' => $data['user_id'],
                    'mercadopago_access_token' => $data['access_token'],
                    'mercadopago_refresh_token' => $data['refresh_token'],
                    'token_expires_at' => now()->addSeconds($data['expires_in'] ?? 15552000),
                ]);

                Log::info('Vendedor conectado a Mercadopago', [
                    'seller_id' => $seller->id,
                    'mp_user_id' => $data['user_id']
                ]);

                return redirect()->route('sellers.index')
                    ->with('success', "¡{$seller->name} conectado exitosamente a Mercadopago!");
            }

            throw new \Exception('Error en respuesta de Mercadopago: ' . $response->body());

        } catch (\Exception $e) {
            Log::error('Error conectando vendedor a Mercadopago', [
                'seller_id' => $seller->id,
                'error' => $e->getMessage()
            ]);

            return redirect()->route('sellers.index')
                ->with('error', 'Error al conectar con Mercadopago: ' . $e->getMessage());
        }
    }

    /**
     * Refrescar token expirado (opcional, para producción)
     */
    public function refreshToken(Seller $seller)
    {
        try {
            $response = Http::asForm()->post('https://api.mercadopago.com/oauth/token', [
                'client_id' => config('services.mercadopago.app_id'),
                'client_secret' => config('services.mercadopago.client_secret'),
                'grant_type' => 'refresh_token',
                'refresh_token' => $seller->mercadopago_refresh_token,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                $seller->update([
                    'mercadopago_access_token' => $data['access_token'],
                    'mercadopago_refresh_token' => $data['refresh_token'],
                    'token_expires_at' => now()->addSeconds($data['expires_in']),
                ]);

                return true;
            }

            return false;

        } catch (\Exception $e) {
            Log::error('Error refrescando token', [
                'seller_id' => $seller->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function store(Request $request)
    {
        $seller = Seller::create([
            'name' => 'Vendedor ' . (Seller::count() + 1),
            'email' => 'vendedor' . (Seller::count() + 1) . '@test.com',
            'commission_percentage' => 30.00,
        ]);

        return redirect()->route('sellers.index')
            ->with('success', "Vendedor '{$seller->name}' creado exitosamente");
    }
}
