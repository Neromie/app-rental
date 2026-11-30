<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRentalRequest;
use App\Http\Requests\ReturnRentalRequest;
use App\Http\Resources\RentalResource;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\Request;

/**
 * Logika hitung harga, denda, dan perubahan status TIDAK ditulis ulang di sini.
 * Semuanya memanggil RentalService yang sama dengan RentalController web.
 */
class RentalController extends Controller
{
    public function __construct(private RentalService $service) {}

    /**
     * GET /api/rentals?status=disewa|terlambat|dikembalikan&customer_id=&page=
     */
    public function index(Request $request)
    {
        $today = now()->toDateString();

        $rentals = Rental::with(['customer', 'user', 'rentalItems.vehicle'])
            ->when($request->query('status'), function ($query, $status) use ($today) {
                match ($status) {
                    'disewa' => $query->where('status', 'disewa')->where('tanggal_kembali', '>=', $today),
                    'terlambat' => $query->where('status', 'disewa')->where('tanggal_kembali', '<', $today),
                    'dikembalikan' => $query->where('status', 'dikembalikan'),
                    default => null,
                };
            })
            ->when($request->query('customer_id'), fn ($query, $id) => $query->where('customer_id', $id))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return RentalResource::collection($rentals);
    }

    public function show(string $id)
    {
        $rental = Rental::with(['customer', 'user', 'rentalItems.vehicle'])->findOrFail($id);

        return new RentalResource($rental);
    }

    /**
     * POST /api/rentals
     * Kendaraan yang sedang tidak tersedia -> service melempar ValidationException -> 422.
     */
    public function store(StoreRentalRequest $request)
    {
        $data = $request->validated();

        $rental = $this->service->buatSewa($data, $data['user_id']);

        return (new RentalResource($rental->load(['customer', 'user', 'rentalItems.vehicle'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/rentals/{id}/kembalikan
     * Body: tanggal_dikembalikan, perawatan_ids[] (opsional)
     */
    public function kembalikan(ReturnRentalRequest $request, string $rental)
    {
        $model = Rental::findOrFail($rental);

        $hasil = $this->service->kembalikan(
            $model,
            $request->validated('tanggal_dikembalikan'),
            $request->validated('perawatan_ids') ?? []
        );

        return new RentalResource($hasil->load(['customer', 'user', 'rentalItems.vehicle']));
    }
}
