<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TestimonialRequest;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;

class TestimonialController extends Controller
{
    public function index()
    {
        return view('content.testimonials.index', ['testimonials' => Testimonial::query()->with('product:id,name')->orderBy('sort_order')->latest()->get()]);
    }

    public function create()
    {
        return view('content.testimonials.form', ['testimonial' => new Testimonial, 'products' => Product::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(TestimonialRequest $request): RedirectResponse
    {
        Testimonial::create(['sort_order' => (int) $request->input('sort_order', 0)] + $request->validated());
        flash()->success('Testimonial saved.');

        return redirect()->route('testimonials.index');
    }

    public function edit(Testimonial $testimonial)
    {
        return view('content.testimonials.form', ['testimonial' => $testimonial, 'products' => Product::orderBy('name')->get(['id', 'name'])]);
    }

    public function update(TestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['sort_order' => (int) $request->input('sort_order', 0)] + $request->validated());
        flash()->success('Testimonial updated.');

        return redirect()->route('testimonials.index');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();
        flash()->success('Testimonial deleted.');

        return redirect()->route('testimonials.index');
    }
}
