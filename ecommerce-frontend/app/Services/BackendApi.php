<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class BackendApi
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.backend.base_url'), '/');
    }

    private function client(?string $token = null)
    {
        $req = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout(15)
            ->retry(2, 200);

        return $token ? $req->withToken($token) : $req;
    }

    private function throwIfError(Response $res): void
    {
        if ($res->successful()) return;

        $json = $res->json();
        $message = $json['error'] ?? $json['message'] ?? ('Request gagal (HTTP '.$res->status().')');

        if (!empty($json['details'])) {
            $message .= ' | '.$json['details'];
        }

        $url = method_exists($res, 'effectiveUri') ? (string) $res->effectiveUri() : 'unknown-url';
        throw new \RuntimeException($message. " | URL " . $url, $res->status());
    }

    /** AUTH **/
    public function register(array $payload): array
    {
        $res = $this->client()
            ->asForm()
            ->post('/auth/register', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    public function login(string $username, string $password): array
    {
        $res = $this->client()
            ->asForm()
            ->post('/auth/login', [
                'username' => $username,
                'password' => $password,
            ]);

        $this->throwIfError($res);
        return $res->json();
    }

    /** PROFILE **/
    public function getProfile(string $token): array
    {
        $res = $this->client($token)->get('/auth/profile');
        $this->throwIfError($res);
        return $res->json();
    }

    public function updateProfile(string $token, array $payload): array
    {
        // Gin: ShouldBind(form:"...") → wajib asForm
        $res = $this->client($token)
            ->asForm()
            ->put('/auth/profile', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    /** ADDRESSES **/
    public function getMyAddresses(string $token): array
    {
        $res = $this->client($token)->get('/address');
        $this->throwIfError($res);
        return $res->json();
    }

    public function getMyAddress(string $token, int|string $id): array
    {
        $res = $this->client($token)->get("/address/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

    public function createMyAddress(string $token, array $payload): array
    {
        $res = $this->client($token)->asForm()->post('/address', $payload);
        $this->throwIfError($res);
        return $res->json();
    }

    public function updateMyAddress(string $token, int|string $id, array $payload): array
    {
        $res = $this->client($token)->asForm()->put("/address/{$id}", $payload);
        $this->throwIfError($res);
        return $res->json();
    }

    public function setMyDefaultAddress(string $token, int|string $id): array
    {
        $res = $this->client($token)->asForm()->put("/address/{$id}/default", []);
        $this->throwIfError($res);
        return $res->json();
    }

    /** STORE PETANI **/
    public function getMyStore(string $token): array
    {
        $res = $this->client($token)->get('/stores/me');
        $this->throwIfError($res);
        return $res->json();
    }

    /**
     * Buat toko pertama kali (POST /stores/me)
     */
    public function createMyStore(string $token, array $payload): array
    {
        $res = $this->client($token)->asForm()->post('/stores/me', $payload);
        $this->throwIfError($res);
        return $res->json();
    }

    /**
     * Update toko jika sudah ada
     * Kalau backend kamu belum punya PUT/PATCH, pakai POST juga (tapi idealnya PUT/PATCH).
     */
    public function updateMyStore(string $token, array $payload): array
    {
        // Jika Go kamu support PUT:
        $res = $this->client($token)->asForm()->put('/stores/me', $payload);

        // Kalau ternyata Go kamu tidak punya PUT, comment baris atas, pakai ini:
        // $res = $this->client($token)->asForm()->post('/stores/me', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    /** PETANI PRODUCTS **/
    public function createMyProduct(string $token, array $payload, \Illuminate\Http\UploadedFile $file): array
    {
        $req = $this->client($token)
            ->acceptJson()
            ->timeout(30)
            ->attach(
                'foto_produk',                     // <-- wajib sesuai backend
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            );

        // sisanya kirim sebagai form fields
        $res = $req->post('/petani/products', [
            'nama'      => $payload['nama'],
            'deskripsi' => $payload['deskripsi'],
            'kategori'  => $payload['kategori'],
            'harga'     => $payload['harga'],
            'stok'      => $payload['stok'],
        ]);

        $this->throwIfError($res);
        return $res->json();
    }

    public function getPetaniProduct(string $token, int $id): array
    {
        // kalau backend kamu belum ada endpoint ini, bisa di-skip
        $res = $this->client($token)->get("/petani/products/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

    public function updatePetaniProduct(string $token, int $id, array $payload, ?\Illuminate\Http\UploadedFile $foto = null): array
    {
        $req = $this->client($token);

        if ($foto) {
            // Multipart tapi tetap METHOD PUT
            $res = $req->asMultipart()
                ->attach('foto_produk', fopen($foto->getRealPath(), 'r'), $foto->getClientOriginalName())
                ->send('PUT', "/petani/products/{$id}", [
                    'multipart' => array_merge(
                        // payload jadi multipart fields
                        collect($payload)->map(function ($v, $k) {
                            return ['name' => $k, 'contents' => (string)$v];
                        })->values()->all(),
                        // file part
                        [[
                            'name'     => 'foto_produk',
                            'contents' => fopen($foto->getRealPath(), 'r'),
                            'filename' => $foto->getClientOriginalName(),
                        ]]
                    ),
                ]);
        } else {
            // tanpa foto, form-encoded PUT sudah aman
            $res = $req->asForm()->put("/petani/products/{$id}", $payload);
        }

        $this->throwIfError($res);
        return $res->json();
    }


    public function setProductQuality(string $token, int $id, array $payload): array
    {
        $res = $this->client($token)->asForm()->put("/petani/products/{$id}/quality", $payload);
        $this->throwIfError($res);
        return $res->json();
    }

    public function updateProductQuality(string $token, int|string $productId, array $payload): array
    {
        $res = $this->client($token)->asJson()
            ->put("/petani/products/{$productId}/quality", $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    public function getMyProducts(string $token, array $params = []): array
    {
        $res = $this->client($token)->get('/petani/products', $params);
        $this->throwIfError($res);
        return $res->json();
    }

    /** PETANI ORDERS **/
    public function getMyOrders(string $token, array $params = []): array
    {
        // asumsi endpoint list
        $res = $this->client($token)->get('/petani/orders', $params);
        $this->throwIfError($res);
        return $res->json();
    }

    public function getMyOrderDetail(string $token, int|string $id): array
    {
        // asumsi endpoint detail
        $res = $this->client($token)->get("/petani/orders/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

        /** PELANGGAN ORDERS **/
    public function createOrder(string $token, array $payload): array
    {
        // Go kamu: CreateOrder pakai form binding (form:"product_id", "jumlah")
        $res = $this->client($token)
            ->asForm()
            ->post('/orders', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    public function getMyOrdersPelanggan(string $token): array
    {
        $res = $this->client($token)->get('/orders/my');
        $this->throwIfError($res);
        return $res->json();
    }

    public function getOrderDetail(string $token, int|string $id): array
    {
        $res = $this->client($token)->get("/orders/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

    /** PAYMENTS **/
    public function createPayment(string $token, array $payload): array
    {
        $res = $this->client($token)
            ->asJson()
            ->post('/payments', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    public function getPaymentDetail(string $token, int|string $id): array
    {
        $res = $this->client($token)->get("/payments/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

    public function uploadPaymentProof(string $token, int|string $paymentId, \Illuminate\Http\UploadedFile $file): array
    {
        $req = $this->client($token)
            ->acceptJson()
            ->timeout(30)
            ->attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            );

        // contoh endpoint: POST /payments/{id}/proof
        $res = $req->post("/payments/{$paymentId}/proof", []);
        $this->throwIfError($res);
        return $res->json();
    }

    public function adminListPayments(string $token, array $params = []): array
    {
        $res = $this->client($token)->get('/admin/payments', $params);
        $this->throwIfError($res);
        return $res->json();
    }

    public function loginAdmin(string $username, string $password): array
    {
        $res = $this->client()
            ->asForm()
            ->post('/admin/auth/login', [
                'username' => $username,
                'password' => $password,
            ]);

        $this->throwIfError($res);
        return $res->json();
    }

    /** ADMIN **/
    public function adminGetUsers(string $token): array
    {
        $res = $this->client($token)->get('/admin/users');
        $this->throwIfError($res);
        return $res->json();
    }

    public function adminGetPayments(string $token): array
    {
        $res = $this->client($token)->get('/admin/payments');
        $this->throwIfError($res);
        return $res->json();
    }

    public function adminVerifyPayment(string $token, int|string $orderId, string $action, ?string $note = null): array
    {
        // Go: PUT /admin/payments/:id/verify (action: approve|reject)
        $payload = ['action' => $action];
        if ($note !== null) $payload['note'] = $note;

        $res = $this->client($token)
            ->asJson()
            ->put("/admin/payments/{$orderId}/verify", $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    public function adminGetShipments(string $token): array
    {
        $res = $this->client($token)->get('/admin/shipments');
        $this->throwIfError($res);
        return $res->json();
    }

    public function adminUpdateShipmentStatus(string $token, int|string $shipmentId, string $status): array
    {
        $res = $this->client($token)
            ->asJson()
            ->put("/admin/shipments/{$shipmentId}/status", ['status' => $status]);

        $this->throwIfError($res);
        return $res->json();
    }

    public function adminGetPetaniRanking(string $token): array
    {
        $res = $this->client($token)->get('/admin/ranking/petani');
        $this->throwIfError($res);
        return $res->json();
    }

    public function getAllShipments(string $token, array $params = []): array
    {
        $res = $this->client($token)->get('/admin/shipments', $params);
        $this->throwIfError($res);
        return $res->json();
    }

    public function createShipment(string $token, array $payload): array
    {
        // Go: CreateShipment pakai ShouldBindJSON -> wajib JSON
        $res = $this->client($token)->asJson()->post('/admin/shipments', $payload);
        $this->throwIfError($res);
        return $res->json();
    }

    public function updateShipmentStatus(string $token, int|string $id, string $status): array
    {
        // Go: PUT /admin/shipments/:id/status -> JSON {status}
        $res = $this->client($token)->asJson()->put("/admin/shipments/{$id}/status", [
            'status' => $status,
        ]);
        $this->throwIfError($res);
        return $res->json();
    }

    public function updatePetaniOrderStatus(string $token, int $id, string $status): array
    {
        $res = $this->client($token)
            ->asJson()
            ->put("/petani/orders/{$id}/status", [
                'status' => $status,
            ]);

        $this->throwIfError($res);
        return $res->json();
    }

    public function createReview(string $token, array $payload): array
    {
        // Go route: POST /reviews (AUTH REQUIRED)
        $res = $this->client($token)
            ->asJson()
            ->post('/reviews', $payload);

        $this->throwIfError($res);
        return $res->json();
    }

    /** PUBLIC PRODUCTS (Pelanggan) **/
    public function getProductDetail(int|string $id): array
    {
        // Sesuaikan endpoint Go kamu:
        // kalau endpointnya /products/{id}
        $res = $this->client()->get("/products/{$id}");

        $this->throwIfError($res);
        return $res->json();
    }

    public function getProductsByCF(string $token): array
    {
        $res = $this->client($token)->get('/admin/products/cf');

        $this->throwIfError($res);

        return $res->json();
    }

    public function deleteMyProduct(string $token, int|string $id): array
    {
        $res = $this->client($token)->delete("/petani/products/{$id}");
        $this->throwIfError($res);
        return $res->json();
    }

    /** MIDTRANS SNAP **/
    public function getSnapToken(string $token, int|string $orderId): array
    {
        $res = $this->client($token)->post("/payments/{$orderId}/snap");
        $this->throwIfError($res);
        return $res->json();
    }

    /** RAJAONGKIR SHIPPING **/
    public function calculateShippingCost(array $payload): array
    {
        $res = $this->client()->post('/shipping/cost', $payload);
        $this->throwIfError($res);
        return $res->json();
    }

}
