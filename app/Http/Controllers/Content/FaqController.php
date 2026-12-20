<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;

class FaqController extends Controller
{
    public function index()
    {
        return view('content.faqs.index', ['faqs' => Faq::query()->orderBy('group')->ordered()->get()]);
    }

    public function create()
    {
        return view('content.faqs.form', ['faq' => new Faq(['is_published' => true, 'group' => 'general'])]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        Faq::create(['sort_order' => (int) $request->input('sort_order', 0)] + $request->validated());
        flash()->success('FAQ created.');

        return redirect()->route('faqs.index');
    }

    public function edit(Faq $faq)
    {
        return view('content.faqs.form', compact('faq'));
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update(['sort_order' => (int) $request->input('sort_order', 0)] + $request->validated());
        flash()->success('FAQ updated.');

        return redirect()->route('faqs.index');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        flash()->success('FAQ deleted.');

        return redirect()->route('faqs.index');
    }
}
