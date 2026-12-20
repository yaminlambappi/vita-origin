<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use App\Models\CustomerNote;
use Illuminate\Http\RedirectResponse;

class CustomerNoteController extends Controller
{
    public function store(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->notes()->create(['user_id' => auth()->id(), 'body' => $request->validated('body')]);
        flash()->success('Note added.');

        return redirect()->to(route('customers.show', $customer) . '#notes');
    }

    public function destroy(Customer $customer, CustomerNote $note): RedirectResponse
    {
        abort_unless($note->customer_id === $customer->id, 404);

        $note->delete();
        flash()->success('Note deleted.');

        return redirect()->to(route('customers.show', $customer) . '#notes');
    }
}
