<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudioOfferRequest;
use App\Models\Service;
use App\Models\StudioOffer;
use App\Support\CatalogMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class StudioOfferController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(StudioOffer::query()->withCount('tiers'))
                ->addColumn('offer', fn (StudioOffer $offer) => '<a href="' . route('offers.edit', $offer) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($offer->title) . '</a><div class="text-muted fs-7">' . e($offer->slug) . '</div>')
                ->addColumn('packages', fn (StudioOffer $offer) => (string) $offer->tiers_count)
                ->addColumn('status', fn (StudioOffer $offer) => $offer->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (StudioOffer $offer) => '<a href="' . route('offers.edit', $offer) . '" class="btn btn-light-primary btn-icon btn-sm" aria-label="Edit ' . e($offer->title) . '"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('offer', fn ($query, $keyword) => $query->where(fn ($query) => $query->where('title', 'like', "%{$keyword}%")->orWhere('slug', 'like', "%{$keyword}%")))
                ->orderColumn('offer', 'title $1')
                ->rawColumns(['offer', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.offers.index');
    }

    public function create()
    {
        return $this->edit(new StudioOffer(['artwork' => 'offer-system.svg', 'demo_category' => 'Web']));
    }

    public function edit(StudioOffer $offer)
    {
        $categories = StudioOffer::query()->distinct()->orderBy('demo_category')->pluck('demo_category');
        $services = Service::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']);

        return view('agency.admin.offers.form', compact('offer', 'categories', 'services'));
    }

    public function store(StudioOfferRequest $request)
    {
        return $this->save($request, new StudioOffer);
    }

    public function update(StudioOfferRequest $request, StudioOffer $offer)
    {
        return $this->save($request, $offer);
    }

    public function destroy(StudioOffer $offer)
    {
        $items = DB::transaction(function () use ($offer) {
            $record = StudioOffer::lockForUpdate()->findOrFail($offer->id);
            $record->delete();

            return $record->mediaItems();
        });
        CatalogMedia::deleteRemoved($items, []);

        return redirect()->route('offers.index')->with('status', 'Offer removed.');
    }

    private function save(StudioOfferRequest $request, StudioOffer $offer)
    {
        $data = $request->validated();
        $file = $data['media'] ?? null;
        $uploads = CatalogMedia::store([...($file ? [$file] : []), ...($data['media_files'] ?? [])], 'offers');

        try {
            [$offer, $previous, $items] = DB::transaction(function () use ($request, $offer, $data, $file, $uploads) {
                if ($offer->exists) {
                    $offer = StudioOffer::lockForUpdate()->findOrFail($offer->id);
                }
                $previous = $offer->mediaItems();
                $items = CatalogMedia::updateItems($previous, $data, $uploads, $file !== null);
                $cover = $items[0] ?? null;
                $offer->fill(Arr::except($data, [...CatalogMedia::FORM_FIELDS, 'media', 'remove_media', 'tiers']));
                $offer->features = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['features']))));
                $offer->faqs = array_values($data['faqs'] ?? []);
                if ($request->has('chat_examples_present') || isset($data['chat_examples'])) {
                    $offer->chat_examples = array_values($data['chat_examples'] ?? []);
                }
                $offer->steps = array_values($data['steps']);
                $offer->is_published = $request->boolean('is_published');
                $offer->media_gallery = $items;
                $offer->media_path = $cover['path'] ?? null;
                $offer->media_type = $cover['type'] ?? null;
                $offer->media_alt = $cover['description'] ?? null;
                $offer->show_in_gallery = $request->boolean('show_in_gallery');
                if ($offer->show_in_gallery && ! in_array('video/mp4', array_column($items, 'type'), true)) {
                    throw ValidationException::withMessages(['media_files' => 'Upload an MP4 clip to list this offer in Sample work.']);
                }
                $offer->save();

                $keep = [];
                foreach (array_values($data['tiers']) as $index => $tier) {
                    $row = empty($tier['id']) ? $offer->tiers()->make(['booking_key' => (string) Str::uuid()]) : $offer->tiers()->findOrFail($tier['id']);
                    $row->fill(Arr::except($tier, 'id') + ['from' => false, 'monthly' => null, 'format' => null]);
                    $row->sort_order = $index;
                    $row->save();
                    $keep[] = $row->id;
                }
                $offer->tiers()->whereNotIn('id', $keep)->delete();

                return [$offer, $previous, $items];
            });
        } catch (\Throwable $error) {
            CatalogMedia::deleteRemoved($uploads, []);
            throw $error;
        }
        CatalogMedia::deleteRemoved($previous, $items);

        return redirect()->route('offers.edit', $offer)->with('status', 'Offer saved.');
    }
}
