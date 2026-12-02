<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ReviewController extends Controller
{
    public function create($orderId, BackendApi $api)
    {
        $token = Session::get('backend_token');

        if (!$token) {
            return redirect()->route('login.show');
        }

        $user = Session::get('backend_user', []);
        $userId = (int)($user['id'] ?? $user['ID'] ?? 0);

        // Cek ulasan yang sudah dibuat user untuk order ini
        $existingReviews = Review::where('order_id', (int)$orderId)
            ->where('user_id', $userId)
            ->get()
            ->keyBy('product_id');

        // Jika sudah pernah diedit (edited_count >= 1), tolak
        $alreadyEdited = $existingReviews->contains(fn($r) => (int)($r->edited_count ?? 0) >= 1);
        if ($alreadyEdited) {
            return redirect()->route('orders')->withErrors('Ulasan untuk pesanan ini sudah pernah diubah (maksimal 1 kali edit).');
        }

        $isEdit = $existingReviews->isNotEmpty();

        // ambil detail order dari backend supaya items ada
        $res = $api->getOrderDetail($token, (int)$orderId);
        $order = $res['data'] ?? [];

        return view('reviews.create', [
            'order' => $order,
            'items' => $order['items'] ?? [],
            'isEdit' => $isEdit,
            'existingReviews' => $existingReviews,
        ]);
    }

    public function store(Request $request, $orderId)
    {
        // ✅ cocok dengan form kamu (items[] + store_rating)
        $data = $request->validate([
            'store_rating' => ['nullable','integer','min:1','max:5'],
            'store_comment'=> ['nullable','string','max:1000'],

            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','integer','min:1'],
            'items.*.rating'     => ['required','integer','min:1','max:5'],
            'items.*.comment'    => ['nullable','string','max:1000'],
        ]);

        $user = Session::get('backend_user', []);
        $userId = (int)($user['id'] ?? $user['ID'] ?? 0);

        if ($userId <= 0) {
            return redirect()->route('login.show')
                ->withErrors(['msg' => 'Silakan login dulu.']);
        }

        $isUpdateAction = false;

        // simpan atau perbarui semua review item
        foreach ($data['items'] as $it) {
            $productId = (int)$it['product_id'];
            $commentText = trim($it['comment'] ?? $it['komentar'] ?? '');

            $existing = Review::where('order_id', (int)$orderId)
                ->where('product_id', $productId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                // Batas edit 1x
                if ((int)($existing->edited_count ?? 0) >= 1) {
                    return redirect()->route('orders')
                        ->withErrors('Ulasan sudah pernah diubah sebelumnya (maksimal 1 kali).');
                }

                $existing->update([
                    'rating'       => (int)$it['rating'],
                    'komentar'     => $commentText,
                    'edited_count' => 1,
                ]);
                $isUpdateAction = true;
            } else {
                Review::create([
                    'order_id'     => (int)$orderId,
                    'product_id'   => $productId,
                    'user_id'      => $userId,
                    'rating'       => (int)$it['rating'],
                    'komentar'     => $commentText,
                    'edited_count' => 0,
                ]);
            }

            // update avg_rating & total_review produk
            $avgRating = Review::where('product_id', $productId)->avg('rating') ?: 0;
            $totalReview = Review::where('product_id', $productId)->count();

            Product::where('id', $productId)->update([
                'avg_rating'   => round($avgRating, 2),
                'total_review' => $totalReview,
            ]);
        }

        $successMsg = $isUpdateAction
            ? 'Ulasan berhasil diperbarui (telah diedit 1 kali).'
            : 'Ulasan berhasil dikirim.';

        // ✅ setelah review berhasil, kembali ke halaman order
        return redirect()
            ->route('orders')
            ->with('success', $successMsg);
    }
}
