<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Quality\RecallService;
use App\Http\Controllers\Controller;
use App\Models\Lot;
use Illuminate\Http\Request;

class RecallController extends Controller
{
    public function __construct(private readonly RecallService $recalls) {}

    public function index()
    {
        return view('operations.stock.recall', [
            'trace' => null,
            'lot' => null,
        ]);
    }

    public function show(Request $request)
    {
        $data = $request->validate([
            'lot_number' => ['required', 'string', 'max:64'],
        ]);

        $lot = Lot::query()->where('lot_number', $data['lot_number'])->firstOrFail();

        return view('operations.stock.recall', [
            'lot' => $lot,
            'trace' => $this->recalls->trace($lot),
        ]);
    }
}
